# Plan de revision de rendimiento por modulos

Fecha: 2026-11-23. Estado: plan de revision; optimizaciones pendientes de medicion.

**Objetivo:** identificar por que demoran las acciones y preparar cambios que mantengan tiempos de respuesta y consumo de memoria controlados al crecer los datos, con uso operativo desde moviles.

**Alcance solicitado:** primero dividir todos los modulos y planificar la revision. Este documento no autoriza ni describe una reescritura completa. No se modifico codigo funcional, configuracion, dependencias ni datos para elaborarlo.

**Arquitectura:** conservar Laravel, Blade, JavaScript nativo, MySQL, sesion propia y controles de dominio. Medir cada recorrido boton -> peticion -> permisos -> consulta/servicio -> HTML/JSON -> renderizado. Elegir la optimizacion segun el componente que explique la demora.

**Fuentes:** `AGENTS.md`, `docs/CODEX_CONTEXT.md`, `docs/ARCHITECTURE_MAP.md`, `docs/MAPA_ARCHIVOS.md`, `docs/INICIO_DASHBOARDS.md`, `docs/OPERACION_DESPLIEGUE.md` y codigo actual del checkout.

## 1. Limites y nivel de evidencia

- Hay numerosos cambios locales previos en EPP, RQ Mina, Personal, Man Power, Transporte y assets. Se preservan; cada implementacion debe revisar nuevamente su diff antes de empezar.
- El informe Graphify disponible es del 2026-09-25 y sirve de orientacion. La consulta CLI fallo con `uv trampoline failed to canonicalize script path`; se continuo con mapas y lectura del codigo, sin regenerar el grafo.
- Los hallazgos siguientes son patrones comprobados en codigo. Aun no se midieron tiempos reales, planes SQL, volumen de produccion, concurrencia ni dispositivos fisicos. No son una atribucion definitiva de la lentitud reportada.
- No se consultaron datos privados ni se ejecutaron pruebas sobre una base de negocio.
- No se puede garantizar el mismo rendimiento en cualquier movil. Se definira y verificara una matriz de navegadores, anchos, CPU y redes; las funciones principales deben mantenerse utilizables en ella.

## 2. Reparto completo: 20 modulos en cuatro frentes

La separacion es para revisar y entregar cambios pequenos; no implica dividir el monolito en servicios nuevos. Cada fila incluye web y API cuando existan, sus descargas y sus acciones de escritura.

| Frente | Modulo | Partes que se revisaran | Acciones representativas |
|---|---|---|---|
| A: RR. HH. | Personal | A1 listado/busqueda; A2 fichas e Ingresos; A3 documentos; A4 contratos; A5 habilitacion/EMO; A6 importaciones/exportaciones | Entrar, filtrar, cambiar pagina, abrir trabajador, revisar ficha, ver contrato, programar examen, generar archivo |
| A | Bienestar | Bloqueos, periodos, historial, selector de trabajador | Entrar, buscar, registrar bloqueo, abrir historial |
| B: operacion | RQMina | Listado de paradas, detalle, planes/calendario, actividades, transporte, KPI | Abrir parada, cambiar plan/fecha/pestana, guardar, enviar |
| B | RQProserge | Requerimientos, cobertura, candidatos, disponibilidad, asignaciones | Abrir requerimiento, buscar candidato, asignar, actualizar cobertura |
| B | ManPower | Paradas, seleccion, grupos, turnos, cargos, cobertura | Elegir parada/plan/actividad, buscar trabajador, abrir grupo, guardar |
| B | Asistencia | Listado/dashboard, grupos, marcacion, cierre/reapertura, resumen | Filtrar fecha/mina, abrir grupo, marcar, cerrar, reabrir |
| B | Faltas | Listado/dashboard, filtros, correccion y anulacion | Cambiar periodo/estado, paginar, corregir asistencia |
| B | Evaluaciones | Diarias, supervisores, residentes, revisiones, promedios/dashboard | Cambiar filtros/tipo, abrir evaluacion, guardar, revisar correccion |
| B | MiAsistencia | Mis grupos, detalle, actualizacion periodica, marcacion permitida | Abrir grupo desde movil, refrescar estado, marcar |
| C: recursos | Logistica | Dashboard, identificacion de items, herramientas, consumibles, pestanas | Entrar, cambiar pestana, buscar item, abrir detalle |
| C | Epps | Entregas/cambios, inventario, devoluciones, firma, kardex, evidencia | Buscar trabajador, abrir entrega, firmar, devolver, paginar kardex, exportar |
| C | Transporte | Planificacion, pasajeros, vehiculos, conductores, rutas | Cambiar fecha/plan, abrir ruta, asignar, guardar |
| C | ParadaHerramientas | Listas por parada, grupos, items, envio, recordatorios | Abrir lista, agregar item, guardar, enviar |
| C | Catalogos | Minas, talleres, oficinas, paraderos y otros catalogos existentes | Listar, buscar, abrir/guardar, alimentar selectores |
| D: transversal | Dashboard | Inicio, resumenes de modulo, dashboards existentes y KPI | Entrar a Inicio, abrir tarjeta, cambiar periodo/mina |
| D | Seguridad | Usuarios, roles, matriz, alcance por mina, altas por lote | Buscar usuario, paginar, editar rol/scope, buscar trabajador |
| D | Notificaciones | Cabecera, bandeja, contador, polling, preferencias y emision | Abrir campana, refrescar, marcar leido, cambiar preferencia |
| D | Perfil | Datos propios, habilitaciones y resumen de evaluaciones | Abrir perfil y resumen |
| D | Auth | Login/logout, sesion, roles activos, limitacion de intentos | Iniciar sesion, navegar con sesion, caducidad |
| D | System | Salud, diagnostico de alcance y soporte | Consultar salud y verificar alcance autorizado |

Responsabilidad comun del frente D: layout, menu, cabecera, CSS/JS/Vite, fuentes, cache HTTP, sesion, permisos, consultas compartidas y condiciones del hosting cPanel. Un cambio transversal debe verificarse con los otros tres frentes.

## 3. Primeros hallazgos verificados

Las referencias corresponden al checkout revisado y pueden moverse con los cambios locales.

| Evidencia | Riesgo al crecer | Comprobacion necesaria |
|---|---|---|
| `app/Modules/Personal/Controllers/PersonalPageController.php:120`: existe una rama que resuelve la coleccion completa y luego filtra/pagina; tambien existe una rama con paginacion SQL | Algunos filtros pueden disparar una ruta mucho mas costosa que otros | Comparar cada filtro y combinacion contra la rama paginada; medir filas hidratadas y memoria |
| `app/Modules/ManPower/Services/ManPowerParadasService.php:104`: `get()->map()` ejecuta cinco agregaciones por parada | Consultas adicionales proporcionales al numero de paradas | Registrar cantidad SQL con 10/100/1000 paradas y comprobar equivalencia de contadores |
| `app/Modules/Asistencia/Services/AsistenciaDashboardService.php:40` y `:78`: prepara grupos y detalles antes de `slice()` | La pagina visible no limita el trabajo del servidor | Separar medicion de indicadores globales y filas operativas |
| `app/Modules/Faltas/Controllers/FaltasPageController.php:40`: calcula dashboard y pagina una coleccion en memoria | Aumentan memoria y latencia con el periodo y el historial | Medir mes/ano, filtros y paginas profundas sin cambiar los totales |
| `app/Modules/Seguridad/Controllers/UsuarioPageController.php:76`: listado termina en `get()` | Se envian todos los usuarios coincidentes | Contar filas HTML, bytes y consultas; verificar filtros y roles adicionales |
| `app/Providers/AppServiceProvider.php:46-63` y `app/Modules/Notificaciones/Services/NotificationInboxService.php:103-117`: cabecera pide contador/lista y cada consulta base vuelve a resolver usuario/roles/tipos | Trabajo repetido en la navegacion de muchos modulos | Medir cabecera aislada; reutilizar contexto solo dentro de la peticion si se confirma beneficio |
| `resources/views/partials/header.blade.php:447`: polling cada 5000 ms y una consulta inmediata | Carga continua por pestaña y usuario concurrente | Medir peticiones/minuto, pestañas ocultas, red intermitente y revocacion de permisos |
| `resources/js/app.js:1-31`, `resources/css/app.css:1-23`, `vite.config.js`: entrada comun importa recursos de numerosos dominios | Descarga/procesamiento comun aunque se visite una pantalla simple | Medir cobertura y parseo. Assets actuales sin comprimir: CSS 499021 bytes y JS principal 103180 bytes; no equivalen a bytes transferidos |
| `app/Modules/Dashboard/Services/HomeSummaryDashboardService.php:100-106`: carga requerimientos y relaciones antes de mostrar 20 filas | Limitar el detalle mostrado no limita el calculo completo | Separar agregados globales del detalle acotado manteniendo reglas de cobertura |
| `app/Modules/Perfil/Controllers/PerfilPageController.php:53`: usa listado de evaluaciones para construir un resumen | Historial completo para calcular total/promedio/ultima fecha | Medir y comparar con agregacion que preserve visibilidad y revision valida |

Otros focos encontrados por los frentes se incorporan en la seccion 8. Ningun `get()` constituye por si solo un defecto: se verifica si el conjunto esta acotado y si se necesita completo.

## 4. Etapas y orden de revision

### Etapa 0: inventario y linea base reproducible

- [ ] Enumerar rutas y acciones de las partes anteriores; registrar metodo HTTP, permiso, alcance, controlador, servicio, vista/JS y prueba existente. Distinguir navegacion, modal local, lectura parcial, escritura y archivo.
- [ ] Tomar una accion representativa por parte y ampliar cuando existan rutas alternativas. Registrar primera visita, visitas repetidas, filtros vacios, sin resultados, pagina profunda e historial amplio.
- [ ] Preparar fixtures sinteticos en MySQL aislado: perfil actual de referencia, crecimiento x10 y x100, con distribucion desigual por mina, relaciones, historicos y documentos simulados. Fijar cantidades exactas antes de ejecutar; no multiplicar datos reales ni probar carga contra produccion.
- [ ] Verificar base efectiva de pruebas `proserge_app_test` antes de PHPUnit. Para carga concurrente usar entorno desechable separado y pruebas de escritura con fixtures propios.
- [ ] Registrar versiones, hardware, compresion, build, OPcache, caches y configuracion efectiva de sesion/colas sin volcar secretos. No asumir que los defaults de `config/` describen produccion.

Entregable: matriz de acciones y reporte de referencia con condiciones reproducibles. No cambiar algoritmos hasta disponer de esa referencia en el flujo elegido.

### Etapa 1: localizar el tiempo de cada accion

- [ ] Navegador: click -> feedback, peticion, TTFB, descarga, HTML util, renderizado y final de actualizacion. Capturar waterfall, bytes transferidos, nodos DOM, tareas largas, LCP/INP/CLS cuando apliquen, errores y solicitudes duplicadas.
- [ ] Servidor: duracion total, autenticacion/permisos, servicio, consultas, serializacion/Blade y memoria maxima. Usar identificador de peticion y agregados; no registrar SQL con datos personales ni payloads sensibles.
- [ ] MySQL: numero/tiempo acumulado de consultas, repetidas por fila, filas examinadas/devueltas, indices actuales y `EXPLAIN`. Ejecutar analisis que realmente corra consultas solo en copia aislada y tras revisar su costo.
- [ ] Concurrencia: sesiones/usuarios independientes y varias pestañas; medir esperas, locks, polling y servicios compartidos con escenarios de 1/10/30 usuarios sinteticos y ampliar segun capacidad real.
- [ ] Repetir al menos 30 veces las acciones de lectura bajo condiciones fijas; informar mediana, p95 y variabilidad, separando cache fria/caliente. Para escrituras restablecer fixtures y evitar confundir duplicados con mediciones.

Entregable por cuello de botella: reproduccion, traza, causa sustentada, magnitud, propuesta y prueba de equivalencia funcional.

### Etapa 2: mejoras transversales y piloto

Prioridad inicial de investigacion: cabecera/polling y assets; Man Power por consultas por parada; Personal por filtros alternativos. El orden definitivo de implementacion se ajusta a la medicion, frecuencia de uso y riesgo.

- [ ] Frente D mide y prepara un cambio compartido pequeno. Conservar refresco efectivo de permisos en cada peticion y respuestas 401/403; evitar cache global de autorizacion.
- [ ] Frente B prepara piloto de Man Power: comparar contadores actuales con agregaciones por conjunto de IDs, antes de decidir joins/subconsultas. Evitar multiplicar conteos por relaciones uno-a-muchos.
- [ ] Frente A prepara piloto de Personal: asegurar filtros y orden estables antes de limitar filas; probar coincidencias situadas fuera de la primera pagina y todas las combinaciones que usan la rama completa.
- [ ] Revisar cada piloto con sus tests y mediciones antes/despues. Convertir el patron probado en referencia para los siguientes cambios, sin imponer el mismo algoritmo a todos los modulos.

### Etapa 3: extender por lotes funcionales

- [ ] Lote A: Ingresos/fichas, contratos, habilitacion/EMO, documentos, masivos y Bienestar; entregar cada parte con su propia regresion.
- [ ] Lote B: Asistencia/Mi Asistencia, Faltas, RQ Mina/RQ Proserge y Evaluaciones; preservar cierres, correcciones, cobertura y disponibilidad.
- [ ] Lote C: Logistica/EPP, Transporte, Herramientas y Catalogos; preservar firma, inventario, saldos y destino historico.
- [ ] Lote D: dashboards, usuarios/roles, perfil y comprobaciones Auth/System restantes.

Los frentes pueden investigar en paralelo. Las implementaciones que comparten servicios, layout, permisos o assets se coordinan y verifican secuencialmente para no pisar cambios. Antes de cada lote, concretar archivos/metodos, regresiones y comando de medicion en un plan pequeno basado en la evidencia.

### Etapa 4: validacion movil, volumen y despliegue

- [ ] Probar 320, 360, 390, 768 y 1440 px; orientacion horizontal; teclado abierto; Android Chrome y Safari iOS dentro de una matriz de versiones documentada. Combinar emulacion con al menos un movil real de recursos limitados.
- [ ] Probar CPU limitada y red movil lenta con latencia, perdida de conexion, reintento, doble toque y cambios rapidos de filtro. Registrar el perfil exacto del emulador.
- [ ] Comprobar botones accesibles, foco/teclado, ausencia de solapamientos, tablas largas, firma, carga de archivos y paginacion. El progreso no debe ocultar un error ni anunciar guardado antes de confirmarlo.
- [ ] Repetir volumen y concurrencia con los mismos fixtures de referencia. Verificar integridad y auditoria tras escrituras simultaneas.
- [ ] Preparar despliegue por lote y rollback de codigo/assets. Si hay indice o migracion, revisar esquema historico, SQL y backup; ensayar en copia antes de produccion. Compilar assets fuera de cPanel.

## 5. Algoritmos a evaluar segun la causa medida

| Causa demostrada | Cambio candidato | Condicion de correccion |
|---|---|---|
| Se carga el universo para mostrar pocas filas | Filtrar/ordenar/paginar en SQL; columnas y relaciones necesarias para la pagina | Mismos resultados, total, orden estable con ID de desempate y permisos antes de paginar |
| Consultas por cada fila | Agregaciones por conjunto, `withCount`/subconsultas o precarga acotada | Numero de consultas no crece por fila; mismos conteos y fechas |
| Busqueda repetida dentro de bucles | Indexar en memoria por ID y recorrer una vez; reducir O(n*m) hacia O(n+m) cuando corresponda | Identidad, duplicados y desempates conservados; memoria tambien medida |
| Indicadores calculados con todos los modelos hidratados | Agregados SQL separados del detalle | Indicadores consideran todo el filtro, no solo la pagina visible |
| Orden/busqueda SQL costosos | Indices compuestos segun `EXPLAIN`, selectividad y filtros reales | Revisar setup+migrations, costo de escritura y variantes historicas; no agregar indices a ciegas |
| Busqueda interactiva dispara exceso de trabajo | Debounce, cancelacion de lecturas y rechazo de respuestas antiguas; busqueda remota acotada | Conserva texto, seleccion y resultados; cancelar una respuesta no significa revertir una escritura |
| DOM o carga inicial excesiva | Cargar detalle/modal/pestana al solicitarlo; assets por pantalla si la medicion lo justifica | URL/volver, permisos, estados de error y accesibilidad conservados |
| Polling domina trafico | Evitar solapamiento, adaptar al estado visible/conexion y aplicar backoff | Definir frescura necesaria y no prolongar acceso revocado |
| Excel/PDF/ZIP excede recursos | Iteracion por bloques/streaming donde la libreria lo permita; trabajo diferido si hace falta | Exporta todo el filtro, mantiene estructura privada, auditoria y resultados por lote |
| Recalculos repetidos y cacheables | Cache de datos con clave por filtros/alcance y invalidacion explicita | No compartir datos entre usuarios/minas ni congelar permisos/estados criticos |

Colas o cache nuevos requieren primero comprobar workers, cron, almacenamiento y recuperacion en cPanel. Virtualizacion de tablas y cambios de paginacion a cursor se evaluan solo si resuelven un cuello medido y conservan la navegacion necesaria.

## 6. Criterios de aceptacion y controles

Objetivos iniciales propuestos para contrastar con la linea base, no resultados alcanzados: feedback visible del toque <=100 ms; p95 de lecturas habituales <=1 s de servidor en entorno de referencia; pantalla operativa util <=3 s en el perfil movil acordado. Generacion de archivos grandes tiene presupuesto independiente y progreso recuperable. Si un objetivo no es viable, registrar la causa y ajustar alcance/presupuesto de forma explicita.

- La carga de una pagina no hidrata todo el universo salvo una necesidad global demostrada. Las consultas por fila no crecen linealmente cuando se pueden agrupar. Los agregados globales pueden seguir dependiendo del volumen; medir su plan y costo.
- Mismos resultados antes/despues con fixtures equivalentes: conteos, filtros combinados, ultima pagina, sin resultados, orden, historicos y exportacion completa.
- Mismos permisos y alcance por mina, incluida revocacion entre peticiones, roles adicionales/inactivos y acceso directo al endpoint.
- Invariantes: contrato firmado para activar; historicos inamovibles; habilitacion independiente del estado laboral; firmas e inventario trazables; asistencia/cierres y evaluaciones coherentes.
- Memoria, bytes y p95 se reportan antes/despues en actual/x10/x100; una mejora local no se acepta si desplaza la demora a otra peticion o rompe operacion.
- Ejecutar tests focalizados primero; suite relevante despues. `php -l` en PHP tocado, Pint proporcional y `git diff --check`; `php artisan view:cache` para Blade; `npm run build` para CSS/JS y revision desktop/mobile. Browser tests requieren verificar Playwright/Chrome disponibles.
- Documentar por lote archivos cambiados, cifras, pruebas, pendientes, riesgos y despliegue. No declarar mejoras de produccion basandose solo en pruebas locales.

## 7. Pruebas existentes que se reutilizaran

Frente D: `tests/Feature/WebPermissionMiddlewareTest.php`, `RolePermissionCheckboxTest.php`, `NotificationAuthorizationTest.php`, `NotificationUserPreferencesTest.php`, `AuthLoginRateLimitTest.php`, `HomeDashboardsTest.php`, `HomeSummaryDashboardServiceTest.php`, `ExistingHomeDashboardsTest.php`, `PerfilResumenTest.php` y `UsuarioTrabajadorSearchTest.php`; navegador `tests/Browser/notification-permissions.cjs`, `notification-permissions-race.cjs` y `role-permissions.cjs`.

La suite funcional existente no demuestra rendimiento ni equivale a una prueba de extremo a extremo contra MySQL cuando el navegador usa HTML sintetico. Cada lote agregara solo las regresiones y mediciones necesarias para su cambio; las referencias especificas de A/B/C se detallan a continuacion.

## 8. Detalle de los frentes A/B/C

### Frente A: Personal y Bienestar

| Parte | Punto concreto y medicion inicial | Regresiones existentes a reutilizar |
|---|---|---|
| Listado | Comparar ramas de `PersonalPageController:103/120` y `PersonalService:84-90`; medir todos los filtros que cambian de rama | `PersonalIndexResourceMineStatusTest`; JS `personal-live-search.test.mjs`, `personal-live-results.test.mjs`; Browser `personal-live-search.cjs` |
| Ingresos/fichas | `PersonalIngresoService:96-134` hace `get`, refresca relaciones y filtra en PHP; `PersonalIngresoController:35-46` devuelve filas completas. Medir tambien sustitucion de HTML en `resources/js/modules/ingresos-inbox.js` | `PersonalIngresoBatchReviewTest`, `PersonalRrhhBatchConcurrencyTest`, `PersonalFichaObservedResubmitTest`, `PersonalFichaApproveContractDatesTest`, `PublicPersonalIngresoMobileViewTest`; Browser `rrhh-batches.cjs`, `personal-update-link.cjs` |
| Documentos | `PersonalDocumentoDownloadService:85-173` prepara ZIP sincrono: consultas, comprobacion de disco, compresion y temporales por separado | `PersonalDocumentoDownloadTest`, `PersonalDocumentoEstadoTest`, `PersonalArchivoReplacementTest` |
| Contratos | Medir abrir historial, renovar, reingresar y firmado con pocos/muchos contratos; separar generacion de formato de lectura del historial | `PersonalContratoServiceTest`, `PersonalContratoRenewalTest`, `PersonalContratoExpiryDecisionTest`, `PersonalContratoSignedBatchTest`, `PersonalContratoFormatoServiceTest` |
| Habilitacion/EMO | `PersonalMinaHabilitacionService:156-199` ya pagina trabajadores, pero carga historial e intentos de la pagina. Medir crecimiento de relaciones; conservar separacion por pestaña existente en el controlador | `PersonalMinaHabilitacionCorrectedFlowTest`, `PersonalMinaScheduledControlQueryTest`, `PersonalMinaEmoSchedulingTest`; Browser `mining-emo-scheduling.cjs`, `mining-convalidation.cjs`, `mining-attempt-recovery.cjs` |
| Masivos | `ExportPersonalService:145-153,289-314,404` materializa registros, filas y Spreadsheet antes de transmitir. Medir memoria/tiempo por celdas y archivos; un `streamDownload` no demuestra lectura por bloques | `PersonalExportExcelTest`, `ImportPersonalLifecycleStateTest`, `PersonalMinaEmoBulkTest`, Unit `PersonalMinaBulkPreviewTest`; JS `personal-export-selection.test.mjs` |
| Bienestar | `BienestarPageController:54-96,235-239` carga bloqueos y selector completos. `resources/views/bienestar/create-bloqueo.blade.php:155-166` normaliza/filtra por tecla. Medir listado y selector separadamente | `BienestarBloqueosTest`; agregar recorrido de navegador movil al cambiar el selector |

Rutas de archivos PHP de este cuadro: controladores en `app/Modules/<Modulo>/Controllers`, servicios en `app/Modules/<Modulo>/Services`; tests sin prefijo en `tests/Feature/`, salvo los directorios indicados.

### Frente B: operacion diaria

| Parte | Punto concreto y medicion inicial | Regresiones existentes a reutilizar |
|---|---|---|
| RQ Mina | Listado ya usa paginacion SQL (`RQMinaService:121-122`). Revisar relaciones de planes en la pagina. Editor `resources/views/rq-mina/partials/plan-operativo-editor.blade.php:382,462,525-526` reconstruye grupos y sincroniza todo al hacer clic; medir tareas largas, foco y borrador con planes grandes | `RQMinaApiTest`, `RQMinaApiListContractTest`, `RQMinaListUiTest`, `RQMinaPlanManagementTest`, `RQMinaPlanInputRecoveryTest`, `RQMinaPlanEditorUiTest`, `RQMinaPlanParentConsistencyTest`; Browser `rq-mina-plan-calendar.cjs`, `rq-mina-plan-draft.cjs`, `rq-mina-plan-manager.cjs` |
| RQ Proserge | `RQProsergeService:188-225` carga arbol de relaciones y ordena en PHP; `resources/views/rq-proserge/index.blade.php:567,648` procesa/filtra el JSON en cliente. Medir requerimientos abiertos/futuros y asignaciones, no solo historico reciente | `RQProsergeApiTest`, `RQProsergeAuditSchemaTest`, `RQMinaAssignmentHistoryTest` |
| Man Power | Cinco agregaciones por parada; tambien distinguir POST de reconstruccion del workspace (`resources/views/man-power/workspace.blade.php:774`). Probar copiar dia/rango, retirar/reubicar y cancelar con asistencia iniciada | `ManPowerApiTest` |
| Asistencia | Ademas del dashboard, `AsistenciaService:736-748` sincroniza padron buscando y guardando por integrante bajo bloqueo. Medir SQL por integrante, duracion de transaccion y locks. Evaluar mapas/precarga antes de sustituir escrituras; no asumir equivalencia de un `upsert` | `AsistenciaApiTest`, `AsistenciaFaltasWebTest`, `AsistenciaCierreConcurrenciaTest` |
| Faltas | `FaltasService:112` obtiene coleccion; controlador pagina en memoria. Ya existe limite de periodo de 366 dias. Separar agregados de pagina y probar correccion/anulacion | `FaltasApiTest`, `AsistenciaFaltasWebTest` |
| Mi Asistencia | `resources/views/mi-asistencia/show.blade.php:414-439` ya evita refrescos solapados/pestaña oculta y consulta cada 10 s. `MiAsistenciaPageController:103-107` usa `getGrupo`; `AsistenciaService:220-239` puede actualizar ausencias bajo transaccion. Medir antes de cambiar frecuencia o semantica | `MiAsistenciaWebTest`, `MiAsistenciaDatabaseErrorTest`; Browser `mi-asistencia-grupos-mobile.cjs` |
| Evaluaciones | `EvaluacionesDashboardService:30-37,97` obtiene tipos autorizados y filtra/agrega en memoria. `EvaluacionesPageService:60-63` prepara datos de otras pestañas permitidas. Existen fragmentos y cancelacion de peticiones: reutilizarlos | `EvaluacionesApiTest`, `EvaluacionesWebTest`, `EvaluacionSupervisorApiTest`, `EvaluacionDiariaDirectaTest`, `EvaluacionAsistenciaRevisionTest`, `EvaluacionesHistoricalImportTest`; Browser `evaluation-dashboard.cjs`, `evaluation-dashboard-build.cjs` |

### Frente C: recursos y logistica

| Parte | Punto concreto y medicion inicial | Regresiones existentes a reutilizar |
|---|---|---|
| Logistica: apertura | `LogisticaPageController:58-96` prepara dashboard, EPP y herramientas segun permisos, y llama `emitDeadlineReminders`. Medir cada bloque y pestaña; el acceso de lectura puede incluir emision de avisos | `LogisticaDashboardServiceTest`, `LogisticaEppIntegrationTest`; Browser `logistics-role-permissions.cjs` |
| Identificacion | `LogisticaDashboardService:144` conserva catalogo completo; `resources/views/logistica/index.blade.php:1548` lo renderiza y `partials/item-search-script.blade.php:20-44` recorre filas por input. Ya precalcula texto normalizado en Map: medir DOM antes de proponer otra normalizacion | `LogisticaItemSearchTest`; Browser `logistics-item-search.cjs` |
| EPP/Kardex | `EppService:413,901-957` construye eventos antes de paginar; `EppKardexMovementService:28,126` ya usa `lazy(100)`. Medir operaciones recorridas, agrupacion y memoria. No confundir lectura por bloques con costo total acotado | `EppKardexPresentationTest`, `EppKardexEvidenceTest`, `EppAuthorizationTest`; Browser `epp-kardex-export.cjs` |
| EPP/escrituras | Separar preparar/revisar/firmar, entrega habitual, devolucion parcial e inventario; medir locks y evidencia privada sin romper reintentos | `EppExistingWorkflowTest`, `EppOperationServiceTest`, `EppReturnServiceTest`, `EppInventoryServiceTest`, `EppInventoryConfirmationConcurrencyTest`; Browser `epp-signed-delivery.cjs`, `epp-catalog-return.cjs`, `epp-inventory.cjs` |
| Transporte | `resources/views/transporte/partials/planning-script.blade.php:57-92` puede hacer POST y luego navegacion GET. `TransportePlanningService:58,106` reconstruye contexto/conductores. Medir ambos viajes, formularios pendientes y seleccion | `TransporteApiTest`, `TransporteConcurrencyTest`, `RQMinaTransportEvidenceTest`; Browser `transporte-planning.cjs` |
| Herramientas | `ParadaHerramientaService:83,380,400` lista coleccion completa, envia correo individual sincrono y recorre recordatorios. Revisar comando programado existente y deduplicacion antes de mover trabajo | `ParadaHerramientaServiceTest`; agregar caso de navegador movil si se cambia la tabla/lista |
| Catalogos | `MinaCatalogService:42`, `OficinaPageController:18`, `TallerPageController:18`, `ParaderoPageController:31` usan colecciones completas. Medir cardinalidad antes de priorizar: un catalogo pequeno puede no ser cuello | `CatalogoMinaDeleteTest`; concretar regresion del CRUD afectado |

## 9. Entregables y estado al cerrar esta etapa

Actualizacion de ejecucion (2026-11-23): primer lote de Man Power implementado
y verificado localmente. Las agregaciones por parada se reemplazaron por tres
consultas agrupadas; regresion con 1/10/100 paradas y suite funcional aprobadas.
Evidencia, limites y pendientes en
`docs/superpowers/reports/2026-11-23-rendimiento-manpower.md`.
Los checks siguientes describen el cierre original de la etapa de planificacion;
la implementacion del resto de modulos y los benchmarks HTTP siguen pendientes.

Actualizacion 2026-11-25: ya hay correcciones locales verificadas en Asistencia,
Faltas, RQ Proserge, Herramientas, Transporte, Perfil/Evaluaciones, Personal
Ingresos, Bienestar, Usuarios, Notificaciones, dashboards y editor RQ Mina,
ademas del lote de Man Power. La suite integrada de esos lotes aprobo 466 tests
y 3632 comprobaciones. Detalle, limites, archivos y despliegue en
`docs/superpowers/reports/2026-11-23-rendimiento-modulos-ejecucion.md`.
Se conserva pendiente la medicion HTTP del hosting y dispositivos fisicos;
este avance no marca todos los subflujos del plan como terminados.

- [x] Separacion de los 20 modulos y subpartes de Personal.
- [x] Tres revisiones paralelas de dominio y una transversal; verificacion dirigida de hallazgos contra el checkout.
- [x] Plan de medicion, prioridades iniciales, alternativas condicionadas y criterios funcionales/moviles.
- [ ] Linea base de tiempos, volumen, concurrencia y dispositivos: siguiente etapa.
- [ ] Planes de implementacion por lote, cambios funcionales y comparacion antes/despues: posteriores a la evidencia.

Archivo creado en esta etapa: solo este plan, para conservar el reparto y guiar revisiones posteriores. No requiere migracion ni despliegue. PHPUnit, navegador, compilacion Blade y build no se ejecutaron: no hubo cambios ejecutables y todavia no se realizaron benchmarks. No se afirma una mejora de velocidad alcanzada.
