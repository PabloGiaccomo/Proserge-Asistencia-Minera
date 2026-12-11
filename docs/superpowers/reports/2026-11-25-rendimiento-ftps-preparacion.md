# Preparacion FTPS del lote de rendimiento

Actualizacion: el acceso fue autorizado y el lote se publico el 2026-11-25.
El cierre y la conciliacion de dos archivos constan en
`2026-11-25-rendimiento-ftps-publicado.md`. El texto siguiente conserva el
estado de preparacion anterior a esa autorizacion.

Estado: paquete preparado y validado localmente. No se subio ni reemplazo
ningun archivo remoto. No se ejecutaron migraciones de produccion.

## Paquete revisable

`storage/deploy-fixes/proserge-rendimiento-20261125.zip`

SHA256: `caf15bc4117ea1c87fbf9a411f2a01e9a542a6d8725d94ee9d3b43d5d9fab3f8`.

Contiene 19 archivos de ejecucion, manifiesto con hashes previos/posteriores,
patch exclusivo de rendimiento, preflight CLI de solo lectura e instrucciones
de respaldo, conciliacion, instalacion y verificacion. Sin .env, documentos,
credenciales, migraciones, dependencias ni assets. PHP lint e integridad ZIP
verificados; el paquete se vuelve a contrastar contra el servidor antes de
instalar. Diferencias remotas deben conciliarse, no sobreescribirse.

Archivos incluidos:

- `app/Modules/Notificaciones/Services/NotificationInboxService.php`
- `app/Modules/Notificaciones/Controllers/NotificacionPageController.php`
- `app/Providers/AppServiceProvider.php`
- `app/Modules/Evaluaciones/Services/EvaluacionDesempenoService.php`
- `app/Modules/Perfil/Controllers/PerfilPageController.php`
- `app/Modules/Faltas/Services/FaltasService.php`
- `app/Modules/Faltas/Controllers/FaltasPageController.php`
- `app/Modules/Asistencia/Services/AsistenciaService.php`
- `app/Modules/ManPower/Services/ManPowerParadasService.php`
- `app/Modules/ParadaHerramientas/Services/ParadaHerramientaService.php`
- `app/Modules/Transporte/Services/TransportePlanningService.php`
- `app/Modules/RQProserge/Services/RQProsergeCoverageService.php`
- `app/Modules/Personal/Services/PersonalIngresoService.php`
- `app/Modules/Logistica/Services/LogisticaDashboardService.php`
- `app/Modules/Dashboard/Services/HomeSummaryDashboardService.php`
- `app/Modules/Bienestar/Controllers/BienestarPageController.php`
- `app/Modules/Seguridad/Controllers/UsuarioPageController.php`
- `resources/views/seguridad/usuarios/index.blade.php`
- `resources/views/rq-mina/partials/plan-operativo-editor.blade.php`

Transporte y editor de RQ Mina contienen cambios locales anteriores al lote.
Sus versiones base esperadas se reconstruyeron revirtiendo solo los cambios
de rendimiento. Si el servidor no tiene esas versiones base, se detiene la
publicacion para conciliar el patch sobre los originales remotos.

## Acceso pendiente

La sesion guardada de WinSCP identifica el destino Proserge, pero su entrada
de sitio no guarda contraseña y la consola no pudo autenticarse. La ventana
abierta usa autenticacion conservada en un espacio de trabajo. No se leyo ni
mostro la contraseña. Las herramientas de control de ventanas no arrancaron
por un error de assets del runtime.

La revision automatica rechazo copiar la credencial cifrada del espacio de
trabajo a una configuracion temporal local para abrir FTPS. Requiere permiso
especifico del usuario para esa reutilizacion de autenticacion. El comando
rechazado no se ejecuto y no se creo ese archivo de configuracion.

Tras resolver el acceso: comparar y respaldar los originales, verificar los
prerrequisitos del esquema sin migrarlos, publicar coordinadamente y comprobar
hashes y HTTP. La autorizacion del usuario para desplegar sigue vigente;
el bloqueo pendiente corresponde especificamente al acceso a la credencial.
