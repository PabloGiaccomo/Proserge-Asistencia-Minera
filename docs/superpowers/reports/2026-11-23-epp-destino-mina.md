# EPP: unidad minera de destino y kardex

## Resultado

Registrar entrega exige una unidad minera de destino activa autorizada, comun
al lote, independiente de Parada y del almacen. El destino queda en cada
entrega y en el resumen firmado/PDF. Los historicos permanecen sin destino
cuando no lo tenian; no hay backfill ni reescritura de firmas.

El listado cuenta unidades de las entregas seleccionadas, saldo retornable
actual y trabajadores distintos antes de paginar. Kardex y Excel comparten
filtros de destino/fechas y separan destinos dentro de lotes. Devoluciones y
cierres conservan el origen; los reemplazos distinguen destino anterior/nuevo.

El mismo EPP conserva su fecha de entrega y su uso acumulado entre minas.
Filtrar destino no resta dias ni reinicia vida util. El detalle de periodos
respeta el alcance del usuario, conservando el total global. No se agrego
un sistema de traslados ni se afirma ubicacion fisica actual.

## Archivos principales

- `database/migrations/2026_11_23_000100_add_mine_destination_to_epp_entregas.php`
  y `app/Models/EppEntrega.php`: columnas, indices y relacion de destino.
- `app/Modules/Epps/Services/EppDeliverySignatureService.php`: destino firmado,
  revision pendiente versionada al cambiar solo destino e idempotencia.
- `app/Modules/Epps/Support/EppDeliverySnapshot.php`: compatibilidad de
  devoluciones preparadas antes de las dos columnas nuevas nulas.
- `EppScopeService`, `EppOperationPolicy`, `EppCatalogReturnService` y
  `EppKardexService`: alcance en operaciones, evidencia y saldos.
- `EppService`, `EppKardexMovementService`, `EppKardexExcelService`,
  `EppKardexRowGrouper`, Requests y controladores EPP: conteos y filtros comunes.
- Vistas EPP/Logistica, `resources/js/modules/epp-kardex.js`, su import en
  `resources/js/app.js` y `resources/css/modules/logistica.css`: formulario,
  destino visible, filtros, paginacion y ajuste mobile. El JS del kardex se
  extrajo del Blade; se preservaron los cambios previos ajenos de `app.js`.
- Tests Feature/Unit/Browser de EPP y documentacion canonica actualizada.
- `public/build`: regenerado desde el estado actual del checkout, que incluye
  cambios previos de otros trabajos. No tratar sus assets como paquete aislado
  de esta tarea sin coordinar esos cambios antes del despliegue.

## Verificacion

- `php vendor/phpunit/phpunit/phpunit --filter 'Epp|Logistica'`: **355 tests,
  2711 assertions**, sin errores. MySQL fijado a `proserge_app_test`.
- `node --test tests/JavaScript/epp-mini-kardex.test.mjs tests/JavaScript/epp-signature-pad.test.mjs`:
  **9 tests correctos**.
- Chrome/Playwright: `epp-catalog-batch.cjs`, `epp-kardex-export.cjs` y
  `epp-signed-delivery.cjs` correctos. Formulario/kardex comprobados a
  320/375/756/1440 px; firma/vistas a 320/375/390/430/1440 px. Capturas de kardex
  a 375/1440 revisadas para detectar desbordamiento.
- Migracion aditiva ejecutada dos veces solo en pruebas, sin duplicar indices;
  test de esquema confirma conservacion de registros y columnas en rollback.
- PHP syntax en todos los PHP modificados/nuevos, Pint `--test`,
  `php artisan view:cache`, `npm run build` y `git diff --check`.
- No se ejecuto la suite completa de todos los modulos: se ejecuto la suite
  relevante EPP/Logistica y sus regresiones de autorizacion.

La primera ejecucion fue bloqueada por `is_readable()` de Windows dentro del
sandbox y por MySQL local apagado. Las ejecuciones finales se realizaron fuera
del sandbox. La base de pruebas necesitaba ademas una migracion de auditoria
de roles ya existente en el repositorio, aplicada exclusivamente en pruebas.

## Revision independiente

Se corrigieron todos los hallazgos: movimientos parciales autorizados de un
lote entre minas; evidencia privada conjunta; auditoria solo de movimientos
exportados; detalle de periodos restringido; compatibilidad de devoluciones
preparadas antes de migrar; revision de destino versionada; filtro inexistente
con respuesta 422; altura visible de cabecera Excel y documentacion antigua.
Las regresiones reprodujeron los problemas antes de corregirlos; la suite
ampliada paso despues de la correccion. Sin hallazgos diferidos.

## Decisiones de compatibilidad

- Se reutilizo el checkout actual segun instrucciones del entorno, conservando
  cambios ajenos. No se creo rama ni se hizo commit/merge/push.
- La UI y la descarga inician en el mes calendario anterior. Consultas directas
  de kardex sin fechas conservan historial completo por compatibilidad.
- El listado conserva el filtro previo por fecha de movimiento (cierre cuando
  existe, entrega en otro caso). Sus contadores describen las entregas
  seleccionadas y su saldo actual; no un saldo historico a fin del rango.
- La migracion no elimina columnas al revertir codigo, para conservar destino
  y snapshots. No se modifica la mina del almacen.
- Un usuario puede ver el movimiento de su mina en un lote compartido, pero
  la firma y constancia completas requieren acceso a todos sus destinos.

## Segunda revision

Se agregaron cuatro regresiones reproducibles. El kardex normaliza los
formatos de fecha admitidos al filtrar y conserva el contenido firmado. El
catalogo impide eliminar minas con entregas y permite inactivarlas. La
eliminacion y el registro de destino se coordinan mediante el bloqueo de
la fila de la mina. El selector reutiliza el catalogo de minas operativas.
El Excel excluye correcciones administrativas antes de consultar evidencia.

La suite `Epp|Logistica|CatalogoMinaDelete` paso con 366 pruebas y 2768
aserciones en `proserge_app_test`. Pasaron los flujos de entrega y kardex en
Chrome, la sintaxis PHP y `git diff --check`. Pint paso en EPP. El servicio
del catalogo conserva las mismas observaciones de formato que su version
anterior a esta revision.

## Publicacion realizada el 2026-11-25

El codigo y el build aislado de este lote ya fueron publicados por FTPS.
Produccion ya tenia las columnas e indices requeridos, por lo que no se
ejecuto migracion. Ver comprobaciones, respaldo y limites en
`2026-11-25-epp-destino-ftps-publicado.md`.

## Requisitos previos registrados al preparar el paquete

No se aplicaron migraciones ni escrituras de negocio en la base de uso real.
Antes de activar: backup MySQL y `storage/app/private`, probar sobre copia
realista y aplicar la migracion incremental con autorizacion de produccion.
Publicar codigo y assets compilados coordinadamente; las consultas nuevas
requieren las columnas nuevas. No usar `migrate:fresh`. Verificar una entrega
controlada por mina y su kardex/Excel despues del despliegue.
