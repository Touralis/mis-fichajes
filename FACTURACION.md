# Puesta en marcha de facturación

El ZIP de TradeMen activa el panel central y ya incorpora la huella del token de Marel. El ZIP de Marel incorpora el token y la dirección central. Estos datos se generan desde los `.conf` y van en `bootstrap/billing-deploy.php`, fuera de `public`; conserva el `.env` original de cada servidor. El ZIP contiene credenciales y debe mantenerse privado. Si Laravel tiene configuración en caché, ejecuta `php artisan config:clear` al actualizar.

1. Haz copia de seguridad de ambas bases de datos y aplica `migracion-facturacion.sql` primero en TradeMen y después en Marel. El SQL registra también las migraciones en Laravel. Usa la hora de España en la sesión SQL para que el mes inicial sea correcto.
2. Sube el código de TradeMen. Entra con una cuenta administradora y abre **Panel central**. Marel aparece automáticamente; configura su cuota mensual, empleados incluidos y precio por empleado extra. Todos los administradores de TradeMen tienen acceso al panel central.
3. Sube el código de Marel. Su administrador verá **Facturación**. La sincronización llega al panel central por HTTPS; no envía nombres ni fichajes, solo los recuentos mensuales. Tras configurar la tarifa, los importes se mostrarán al cliente en la siguiente sincronización.
4. La sincronización se intenta automáticamente cuando alguien entra o vuelve a cargar la aplicación de Marel, como máximo una vez cada cinco minutos. No hace falta cron, programador ni colas. Si falla, el siguiente uso después de ese plazo lo reintenta. Comprueba la última comunicación en el panel central.

El SQL se puede importar en phpMyAdmin: selecciona la base de datos correcta, abre **Importar** y selecciona `migracion-facturacion.sql`. También se puede pegar en la pestaña **SQL**. Haz primero una copia de seguridad. El SQL registra las migraciones para que Laravel no vuelva a ejecutarlas.

Cada empleado que haya estado activo al menos una vez en el mes cuenta una sola vez; los administradores no cuentan. El registro comienza al aplicar el SQL: no se pueden reconstruir los meses anteriores. Cambiar una tarifa afecta al mes actual y los siguientes; los meses anteriores conservan sus valores. El importe es una estimación sin impuestos, no una factura ni un cobro. Un mes sin comunicación aparece con guiones, no como cero. Las tarifas iniciales de Marel son cero hasta que se configuren.

Si se generan nuevas credenciales, deben actualizarse los dos `.conf` juntos y volver a generar ambos paquetes. Cada nuevo cliente creado desde el panel central dispone de un token independiente. Para revocar un token o corregir datos históricos se requiere intervención en base de datos.

Si nadie usa Marel, TradeMen no recibirá actualizaciones hasta la siguiente visita. Al regresar se recuperan los meses intermedios de los empleados que permanecieron activos; los meses recibidos por primera vez se calculan con la tarifa configurada en ese momento, por lo que conviene revisar la facturación si hubo cambios de tarifa durante una desconexión prolongada.
