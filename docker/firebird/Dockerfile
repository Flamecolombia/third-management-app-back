FROM mladenp87/firebird-2.5-ss

COPY docker/firebird/run.sh /opt/firebird/run.sh

# Normalizar finales de línea para Linux
RUN sed -i 's/\r$//' /opt/firebird/run.sh \
    && chmod 755 /opt/firebird/run.sh

ENTRYPOINT ["/bin/bash", "/opt/firebird/run.sh"]