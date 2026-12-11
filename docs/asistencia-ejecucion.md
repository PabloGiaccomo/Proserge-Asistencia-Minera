# Asistencia y ejecucion real

## Lecturas del padron y de Faltas

La sincronizacion de asistencia reutiliza las marcas previamente bloqueadas,
indexadas por distribucion y trabajador. Una marca antigua sin distribucion se
adopta una sola vez; se conservan la marca manual, sus datos y las escrituras
Eloquent. La lista de columnas se consulta una vez por sincronizacion, sin
cache persistente que oculte cambios de esquema entre peticiones.

Faltas pagina el detalle en SQL por fecha e ID descendentes. Los indicadores
de estados, tendencia, trabajadores y destinos incluyen todo el periodo y
alcance filtrados. Para calcularlos se recorren columnas resumidas, conservando
las reglas historicas de agrupacion; no se hidrata todo el detalle como modelos.
La memoria del driver y el tiempo del recorrido aun dependen del volumen.

## Objetivo

La asistencia deja de depender solo de `grupo_trabajo_id + trabajador_id` y
empieza a conservar la distribucion exacta de Man Power mediante
`grupo_trabajo_detalle_id`.

Esto permite reconstruir que integrante asistio, que asignacion de RQ Proserge
cubrio, en que grupo diario estuvo, que puesto cubria y como impacta en la
ejecucion real del plan operativo.

## Relacion operativa

Al restaurar respaldos antiguos, comprobar tambien las columnas del esquema,
no solo el historial de migraciones. Los scripts `setup/004_destino_operativo.sql`
y `setup/005_faltas_gestion.sql` no estaban cubiertos completamente por Laravel.
La migracion `2026_08_31_000100_repair_attendance_destination_schema` agrega solo
los campos faltantes de destino y gestion de faltas, sin borrar registros ni
reescribir destinos historicos. Los errores SQL de Mi Asistencia se registran
internamente y se muestran al usuario como un mensaje operativo sin datos SQL.

Flujo:

1. RQ Mina define parada, plan, grupos operativos, actividades y cantidades.
2. RQ Proserge asigna personal a requerimientos.
3. Man Power crea grupos diarios y distribuye integrantes.
4. Asistencia crea el padron desde `grupo_trabajo_detalle`.
5. La ejecucion real se calcula desde asistencia y actividades principales.

El padron valido sale exclusivamente de Man Power. Transporte no crea personal
de asistencia ni aumenta el real.

## Padron

Al abrir, marcar, cerrar o sincronizar asistencia, el sistema revisa los
integrantes activos del grupo:

- pertenecen al `grupo_trabajo`;
- tienen distribucion activa `ASIGNADO`;
- no estan retirados, reubicados ni cancelados;
- conservan snapshots de puesto, posicion y tipo.

Cada `asistencia_detalle` nuevo guarda:

- `grupo_trabajo_detalle_id`;
- `rq_proserge_detalle_id`;
- `trabajador_id`;
- `puesto_snapshot`;
- `posicion_asignacion_snapshot`;
- `tipo_asignacion_snapshot`;
- `estado_distribucion_snapshot`;
- usuario y fecha de marcacion.

Las asistencias historicas sin `grupo_trabajo_detalle_id` siguen visibles como
legacy y pueden vincularse con el comando de backfill si hay una unica
coincidencia segura.

## Estados

Estados validos:

- `PRESENTE`: cuenta como real.
- `TARDANZA`: cuenta como real y se contabiliza aparte.
- `AUSENTE`: no cuenta como real y puede generar falta al cierre.
- `JUSTIFICADO`: no cuenta como presencia y no genera falta.
- `NO_CORRESPONDE`: no cuenta como presencia ni genera falta.

`JUSTIFICADO` y `NO_CORRESPONDE` exigen motivo u observacion.

## Horario y ausencias automaticas

- El limite es la fecha del grupo y su `horario_salida`, en `app.display_timezone`.
  No hay tolerancia adicional: despues de ese instante se rechaza `PRESENTE`
  en marcaciones individuales y masivas, aunque el cliente envie otra hora.
- `asistencia:ausentes-por-horario` corre cada minuto con el scheduler Laravel.
  Tambien se sincroniza al consultar Mi Asistencia; la pantalla consulta el
  estado cada 10 segundos sin cerrar la camara ni recargar el formulario.
- El barrido solo procesa grupos `PROGRAMADO` de la fecha local actual.
  No hace backfill de dias anteriores ni modifica grupos futuros, cancelados
  o asistencias cerradas.
- Solo los pendientes pasan a `AUSENTE`: conserva todas las marcas existentes.
  Los registros del padron con ausencia inicial, hora cero, origen `SISTEMA`
  y sin fecha/usuario de marcacion se presentan como pendientes hasta el limite.
- La ausencia automatica guarda origen `SISTEMA`, fecha y motivo; no inventa
  un usuario responsable. No genera faltas hasta el cierre.
- Una llegada por lector despues del limite queda `TARDANZA`. Una lectura
  repetida no altera `PRESENTE`, `TARDANZA` ni `JUSTIFICADO` existentes.
  El responsable puede cambiar una ausencia a tardanza o justificarla con motivo.
- El servidor determina la hora de las nuevas marcas. No cambia las existentes.
- Los formularios de marcacion individual y masiva no muestran una hora
  editable: siempre registran la hora del servidor. Solo la regularizacion
  historica de una falta permite declarar la hora que corresponde.
- Para funcionar sin pantallas abiertas, el servidor debe ejecutar
  `php artisan schedule:run` cada minuto, como indica `OPERACION_DESPLIEGUE.md`.
  No se ejecuto este barrido sobre datos reales durante la implementacion.

Archivos de esta implementacion:

- `app/Modules/Asistencia/Services/AsistenciaHorarioService.php`
- `app/Modules/Asistencia/Services/AsistenciaService.php`
- `app/Models/AsistenciaDetalle.php`
- `app/Modules/Asistencia/Resources/AsistenciaGrupoResource.php`
- `app/Modules/MiAsistencia/Controllers/MiAsistenciaPageController.php`
- `app/Console/Commands/AsistenciaAusentesPorHorarioCommand.php`
- `routes/web.php`
- `routes/console.php`
- `resources/views/mi-asistencia/show.blade.php`
- `tests/Feature/MiAsistenciaWebTest.php`
- `tests/Feature/AsistenciaApiTest.php`
- `tests/JavaScript/attendance-schedule.test.mjs`
- `docs/asistencia-ejecucion.md`

Validacion: pruebas web/API en base aislada, reloj controlado, repeticion del
comando, preservacion de marcas, permisos, horario exacto y turno nocturno;
pruebas JavaScript de lector continuo y refresco; compilacion Blade y revision
visual con datos ficticios en 390x844 y 1440x900. Pendiente: camara fisica y
verificacion del scheduler en el servidor de despliegue. Sin subida al FTP.

## Cierre y reapertura

El cierre:

- bloquea el encabezado y revalida su estado dentro de la transaccion, por lo
  que una solicitud simultanea u obsoleta no puede volver a cerrarlo;
- completa el padron faltante desde distribuciones activas;
- marca ausentes automaticos cuando corresponda;
- genera faltas solo por `AUSENTE`;
- no genera faltas por `PRESENTE`, `TARDANZA`, `JUSTIFICADO` ni
  `NO_CORRESPONDE`;
- recalcula la proyeccion de ejecucion.

La reapertura:

- bloquea el mismo encabezado y revalida que siga cerrado;
- cambia el encabezado a `REGISTRADO`;
- anula solo faltas activas generadas por esa asistencia y registra el usuario
  que realizo la anulacion;
- sincroniza el padron;
- recalcula la ejecucion.

No existe una unicidad permanente sobre `faltas.asistencia_detalle_id`: despues
de una reapertura, un nuevo cierre puede generar otro evento historico para el
mismo detalle. La serializacion del encabezado evita duplicados dentro de cada
ciclo sin borrar ese historial.

## Actividad principal

Un integrante puede tener una actividad principal en
`grupo_trabajo_detalle_actividades`.

Reglas:

- maximo una actividad principal por integrante;
- la actividad debe pertenecer al grupo diario;
- si el grupo tiene una sola actividad, se puede asignar automaticamente;
- si tiene varias, no se infiere;
- un presente sin actividad cuenta para el grupo, pero no para una actividad.

## Ejecucion real

La proyeccion `parada_ejecucion_resumen` es recalculable y no reemplaza la
asistencia ni Man Power como fuente primaria.

Metricas:

- planificado;
- programado;
- presentes;
- tardanzas;
- ausentes;
- justificados;
- no corresponde;
- pendientes de marcacion;
- titulares, suplentes, adicionales y sin clasificar presentes;
- personal sin actividad;
- brechas plan/programado/real;
- porcentajes de programacion, asistencia y cumplimiento real.

Los porcentajes pueden superar 100% para evidenciar exceso operativo.

## REAL legacy

No se sobrescriben:

- `real`;
- `real_turno_a`;
- `real_turno_b`.

La ejecucion calculada se mantiene separada como proyeccion desde asistencia.
Una futura iteracion puede decidir como mostrar `REAL CALCULADO` frente a
`REAL MANUAL LEGACY` en el dashboard final.

## Comandos

Backfill historico seguro:

```bash
php artisan asistencia:backfill-distribuciones --dry-run
php artisan asistencia:backfill-distribuciones
```

Recalculo de ejecucion:

```bash
php artisan parada:recalcular-ejecucion --dry-run
php artisan parada:recalcular-ejecucion
php artisan parada:recalcular-ejecucion --rq-mina={id}
php artisan parada:recalcular-ejecucion --plan={id}
```

No ejecutar estos comandos sobre produccion sin backup, ventana operativa y
revision previa.

## API

Endpoints agregados:

- `GET /api/v1/asistencia/ejecucion`
- `POST /api/v1/asistencia/grupos/{grupoId}/sincronizar-padron`
- `POST /api/v1/asistencia/grupos/{grupoId}/integrantes/{detalleId}/actividad-principal`

Los endpoints existentes de marcacion siguen aceptando `personal_id` de forma
legacy, pero la forma recomendada es usar `asistencia_detalle_id` o
`grupo_trabajo_detalle_id`.

## Limitaciones pendientes

- El dashboard final de parada no se construyo en esta iteracion.
- No se normalizaron los turnos de `rq_mina_actividad_turnos`.
- No se eliminaron columnas legacy.
- No se ejecuto backfill real.

## Dashboard operativo de asistencia y faltas

La vista web de Asistencia consume datos reales de grupos, distribuciones y
marcaciones. El periodo predeterminado es el mes actual y puede filtrarse por
fechas, turno, estado, mina, supervisor o texto. Presenta cobertura, presentes,
ausentes, tardanzas, pendientes de marcacion, cierre de grupos, evolucion diaria
y comparacion por mina. La tabla operativa enlaza al detalle del grupo.

Las vistas web de detalle, marcacion individual y marcacion masiva usan
`AsistenciaService` y `AsistenciaGrupoResource`; ya no simulan resultados ni
usan nombres de campos antiguos. Cerrar y reabrir pasan por las mismas reglas
transaccionales de la API.

Faltas incorpora filtros, indicadores, tendencia, reincidencias, contexto del
trabajador y destino, y diferencia el origen automatico desde Asistencia del
registro manual. Corregir exige motivo y actualiza la asistencia origen; anular
exige motivo y conserva el registro historico.

La correccion bloquea la falta y su detalle de asistencia en una sola
transaccion. Solo una falta `ACTIVA` puede corregirse: una falta `CORREGIDA` no
admite una segunda correccion ni permite sobrescribir motivo, actor, fecha u
hora previos. El detalle queda como `PRESENTE`, con actor y fecha de marcacion,
y con `CORRECCION_FALTA` como origen auditable.

Validacion de esta vista:

- pruebas web, API y Mi Asistencia: 39 casos y 192 aserciones;
- compilacion Blade y Vite;
- revision visual en 1440x900 y 390x844 sin desborde de pagina.
# Mi Asistencia y responsables de Man Power

- La cuenta operativa se vincula al trabajador mediante `usuarios.personal_id`.
- El responsable de cada grupo se toma de `grupo_trabajo.supervisor_id`, asignado desde Man Power.
- Con acceso normal a `mi_asistencia`, un usuario solo puede listar, abrir y registrar los grupos donde ambos identificadores coinciden.
- La acción `mi_asistencia.ver_todas_asistencias` habilita la consulta de grupos dentro del alcance de minas del usuario.
- En grupos ajenos, `asistencias.registrar` habilita las marcas individuales y masivas, y `asistencias.cerrar` habilita el cierre. Los roles con alcance global siguen sujetos a sus permisos de acción. El responsable del grupo conserva ambas acciones con `mi_asistencia.ver`.
- Para registrar o cerrar se requiere una identidad vinculada a la cuenta, un responsable del grupo o un responsable del encabezado. Si falta, se puede consultar el grupo y se indica cómo resolver la asignación.
- **Mi Marca** permite filtrar por fecha y turno. Abre el único grupo disponible o pide elegirlo si hay varios. La marca propia requiere permiso de registro, una cuenta vinculada, un detalle propio activo y una asistencia abierta. El servidor determina si corresponde presente o tardanza. Para gestionar integrantes se abre el detalle del grupo.
- Si la respuesta de la marca se pierde, Mi Marca verifica el estado del detalle propio antes de permitir otro intento. Los errores conservan la fecha, el turno y el grupo en la URL de la pantalla.
- Toda marcación real se guarda en `asistencia_encabezado` y `asistencia_detalle`, incluyendo usuario y fecha de registro; no se usa almacenamiento local del navegador.

## Concurrencia y corrección de faltas

- Las marcas individuales y masivas, el cierre, la reapertura y el barrido por horario usan una transacción por grupo. Adquieren primero el bloqueo de `grupo_trabajo`, después el encabezado y los detalles, antes de escribir las faltas y sus proyecciones.
- Al recuperar el bloqueo se comprueban la autorización vigente, el estado del grupo y las distribuciones activas. Si el cierre se completó antes, la marca se rechaza y conserva la falta generada.
- Corregir una falta con asistencia vinculada al grupo actualiza el detalle, la falta y el resumen de ejecución en una sola transacción. Un fallo al guardar el resumen revierte la corrección. Para asistencias históricas sin grupo se conserva el registro de origen.
