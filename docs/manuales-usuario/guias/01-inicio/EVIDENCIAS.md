# Evidencias y límites de la guía 01

Fecha: 26 de octubre de 2026. Estado: EN REVISIÓN OPERATIVA. Se preservaron los cambios locales previos. No se modificó código de aplicación.

## Fuentes revisadas

- routes/web.php: /inicio usa web.auth y web.permission:inicio,ver.
- app/Modules/Personal/Controllers/PersonalPageController.php::home: prepara diez tarjetas y filtra por permiso dashboards de cada módulo.
- resources/views/personal/home.blade.php: bienvenida, fecha, tarjetas como div sin enlace, Navegacion y Tu Rol.
- resources/views/partials/sidebar.blade.php, header.blade.php y layouts/app.blade.php: controles compartidos y móvil.
- app/Support/Rbac/PermissionMatrix.php: evaluación de permisos utilizada por las pantallas y el middleware.
- app/Http/Middleware/EnsureWebPermission.php: rechazo de acceso no autorizado.
- tests/Feature/RolePermissionCheckboxTest.php y DashboardApiTest.php leídos como referencias de permisos y límites; no se ejecutaron ni se confundió Dashboard de API con Inicio.

## Entorno aislado

Se reutilizó el método de demostración de guía00 en http://127.0.0.1:8183, con SQLite, sesiones, caché, vistas compiladas y log propios en outputs/manuales-usuario/01-inicio/_trabajo/. La configuración reemplaza las conexiones por SQLite antes del arranque de proveedores. No se conectó la demostración a MySQL ni se alteraron usuarios o permisos reales. Las credenciales son ficticias y permanecen en el helper local.

Se prepararon tres cuentas solo en esa base: tarjetas completas y menú; menú con dashboards false; tarjeta Personal con personal.ver false. El nombre del rol se utiliza para distinguir los escenarios, no como regla de autorización.

## Resultados comprobados en navegador

1. Inicio mostró diez tarjetas para la cuenta completa.
2. .home-page tiene cero botones, enlaces y campos. El clic en la tarjeta Personal mantuvo /inicio.
3. Se recorrió el menú hasta Catálogos, se abrió el hub real y se volvió a Inicio. No se mantuvieron catálogos.
4. Sin dashboards se mostraron cero tarjetas y permaneció Personal en el menú.
5. Con personal.dashboards y sin personal.ver se mostró la tarjeta Personal, el menú solo tuvo Inicio y abrir /personal produjo403 con el mensaje de permiso.
6. Se comprobaron ocultar y mostrar menú, flecha, usuario/Perfil, salida y bandeja vacía/cierre.
7. En390x844 se comprobaron menú cerrado y abierto, Más, cierre desde zona gris e Inicio inferior. No se probó en teléfono físico.
8. Fecha, tarjetas inferiores y rol se capturaron mediante desplazamiento real de la página.

El encabezado usa un fixture de bandeja vacía. No se ejercitaron reglas ni avisos de negocio; su manual será la guía26. El control de ancho y la salida por el menú ya se comprobaron en guía00 y aquí se referencian.

## Revisión del documento

La entrega contiene un PDF independiente de nueve páginas, once ubicaciones de captura, nueve marcadores de sección y ocho enlaces en el índice. Se renderizaron y revisaron visualmente las nueve páginas; se corrigieron los saltos de página y se amplió el detalle del título del módulo de ejemplo. El inventario registra 52 elementos, separando información, botones, enlaces, desplazamiento y controles heredados de guía00. Los códigos Cnn identifican archivos de captura; la numeración impresa sigue el orden dentro del PDF.

La verificación con pypdf y pdfplumber confirmó orden y títulos, texto dentro del área segura y ausencia de enlaces documentales rotos. El resultado está en outputs/manuales-usuario/01-inicio/_trabajo/validacion.json. Se validó la sintaxis PHP del helper y el formato de la documentación. El servidor temporal se detuvo al finalizar; no se publicó la demostración.

## Pendientes de publicación

Revisión del responsable operativo y prueba de comprensión con un usuario nuevo. Comparación con permisos y versión desplegada. No se ejecutó la suite PHP/MySQL porque no hay cambios de aplicación; se validará el helper, los enlaces y el PDF generado.
