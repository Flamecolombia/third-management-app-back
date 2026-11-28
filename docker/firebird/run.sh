
#!/bin/bash

set -Eeuo pipefail

cd /opt/firebird || exit 1

MARKER="/opt/firebird/CONTAINER_ALREADY_STARTED_PLACEHOLDER"

FIREBIRD_PASSWORD="${FIREBIRD_PASSWORD:-masterke}"

# Si el contenedor ya fue inicializado,
# simplemente iniciar Firebird.
if [[ -e "$MARKER" ]]; then
    echo "Firebird already initialized."
    echo "Starting Firebird..."
    exec ./bin/fbguard
fi

echo "-- First container startup --"

# Configurar zona horaria
if [[ -n "${TZ:-}" && -f "/usr/share/zoneinfo/${TZ}" ]]; then
    ln -snf "/usr/share/zoneinfo/${TZ}" /etc/localtime
    echo "$TZ" > /etc/timezone
fi

echo "Reading initial SYSDBA password..."

# La imagen utiliza ISC_PASSWD.
# También soportamos ISC_PASSWORD por compatibilidad.
IBASE_PASSWORD=$(
    sed -n -E \
    's/^ISC_PASS(WD|WORD)=//p' \
    /opt/firebird/SYSDBA.password | head -n 1
)

if [[ -z "$IBASE_PASSWORD" ]]; then
    echo "ERROR: Initial SYSDBA password not found." >&2
    exit 1
fi

echo "Starting Firebird temporarily..."

# Iniciar Firebird antes de ejecutar GSEC.
./bin/fbguard &

FBGUARD_PID=$!

# Detener el proceso hijo si falla la inicialización
# o Docker envía una señal de apagado.
cleanup() {
    if [[ -n "${FBGUARD_PID:-}" ]]; then
        kill -TERM "$FBGUARD_PID" 2>/dev/null || true
        wait "$FBGUARD_PID" 2>/dev/null || true
    fi
}

trap cleanup EXIT INT TERM

echo "Waiting for Firebird server..."

AUTH_PASSWORD=""

# Esperar hasta que el servidor acepte conexiones.
for ((attempt=1; attempt<=60; attempt++)); do

    # Intentar autenticación con contraseña inicial.
    if ./bin/gsec \
        -user SYSDBA \
        -password "$IBASE_PASSWORD" \
        -display >/dev/null 2>&1; then

        AUTH_PASSWORD="$IBASE_PASSWORD"
        break
    fi

    # También contemplar una inicialización interrumpida
    # en la que la contraseña ya fue modificada.
    if ./bin/gsec \
        -user SYSDBA \
        -password "$FIREBIRD_PASSWORD" \
        -display >/dev/null 2>&1; then

        AUTH_PASSWORD="$FIREBIRD_PASSWORD"
        break
    fi

    sleep 1
done

if [[ -z "$AUTH_PASSWORD" ]]; then
    echo "ERROR: Firebird authentication failed." >&2
    exit 1
fi

# Cambiar la contraseña solamente si todavía
# tiene la contraseña inicial.
if [[ "$AUTH_PASSWORD" != "$FIREBIRD_PASSWORD" ]]; then

    echo "Setting SYSDBA password..."

    ./bin/gsec \
        -user SYSDBA \
        -password "$AUTH_PASSWORD" \
        -modify SYSDBA \
        -pw "$FIREBIRD_PASSWORD"

else
    echo "SYSDBA password already configured."
fi

# Marcar la inicialización solamente después
# de completar correctamente la configuración.
touch "$MARKER"

echo "SYSDBA password configured successfully."
echo "Firebird is ready."

# Mantener el servidor activo.
wait "$FBGUARD_PID"
