# Evidencias de Mi Perfil

Revisión del 30 de noviembre de 2026. La base del repositorio local fue `033ffdf`, con cambios locales previos incluidos en las vistas, el controlador y los servicios revisados.

## Fuentes

- `routes/web.php` registra `GET /perfil`, sesión autenticada y permiso `perfil,ver`.
- `resources/views/perfil/index.blade.php` y `PerfilPageController::index` presentan los datos de cuenta, el rol principal, el alcance, la habilitación y las evaluaciones. La vista del módulo es de consulta.
- `EvaluacionDesempenoService::summaryForWorker` filtra por el trabajador vinculado, la visibilidad de la cuenta y el estado `VALIDA`. El promedio usa puntajes de 0 a 20. El total incluye todas las evaluaciones válidas y visibles, incluso si el promedio carece de puntaje.
- `MinaScopeAccess`, `PersonalMina`, `EvaluacionesPolicy` y `tests/Feature/PerfilResumenTest.php` sustentan las ramas de acceso y la distinción entre alcance y habilitación.
- `partials/sidebar.blade.php`, `partials/header.blade.php`, `layouts/app.blade.php` y `resources/js/app.js` sustentan los controles de navegación, sesión y bandeja que acompañan la pantalla.

## Recorridos verificados

Playwright abrió Chrome y usó las rutas, políticas, vistas, middleware y scripts locales. La demostración registró cinco cuentas ficticias. Se reconstruyó la base SQLite en memoria por petición y se dejaron las sesiones, vistas y caché en una carpeta local de trabajo. El adaptador del entorno tradujo las comparaciones SQL `BINARY` de este flujo para SQLite. Las cuentas, minas, evaluaciones, acceso y errores de las capturas son de demostración.

| Caso | Resultado observado |
|---|---|
| Cuenta con permiso y trabajador vinculado | Acceso por la tarjeta lateral y **Ver perfil**. Nombre, correo, rol y estado visibles. Alcance asignado a una mina y siete variantes de estado de habilitación. |
| Evaluaciones de la cuenta de consulta | Dos evaluaciones válidas y visibles, promedio 17.00 y fecha 21/11/2026. Una evaluación anulada y otra fuera de la mina de acceso quedaron fuera del resumen. |
| Cuenta con permiso y sin resultados | Mensajes sin minas, sin habilitación y sin evaluaciones visibles. |
| Cuenta con alcance general | Mensaje de acceso general en módulos autorizados y mensaje de evaluaciones no disponibles. |
| Evaluación sin puntaje | Cantidad y fecha acompañadas de **Sin puntaje**. |
| Cuenta sin permiso de Perfil | La tarjeta permaneció informativa, desapareció **Ver perfil** y la ruta devolvió 403. |
| Celular | Se abrió el lateral mediante **Más**, se ingresó por la tarjeta y se desplazó hasta el resumen. Se comprobó el ancho a 320 px, el cierre de sesión y el retorno al ingreso al intentar entrar de nuevo. |
| Controles compartidos | Se accionaron el desplegable de usuario, la flecha lateral, el botón de menú, la campana, **Cerrar** y el cierre de sesión. Las acciones de un aviso se revisarán en la guía 26. |

Se obtuvieron 14 capturas a 1440 × 1000 y 390 × 844 px, además de la comprobación de ancho a 320 px. Los cinco inventarios de controles observados registraron cero controles propios dentro del contenido del módulo. La ejecución terminó sin errores JavaScript ni respuestas HTTP 5xx.

## Reproducción

Ejecuta `node docs/manuales-usuario/herramientas/perfil/capturar.cjs` desde la raíz. Se usa `playwright`, Chrome estable y PHP con SQLite. Configura `NODE_PATH` con el directorio de paquetes del runtime si Node todavía no encuentra Playwright. La herramienta inicia y detiene su servidor local. El [registro de capturas](imagenes/capturas.json) identifica cada escenario y dimensión. El [inventario](BOTONES_Y_CONTROLES.md) vincula controles, uso y evidencia. Las pruebas de aplicación contra MySQL y los recorridos desplegados son verificaciones independientes de esta demostración.

## Revisión editorial

El Word se maquetó a partir del acta CDPERU retenida. Se preservaron la sección A4, el encabezado y su imagen, el pie visual, los estilos y la numeración de la plantilla. Se incorporaron la identificación del manual, las franjas de sección, los marcadores y las figuras. Los PDF se exportaron con Word y se rasterizaron para revisar todas sus páginas. El manual ocupa 9 páginas y la guía rápida ocupa 1 página.

PHPUnit no llegó a ejecutar `PerfilResumenTest.php` porque no pudo abrir el bootstrap `vendor/autoload.php`. Las comprobaciones de Playwright se ejecutaron en su entorno aislado. La comparación con el ambiente desplegado y la revisión operativa quedan pendientes.
