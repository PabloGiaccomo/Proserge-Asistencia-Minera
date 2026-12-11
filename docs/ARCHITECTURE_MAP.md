# Mapa de arquitectura actual

## Consultas de lectura y rendimiento

La cabecera y el polling usan `NotificationInboxService::headerSnapshot` para
preparar contador y lista desde una misma consulta base autorizada, clonada
antes de aplicar filtros y limite. No se guarda cache de permisos entre
peticiones. El contador sigue abarcando todos los pendientes autorizados.

`EvaluacionDesempenoService` comparte la consulta de visibilidad entre listado
y resumen de Perfil; el resumen agrega en SQL sin hidratar el historial. Las
comparaciones que reemplazan reglas PHP exactas conservan mayusculas y espacios.
Los indicadores de Bienestar y su resumen de Inicio usan agregacion SQL.

El listado de Usuarios pagina 25 filas en el servidor, conserva filtros en los
enlaces y ordena por fecha de creacion e ID para estabilizar empates. El total
mostrado corresponde al filtro completo, no a las filas de la pagina.

Asistencia reutiliza el padron bloqueado y sus marcas mediante mapas dentro de
la sincronizacion; la lectura de columnas es local a esa llamada. Herramientas
cuenta grupos sin cargar sus modelos y Transporte carga planes del contexto
seleccionado. RQ Proserge precarga asignaciones por conjunto antes de calcular
cobertura; las relaciones ya cargadas se conservan.

El listado de Ingresos mantiene su vinculacion por documento, pero no carga los
historiales de ficha/contratos/datos de contrato en cada lookup. Las revisiones
individuales conservan esas relaciones. El listado aun realiza una busqueda
individual por ficha; no debe describirse como paginado ni de costo constante.

Faltas comparte consulta autorizada entre API, listado y dashboard. La pagina
web carga modelos completos mediante LIMIT/OFFSET con desempate fecha/ID; sus
indicadores conservan el filtro completo mediante recorrido de columnas
primitivas, sin agrupar solo la pagina ni retener toda la coleccion Eloquent.
El recorrido de indicadores aun escala con el periodo y el buffer del driver.

Logistica prepara un indice local compartido de entregas activas por trabajador
y articulo de catalogo para cobertura, requerimientos y faltantes. Mantiene
variantes de identidad, ultima fecha y desempate estable. El indice se rehace
despues de reducir trabajadores mediante filtros de estado EPP; no sustituye
los permisos ni los filtros SQL de origen y no persiste entre peticiones.

Este documento complementa `docs/GUIA_TECNICA_TRASPASO.md` y
`docs/MAPA_ARCHIVOS.md`.

## Entrada y capas transversales

Inicio ofrece dashboards independientes por permiso y conserva el alcance del
modulo. `HomeDashboardCatalog` define las tarjetas y sus rutas;
`HomeDashboardPageController` prepara los resumenes faltantes con
`HomeSummaryDashboardService`. `ExistingDashboardPageController` reutiliza los
dashboards de Asistencia, Faltas, Evaluaciones, Man Power, Logistica y KPI por
parada. Contrato, permisos y despliegue: `docs/INICIO_DASHBOARDS.md`.

- `routes/web.php`: superficie web principal. Casi todas las rutas protegidas
  usan `web.auth` y `web.permission:modulo,accion`.
- `routes/console.php`: scheduler para limpieza de notificaciones y recordatorio
  de herramientas por parada.
- `app/Http/Middleware/WebAuthenticate.php`: sesion web.
- `app/Http/Middleware/EnsureWebPermission.php`: permisos de pantalla.
- `app/Http/Middleware/AuthenticateToken.php`: API Bearer.
- `app/Http/Middleware/EnsureMinaScope.php`: scope por mina para APIs que lo
  usen.
- `app/Support/Rbac/PermissionCatalog.php`: modulos y acciones disponibles.
- `app/Support/Rbac/PermissionMatrix.php`: normalizacion, merge y evaluacion de
  permisos.

## Modulos principales

### Personal

Modelos:

- `Personal`, `PersonalFicha`, `PersonalFichaLink`,
  `PersonalFichaFamiliar`, `PersonalFichaArchivo`,
  `PersonalDocumentoEstado`, `PersonalContrato`,
  `PersonalContratoDato`, `PersonalMina`, `PersonalMinaHistorial`,
  `PersonalMinaExamen`, `PersonalMinaExamenIntento`.

Servicios:

- `PersonalService`: alta, edicion, estados, cese/reactivacion base.
- `PersonalFichaService`: ficha, links, documentos de ficha, revision,
  observacion, aprobacion, correo y regularizacion.
- `PersonalContratoService`: contrato laboral, activacion, cierre, anulacion,
  renovacion, reingreso, decision y snapshots.
- `PersonalContratoDatoService`: datos editables de contrato vigente.
- `PersonalContratoFormatoService`: formatos Excel de contrato.
- `PersonalDocumentoDownloadService`: ZIP documental por trabajador.
- `PersonalAntiguoService`: alta y regularizacion de personal antiguo.
- `ImportPersonalService` y `ExportPersonalService`: Excel de personal.
- `PersonalMinaHabilitacionService`: asignacion mina, requisitos, examenes,
  intentos, estados y convalidaciones.
- `PersonalMinaExcelImportService`: lectura de master Excel de habilitacion.
- `EmoAppointmentService`: agregado de cita EMO, enlaces por mina, resultado
  atomico, bloqueo por trabajador, revision y regularizacion del legado.
- `EmoClinicService` y `ExamOperationalCategoryService`: catalogos explicitos
  con permisos; categoria con motivo/historial, sin clasificacion por nombre.
- `PersonalMinaScheduledControlService`: union SQL de citas, cursos y legado;
  filtros compartidos y agrupacion de filas fisicas antes de paginar/exportar.
- `PersonalMinaScheduledControlExcelService`: XLSX autenticado de la misma
  consulta, textos seguros y auditoria minima en `PersonalEmoExportAudit`.
- `PersonalFichaMacroExtractor`, `PersonalFichaExportService`,
  `PersonalFichaPdfService`: extraccion, exportacion y ficha PDF.

Controladores:

- `PersonalPageController`: pantallas de personal.
- `PublicPersonalFichaController`: link publico de ficha.
- `PersonalFichaController`: temporales, importacion macro, revision y PDF.
- `PersonalDocumentoController`: documentos, estados, descargas.
- `PersonalContratoController`: contratos, vencimientos, renovacion, reingreso,
  no renovacion.
- `PersonalContratoDatoController`: datos de contrato y firmado.
- `PersonalContratoFormatoController`: formatos Excel de contrato.
- `PersonalMinaHabilitacionController`: habilitacion minera y master Excel.
- `PersonalMinaScheduledControlExportController`: descarga con comprobacion
  separada de `ver_programados` y `exportar`, delegando validacion/consulta.

Vistas principales:

- `resources/views/personal/index.blade.php`.
- `resources/views/ficha-public/show.blade.php`.
- `resources/views/personal/fichas/*`.
- `resources/views/personal/documentos/*`.
- `resources/views/personal/contratos/*`.
- `resources/views/personal/habilitacion-minera/index.blade.php`.
- `resources/views/personal/antiguo/*`.

### RQ Mina y herramientas

- Modelos: `RQMina`, `RQMinaDetalle`, `RQMinaTransporte`,
  `RQMinaActividadGrupo`, `RQMinaActividad`, `RQMinaActividadTurno`,
  `RQMinaActividadTransporte`, `RQMinaFieldOption`.
- Servicio: `RQMinaService`.
- Controladores: `RQMinaPageController`, `RQMinaController`.
- Vistas: `resources/views/rq-mina`.
- Herramientas por parada: `ParadaHerramientaService`,
  `ParadaHerramientaPageController`, vistas `resources/views/parada-herramientas`.

### Operaciones, asistencia y evaluaciones

- RQ Proserge: `RQProsergeService`, controladores y vistas `rq-proserge`.
- Man Power: `GrupoTrabajoService`, `ManPowerParadasService`, vistas
  `man-power`.
- Asistencia: `AsistenciaService`, `AsistenciaCierreService`, vistas
  `asistencia`.
- Faltas: `FaltasService`, `CorregirFaltaService`, vistas `faltas`.
- Evaluaciones: `EvaluacionDesempenoService`,
  `EvaluacionSupervisorService`, `PromedioDesempenoService`, vistas
  `evaluaciones`.

### Seguridad y notificaciones

- Operaciones EPP: `EppScopeService`, `EppOperationPolicy` y capacidades
  directas en `PermissionCatalog`/`PermissionMatrix`. Reglas de alcance y
  compatibilidad historica: `docs/EPP_AUTORIZACION.md`.
- Catalogo e inventario EPP: `EppCatalogService`, `EppInventoryService` y
  `EppInventoryPageController`; apertura y ajustes con revision/confirmacion,
  bloqueo de existencias y libro append-only. Flujo: `docs/EPP_INVENTARIO.md`.
  `EppInventoryConfirmationService` coordina consumo atomico del token y
  resultado persistido en `epp_inventario_confirmaciones` para reintentos.
- Firma de entregas EPP: `EppOperationConfirmationService` coordina archivo
  privado previo, bloqueos e idempotencia; `EppAcceptanceService` conserva el
  resumen canonico y verifica hashes. `EppSignaturePayload` valida y normaliza
  PNG/tinta; `EppCanonicalPayload` serializa tanto revision como evidencia.
  Contrato y recuperacion: `docs/EPP_INVENTARIO.md`; testigo:
  `docs/EPP_AUTORIZACION.md`.

- Usuarios, roles y permisos: `Usuario`, `Rol`, `UsuarioRol`,
  `UsuarioMinaScope`, `RoleManagementService`, vistas `seguridad`.
- Copia de validación de roles en Spatie: `SpatieRoleProjection`, modelos
  `SpatieRol` y `SpatieUsuario`, tablas `spatie_*` y comando
  `roles:spatie-sync`. Los controles Web y API todavía consultan
  `PermissionMatrix`. Operación y estado en `docs/security/authorization-audit.md`.
- Notificaciones: `NotificationService`, `NotificationInboxService`,
  `NotificationRecipientResolverService`, modelos `Notification*`.
- `NotificacionesPolicy` valida acceso Web/API y permiso declarado por tipo.
  El resolver exige `notificaciones.ver` y permisos de roles activos; prioridad
  critica no evita preferencias. `target_user_ids=[]` significa sin audiencia.
  La bandeja revalida dominio, propietario, vencimiento y scope operativo en
  SQL antes de contar, paginar o actualizar en lote. La mina en avisos de
  Personal/Habilitacion es contexto, no scope del usuario. Abrir por GET no
  marca leido ni ACTIONED; las acciones POST existentes requieren Actualizar.
  Los avisos nuevos conservan requisitos adicionales del emisor en el payload
  reservado `_notification_access`. El lector los revalida en SQL. La consulta
  comparte esa validacion entre tipos con y sin alcance de mina para evitar
  repetir la matriz completa por modulo y superar `max_allowed_packet`.
  Cada modulo conserva su propio filtro de tipos y de mina. Los
  recordatorios antiguos de herramientas mantienen su requisito Man Power y
  resuelven la mina desde la parada cuando falta en el evento. Una escritura
  API con Actualizar pero sin Ver devuelve estado, no contenido del evento.
  El poll entrega `can_update` actual; el encabezado sincroniza acciones y elimina
  la bandeja ante 401/403. Guardar preferencias valida booleanos y conserva silencio.
  La migracion `2026_10_21_000100_align_notification_destination_permissions.php`
  alinea ocho tipos con las capacidades reales de Habilitacion, Contratos y
  Vencimientos sin modificar roles ni preferencias. El aviso de contrato pendiente
  abre Datos de contrato, no la revision de la ficha.
- Preferencias de usuario y rol: `NotificationUserSetting`,
  `NotificationRolePreference`.

### Catalogos

- Minas, talleres, oficinas y paraderos viven en `app/Modules/Catalogos` y
  `resources/views/catalogos`.
- Minas tambien se conectan con `PersonalMina`, RQ Mina, Man Power y alcance de
  usuario.

## Migraciones sensibles

- `2026_04_28_000800_create_personal_fichas_tables.php`: base de fichas,
  links, archivos y familiares.
- `2026_06_01_000100_create_personal_contratos_table.php`: historial laboral.
- `2026_06_01_000200_add_grupo_trabajo_id_to_asistencia_encabezado.php`: tuvo
  conflicto de indice duplicado `uq_asistencia_grupo` en local; revisar antes
  de tocar.
- `2026_06_05_*`: documentos, contratos inamovibles, personal antiguo,
  regularizacion, renovaciones, decisiones y no renovacion.
- `2026_06_06_*`: requisitos/examenes mineros, intentos y refinamientos.

## Tests existentes

- Ciclo laboral: `PersonalLifecycleStateTest`,
  `ImportPersonalLifecycleStateTest`.
- Ficha publica: `PersonalFichaObservedResubmitTest`,
  `PersonalFichaApproveContractDatesTest`.
- Documentos: `PersonalDocumentoEstadoTest`,
  `PersonalDocumentoDownloadTest`.
- Contratos: `PersonalContratoServiceTest`,
  `PersonalContratoRenewalTest`,
  `PersonalContratoExpiryDecisionTest`,
  `PersonalContratoNotRenewedClosureTest`,
  `PersonalContratoFormatoServiceTest`.
- Personal antiguo: `PersonalAntiguoRegistrationTest`,
  `PersonalAntiguoRegularizationTest`.
- Habilitacion minera: `PersonalMinaHabilitacionBaseTest`,
  `PersonalMinaExamenesMinerosTest`,
  `PersonalMinaHabilitacionCorrectedFlowTest`.
- Operaciones: `RQMinaApiTest`, `RQProsergeApiTest`, `ManPowerApiTest`,
  `AsistenciaApiTest`, `FaltasApiTest`, `EvaluacionesApiTest`.
- Seguridad: `WebPermissionMiddlewareTest`, `UsuarioNotificationTest`.

## Archivos delicados

No tocar sin pruebas focalizadas:

- `PersonalFichaService.php`.
- `PersonalContratoService.php`.
- `PersonalMinaHabilitacionService.php`.
- `PersonalMinaExcelImportService.php`.
- `ImportPersonalService.php`.
- `PersonalService.php`.
- `PersonalResource.php`.
- `routes/web.php`.
- `PermissionCatalog.php` y `PermissionMatrix.php`.
- `resources/views/personal/index.blade.php`.
- `resources/views/personal/fichas/temporales.blade.php`.
- `resources/views/personal/habilitacion-minera/index.blade.php`.
- `resources/views/ficha-public/show.blade.php`.

## Areas de negocio

- RR.HH. y reclutamiento: Personal, fichas, documentos, contratos,
  renovaciones, personal antiguo.
- Operaciones: RQ Mina, Man Power, asistencia, habilitacion minera.
- Logistica: herramientas por parada, transporte, necesidades operativas.
- SSOMA: examenes, habilitacion, requisitos criticos, bloqueos.
- Contabilidad/costos: contratos, remuneraciones, costos hora, reportes.
- Gerencia: dashboards, decisiones, exportaciones y supervision transversal.
- Administracion: usuarios, roles, permisos, catalogos.

## Acciones y botones por modulo

No existe aun un inventario central de botones; las acciones estan distribuidas
en Blade. El patron real detectado es:

- Personal: crear trabajador, registrar antiguo, regularizar antiguo, editar,
  cesar, activar/reingresar, ver documentos, ver contratos, descargar formatos,
  exportar, importar, revisar ficha, aprobar, observar, reenviar observacion,
  activar link temporal, enviar correo, ampliar link, descargar documentos.
- Contratos: editar datos vigentes, subir contrato firmado, renovar, reingresar,
  registrar decision, preparar renovacion, cerrar no renovado, anular contrato
  de forma controlada.
- Habilitacion minera: asignar mina, cambiar estado, configurar examenes,
  agregar/quitar requisito, registrar intento, convalidar, marcar no aplica,
  recalcular, importar master Excel.
- RQ Mina: crear parada, editar, enviar, eliminar, plan operativo, importar
  plan, autocompletar opciones de campo, agregar transporte.
- Herramientas por parada: guardar lista, actualizar pedido, enviar lista,
  recordar supervisor.
- Man Power: crear grupo, agregar/quitar personal, ver parada/grupo.
- Asistencia: marcar, marcar masivo, cerrar, reabrir.
- Faltas: corregir, anular.
- Seguridad: crear/editar usuarios, cambiar estado, actualizar password,
  gestionar notificaciones, scope de mina, crear/duplicar/editar roles.

Riesgo UX: varias acciones criticas aun usan confirmaciones nativas o botones
pequenos en tablas. Futuras mejoras deben agrupar acciones por contexto y
pedir motivo en modales operativos cuando haya impacto historico.

## Tipos de archivos y procesamiento

| Tipo | Uso actual | Validacion recomendada | Datos extraibles | No asumir | Almacenamiento |
|---|---|---|---|---|---|
| Excel de personal | Importacion/actualizacion de trabajadores | extension, columnas esperadas, preview, duplicados | DNI, nombres, telefonos, cargo, estado intencion | que `ACTIVO` sea verdad sin contrato firmado | guardar import temporal y resultado |
| Macro/ficha Excel | Generar links de ficha | plantilla esperada y mapeo | datos de ficha y contrato inicial | que datos incompletos sean finales | guardar original si es respaldo |
| Excel master habilitacion | Minas, examenes, intentos | hojas validas, limite de filas, preview | trabajador, mina, examen, resultado, fechas | que sea fuente de verdad sin confirmacion | procesar por lotes; guardar resumen |
| Excel plan operativo | RQ Mina futuro | formato aun pendiente | areas, SAIT, sectores, turnos, transporte | estructura unica permanente | guardar archivo y version si aplica |
| PDF documentos | documentos personales y contratos | mime, extension, tamano, antivirus si se incorpora | metadatos basicos; texto solo si se implementa OCR/parser | que el PDF este correcto solo por existir | disco privado; posible archivado secundario |
| Imagenes | foto, huella, documentos escaneados | mime imagen, tamano, resolucion minima | vista previa y metadatos | que la imagen sea legible sin revision | disco privado; compresion futura controlada |
| Archivos de examen | evidencias de intentos | mime permitido y tamano | fecha/costo solo si viene estructurado | resultado del examen sin registro manual | asociar a intento, no solo trabajador |

Cada importacion o carga masiva debe responder:

- que archivo fue leido;
- que hojas/columnas detecto;
- que registros creo, actualizo, omitio o fallo;
- si los datos son fuente de verdad o solo apoyo;
- que terminologia historica conviene conservar para adopcion.

## EPP firmado por lotes (2026-10-08)

Flujo vigente y despliegue: [EPP_FIRMA_OPERATIVA.md](./EPP_FIRMA_OPERATIVA.md).
`EppOperationPageController` prepara lotes; `EppOperationConfirmationService`
confirma firma/inventario/saldos; `EppCorrectionService` compensa sin borrar.
`EppKardexService`, `EppReceiptPdfService`, `EppQrCodeService` y
`EppEvidenceController` producen evidencia autenticada y verificable.
Comando: `epp:backfill-legacy-traceability [--dry-run]`.
Correccion operativa 2026-10-09: `EppDeliverySignatureService` agrega firma al
formulario habitual de Entregas y cambios, con catalogo de Identificacion de
items, sin exigir almacen ni apertura. Registrar/cerrar preparan una revision;
solo la firma confirma el movimiento. Origen `ENTREGAS_CAMBIOS` y almacen nulo
distinguen este flujo de las operaciones de inventario existentes. Editar/borrar
historial permanece protegido. Kardex y PDF incluyen evidencia privada.
Devolucion del catalogo: `EppCatalogReturnController` ->
`EppCatalogReturnService` (seleccion y snapshots de saldos) ->
`EppDeliverySignatureService` (aceptacion y descuento atomicos). Cada detalle
referencia su entrega origen sin reemplazar su firma. Solo saldo cero cierra
la entrega; no afecta inventario ni exige almacen.
El dashboard conserva `es_requerido_cobertura` y saldos retornables positivos.

La descarga operativa usa `EppKardexExcelService` y la plantilla SGC-FOR-59,
con filas compactadas por fecha, movimiento y lote firmado, sin perder unidades.
`EppKardexMovementService` comparte la lectura de movimientos con la pantalla;
`EppKardexTemplateColumns` unifica columnas y `EppKardexRowGrouper` distribuye
una unidad por columna y fila sin mezclar lotes. El Excel sigue el orden del
listado y llena las 28 casillas por hoja desde la columna C, sin huecos entre
equipos. Las firmas se normalizan solo
en la copia exportada. Solo se dibuja la ultima firma valida del trabajador
relacionada con la hoja y el rango en el recuadro inferior, nunca en las filas.
La pantalla pagina en servidor despues de agrupar (20/50/100). El agrupador
indexa rangos de cantidad y materializa solo la ventana pedida; la lectura
de metadatos sigue siendo completa para contar, con origen `lazy(100)`.
La respuesta paginada omite entregas crudas y el listado tecnico de operaciones;
el exportador conserva su rango completo y sus controles de evidencia.
El destino manual de entrega vive en `epp_entregas.mina_destino_id` y su nombre
snapshot; el resumen firmado conserva `destination`. No reutiliza la mina del
almacen ni exige Parada. Pantalla y Excel reciben mina/fechas mediante
`EppKardexFilterRequest` y `EppKardexMovementService`; el agrupador separa
destinos incluso dentro de un lote de devolucion. El uso acumulado conserva
los periodos registrados entre minas, independiente del destino filtrado.
`EppDeliveryDeclaration` versiona el texto incluido en nuevos resumenes firmados.
`SearchTerms` en Shared centraliza las busquedas por palabras sin orden; no
reemplaza controles de permiso o alcance. El filtro de unidad minera en EPP
consulta el destino anotado. El acumulado de uso conserva periodos entre minas;
su detalle respeta el alcance autorizado, independiente del filtro de destino.

## Propuestas y operaciones revisadas de RR. HH.

`PersonalIngresoRevisionService` conserva propuestas generales cifradas,
compara contra la ficha vigente y aplica una revisión explícita bajo bloqueo.
`PersonalIngresoPurpose` limita los campos generales y sus dependencias.
`PersonalIngresoFamilyProposal` valida nuevas filas familiares y detecta
coincidencias sin editar filas vigentes. Ambas propuestas forman parte de la
misma revisión cifrada; los sobres anteriores mantienen su comparación original.
`PersonalIngresoLinkService` emite secretos con hash y
`PersonalIngresoUpdateController` liga cada pestaña pública mediante un
identificador opaco de sesión. Los lotes de Ingresos reutilizan la aceptación
individual correspondiente al propósito.

`PersonalContratoSignedBatchService` conserva PDFs temporales privados,
asociaciones a contratos y resultados por archivo. La firma y la activación
reutilizan `PersonalContratoService` con revisión de términos bajo bloqueo.
`PersonalArchivoVersionService` registra versiones antes de sustituir una
referencia. Los archivos anteriores mantienen almacenamiento privado.

`EvaluacionAsistenciaRevisionService` conecta la corrección de asistencia
con el estado de revisión de la evaluación y el recálculo de promedios.
`RoleChangeNotificationService` entrega avisos a partir de eventos persistidos
del cambio de permisos. Su fallo conserva el evento para reintento.
