# EPP: destino minero publicado por FTPS

Fecha: 2026-11-25, aproximadamente 09:12 America/Lima.
Estado: publicado y verificado en sistema.proserge.com.

## Causa y resultado

La captura del usuario correspondia al formulario activo sin selector de mina.
El lote anterior habia publicado exclusivamente las correcciones de rendimiento;
el paquete EPP con destino minero seguia pendiente. La descarga del Blade y los
manifiestos activos confirmo esa diferencia.

Se publicaron el selector obligatorio **Unidad minera de destino**, validacion
de alcance, destino comun del lote, resumen firmado/PDF, historial y filtros
de destino/fechas del kardex y su Excel. El destino no depende de una Parada ni
del almacen. No se atribuyeron minas automaticamente a entregas historicas.

## Esquema y paquete

Un comprobador temporal, de solo lectura y protegido por token/caducidad,
confirmo las dos columnas y ambos indices de destino en produccion, con PHP
8.2.36. Por tanto **no se ejecuto ninguna migracion**. No se consultaron ni
modificaron registros de negocio para esa comprobacion. El comprobador se
retiro y su retirada se verifico mediante HTTP 404.

Se reutilizo el paquete aislado preparado el 23 de noviembre, cuyos PHP y
vistas coinciden con la implementacion probada. Su JS se concilio contra el
source activo: conserva exactamente el codigo remoto y agrega el import de
`epp-kardex`. No se envio el build general del checkout ni cambios OT ajenos.
Las correcciones de rendimiento publicadas anteriormente se conservan.

Se verificaron **32 rutas remotas**: 24 archivos app/resources y 4 archivos
de build en cada una de las dos ubicaciones del hosting (Laravel y document
root). De esas rutas, 25 ya existian y 7 eran nuevas. Los assets anteriores
se conservaron para evitar romper paginas abiertas y permitir rollback.

## Respaldo, activacion y verificacion

Respaldo de codigo y manifiestos anteriores, fuera del sitio y con directorio
privado modo 700:
`/.proserge-epp-destino-20261125-8665fecf/originals.zip`.

SHA256 del respaldo:
`c59c6955c7664389c9d30d2c6be64e4d3ae5f4be7f771b15c683815e06693d53`.

Antes de activar se verificaron por descarga el respaldo, los 32 archivos de
staging y los 25 originales activos. Se uso mantenimiento temporal y renombrado
por archivo, instalando ambos manifiestos al final. Despues se descargaron los
32 destinos y sus hashes coincidieron con el manifiesto. El Blade publicado
contiene `eppDestinationMine` y el texto del selector.

El auxiliar de mantenimiento existente limpio vistas y confirmo el reinicio
de OPcache. Se retiro el marcador de mantenimiento. Salud/login respondieron
200; Logistica y Kardex mantuvieron redireccion al login sin autenticacion.
Los tres assets publicos respondieron 200 con MIME y SHA256 correctos.
El comprobante `deployment-receipt.json` permanece junto al respaldo y su
descarga de retorno coincidio exactamente.

## Pruebas

- MySQL aislado `proserge_app_test`: **368 tests, 2798 comprobaciones, aprobados**
  (`Epp|Logistica|CatalogoMinaDelete`). No se ejecuto PHPUnit en produccion.
- Chrome con el bundle aislado que se publico: lote de articulos con mina,
  firma, devoluciones, kardex/Excel, filtros, reintentos y respuestas obsoletas.
  Formularios comprobados entre 320 y 1440 px.
- PHP lint, compilacion de vistas y `git diff --check` aprobados.
- Las configuraciones temporales de autenticacion y el token local se
  eliminaron; la sesion original guardada del usuario no se modifico.

No se crearon entregas ni firmas reales como prueba. La comprobacion de
produccion verifico codigo, esquema, assets y acceso, no una firma operativa
autenticada. Para usar el cambio, recargar la pantalla y reabrir Registrar
entrega. Las entregas anteriores siguen mostrando Sin mina registrada cuando
no tenian ese dato; no hay backfill ni reescritura de evidencia.
