# Evidencia y límites de verificación de la guía 00

Fecha: 26 de octubre de 2026. Base Git: a266b41, con cambios locales preexistentes, incluido header.blade.php. Estado editorial: EN REVISIÓN OPERATIVA.

## Entorno y datos

Se usó http://127.0.0.1:8182, una instancia local dedicada con SQLite en outputs/manuales-usuario/00-primeros-pasos/_trabajo/guia00.sqlite, sesiones, caché, vistas y log propios. Configuración de conexiones reemplazada por SQLite antes de arrancar proveedores. No se conectó esta demostración a MySQL ni se ejecutaron migraciones o cambios sobre información real.

Las pantallas provienen de las vistas originales, con sus assets compilados existentes, y se capturaron con CUA en el navegador. Usuario y avisos son ficticios. No son maquetas ni imágenes generadas con IA.

## Qué se comprobó

- Login y logout originales: campos obligatorios, ojo password/text, credenciales incorrectas, ingreso correcto, salida desde el desplegable y desde el menú, solicitud de sesión al abrir una ruta protegida después de salir.
- Navegación: Inicio, Perfil, tarjeta de usuario, menú visible/oculto, flecha, ancho por arrastre de 280 a 325 px, desplazamiento y pie del menú.
- Cabecera original: desplegable y Escape, campana, cierre de bandeja y apertura de una pantalla relacionada.
- Avisos: Blade y JavaScript originales con datos ficticios. Los endpoints de actualización y poll se sustituyeron únicamente en la instancia de demostración por fixtures de sesión; no constituyen una validación de las reglas reales de notificaciones. Se comprobaron cambios tras recarga. El backend de negocio queda para la guía26.
- Celular: viewport390x844, Más, menú superpuesto, cierre tocando zona gris, accesos inferiores y enlace Inicio. No se verificó en un teléfono físico.
- Los destinos de los otros módulos se inspeccionaron como enlaces. No se ingresó a esos procesos ni se probó su negocio en esta guía.

## Fuentes

- routes/web.php
- app/Modules/Auth/Controllers/LoginPageController.php
- app/Http/Middleware/WebAuthenticate.php
- app/Http/Middleware/EnsureWebPermission.php
- resources/views/auth/login.blade.php
- resources/views/partials/sidebar.blade.php
- resources/views/partials/header.blade.php
- resources/views/layouts/app.blade.php
- resources/views/partials/vite-assets.blade.php
- resources/views/personal/home.blade.php
- resources/js/app.js
- app/Modules/Perfil/Controllers/PerfilPageController.php
- app/Modules/Notificaciones/Controllers/NotificacionPageController.php

## Validación pendiente

Revisión del responsable operativo y prueba de comprensión con un usuario nuevo. Comparación con la versión y los permisos elegidos para capacitación. Los mensajes usuario inactivo, demasiados intentos y acceso denegado se verificaron en código, no mediante generación de bloqueos reales. No se ejecutó la suite PHP/MySQL porque esta tarea crea documentación y no modifica código de aplicación.

## Revisión del PDF

PDF final de esta entrega: outputs/manuales-usuario/00-primeros-pasos/Guia_00_Primeros_pasos_y_acceso_Proserge.pdf. Tiene 14 páginas, 16 ubicaciones de captura, 14 marcadores de sección y 13 enlaces en el índice. Se renderizaron y revisaron visualmente todas las páginas; se corrigieron recortes y una transición de menú móvil antes de generar la versión entregada.

La validación con pypdf y pdfplumber confirmó títulos y orden de páginas, texto dentro del área segura y ausencia de enlaces documentales rotos. Resultado detallado en _trabajo/validacion.json. php -l del router aislado y git diff --check focalizado terminaron sin errores. El inventario contiene 45 controles y accesos, diferenciando recorrido, fixture, inspección de enlace y condición no concedida.

## Reproducibilidad

Router aislado: outputs/manuales-usuario/00-primeros-pasos/_trabajo/router.php. Fuente de contenido y constructor PDF en esa misma carpeta. El servidor se limita a loopback y se detiene al terminar la captura. No publicar esta demostración ni su base/archivos de sesión.
