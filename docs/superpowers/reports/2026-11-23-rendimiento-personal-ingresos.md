# Personal: lecturas innecesarias en listado de Ingresos

Fecha: 2026-11-23. Mejora acotada al listado; sin cambios de estados, contratos,
autorizacion, filtros, orden, archivos, vistas ni controlador.

## Causa y solucion

`PersonalIngresoService::list()` refresca el vinculo por documento para cada
ficha. La busqueda individual inspeccionaba la misma columna de esquema y
cargaba ficha del trabajador, contratos laborales y datos contractuales incluso
cuando el listado solo muestra nombre, documento y campos de la solicitud.

Se verificaron consumidores: el unico llamador productivo de `list()` es
`PersonalIngresoController::index`, que entrega las filas al parcial
`personal.fichas.partials.ingresos-rows`; ni el controlador publico ni el servicio
de revision por lotes llaman al listado. El parcial no usa esos historiales.

El listado resuelve `personal.numero_documento` una vez y solicita explicitamente
una busqueda sin historiales. Los metodos privados tienen defaults que conservan
la proyeccion completa para revision individual, envios y aceptacion. Se mantiene
la consulta individual `first()` y su normalizacion para no introducir una nueva
regla al resolver documentos ambiguos o con collation diferente.

## Evidencia

TDD con `PersonalIngresoListPerformanceTest`, MySQL aislado
`127.0.0.1:3306/proserge_app_test`, variables exportadas explicitamente:

| Fichas coincidentes | Consultas historiales antes | Despues | Metadata despues |
|---|---:|---:|---:|
| 1 | 3 | 0 | <=1 |
| 10 | 30 | 0 | <=1 |
| 100 | 300 | 0 | <=1 |

Las tres regresiones fallaron por el numero de consultas y luego pasaron
(3 tests, 348 assertions). Verifican resultado del buscador, identidad de
trabajador y persistencia del vinculo descubierto. Otra regresion cubre DNI
con ceros iniciales y sufijo decimal, CE normalizado desde JSON, la conservacion
del vinculo de `ACTUALIZACION` y la carga completa en revision individual.
La verificacion focal final completa aprobo **4 tests, 355 assertions**
(0.705 s y 44 MB del proceso PHPUnit, sin pretender medir HTTP).

El esquema TEST carecia de `personal_ingresos.proposito`. Tras revision,
autorizacion y pausa coordinada de otros tests se aplico solo `up()` de la
migracion existente `2026_11_04_000200_add_update_purpose_to_personal_ingresos.php`,
comprobando host y `SELECT DATABASE()`. Sin produccion ni migracion general.

La corrida junto a `PersonalIngresoPublicFlowTest` ejecuto 25 tests y 453
assertions: los cuatro tests nuevos pasaron; la suite publica registro cinco
errores y cuatro fallos. Se identificaron tablas TEST ausentes
`personal_archivo_versiones` y `personal_ingreso_links`, incluyendo excepciones
de guardado de huella y revision de ficha. No se ocultaron ni omitieron esos
resultados. La reparacion del entorno y validacion global se coordina
centralmente para evitar carreras entre procesos.

Actualizacion 2026-11-25: las dos tablas se prepararon exclusivamente en TEST y
la suite publica se repitio dentro de la corrida integrada secuencial de 466
pruebas/3632 comprobaciones, todas aprobadas. Los errores de entorno anteriores
no permanecen pendientes en esa verificacion.

`php -l` en servicio y test, Pint del test y `git diff --check`: aprobados.

## Limites y despliegue

El lookup de Personal **sigue siendo una consulta por ficha**; el listado
continua materializando sus filas y refrescando asociaciones antes de buscar.
No se afirma un numero total de consultas constante, paginacion nueva ni una
mejora HTTP/p95 de produccion. No se hicieron benchmarks concurrentes o moviles.

Desplegar solo `app/Modules/Personal/Services/PersonalIngresoService.php` junto
al codigo actual compatible; rollback restaurando ese archivo. Sin build,
cambios frontend ni migraciones nuevas del repositorio.
