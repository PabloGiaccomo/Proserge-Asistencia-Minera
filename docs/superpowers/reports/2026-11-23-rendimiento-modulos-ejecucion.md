# Correcciones de rendimiento por modulos

Fecha: 2026-11-23. Continuacion del plan
`docs/superpowers/plans/2026-11-23-revision-rendimiento-modulos.md`.
Correcciones locales desarrolladas preservando los cambios previos del checkout.
El lote de 19 archivos de rendimiento se publico por FTPS el 2026-11-25;
ver `2026-11-25-rendimiento-ftps-publicado.md` para hashes, respaldo y limites.

Actualizacion 2026-11-25: cierre de Faltas y validacion integrada de los lotes.

## Correcciones verificadas

| Modulo o flujo | Causa reproducida | Correccion y evidencia |
|---|---|---|
| Man Power, lote anterior | Cinco agregaciones adicionales por parada | 54 consultas para 10 paradas antes; 7 para 1/10/100 despues. Reporte propio `2026-11-23-rendimiento-manpower.md` |
| Asistencia / Mi Asistencia | Busquedas por integrante, personal lazy y lecturas repetidas de columnas | Mapas desde las marcas ya bloqueadas, personal precargado y columnas locales a la llamada. Con 8 integrantes: lecturas de asistencia 18 a 2 al crear, 9 a 2 al sincronizar; metadatos 104 a 1 y 40 a 1. Escrituras Eloquent, marcas manuales y cierres conservados |
| RQ Proserge | `loadMissing` por detalle cuando ya estaba precargado el detalle de RQ Mina | Precarga colectiva; con 1/10/100 detalles, consultas de asignaciones 1/10/100 a 1/1/1. Si todas las asignaciones ya estaban cargadas, 0 consultas |
| Herramientas por parada | Carga de modelos para contar grupos y carga lazy por lista | `withCount`; con 12 paradas consultas 17 a 4 y grupos hidratados 83 a 0 |
| Transporte | El selector cargaba planes de todas las paradas y el contexto los consultaba nuevamente | Se elimina solo la precarga no consumida por el selector. Fixture de dos paradas: 14 planes hidratados a 1 del contexto seleccionado |
| Perfil / Evaluaciones | Historial completo para total, promedio y ultima fecha | Agregado SQL compartiendo consulta de visibilidad con el listado. Con 1/10/100 filas: 0 modelos de evaluacion hidratados para el resumen. Regresiones contra autorizacion individual, incluidos datos antiguos con minusculas/espacios |
| Personal / Ingresos | Historiales completos y metadata repetidos durante la busqueda por documento de cada ficha | Listado omite las tres historias no consumidas por la bandeja y lee metadata una vez. Con 1/10/100 fichas: consultas a historias 3/30/300 a 0. La revision individual conserva carga completa y el lookup por documento sigue siendo uno por ficha |
| Faltas | Paginacion en memoria de todos los modelos completos | SQL limita los modelos de detalle a la pagina; los indicadores recorren solo siete columnas primitivas de todo el filtro. Orden fecha/ID estable. Con mil faltas sinteticas de texto largo, memoria adicional 29316080 a 1195448 bytes en la ejecucion focal; mismas cifras y desgloses que el algoritmo anterior |
| Bienestar | Cinco consultas de indicadores | Un agregado con los mismos indicadores diarios; busqueda del detalle conserva su semantica |
| Inicio / dashboard Bienestar | Carga de todos los bloqueos del periodo para contar | Agregados SQL de tipos y trabajadores unicos; con 100 bloqueos se hidratan 0 modelos en vez de 100. No se cuentan solo los trabajadores de una pagina |
| Notificaciones / cabecera compartida | Contador y lista volvian a preparar usuario, roles y tipos | `headerSnapshot` clona una consulta base autorizada para las dos lecturas. No cachea permisos entre llamadas ni entre peticiones; contador completo y lista limitada |
| Seguridad / Usuarios | Todo el listado y sus relaciones viajaban en cada pagina | SQL pagina 25 filas, total filtrado completo, filtros en enlaces y desempate por ID. Prueba con 40 coincidencias activas mas dos inactivas: paginas 25/15 sin duplicados |
| RQ Mina / editor de planes | Cualquier clic recorria y copiaba el DOM completo | Sincronizacion solo ante seis operaciones estructurales y al obtener el plan para guardar. Fixture con 8 grupos, 32 actividades y 14 dias: 7 recorridos por campos/plegado a 0; datos, foco, OT, turnos y transporte atendido conservados |
| Logistica / cobertura EPP | Las proyecciones repetian el filtro de entregas por trabajador y articulo | Indice compartido de ultimas entregas por trabajador/articulo, con orden estable y variantes del catalogo. Con 30 trabajadores, 12 articulos y 3 entregas por combinacion: inspecciones de identidad EPP 41040 a 1080; mismas cifras, costos, faltantes y vencimientos en los fixtures |

Los numeros de consultas corresponden a los recorridos y fixtures descritos,
no al costo completo de cualquier pagina o a todos los permisos posibles.
La mejora transversal de cabecera beneficia las pantallas que la utilizan;
no implica que todos los servicios propios de cada modulo esten optimizados.

## Pruebas y revision

- TDD: cada cuello tiene una regresion observada fallar antes del cambio y
  pasar despues. Se verifican tanto costo como resultados funcionales.
- Seguridad, Notificaciones y dashboards: 169 pruebas, 1056 comprobaciones,
  aprobadas en una ejecucion integrada.
- Suite integrada secuencial del 2026-11-25: **466 pruebas, 3632 comprobaciones,
  aprobadas**, 3 min 13 s del proceso completo. Incluye las nuevas regresiones,
  PersonalIngresoPublicFlowTest despues de completar el esquema TEST, Man Power,
  Asistencia/Mi Asistencia/Faltas y concurrencia, RQ Proserge, recursos,
  Evaluaciones/Perfil/Bienestar, Seguridad, Notificaciones y dashboards.
  No se afirma que sea toda la suite del repositorio ni un benchmark HTTP.
- Logistica, incorporada despues de esa corrida: suite focal y prueba del indice,
  22 pruebas y 166 comprobaciones aprobadas. El indice guarda referencias a los
  mismos modelos, no copias ni nuevas consultas; pruebas cubren variantes,
  solapamiento de identidades, fechas empatadas, ausencia de entregas, consumidos
  y cantidades. No se extrapola la reduccion de inspecciones al tiempo HTTP.
  Verificacion central ampliada posterior: **46 pruebas y 402 comprobaciones
  aprobadas**, incluyendo LogisticaDashboardServiceTest, LogisticaEppIntegrationTest,
  LogisticaItemSearchTest y la nueva prueba unitaria del indice. Estas suites
  se solapan con la corrida integrada; sus cantidades no se suman como tests unicos.
- Faltas: 7 regresiones y 54 comprobaciones aprobadas, con coincidencias de
  fecha entre paginas, filtros sin resultados, alcance y dashboard independiente.
- Chrome con HTML sintetico: Usuarios a 320/390/1440 px; RQ Mina a 390/1440 px;
  notificaciones a 390/1440 px, con revocacion, sesion vencida y respuesta de
  polling obsoleta tras POST. Sin usar cuentas ni documentos reales.
- La revision cruzada detecto diferencias de collation en la consulta de
  Perfil; se corrigieron y ampliaron los fixtures antes de integrar.
- Lint PHP, compilacion Blade y revision de espacios forman parte del cierre.
  No se modificaron CSS ni JS compilados de esta entrega: no corresponde
  regenerar assets por estos cambios. Los assets previos se preservan.

Medicion auxiliar Herramientas, 30 lecturas calientes locales: mediana
114.60 a 102.56 ms; p95 153.12 a 131.95 ms. Hubo otros procesos de pruebas
concurrentes: no se extrapolan esos tiempos al hosting o a un movil.

## Entorno de pruebas

Solo MySQL local `127.0.0.1:3306`, base `proserge_app_test` y fixtures
transaccionales. La base aislada tenia esquema atrasado: se revisaron y
ejecutaron exclusivamente las migraciones existentes necesarias para revision
de evaluaciones, eventos de bloqueos, altas de usuarios, proposito/revision de
Ingresos, versiones de archivos y enlaces individuales. Antes del DDL se
pausaron otras pruebas y se comprobo host y `SELECT DATABASE()`.
No se ejecuto `migrate` general, ni `migrate:fresh`, ni migraciones sobre
datos de negocio. Las pruebas concurrentes produjeron un deadlock de fixtures;
las suites finales se ejecutan secuencialmente.

Playwright se reutiliza desde el runtime local existente mediante `NODE_PATH`;
no se agrego dependencia al proyecto ni se modificaron los lockfiles.

## Alcance pendiente y riesgos

- Las latencias HTTP/p95 del hosting, redes moviles reales, Safari iOS y carga
  concurrente de usuarios reales siguen pendientes. Emular ancho de pantalla
  no demuestra rendimiento en cualquier dispositivo.
- Personal con filtros operativos, fichas y habilitacion, EPP/Kardex y
  Logistica con varias pestañas conservan cuellos que requieren sus propias
  regresiones. La carga total de CSS/JS tampoco se ha redisenado.
- En Asistencia permanece el costo de asignacion automatica cuando hay una
  sola actividad; los presupuestos publicados no cubren esa rama.
- Catalogos, Auth y System no reciben cambios de reglas propios en este lote.
  No se introduce paginacion ni cache donde no se demostro un cuello.
- El resumen de Faltas sigue recorriendo el periodo completo y PDO puede
  bufferizar las filas primitivas. No se declara memoria total constante ni
  se cambia la conexion global para desactivar buffering.

## Despliegue

Desplegar juntos los PHP y Blade de este lote, conservando el esquema vigente
del proyecto y sus permisos; compilar vistas segun el procedimiento habitual.
Estas correcciones no agregan migraciones ni dependencias de produccion.
Los tests nuevos, fixtures de navegador y reportes no contienen datos reales.
No se hizo commit ni push. La publicacion posterior por FTPS se documenta en
`2026-11-25-rendimiento-ftps-publicado.md`; los cambios locales ajenos al lote
no se incluyeron.

El rollback restaura los archivos de este lote desde su version previa,
sin revertir cambios ajenos ni aplicar down a migraciones de negocio.
