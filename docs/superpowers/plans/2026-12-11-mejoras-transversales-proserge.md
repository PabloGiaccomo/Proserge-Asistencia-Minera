# Plan de mejoras transversales de Proserge

Fecha de la línea base: 11 de diciembre de 2026.

**Objetivo:** mejorar la operación móvil, las búsquedas y las descargas de todos los módulos, y reforzar su autorización antes de incorporar configuración corporativa, SMTP y gestión de roles con Spatie.

**Arquitectura:** reutilizar las consultas y políticas de cada módulo. Las rutas web conservan `web.auth` y la API conserva `auth.token`. Adoptar componentes Blade y JavaScript compartidos de forma incremental, con un piloto verificable antes de desplegarlos al resto de las pantallas.

**Entorno:** Laravel 12, PHP 8.2+, MySQL/MariaDB, Blade, Vite, PhpSpreadsheet, PHPUnit y Playwright. Usar `proserge_app_test` y datos sintéticos. Para verificar una fase, revisar el diff y ejecutar pruebas focalizadas antes de la suite correspondiente. Si toca Blade, compilar vistas y recorrer el flujo en navegador. Si toca JavaScript o CSS compilables, ejecutar el build y verificar escritorio y móvil.

## 1. Línea base y seguridad de endpoints

- [x] Inventariar las rutas cargadas por Laravel sin consultar registros de negocio. `php artisan route:list --json -vv` registró 523 rutas, 420 web/framework y 103 API. De las web, 399 usan `web.auth`. Las escrituras de la API usan `auth.token`, con la excepción prevista de `POST /api/v1/auth/login`.
- [x] Verificar una muestra HTTP en el entorno de pruebas. Los Excel de Personal y Kardex EPP redirigieron al login sin sesión. Las escrituras de Man Power y Faltas devolvieron `401` sin token. La lectura y escritura de almacenamiento privado sin firma devolvieron `403`. Seis de seis comprobaciones aprobadas.
- [x] Incorporar `tests/Feature/EndpointAuthenticationTest.php`. Verifica el requisito de token en las rutas de escritura registradas, los rechazos HTTP en la muestra anterior y que el intento de escritura sin firma no crea un archivo en el disco de pruebas.
- [ ] Completar la matriz de rutas en `docs/security/authorization-audit.md`. Registrar método, ruta, permiso, recurso, alcance, política y prueba. Empezar por las rutas públicas y por los hallazgos abiertos del informe de noviembre. Revalidar cada hallazgo sobre el código actual antes de aplicar correcciones.
- [x] Requerir token en `GET /api/v1/catalogos/minas`, `/minas/{id}`, `/oficinas`, `/paraderos` y `/talleres`. El usuario confirmó que las cinco lecturas son de uso autenticado. Las lecturas mantienen sus filtros y contratos de catálogo; los permisos operativos se aplican en las rutas que consumen estos datos. Solo login y salud quedan sin token en la API.
- [x] Verificar el cambio de catálogo y su interacción con los permisos existentes. Las cinco rutas responden `401` sin token y mantienen sus respuestas y filtros con token válido. Se verificó un token revocado y el `404` del detalle de mina inexistente. El bloque de catálogos, autenticación y RBAC aprobó 110 pruebas y 3251 aserciones en una base sintética.
- [ ] Ampliar la revisión de autorización delegada en la política o servicio dueño de cada consulta. Probar actor autenticado sin permiso y actor con permiso dentro y fuera de su alcance. Para links de ficha, incluir expiración, canje y reintento. Para archivos, incluir propietario, firma y expiración.

Referencias: [auditoría de autorización](../../security/authorization-audit.md), [auditoría transversal de noviembre](../reports/2026-11-04-auditoria-modulos-transversal.md) y [correcciones ya implementadas](../reports/2026-11-04-correcciones-modulos-implementadas.md).

## 2. Roles Spatie y asignación masiva

- [x] Trazar las lecturas en `PermissionMatrix`, `WebAuthenticate` y `AuthenticateToken`, y las escrituras en `RoleManagementService`, `UsuarioPageController`, `UsuarioAltaLoteService` y `UsuarioController`. Conservar el rol principal como dato operativo y la procedencia por área/cargo en las relaciones históricas.
- [x] Instalar Spatie 6.25.0 con PHP 8.2 y Laravel 12. El lock agregó una dependencia y conservó las versiones existentes. La migración aditiva crea las tablas `spatie_*`. `roles:spatie-sync` compara en lectura y `--apply` importa la copia conservando UUID y permisos normalizados. Validado en QA con roles activos, inactivos, repetición y revocación. También se documentó la instalación para cPanel.
- [x] Incorporar la actualización de Spatie a las escrituras de roles y usuarios. Una transacción conserva la coherencia y el bloqueo se comparte con la importación CLI. La reversión del origen de permisos se hace desde `PROSERGE_SPATIE_AUTHORIZATION`.
- [x] Activar la lectura de Spatie en QA después de confirmar paridad. Se verificó la revocación en la siguiente solicitud con una sesión y un token ya emitidos. La configuración distribuida a otros ambientes conserva el indicador desactivado hasta validar la copia de cada uno.
- [x] Extender Usuarios con «Asignar roles en lote», vista previa, motivo e historial. El lote agrega roles activos, conserva asignaciones y roles principales existentes, bloquea roles administrativos y devuelve el mismo resultado ante reintentos.
- [x] Verificar permisos, sincronización e idempotencia con PHPUnit y recorrer la selección, revisión y confirmación de dos usuarios y dos roles con Playwright en móvil y escritorio.
- [ ] Comparar la copia con el esquema y la matriz de acceso del ambiente de validación del despliegue antes de activar su indicador.

[Compatibilidad de Spatie](https://spatie.be/docs/laravel-permission/v8/prerequisites) · [UUID](https://spatie.be/docs/laravel-permission/v6/advanced-usage/uuid)

Verificación conjunta de catálogos y preparación de roles: 194 casos PHPUnit y 3566 aserciones aprobadas en la copia sintética, incluida la exclusión de dos importaciones simultáneas. El recorrido `role-permissions.cjs` pasó en Chrome a 390 y 1440 px. Composer siguió reportando los mismos 112 avisos en 16 paquetes que ya estaban en el lock.

Verificación de las fases 2 a 5: 169 pruebas y 3628 aserciones en la suite de permisos, catálogos, lotes, notificaciones y configuración. La última tanda focalizada aprobó 24 pruebas y 211 aserciones. Playwright verificó en Chrome a 390 y 1440 px la selección y confirmación del lote, el cambio de tema y la ocultación de la contraseña SMTP. Los envíos SMTP de prueba se simularon.

## 3. Configuración de empresa, colores y tema

- [x] Agregar Empresa y apariencia con permisos propios, auditoría y configuración global de nombre, subtítulo, logotipo y colores. Usar la configuración en el layout autenticado, el login y los layouts públicos y móviles.
- [x] Incorporar modo claro y oscuro, preferencia del sistema y elección persistente por navegador. Verificar el recorrido representativo a 390 y 1440 px.
- [ ] Completar las comprobaciones visuales de los componentes con estilos propios de cada módulo en ambos temas.

## 4. Configuración SMTP obligatoria en el sistema

- [x] Agregar Correo SMTP con permisos independientes, credenciales cifradas y borrador separado de la configuración activa. Guardar con contraseña vacía conserva la anterior.
- [x] Integrar el SMTP activo en Personal y Herramientas, con respaldo del mailer del ambiente. Restringir el servidor al ambiente, exigir TLS y probar con un destinatario preconfigurado antes de activar el borrador.
- [ ] Completar la prueba de entrega real contra el proveedor y destinatario designados en el ambiente autorizado.

## 5. Búsquedas de texto y selectores buscables

- [ ] Crear un inventario de filtros, selects simples, multiselecciones, selectores dependientes y autocompletados ya implementados. El conteo inicial encontró 70 archivos Blade con `<select>`, incluidos parciales. Medir primero en Personal, habilitación, EPP, Logística, Usuarios y listados operativos. Registrar volumen, consultas y latencia antes y después.
  El recuento actual mantiene 70 vistas. Personal tiene 16, EPP 8, Evaluaciones 7, Man Power y RQ Mina 6 cada uno, Seguridad 5. Las búsquedas de trabajadores de Seguridad y Personal ya tienen servicios reutilizables para el piloto.
- [x] Aplicar la búsqueda por términos al listado de Usuarios. Cada término puede coincidir con un campo o relación diferente. `%` y `_` se buscan como texto y la paginación conserva los filtros existentes.
- [ ] En `app/Shared/Support/SearchTerms.php` y los servicios de cada módulo, definir el comportamiento por campo. DNI, documento y códigos conservan búsquedas exactas o por prefijo donde corresponda. Nombres y descripciones admiten términos parciales, acentos y coincidencias en el orden esperado del flujo. Probar `%`, `_`, espacios y ceros iniciales. Revisar `EXPLAIN`, colaciones e índices antes de decidir migraciones. Todo término se evalúa dentro de la consulta autorizada.
- [ ] Implementar un control compartido Blade/JS con resultados buscables para cada selector web. Filtrar en el navegador las listas pequeñas y usar endpoints paginados para catálogos grandes. Aprovechar autocompletados existentes en Personal, Evaluaciones y Seguridad. Mantener valores de formulario, `name`, `required`, estado deshabilitado, selección múltiple, actualización de dependencias y restauración tras error. Para consultas remotas, probar cancelación o descarte de resultados fuera de orden y manejo de sesión vencida.
- [ ] Hacer el piloto en Usuarios y un formulario operativo de RQ Mina o EPP. Recorrer teclado y móvil, elegir por texto, limpiar, guardar y verificar el valor persistido. Convertir por módulo los restantes con la misma cobertura, incluyendo formularios que se crean dinámicamente y vistas públicas que usan catálogos.

## 6. Tablas de escritorio y tarjetas móviles

- [ ] Inventariar las tablas operativas. El conteo inicial encontró 69 archivos Blade con `<table>`, incluidos parciales y plantillas de correo. Revisar `resources/views/components/ui/data-table.blade.php`, `resources/css/app.css` y los estilos por módulo para reutilizar el patrón móvil existente.
- [ ] Adoptar un patrón común con una tarjeta por registro en móvil y tabla en escritorio. Los encabezados se convierten en etiquetas legibles. Mantener filtros, selección, paginación, totales, orden y acciones disponibles según permiso. Para matrices como Kardex y horarios, diseñar una tarjeta por entidad con grupos o detalle expandible para conservar la lectura de periodos y estados.
- [ ] Validar el piloto con un listado simple y una matriz compleja. Completar la adopción por módulos con Playwright a 320, 390 y 1440 px. Verificar ausencia de desplazamiento horizontal de página, encabezados, estado vacío, texto largo, acciones, foco y contraste en claro y oscuro. En el inventario, identificar plantillas de correo y PDF que se renderizan fuera del navegador web.

## 7. Excel por módulo con tablas operativas

- [ ] Inventariar las descargas y cotejarlas con cada tabla. Reutilizar exportaciones existentes de Personal, fichas, vencimientos, control de habilitación, RQ Mina, Kardex EPP y altas en lote. Asegurar un acceso visible con el texto «Exportar a Excel» en las tablas operativas autorizadas y ubicar el botón junto a filtros o acciones.
- [ ] Implementar por módulo las salidas faltantes con PhpSpreadsheet. El XLSX reutiliza la misma consulta autorizada y respeta los filtros activos, la selección explícita cuando exista, el alcance y las columnas que el actor puede consultar. Exportar el conjunto filtrado con encabezados claros, fechas y números tipados, DNI/códigos como texto y valores de usuario como texto literal. Aplicar escritura por lotes o una estrategia de descarga acotada según el volumen medido.
- [ ] Probar autorización, filtros, exportación con varias páginas, hoja vacía, caracteres especiales, texto con apariencia de fórmula, ceros iniciales y apertura del XLSX. Verificar que el botón refleje el mismo permiso que el endpoint y que el archivo se pueda editar en Excel.

## 8. QA y cierre por módulo

La verificación empieza en la fase 1 y acompaña cada entrega. La fase 8 comprueba la integración completa.

| Grupo | Recorrido mínimo de uso |
| --- | --- |
| Auth, Seguridad, System y Catálogos | Login, revocación, permisos, roles masivos, configuración y consulta/escritura de catálogos según permiso. |
| Dashboard, Perfil, Notificaciones y Bienestar | Abrir tarjetas, verificar datos propios, operar avisos según permiso y consultar o registrar bloqueos con auditoría. |
| Personal, Contratos y Habilitación | Buscar, revisar ficha, conservar historial al operar contratos, validar requisitos mineros y exportar según permiso. |
| RQ Mina, RQ Proserge y Man Power | Abrir parada, editar plan, cubrir requerimiento, asignar grupo y comprobar alcance por mina. |
| Asistencia, Mi Asistencia, Faltas y Evaluaciones | Marcar, cerrar, reabrir o corregir según rol, consultar desde móvil y evaluar respetando los permisos del flujo. |
| EPP, Logística, Transporte y Herramientas | Consultar y descargar Kardex, recorrer entrega/devolución, buscar, planificar pasajeros y registrar movimientos autorizados. |

- [ ] Comparar con la línea base. Para cada flujo registrar comandos, fixtures sintéticas, casos aprobados, fallos y motivos de omisión. Usar PHPUnit para reglas y respuestas HTTP, Playwright para navegación por pantallas y pruebas E2E contra Laravel/MySQL aislados para autenticar, operar y verificar persistencia.
- [ ] Preparar despliegue en cPanel con migraciones revisadas sobre una copia de QA, respaldo y reversión del cambio de autorización, `composer.lock` verificado y salida Vite de un build controlado. Registrar dependencias y configuración por ambiente, incluido SMTP, y actualizar los mapas canónicos.

## Evidencia de la línea base

| Comprobación | Resultado inicial |
| --- | --- |
| Inventario de rutas | 523 registradas. La cobertura HTTP se limita a los seis casos descritos en la fase 1. |
| PHPUnit Unit | 82 pruebas y 281 aserciones aprobadas en una copia temporal de `proserge_app_test`. |
| PHPUnit Feature de permisos con MySQL | 93 pruebas y 3092 aserciones aprobadas. La copia sintética de octubre requería la migración existente de `personal_bloqueo_eventos`. Se aplicó exclusivamente a la copia temporal. |
| PHPUnit Feature de autenticación de endpoints | 3 pruebas y 65 aserciones aprobadas. El archivo también pasó `php -l` y Pint. |
| JavaScript | 35 pruebas aprobadas y un archivo fallido. `epp-mini-kardex.test.mjs` extrae un fragmento antiguo de `workspace.blade.php` que la versión vigente del historial ya sustituyó. Se requiere volver a verificar sus escenarios sobre el flujo actual. |
| Playwright | Cinco recorridos aprobados con render sintético. Roles, permisos y cambios simultáneos de la bandeja de notificaciones, búsqueda de Personal y selección de trabajadores para el Excel. Estos últimos se repitieron a 390 y 1440 px usando una copia sintética de MySQL para renderizar la fixture. Queda pendiente la cobertura integral E2E y Playwright por módulo. |

### Supuestos de alcance y estado

La marca es global para la instalación. El tema elegido se guarda en el navegador. La operación masiva inicial agrega roles activos, con vista previa y trazabilidad. El Excel usa el conjunto filtrado por defecto. El requisito de token para catálogos está implementado y la copia de Spatie está disponible para comparar. El resto del avance se registra en las fases correspondientes. La rama ya contenía cambios locales en código, documentación y assets que se conservaron durante la línea base.
