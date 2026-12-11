# Rendimiento: primer lote de Man Power

Plan: `docs/superpowers/plans/2026-11-23-revision-rendimiento-modulos.md`.
Fecha: 2026-11-23. Estado: correccion local del listado de paradas.

## Causa reproducida y cambio

`ManPowerParadasService::listParadas` ejecutaba cinco agregaciones adicionales
por cada parada visible. Con fixtures transaccionales en `proserge_app_test`,
la regresion fallo antes del cambio: 9 consultas para una parada y 54 para diez.
No se atribuye a este dato toda la lentitud del sistema.

Se reemplazaron esas consultas por tres agregaciones sobre los IDs de las
paradas previamente autorizadas: asignaciones, grupos y cantidades requeridas.
Los totales por fecha usan agregacion condicional. No se juntan las tres
relaciones en un unico join que multiplique sus filas.

La regresion comprueba ahora 7 consultas con 1, 10 y 100 paradas, con relaciones
de usuario precargadas y el mismo filtro/alcance. Este numero es del servicio
en ese escenario, no del request HTTP completo. Menos consultas no significa
que el tiempo o la memoria sean constantes: filas, planes e indicadores siguen
dependiendo del volumen autorizado.

Se conservan estructura de salida, orden, alcance, fechas inclusivas, exclusion
de grupos cancelados/asignaciones retiradas y fallback cantidad + backup.
Las pruebas comparan dos paradas visibles con contadores distintos, grupos
ausentes, fechas sin asignaciones y una mina fuera del alcance. El esquema de
pruebas exige fechas de asignacion no nulas; la compatibilidad con nulos se
conserva en SQL, pero no se altero el esquema para ensayarla.

## Archivos

- `app/Modules/ManPower/Services/ManPowerParadasService.php`: agregaciones por conjunto.
- `tests/Feature/ManPowerApiTest.php`: regresiones de volumen y equivalencia.
- `docs/man-power-planificacion.md`: contrato de consulta y limite actual.
- Este reporte y seguimiento del plan.

## Verificacion y limites

Las pruebas se ejecutaron exclusivamente con MySQL local y base
`proserge_app_test`, bajo `DatabaseTransactions`. Fue necesario iniciar XAMPP
MariaDB limitado a `127.0.0.1`, porque el servicio local estaba detenido.
No se ejecutaron migraciones ni se modificaron credenciales o datos de negocio.

- Suite Man Power: 38 pruebas, 331 comprobaciones, aprobadas.
- Alcance y dashboards: 31 pruebas, 153 comprobaciones, aprobadas.
- `php -l` en ambos PHP y `git diff --check` de los archivos del lote: aprobados.
- Revision independiente estatica: sin hallazgos accionables.
- Pint en ambos archivos: falla por `not_operator_with_successor_space` y,
  en el servicio, `single_line_empty_body`. Se ejecuto tambien sobre copias
  de HEAD y presenta los mismos errores; no se reformatearon bloques ajenos.
- No se modifico Blade/CSS/JS; no corresponde recompilar vistas/assets.
- No se midieron p95 HTTP, produccion, CPU movil ni concurrencia de carga;
  no se declara una reduccion porcentual de tiempo ni una validacion movil.

## Despliegue y siguientes partes

El cambio requiere el PHP del servicio; no requiere migracion, dependencias ni
assets nuevos. No se desplego ni se hizo commit de los cambios locales.
El rollback de este lote restaura exclusivamente la version anterior del
servicio, sin revertir los demas cambios pendientes del checkout.

Siguen pendientes la medicion transversal de cabecera/polling, la rama de
filtros completos de Personal y los demas lotes del plan. Antes de cambiar
cada flujo se concretaran sus regresiones y mediciones, conservando la
autorizacion ya dada para continuar las correcciones.
