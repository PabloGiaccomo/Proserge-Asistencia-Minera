# Plan maestro de manuales de usuario de Proserge

Actualizado el 30 de noviembre de 2026. Consulta el [avance de las guías](ESTADO_GUIAS.md).

Alcance operativo: interfaz web interna, recorridos públicos para trabajadores y postulantes y variantes de escritorio y celular. El [inventario de rutas](INVENTARIO_RUTAS.csv) también identifica la API y los recursos técnicos.

## 1. Decisión de organización

La [edición integral CDPERU](integral/README.md) reúne **27 capítulos operativos y 3 capítulos técnicos en un solo manual**. La división interna sigue las tareas y los públicos. Personal cubre registro, revisión de ingresos, ficha, documentos, contratos, habilitación y citas. EPP cubre la operación diaria y el inventario por almacén. Los prompts quedan como referencia para mantener un capítulo cuando cambia el sistema.

Cada guía tendrá pasos desde cero, capturas señaladas, ejemplos ficticios, estados explicados, solución de problemas y una guía rápida. El [estándar de redacción](ESTANDAR_REDACCION.md) es común a todos los prompts.

El objetivo es que una persona con poca experiencia digital pueda completar su tarea sin depender de una explicación oral. La guía del trabajador será independiente de la que utiliza RR.HH. para revisar sus datos.

## 2. Cómo ejecutar este plan

1. Tomar la siguiente guía del [registro de avance](ESTADO_GUIAS.md) y revisar su alcance y dependencias en el [índice de prompts](PROMPTS.md).
2. Confrontar las rutas asignadas con controladores, Blade, JavaScript, permisos y pruebas. Registrar la revisión local y el entorno de demostración.
3. Preparar datos ficticios, recorrer las pantallas con Playwright y cerrar las filas del inventario de controles con evidencia.
4. Preparar Word editable, PDF CDPERU y guía rápida. Revisar legibilidad, figuras, enlaces y concordancia con los recorridos.
5. Verificar la versión de capacitación, revisar con el área usuaria y hacer la práctica con una persona que desconozca la pantalla.
6. Registrar la publicación y mantener la guía cuando cambie una pantalla, un permiso o una regla.

El Word y el PDF contienen toda la edición integral. El registro de avance identifica las revisiones pendientes antes de distribuirla para capacitación.

El [plan de videos de capacitación](PLAN_VIDEOS.md) usa la numeración de los capítulos y los inventarios de controles del manual para definir los recorridos, las transiciones y los puntos de verificación de cada grabación.

## 3. Orden de elaboración

| Etapa | Guías | Resultado |
|---|---|---|
| A. Acceso y piloto CDPERU | 02, 00 y 01 | Completar Mi Perfil en CDPERU. Revisar Primeros pasos y rehacer Inicio para sus tableros navegables. |
| B. Personal y avisos | 03 y 26 | Documentar el registro y consulta de trabajadores, la bandeja de avisos y el seguimiento. |
| C. RR.HH. | 04, 05, 06, 07, 08, 09 y 10 | Completar ingreso, documentación, ciclo laboral, habilitación, programación y Bienestar. |
| D. Operación | 11, 12, 13, 14, 15, 16 y 17 | Documentar la cadena requerimiento -> asignación -> grupo diario -> asistencia -> falta/evaluación. |
| E. Logística | 18, 19, 20, 21 y 22 | Consultas, entregas EPP, inventario, servicios de transporte y herramientas. |
| F. Administración | 23, 25 y 24 | Catálogos, permisos y cuentas. Redactar Roles antes de Usuarios para explicar la asignación de acceso. |
| G. Revisión y distribución | Todas | Conciliar referencias cruzadas y cobertura, validar la versión desplegada y publicar por público. |
| H. Referencia técnica | API y System | Documentar rutas, autenticación, parámetros, respuestas y errores contra `routes/api.php`, Requests, Resources y pruebas. Relacionar los servicios consumidos por la interfaz con la guía correspondiente. |

La ficha pública 05 se puede trabajar en paralelo al manual interno 04 una vez identificado el flujo vigente. La administración 25/24 puede adelantarse si es necesaria para preparar las cuentas de demostración. Las etapas son orden de producción documental, no una nueva regla de operación del sistema.

## 4. Inventario y prompts

Las dependencias identifican conocimiento o procesos previos; no sustituyen los permisos reales. Los públicos siguientes son destinatarios editoriales y no conceden acceso por su cargo.

| Código | Guía | Destinatarios | Antes de esta guía | Prompt |
|---|---|---|---|---|
| 00 | Primeros pasos y acceso | Todos los usuarios | Sin guía previa | [Abrir](prompts/00-primeros-pasos.md) |
| 01 | Inicio | Usuarios con acceso a Inicio | 00 | [Abrir](prompts/01-inicio.md) |
| 02 | Mi Perfil | Usuarios con acceso a Perfil | 00 | [Abrir](prompts/02-perfil.md) |
| 03 | Personal: registro y consulta de trabajadores | RR.HH. y personal autorizado para consultar o mantener trabajadores | 00 | [Abrir](prompts/03-personal-trabajadores.md) |
| 04 | Ingresos y fichas: trabajo de RR.HH. | Reclutamiento y RR.HH. | 00, 03 | [Abrir](prompts/04-ingresos-fichas-rrhh.md) |
| 05 | Completar la ficha: postulante o trabajador | Postulantes y trabajadores que reciben acceso a una ficha | Sin guía previa | [Abrir](prompts/05-ficha-trabajador.md) |
| 06 | Documentos del trabajador | RR.HH. y revisores documentales autorizados | 03 | [Abrir](prompts/06-documentos-personal.md) |
| 07 | Contratos y vencimientos | RR.HH. y responsables autorizados de contratos | 03, 06 | [Abrir](prompts/07-contratos-vencimientos.md) |
| 08 | Habilitación minera | RR.HH., SSOMA y responsables autorizados de habilitación | 03 | [Abrir](prompts/08-habilitacion-minera.md) |
| 09 | Citas EMO y control de cursos programados | Responsables de programación, registro de resultados y seguimiento | 08 | [Abrir](prompts/09-citas-emo-control.md) |
| 10 | Bienestar y restricciones del personal | Bienestar, RR.HH. y responsables autorizados | 03 | [Abrir](prompts/10-bienestar.md) |
| 11 | RQ Mina, paradas y plan operativo | Operaciones, supervisión y responsables de requerimientos | 00 | [Abrir](prompts/11-rq-mina.md) |
| 12 | RQ Proserge y asignación de personal | RR.HH., reclutamiento y coordinación de operaciones | 03, 08, 11 | [Abrir](prompts/12-rq-proserge.md) |
| 13 | Man Power y distribución diaria | Coordinación de operaciones y responsables de grupos | 11, 12 | [Abrir](prompts/13-man-power.md) |
| 14 | Mi Asistencia: tomar asistencia del grupo | Responsables de asistencia y usuarios con alcance ampliado autorizado | 00, 13 | [Abrir](prompts/14-mi-asistencia.md) |
| 15 | Asistencias: control, cierre y reapertura | Responsables autorizados de control de asistencia | 13, 14 | [Abrir](prompts/15-asistencias.md) |
| 16 | Faltas y correcciones | RR.HH. y responsables autorizados de incidencias de asistencia | 15 | [Abrir](prompts/16-faltas.md) |
| 17 | Evaluaciones y consulta de resultados | Evaluadores autorizados, supervisión, residentes y gerencia según permiso | 15 | [Abrir](prompts/17-evaluaciones.md) |
| 18 | Logística: navegación, consultas y servicios | Logística y responsables autorizados de recursos | 00, 11 | [Abrir](prompts/18-logistica.md) |
| 19 | EPP: entregas, cambios, devoluciones y Kardex | Responsables de entrega de EPP y trabajadores que firman | 03, 18 | [Abrir](prompts/19-epp-operacion-diaria.md) |
| 20 | EPP: catálogo e inventario por almacén | Administradores de catálogo y responsables de almacén con permisos específicos | 19 | [Abrir](prompts/20-epp-inventario.md) |
| 21 | Transporte operativo | Logística y responsables autorizados de transporte | 11, 13, 18 | [Abrir](prompts/21-transporte.md) |
| 22 | Herramientas por parada | Supervisores, responsables de grupos y Logística | 11, 13 | [Abrir](prompts/22-herramientas-parada.md) |
| 23 | Catálogos | Administradores autorizados de datos maestros | 00 | [Abrir](prompts/23-catalogos.md) |
| 24 | Administración de usuarios | Administradores autorizados de cuentas | 00, 25 | [Abrir](prompts/24-usuarios.md) |
| 25 | Roles, permisos y alcance | Administradores autorizados de seguridad | 00 | [Abrir](prompts/25-roles-permisos.md) |
| 26 | Notificaciones y seguimiento de avisos | Usuarios con acceso a notificaciones; administradores en un anexo | 00 | [Abrir](prompts/26-notificaciones.md) |

## 5. Alcance de cada manual

### 00. Primeros pasos y acceso

**Público:** Todos los usuarios.

**Partes del manual:**

1. Ingresar con correo y contraseña; mostrar u ocultar la contraseña.
2. Identificar la cuenta activa, abrir y cerrar el menú y entrar a un módulo.
3. Usar búsquedas, filtros, paginación, pestañas, formularios y descargas.
4. Reconocer guardado correcto, campos obligatorios, sesión vencida y falta de permiso.
5. Cerrar sesión y comunicar un problema indicando pantalla, fecha y acción.

**Punto que requiere especial cuidado:** No inventar recuperación automática de contraseña, funcionamiento sin internet ni direcciones de producción. El restablecimiento administrativo pertenece a Usuarios.

**Práctica de validación:** Entrar, encontrar una pantalla permitida, aplicar un filtro, limpiarlo y cerrar sesión.

**Fuentes iniciales:** `resources/views/auth/login.blade.php`; `resources/views/partials/sidebar.blade.php`; `resources/views/partials/header.blade.php`; `routes/web.php`.

**Prompt:** [00-primeros-pasos.md](prompts/00-primeros-pasos.md).

### 01. Inicio

**Público:** Usuarios con acceso a Inicio.

**Partes del manual:**

1. Reconocer bienvenida, fecha, rol y tarjetas visibles.
2. Abrir los tableros desde sus tarjetas y regresar con **Volver a Inicio**. Revisar filtros, limpieza, tablas y enlaces de cada tablero, incluido el detalle de una parada.
3. Entrar a los módulos desde el menú lateral y reconocer que tarjetas y menú se evalúan por permisos distintos.
4. Comprender qué significa no tener tarjetas disponibles.
5. Consultar únicamente indicadores y accesos que estén realmente disponibles en la versión revisada.

**Punto que requiere especial cuidado:** La revisión del 30 de noviembre encontró tarjetas enlazadas en `personal/home.blade.php` y 12 rutas de tablero. La guía 01 anterior documenta otra versión. Reconstruir sus capturas y cubrir cada tablero en Inicio o mediante un enlace explícito a la guía que lo cubra.

**Práctica de validación:** Localizar el módulo que corresponde a una tarea y explicar qué hacer si no aparece.

**Fuentes iniciales:** `app/Modules/Personal/Controllers/PersonalPageController.php`; `resources/views/personal/home.blade.php`; `app/Modules/Dashboard`; `routes/web.php`.

**Prompt:** [01-inicio.md](prompts/01-inicio.md).

### 02. Mi Perfil

**Público:** Usuarios con acceso a Perfil.

**Partes del manual:**

1. Abrir Mi Perfil desde la tarjeta de usuario.
2. Consultar nombre, correo, rol y estado de la cuenta.
3. Distinguir **Alcance por mina** de **Habilitación del trabajador**.
4. Consultar **Evaluaciones diarias** e interpretar el resumen y los mensajes según el permiso y los registros visibles.
5. Reportar datos incorrectos al área responsable y consultar el perfil desde celular.

**Punto que requiere especial cuidado:** Mi Perfil es de consulta. El rol mostrado es el principal. La habilitación del trabajador y el alcance de la cuenta se presentan por separado. El resumen se limita al trabajador vinculado y a las evaluaciones diarias válidas que el usuario puede consultar.

**Práctica de validación:** Identificar la cuenta activa y reconocer a quién reportar un dato incorrecto.

**Fuentes iniciales:** `app/Modules/Perfil/Controllers/PerfilPageController.php`; `resources/views/perfil/index.blade.php`; `resources/views/partials/sidebar.blade.php`.

**Prompt:** [02-perfil.md](prompts/02-perfil.md).

### 03. Personal: registro y consulta de trabajadores

**Público:** RR.HH. y personal autorizado para consultar o mantener trabajadores.

**Partes del manual:**

1. Buscar por documento o nombre y utilizar los filtros del listado.
2. Revisar el detalle y diferenciar datos personales, situación laboral y habilitación minera.
3. Registrar y editar trabajadores según las acciones disponibles.
4. Registrar personal antiguo y regularizar existentes sin duplicarlos.
5. Revisar los controles autorizados de cese, activación y lista negra; derivar el ciclo contractual a la guía 07.
6. Importar y exportar Excel, revisar formato, resultados y errores; administrar puestos si la pantalla lo permite.

**Punto que requiere especial cuidado:** Nadie queda ACTIVO sin contrato firmado vigente. No enseñar a forzar estados. El importador general de Personal no debe confundirse con el Master minero ni describirse como si ya tuviera su preview.

**Práctica de validación:** Localizar a un trabajador ficticio, revisar sus pendientes y elegir la siguiente acción sin duplicarlo.

**Fuentes iniciales:** `app/Modules/Personal/Controllers/PersonalPageController.php`; `app/Modules/Personal/Controllers/PersonalImportController.php`; `app/Modules/Personal/Services/ImportPersonalService.php`; `resources/views/personal`; `docs/BUSINESS_RULES_RRHH.md`.

**Prompt:** [03-personal-trabajadores.md](prompts/03-personal-trabajadores.md).

### 04. Ingresos y fichas: trabajo de RR.HH.

**Público:** Reclutamiento y RR.HH..

**Partes del manual:**

1. Identificar la bandeja actual de ingresos y su relación con Personal.
2. Preparar el acceso público o individual a la ficha según el flujo vigente.
3. Gestionar enlaces, vigencia y envío de correo donde exista la acción.
4. Revisar datos y archivos recibidos; observar y pedir subsanación.
5. Aprobar o agregar el ingreso y resolver el caso de contrato no firmado según la pantalla.
6. Regularizar fichas o enlaces existentes conservando el historial.

**Punto que requiere especial cuidado:** /personal/fichas/temporales apunta actualmente a PersonalIngresoController. Distinguir ingresos públicos con clave diaria de fichas individuales por token. No copiar el flujo antiguo solo por el nombre de la ruta.

**Práctica de validación:** Revisar un ingreso ficticio incompleto, observarlo y verificar cómo vuelve a la bandeja.

**Fuentes iniciales:** `app/Modules/Personal/Controllers/PersonalIngresoController.php`; `app/Modules/Personal/Controllers/PersonalFichaController.php`; `app/Modules/Personal/Controllers/PublicPersonalIngresoController.php`; `tests/Feature/PersonalIngresoPublicFlowTest.php`; `resources/views/personal`.

**Prompt:** [04-ingresos-fichas-rrhh.md](prompts/04-ingresos-fichas-rrhh.md).

### 05. Completar la ficha: postulante o trabajador

**Público:** Postulantes y trabajadores que reciben acceso a una ficha.

**Partes del manual:**

1. Reconocer cómo abrir el enlace o acceso recibido.
2. Completar datos por sección y revisar los campos obligatorios.
3. Seleccionar y cargar documentos legibles, foto, firma y huella cuando correspondan.
4. Revisar antes de enviar y reconocer la confirmación.
5. Corregir observaciones y reenviar cuando el flujo lo permita.
6. Resolver enlace vencido, clave incorrecta, archivo rechazado y envío incompleto desde computadora o celular.

**Punto que requiere especial cuidado:** No exigir una cuenta interna al flujo público si no corresponde. No prometer autoguardado ni recuperación de un borrador sin comprobarlo. Nunca publicar claves, tokens o enlaces reales en capturas.

**Práctica de validación:** Completar una ficha ficticia en celular y reconocer el comprobante de envío.

**Fuentes iniciales:** `app/Modules/Personal/Controllers/PublicPersonalFichaController.php`; `app/Modules/Personal/Controllers/PublicPersonalIngresoController.php`; `resources/views/ficha-public`; `tests/Feature/PublicPersonalIngresoMobileViewTest.php`.

**Prompt:** [05-ficha-trabajador.md](prompts/05-ficha-trabajador.md).

### 06. Documentos del trabajador

**Público:** RR.HH. y revisores documentales autorizados.

**Partes del manual:**

1. Abrir los documentos de un trabajador y revisar pendientes.
2. Cargar y consultar archivos según tipo.
3. Entender PENDIENTE, CARGADO, OBSERVADO, APROBADO y NO_APLICA.
4. Observar o aprobar con los permisos correspondientes.
5. Descargar documentos individuales o una selección y reconocer las carpetas del ZIP.
6. Identificar el contrato firmado y las evidencias de otros procesos sin confundir su finalidad.

**Punto que requiere especial cuidado:** Un archivo CARGADO no equivale a APROBADO. La documentación personal y los contratos son privados. No enseñar sustitución o eliminación de historial sin una acción vigente y autorizada.

**Práctica de validación:** Cargar un documento ficticio, revisarlo, observarlo o aprobarlo y descargarlo.

**Fuentes iniciales:** `app/Modules/Personal/Controllers/PersonalDocumentoController.php`; `resources/views/personal/documentos`; `app/Modules/Personal/Services/PersonalDocumentoDownloadService.php`; `docs/BUSINESS_RULES_RRHH.md`.

**Prompt:** [06-documentos-personal.md](prompts/06-documentos-personal.md).

### 07. Contratos y vencimientos

**Público:** RR.HH. y responsables autorizados de contratos.

**Partes del manual:**

1. Preparar datos del contrato y descargar formatos disponibles.
2. Subir el contrato firmado y comprobar la vigencia y situación laboral.
3. Consultar contratos actuales e históricos.
4. Trabajar con Vencimientos: filtros, fechas y decisiones pendientes.
5. Preparar renovación, renovar o registrar reingreso sin sobrescribir el contrato anterior.
6. Registrar no renovación, cierre, cese o anulación controlada cuando exista autorización.

**Punto que requiere especial cuidado:** Los contratos históricos o cerrados no se sobrescriben. Una renovación futura no debe desactivar el contrato vigente. Diferenciar editar datos, subir firmado y cambiar la situación laboral.

**Práctica de validación:** Resolver tres casos ficticios: primer contrato, renovación futura y no renovación al vencimiento.

**Fuentes iniciales:** `app/Modules/Personal/Controllers/PersonalContratoController.php`; `app/Modules/Personal/Controllers/PersonalContratoDatoController.php`; `app/Modules/Personal/Controllers/PersonalContratoFormatoController.php`; `app/Modules/Personal/Services/PersonalContratoService.php`; `resources/views/personal/contratos`.

**Prompt:** [07-contratos-vencimientos.md](prompts/07-contratos-vencimientos.md).

### 08. Habilitación minera

**Público:** RR.HH., SSOMA y responsables autorizados de habilitación.

**Partes del manual:**

1. Buscar trabajador, asignar mina y consultar requisitos.
2. Generar exámenes y registrar intentos, fechas, resultado, costo y evidencia.
3. Entender EN_PROCESO, HABILITADO, NO_HABILITADO y la siguiente acción.
4. Registrar NO_APLICA y gestionar vigencia, renovación y restricciones.
5. Revisar y confirmar convalidaciones según origen y destino.
6. Configurar exámenes, equivalencias y requisitos; importar Master con preview, resumen y confirmación.

**Punto que requiere especial cuidado:** La habilitación minera no cambia contratos ni situación laboral. El máximo de intentos es una referencia, incluso si aparece 3/2. Hay textos históricos contradictorios sobre propagación entre minas: verificar código y reglas recientes antes de describirla. Explicar que confirmar el Master puede reemplazar la configuración activa de requisitos.

**Práctica de validación:** Seguir un trabajador ficticio desde asignación hasta habilitación y otro con intento desaprobado.

**Fuentes iniciales:** `app/Modules/Personal/Controllers/PersonalMinaHabilitacionController.php`; `app/Modules/Personal/Services/PersonalMinaHabilitacionService.php`; `resources/views/personal/habilitacion-minera`; `docs/BUSINESS_RULES_RRHH.md`; `docs/HABILITACION_CARGA_MASIVA.md`.

**Prompt:** [08-habilitacion-minera.md](prompts/08-habilitacion-minera.md).

### 09. Citas EMO y control de cursos programados

**Público:** Responsables de programación, registro de resultados y seguimiento.

**Partes del manual:**

1. Distinguir programar una cita, registrar asistencia y registrar resultado.
2. Programar, reprogramar, anular o regularizar citas según permiso.
3. Registrar resultados EMO y el detalle de observaciones o restricciones.
4. Consultar cursos y citas programadas por fecha, mina, clínica y estado.
5. Exportar el control filtrado e interpretar su alcance.
6. Administrar clínicas o categorías y revisar la carga masiva de cursos/EMO si está disponible.

**Punto que requiere especial cuidado:** El Master no crea citas EMO. Varias minas solo comparten cita bajo las reglas vigentes del mismo examen y enlaces explícitos. El reporte de programados no es la asistencia operativa de un grupo.

**Práctica de validación:** Programar y reprogramar una cita ficticia, completarla y ubicarla en el control exportado.

**Fuentes iniciales:** `app/Modules/Personal/Services/EmoAppointmentService.php`; `app/Modules/Personal/Services/PersonalMinaScheduledControlService.php`; `app/Modules/Personal/Controllers/PersonalMinaScheduledControlExportController.php`; `resources/views/personal/habilitacion-minera`; `docs/HABILITACION_CARGA_MASIVA.md`.

**Prompt:** [09-citas-emo-control.md](prompts/09-citas-emo-control.md).

### 10. Bienestar y restricciones del personal

**Público:** Bienestar, RR.HH. y responsables autorizados.

**Partes del manual:**

1. Buscar trabajador y consultar bloqueos o restricciones.
2. Registrar el tipo, periodo, motivo y evidencia que permita el formulario.
3. Consultar descansos médicos, gestación, vacaciones u otros tipos realmente disponibles.
4. Actualizar o finalizar una restricción mediante acciones existentes.
5. Revisar historial y la información que afecta disponibilidad operativa.
6. Coordinar con RR.HH. u Operaciones ante un bloqueo.

**Punto que requiere especial cuidado:** Explicar el efecto real de cada tipo; no equiparar una restricción con cese ni suponer que todos los tipos bloquean de la misma manera. Usar casos ficticios sin datos médicos reales.

**Práctica de validación:** Registrar una restricción ficticia con fechas y verificar cómo se consulta y finaliza.

**Fuentes iniciales:** `app/Modules/Bienestar`; `resources/views/bienestar`; `tests/Feature/BienestarBloqueosTest.php`; `docs/BUSINESS_RULES_RRHH.md`.

**Prompt:** [10-bienestar.md](prompts/10-bienestar.md).

### 11. RQ Mina, paradas y plan operativo

**Público:** Operaciones, supervisión y responsables de requerimientos.

**Partes del manual:**

1. Buscar, crear y revisar una parada o requerimiento por mina y fechas.
2. Registrar necesidades de personal y enviar el requerimiento.
3. Crear o seleccionar planes y trabajar grupos, actividades SAIT, áreas y sectores.
4. Registrar cantidades por fecha o semana y turnos A/Día y B/Noche.
5. Registrar necesidades de transporte y consultar el tablero de la parada.
6. Editar, archivar o eliminar únicamente mediante controles autorizados y comprobar efectos en flujos relacionados.

**Punto que requiere especial cuidado:** La pantalla de importar plan operativo tiene la carga deshabilitada en la versión revisada: no redactar una importación funcional. Diferenciar cantidad planificada, personal asignado y ejecución real. Verificar los cambios locales antes de dar reglas definitivas de eliminación.

**Práctica de validación:** Crear una parada ficticia con un plan, dos actividades y necesidades de personal/transporte.

**Fuentes iniciales:** `app/Modules/RQMina`; `resources/views/rq-mina`; `docs/rq-mina-eliminacion.md`; `tests/Feature/RQMinaPlanManagementTest.php`; `tests/Feature/RQMinaDeletionSafetyTest.php`.

**Prompt:** [11-rq-mina.md](prompts/11-rq-mina.md).

### 12. RQ Proserge y asignación de personal

**Público:** RR.HH., reclutamiento y coordinación de operaciones.

**Partes del manual:**

1. Ubicar el requerimiento recibido de RQ Mina.
2. Entender puestos, cantidades solicitadas, asignadas y pendientes.
3. Buscar trabajadores disponibles y revisar los motivos de no disponibilidad.
4. Asignar personal a una posición con el periodo correspondiente.
5. Reemplazar, retirar o actualizar asignaciones mediante acciones disponibles.
6. Comprobar la cobertura y la disponibilidad de la asignación en Man Power.

**Punto que requiere especial cuidado:** La documentación antigua sobre ausencia de enlace con Man Power está desactualizada. No prometer que asignar aquí equivale a integrar un grupo diario, tener transporte o contar como asistencia.

**Práctica de validación:** Cubrir parcialmente un requerimiento ficticio y comprobar la asignación que puede usar Man Power.

**Fuentes iniciales:** `app/Modules/RQProserge`; `resources/views/rq-proserge`; `docs/rq-proserge-asignaciones.md`; `docs/man-power-planificacion.md`; `tests/Feature/RQProsergeApiTest.php`.

**Prompt:** [12-rq-proserge.md](prompts/12-rq-proserge.md).

### 13. Man Power y distribución diaria

**Público:** Coordinación de operaciones y responsables de grupos.

**Partes del manual:**

1. Seleccionar parada, plan, actividad SAIT, fecha y turno.
2. Crear o preparar el grupo diario con destino, horario y responsable.
3. Distribuir integrantes desde asignaciones activas de RQ Proserge.
4. Interpretar cantidad planificada, distribuida y diferencia.
5. Retirar, reubicar o cancelar conservando trazabilidad.
6. Copiar o pegar estructura entre días o SAIT y revisar exactamente el destino antes de confirmar.

**Punto que requiere especial cuidado:** La selección por defecto puede ser el siguiente día operativo. Un grupo pertenece a un solo SAIT. Copiar sobre otro destino puede reemplazar grupos vigentes de ese SAIT; no debe afectar otros SAIT. Verificar restricciones cuando ya existe asistencia.

**Práctica de validación:** Preparar dos grupos ficticios y comprobar día, turno, SAIT, responsable e integrantes antes de programarlos.

**Fuentes iniciales:** `app/Modules/ManPower`; `resources/views/man-power`; `docs/man-power-planificacion.md`; `docs/asistencia-ejecucion.md`; `tests/Feature/ManPowerApiTest.php`.

**Prompt:** [13-man-power.md](prompts/13-man-power.md).

### 14. Mi Asistencia: tomar asistencia del grupo

**Público:** Responsables de asistencia y usuarios con alcance ampliado autorizado.

**Partes del manual:**

1. Confirmar la cuenta, fecha, turno y grupo antes de marcar.
2. Consultar solo grupos propios o el alcance ampliado cuando corresponda.
3. Registrar presente, tardanza, ausencia y justificación según acciones visibles.
4. Usar lector de DNI o cámara y resolver integrante no encontrado.
5. Aplicar marcación masiva con revisión previa y entender el límite horario.
6. Revisar pendientes, registrar actividad o suceso y cerrar; utilizar la vista móvil cuando esté habilitada.

**Punto que requiere especial cuidado:** Mi Asistencia incluye registro del grupo, no solo consulta del propio trabajador. La hora de marcación la determina el servidor; después del límite no se fuerza PRESENTE. No inventar cámara obligatoria ni prometer disponibilidad de NO_CORRESPONDE en esta pantalla.

**Práctica de validación:** Tomar asistencia de un grupo ficticio con un presente, una tardanza y una justificación, y revisar antes del cierre.

**Fuentes iniciales:** `app/Modules/MiAsistencia/Controllers/MiAsistenciaPageController.php`; `resources/views/mi-asistencia`; `docs/asistencia-ejecucion.md`; `tests/Feature/MiAsistenciaWebTest.php`.

**Prompt:** [14-mi-asistencia.md](prompts/14-mi-asistencia.md).

### 15. Asistencias: control, cierre y reapertura

**Público:** Responsables autorizados de control de asistencia.

**Partes del manual:**

1. Buscar jornadas por fecha, mina, parada, grupo y responsable según filtros existentes.
2. Abrir el padrón y entender de dónde salen los integrantes.
3. Consultar y corregir estados con las acciones permitidas.
4. Identificar pendientes, ausencias automáticas y marcas existentes.
5. Cerrar y comprender los efectos sobre faltas y ejecución.
6. Reabrir con autorización, revisar las correcciones y cerrar de nuevo sin perder el historial.

**Punto que requiere especial cuidado:** El padrón sale de Man Power; los pasajeros de transporte no crean asistencia. Cerrar genera faltas solo para AUSENTE. Reabrir anula las faltas activas de ese cierre conservando eventos históricos. Verificar qué estados ofrece cada pantalla.

**Práctica de validación:** Revisar una asistencia ficticia cerrada, reabrirla con permiso y comprobar el efecto de un nuevo cierre.

**Fuentes iniciales:** `app/Modules/Asistencia`; `resources/views/asistencia`; `docs/asistencia-ejecucion.md`; `tests/Feature/AsistenciaApiTest.php`; `tests/Feature/AsistenciaFaltasWebTest.php`.

**Prompt:** [15-asistencias.md](prompts/15-asistencias.md).

### 16. Faltas y correcciones

**Público:** RR.HH. y responsables autorizados de incidencias de asistencia.

**Partes del manual:**

1. Buscar la falta y consultar fecha, origen, trabajador y asistencia relacionada.
2. Distinguir una ausencia pendiente de una falta generada al cierre.
3. Consultar motivo, estado y correcciones previas.
4. Corregir o justificar con los datos y motivos que requiera la acción.
5. Anular cuando corresponda y revisar el historial.
6. Comprobar el resultado en la asistencia y reportes relacionados.

**Punto que requiere especial cuidado:** No confundir corregir una falta con borrar historial ni con reapertura general de una jornada. Verificar cómo se registra la hora en regularizaciones históricas y qué efecto tiene cada acción.

**Práctica de validación:** Resolver una falta ficticia con sustento y comprobar el antes/después.

**Fuentes iniciales:** `app/Modules/Faltas`; `resources/views/faltas`; `docs/asistencia-ejecucion.md`; `tests/Feature/FaltasApiTest.php`; `tests/Feature/AsistenciaFaltasWebTest.php`.

**Prompt:** [16-faltas.md](prompts/16-faltas.md).

### 17. Evaluaciones y consulta de resultados

**Público:** Evaluadores autorizados, supervisión, residentes y gerencia según permiso.

**Partes del manual:**

1. Distinguir evaluación diaria, de supervisores y de residentes.
2. Identificar pendientes, personas evaluables y evaluaciones registradas.
3. Completar criterios, incidencias y observaciones; guardar y comprobar el resultado.
4. Explicar los requisitos vigentes de evaluación desde asistencia y el flujo directo si está expuesto.
5. Consultar historial propio o ampliado, promedios, comparación y Dashboard.
6. Importar históricos solo si existe acceso operativo y describir validaciones y resultados.

**Punto que requiere especial cuidado:** Diaria y residentes usan escala sobre 20; supervisores sobre 100. No mezclar los promedios como si fueran comparables. Verificar ausencia de autoevaluación, duplicados, permiso y vínculo del evaluador; separar flujos diarios desde asistencia y directos.

**Práctica de validación:** Completar una evaluación ficticia del tipo permitido y consultar su resultado con los mismos filtros.

**Fuentes iniciales:** `app/Modules/Evaluaciones`; `resources/views/evaluaciones`; `docs/evaluaciones.md`; `tests/Feature/EvaluacionDiariaDirectaTest.php`; `tests/Feature/EvaluacionesWebTest.php`.

**Prompt:** [17-evaluaciones.md](prompts/17-evaluaciones.md).

### 18. Logística: navegación, consultas y servicios

**Público:** Logística y responsables autorizados de recursos.

**Partes del manual:**

1. Entender las pestañas disponibles según permiso y conservar el contexto de filtros.
2. Usar Dashboard y revisar tallas, cobertura, vencimientos y entregas.
3. Consultar Herramientas y derivar su preparación a la guía 22.
4. Trabajar Servicios y alquileres: datos de unidad, documentos y recepción que ofrezca el formulario.
5. Interpretar Costos y facturación únicamente según sus funciones implementadas.
6. Acceder a EPP, Kardex y cesados por entregar usando las guías especializadas.

**Punto que requiere especial cuidado:** Logística integra nueve pestañas, varias del dominio EPP. La pestaña Costos y facturación no demuestra que exista un sistema contable completo. Distinguir necesidad de transporte, datos logísticos y servicio concreto.

**Práctica de validación:** Filtrar una parada ficticia, localizar sus necesidades y revisar una unidad o documento disponible.

**Fuentes iniciales:** `app/Modules/Logistica`; `resources/views/logistica/index.blade.php`; `docs/transporte-operativo.md`; `tests/Feature/LogisticaEppIntegrationTest.php`.

**Prompt:** [18-logistica.md](prompts/18-logistica.md).

### 19. EPP: entregas, cambios, devoluciones y Kardex

**Público:** Responsables de entrega de EPP y trabajadores que firman.

**Partes del manual:**

1. Buscar al trabajador y revisar ítems, cantidades y saldos.
2. Preparar entrega o cambio y revisar el resumen antes de firmar.
3. Registrar firma y comprobar que la operación quedó confirmada.
4. Preparar devoluciones parciales o completas y comprobar los saldos.
5. Consultar vencimientos, cesados por entregar, Kardex, constancias y Excel.
6. Gestionar pérdida, corrección, compensación o excepción únicamente desde sus acciones autorizadas.

**Punto que requiere especial cuidado:** En Entregas y cambios, registrar o cerrar prepara la revisión; la firma confirma el movimiento. Este flujo no exige inventario por almacén. Conservar evidencia de origen en devoluciones y no enseñar edición destructiva de historial firmado.

**Práctica de validación:** Preparar una entrega ficticia con varios ítems, firmarla, devolver parcialmente y comprobar Kardex y saldo.

**Fuentes iniciales:** `app/Modules/Epps`; `resources/views/epps`; `resources/views/logistica/index.blade.php`; `docs/EPP_FIRMA_OPERATIVA.md`; `tests/Feature/EppExistingWorkflowTest.php`.

**Prompt:** [19-epp-operacion-diaria.md](prompts/19-epp-operacion-diaria.md).

### 20. EPP: catálogo e inventario por almacén

**Público:** Administradores de catálogo y responsables de almacén con permisos específicos.

**Partes del manual:**

1. Consultar catálogo e identificación de ítems y características realmente configurables.
2. Distinguir catálogo, saldo del trabajador y existencia de un almacén.
3. Consultar almacenes y existencias del alcance permitido.
4. Registrar apertura o ajuste mediante revisión y confirmación.
5. Preparar entregas y devoluciones del flujo con inventario.
6. Consultar movimientos y tramitar correcciones o excepciones permitidas.

**Punto que requiere especial cuidado:** /epps/inventario es un flujo distinto del registro habitual de Entregas y cambios. No exigir una apertura de almacén para todas las entregas ni conceder inventario a quien solo puede operar EPP diario.

**Práctica de validación:** Revisar una existencia ficticia, registrar un ajuste autorizado con motivo y comprobar el movimiento.

**Fuentes iniciales:** `app/Modules/Epps/Controllers/EppInventoryPageController.php`; `app/Modules/Epps/Services`; `resources/views/epps`; `docs/EPP_INVENTARIO.md`; `docs/EPP_AUTORIZACION.md`.

**Prompt:** [20-epp-inventario.md](prompts/20-epp-inventario.md).

### 21. Transporte operativo

**Público:** Logística y responsables autorizados de transporte.

**Partes del manual:**

1. Distinguir transporte requerido en RQ Mina de un servicio concreto.
2. Elegir contexto de parada, plan, fecha, turno y tramo.
3. Crear un servicio con los datos que realmente ofrece la pantalla.
4. Consultar unidad, capacidad, ocupación y pendientes.
5. Agregar pasajeros provenientes de Man Power y confirmar solo si se cumplen los requisitos.
6. Identificar datos faltantes o acciones no disponibles y derivarlos al responsable.

**Punto que requiere especial cuidado:** La pantalla revisada ofrece crear, confirmar y agregar pasajero. El backend también contempla otras acciones; no inventar botones para editar, copiar, retirar o reubicar. Verificar el recorrido para completar placa/conductor/capacidad si el formulario no los ofrece. NO_ABORDO está reservado para una etapa futura.

**Práctica de validación:** Ubicar un servicio ficticio, revisar requisitos de confirmación y agregar un pasajero válido.

**Fuentes iniciales:** `app/Modules/Transporte`; `resources/views/transporte/planificacion.blade.php`; `docs/transporte-operativo.md`; `tests/Feature/TransporteApiTest.php`.

**Prompt:** [21-transporte.md](prompts/21-transporte.md).

### 22. Herramientas por parada

**Público:** Supervisores, responsables de grupos y Logística.

**Partes del manual:**

1. Abrir la parada y seleccionar el grupo correspondiente.
2. Preparar la lista por grupo con ítem, cantidad y observaciones.
3. Usar sugerencias del catálogo y revisar importaciones de formato si están disponibles.
4. Guardar borrador, enviar y comprobar estado o confirmación del pedido.
5. Actualizar atención o pedido según el rol y la pantalla.
6. Consultar seguimiento y generar recordatorios solo cuando corresponda.

**Punto que requiere especial cuidado:** Distinguir guardar de enviar y de confirmar atención. Un recordatorio no es un pedido atendido. Explicar en qué momento se muestra cada acción y quién puede ejecutarla.

**Práctica de validación:** Preparar y enviar una lista ficticia, después comprobar su recepción o estado.

**Fuentes iniciales:** `app/Modules/ParadaHerramientas`; `resources/views/parada-herramientas`; `routes/web.php`; `tests/Feature/ParadaHerramientaServiceTest.php`.

**Prompt:** [22-herramientas-parada.md](prompts/22-herramientas-parada.md).

### 23. Catálogos

**Público:** Administradores autorizados de datos maestros.

**Partes del manual:**

1. Entrar al hub y distinguir minas, talleres y oficinas.
2. Consultar, crear y actualizar registros según las acciones disponibles.
3. Entender qué campos alimentan otros módulos.
4. Inactivar o tramitar eliminación solo mediante controles permitidos.
5. Consultar paraderos únicamente si existe una ruta y acceso operativo comprobados.
6. Identificar qué catálogos pertenecen a Personal, Habilitación o EPP y abrir su guía específica.

**Punto que requiere especial cuidado:** Paraderos tiene vistas de consulta, pero no tarjeta en el hub ni CRUD web equivalente al de otros catálogos. No inventar mantenimiento de todos los maestros desde una sola pantalla. Las acciones sobre minas pueden afectar procesos relacionados.

**Práctica de validación:** Localizar un registro ficticio y explicar cómo corregirlo sin crear un duplicado.

**Fuentes iniciales:** `app/Modules/Catalogos`; `resources/views/catalogos`; `resources/views/catalogos/index.blade.php`; `routes/web.php`.

**Prompt:** [23-catalogos.md](prompts/23-catalogos.md).

### 24. Administración de usuarios

**Público:** Administradores autorizados de cuentas.

**Partes del manual:**

1. Buscar, crear y consultar cuentas.
2. Vincular al trabajador y asignar roles según el formulario vigente.
3. Actualizar datos y activar o desactivar cuentas.
4. Administrar el alcance por mina sin confundirlo con habilitación del trabajador.
5. Restablecer contraseña y configurar preferencias de notificaciones si existe permiso.
6. Verificar el acceso usando un perfil de prueba con las capacidades esperadas.

**Punto que requiere especial cuidado:** No confundir cuenta con trabajador ni alcance de mina con habilitación minera. Preferencias de notificación no conceden permisos. Explicar controles de eliminación sin proponer borrar auditoría.

**Práctica de validación:** Preparar una cuenta ficticia con acceso limitado y comprobar sus pantallas y acciones.

**Fuentes iniciales:** `app/Modules/Seguridad`; `resources/views/seguridad/usuarios`; `app/Support/Rbac/PermissionCatalog.php`; `tests/Feature/WebPermissionMiddlewareTest.php`; `tests/Feature/UsuarioNotificationTest.php`.

**Prompt:** [24-usuarios.md](prompts/24-usuarios.md).

### 25. Roles, permisos y alcance

**Público:** Administradores autorizados de seguridad.

**Partes del manual:**

1. Consultar, crear, duplicar y editar roles según acciones disponibles.
2. Entender Ver, Dashboard y cada permiso de acción independiente.
3. Distinguir rol principal, roles adicionales y roles activos/inactivos.
4. Asignar el mínimo acceso operativo y revisar el alcance de mina.
5. Guardar la matriz completa y comprobar lo que el usuario realmente puede ver y hacer.
6. Documentar excepciones administrativas existentes y mantener un registro de cambios.

**Punto que requiere especial cuidado:** Los checks son independientes; lo ausente en el formulario puede guardarse como false. Otro rol activo puede seguir concediendo un permiso. GERENTE no equivale a acceso total por su nombre. El alcance por mina no concede por sí solo marcar o cerrar asistencia.

**Práctica de validación:** Configurar un rol de prueba que consulte un módulo sin poder escribir y comprobar ambos resultados.

**Fuentes iniciales:** `app/Modules/Seguridad/Services/RoleManagementService.php`; `app/Support/Rbac/PermissionCatalog.php`; `app/Support/Rbac/PermissionMatrix.php`; `resources/views/seguridad/roles`; `tests/Feature/RolePermissionCheckboxTest.php`.

**Prompt:** [25-roles-permisos.md](prompts/25-roles-permisos.md).

### 26. Notificaciones y seguimiento de avisos

**Público:** Usuarios con acceso a notificaciones; administradores en un anexo.

**Partes del manual:**

1. Abrir la campana y reconocer pendientes, prioridad y fecha.
2. Consultar un aviso y abrir la tarea de origen.
3. Marcar como leído, marcar todos o archivar si el usuario puede actualizar.
4. Entender la diferencia entre leer un aviso y resolver la tarea.
5. Reconocer por qué un aviso o una acción puede dejar de estar disponible.
6. Configurar preferencias únicamente donde esté implementado y con el permiso correspondiente.

**Punto que requiere especial cuidado:** Abrir un aviso no equivale automáticamente a marcarlo leído ni a resolver la tarea. Respetar permisos de origen y de actualización. No prometer mensajes por correo, WhatsApp u otros canales sin evidencia.

**Práctica de validación:** Abrir un aviso ficticio, revisar la tarea de origen y marcarlo o archivarlo sin confundirlo con tarea resuelta.

**Fuentes iniciales:** `app/Modules/Notificaciones`; `resources/views/partials/header.blade.php`; `app/Modules/Seguridad`; `tests/Feature/NotificationAuthorizationTest.php`; `tests/Feature/NotificationUserPreferencesTest.php`.

**Prompt:** [26-notificaciones.md](prompts/26-notificaciones.md).

## 6. Trabajo que se repite en cada guía

| Paso | Trabajo | Entregable o comprobación |
|---|---|---|
| 1. Inventario | Conciliar cada ruta con una pantalla, un control, una dependencia técnica o un permiso. Leer Blade, componentes, JavaScript y ramas condicionales. | `BOTONES_Y_CONTROLES.md` con pantalla, etiqueta, permiso, estado, resultado esperado y comprobación. |
| 2. Casos de demostración | Preparar registros ficticios y perfiles de consulta/operación adecuados. | Casos normales, pendientes y bloqueados; entorno aislado identificado. |
| 3. Borrador | Escribir cada tarea con entrada, datos necesarios, pasos, resultado y errores. | MANUAL.md y GUIA_RAPIDA.md. |
| 4. Capturas | Recorrer con Playwright escritorio y celular. Abrir menús, pestañas, modales y filas. Comprobar permisos, estados, confirmación, cancelación y error cuando apliquen. | Capturas legibles de cada control o grupo visible y su resultado. Registrar escenario, dimensiones, figura y comprobación. |
| 5. Revisión operativa | El área comprueba estados, decisiones, responsabilidades y efectos. | Correcciones aplicadas y dudas resueltas. |
| 6. Prueba de comprensión | Una persona nueva realiza la práctica usando solo el manual. | Observaciones concretas y pasos corregidos. |
| 7. Maquetación | Producir Word y PDF con membrete y composición CDPERU. Incorporar índice, figuras y referencias. | Revisar cada página renderizada y la correspondencia entre leyenda, captura y procedimiento. |
| 8. Publicación | Asignar versión y distribuir al público correspondiente. | Registro de versión, fecha, responsables y medio de acceso. |

### Verificación de cobertura

El [inventario de rutas](INVENTARIO_RUTAS.csv) contiene 518 entradas al 30 de noviembre de 2026, con 412 web operativas, 103 API y 3 recursos web. Se reproduce desde la raíz con `node docs/manuales-usuario/herramientas/inventario-rutas.cjs`. Una ruta puede servir a varios controles y algunos actúan solo en el navegador. En cada escenario, contrastar los controles observados en el DOM con las ramas de Blade y JavaScript.

- [ ] Registrar controles por estado y permiso, incluidos los que aparecen al seleccionar una fila, abrir **Acciones**, confirmar, cancelar o desplazar la pantalla.
- [ ] Verificar teclas relevantes, etiquetas de iconos, filtros, pestañas, paginación, importación, exportación, descargas y mensajes cuando existan.
- [ ] Anotar la guía y la figura para controles compartidos. Vincular cada botón de módulo a una figura en que se lea o a un acercamiento.
- [ ] Registrar cualquier rama pendiente, la evidencia faltante y quién puede validarla. Cerrar una guía exige resolver todas las filas aplicables.
- [ ] Comparar las imágenes con el Word y el PDF, validar la versión de capacitación y registrar la revisión de publicación.

## 7. Paquetes por público

| Público | Paquete recomendado |
|---|---|
| Postulantes y trabajadores que completan ficha | 05; instrucciones de acceso propias de esa ficha. |
| Usuarios generales | 00, 01, 02 y 26 según acceso. |
| RR.HH. y reclutamiento | 03, 04, 06, 07, 08, 09, 10 y 12 según responsabilidad. |
| Supervisor o responsable diario | 11 en consulta, 13, 14, 17 y 22 según responsabilidad. |
| Control de asistencia e incidencias | 14, 15, 16 y 17 según permiso. |
| Logística y almacén | 18, 19, 20, 21 y 22; consulta de 11 y 13 cuando corresponda. |
| Administrador autorizado | 23, 24 y 25; anexos administrativos de los módulos que gestione. |
| Gerencia o consulta | 01 y secciones de consulta/reportes de los módulos autorizados. |

No entregar las instrucciones de administración o cambios sensibles como parte de una guía rápida general.

## 8. Límites y comprobaciones detectados

La planificación toma como base las rutas, vistas, servicios, pruebas y documentación locales. El [registro de avance](ESTADO_GUIAS.md) indica qué recorridos se comprobaron y qué guías requieren actualización. La correspondencia con el despliegue se revisará antes de distribuir cada guía.

| Tema | Qué debe cuidarse al redactar |
|---|---|
| Inicio y Dashboard | La vista actual enlaza a tableros web. Revisar las variantes de permisos y volver a capturar la guía 01. |
| Perfil | Consulta de datos, alcance por mina, habilitación del trabajador y resumen de evaluaciones diarias. |
| Ingresos y fichas | Conviven acceso público con clave y ficha por token; el nombre histórico “temporales” ya no basta para identificar la pantalla actual. |
| Importaciones | El Master minero y el importador general de Personal tienen comportamientos diferentes. Verificar preview, efectos, resumen y recuperación en cada caso. |
| Habilitación minera | Hay textos de distintas fechas sobre propagación y convalidación. Resolver el conflicto contra el comportamiento vigente antes de publicar. |
| RQ Mina | La pantalla de importación de plan tiene el selector de archivo deshabilitado. No documentarla como una importación utilizable. |
| RQ Proserge / Man Power | Existe una cadena actual de asignación trazable. Un texto antiguo que afirma ausencia de enlace no debe trasladarse al manual. |
| Mi Asistencia | Incluye tomar asistencia de grupos según responsabilidad y permisos; no describirla únicamente como consulta personal. |
| Asistencia | Horario, marcas, cierre y reapertura tienen efectos sobre faltas y ejecución. Mostrar ejemplos antes/después. |
| Evaluaciones | Separar tipos y escalas, autoría y permisos. Verificar el flujo directo además del que nace de asistencia cerrada. |
| Logística / EPP | Las pestañas integran varios procesos; el inventario por almacén no es un requisito general de Entregas y cambios. |
| Transporte | Los servicios de backend exceden las acciones de la pantalla actual. Mostrar únicamente recorridos accesibles y pendientes explícitos. |
| Catálogos | Paraderos no ofrece el mismo recorrido desde el hub ni el mismo mantenimiento web que minas, talleres u oficinas. |
| Seguridad | Nombre del rol, permiso de Dashboard, permiso de acción, alcance por mina y preferencias son conceptos distintos. |
| Notificaciones | Abrir, leer, archivar y resolver la tarea de origen son acciones diferentes. |

Las diferencias técnicas se registran para el autor en EVIDENCIAS.md. El usuario recibe una explicación práctica y una derivación concreta cuando corresponda.

## 9. Correspondencia con módulos del repositorio

| Módulo técnico | Guías |
|---|---|
| Auth | 00 |
| Dashboard y pantalla Inicio | 01; los tableros específicos se documentan en su proceso si tienen acceso web comprobado. |
| Perfil | 02 |
| Personal | 03, 04, 05, 06, 07, 08 y 09 |
| Bienestar | 10 |
| RQMina | 11 |
| RQProserge | 12 |
| ManPower | 13 |
| MiAsistencia | 14 |
| Asistencia | 15 |
| Faltas | 16 |
| Evaluaciones | 17 |
| Logistica | 18 |
| Epps | 19 y 20 |
| Transporte | 21 |
| ParadaHerramientas | 22 |
| Catalogos | 23 |
| Seguridad | 24 y 25 |
| Notificaciones | 26 |
| System | Health y scope-check son interfaces técnicas. Su diagnóstico corresponde al soporte técnico; la guía 00 solo enseña al usuario a reportar el problema. |

No se crean manuales independientes de contabilidad, costos corporativos u otras áreas solo porque aparezcan en el contexto de la empresa. Su alcance se incorpora cuando haya un flujo web implementado y comprobable.

## 10. Organización de archivos

- PLAN_MAESTRO.md: alcance, orden, inventario y criterios.
- ESTANDAR_REDACCION.md: formato y exigencias comunes.
- ESTADO_GUIAS.md: avance, entregables y revisiones.
- INVENTARIO_RUTAS.csv: referencia técnica por guía.
- herramientas/: inventario y recorridos de captura reproducibles.
- PROMPTS.md: acceso a los 27 prompts.
- prompts/CODIGO-NOMBRE.md: solicitud independiente de una guía.
- integral/capitulos/: fuentes de la edición integral, desde acceso hasta soporte técnico.
- guias/CODIGO-NOMBRE/: fuentes y evidencia de manuales individuales producidos antes de integrar la edición.
- outputs/manuales-usuario/CODIGO-NOMBRE/: Word, PDF y otros entregables generados, desde la raíz del proyecto.

## 11. Cierre y mantenimiento

Cada guía se publica al cumplir el estándar. Se registra versión del manual, fecha, versión del sistema, perfil comprobado, responsable de revisión operativa y pendientes conocidos.

Ante cambios de botones, campos, permisos, estados o efectos de una operación, revisar las guías relacionadas antes de reutilizarlas en capacitación. El historial editorial debe indicar qué cambió y a quién afecta.

La secuencia de entregas y revisiones pendientes se mantiene en el [registro de avance](ESTADO_GUIAS.md).
