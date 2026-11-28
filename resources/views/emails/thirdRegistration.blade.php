
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Datos de tercero</title>
</head>
<body>
    <h1>Bienvenido al sistema de validación y alta de terceros FLAME</h1>
    <a
        class="aaf"
        href="{{ env('THIRD_MANAGEMENT_URL') }}/{{ $userCode }}"
        target="_blank"
    >
        Aquí podrás gestionar tus datos
    </a>

</body>
</html>
