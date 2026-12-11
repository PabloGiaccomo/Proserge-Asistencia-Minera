# Plan de implementacion: destino de EPP y kardex por mina

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Permitir que Logistica registre la mina de destino al entregar EPP, cuente las unidades entregadas por mina y consulte/exporte el kardex por destino sin depender de Parada.

**Architecture:** Registrar el destino en cada entrega y congelarlo en el resumen firmado. Compartir los filtros de destino y fechas entre movimientos, pantalla, conteos y Excel; mantener separado el destino declarado del calculo de uso operativo.

**Tech Stack:** Laravel 12, PHP 8.2+, MySQL, Blade, JavaScript nativo, PhpSpreadsheet y PHPUnit 11. Sin dependencias nuevas.

**Spec:** Requerimiento del usuario del 2026-11-23; propuesta funcional incorporada abajo. Documento de plan para revision, sin autorizacion implicita para ejecutar migraciones o modificar datos reales.

## Entendimiento y decisiones propuestas

Logistica necesita registrar entregas ahora, aunque Operaciones todavia no utilice Parada. Una entrega debe conservar trabajador, EPP, cantidad, fecha y mina de destino. La entrega debe aparecer y sumar en ese destino aunque no exista requerimiento, parada o asignacion operativa.

Se recomienda destino manual obligatorio por lote nuevo: un trabajador, una fecha y una mina para los articulos incluidos en esa firma. Si se necesitan destinos diferentes, se registran lotes distintos. No agregar la mina al catalogo del EPP: el mismo tipo de casco puede entregarse para minas diferentes.

Opciones evaluadas: inferir el destino desde Parada mantiene el bloqueo actual; usar el almacen como destino confunde origen y destino y obliga a cambiar el flujo habitual. Guardar explicitamente la mina de destino en la entrega resuelve el pedido y conserva independencia respecto de ambos.

Alcance confirmado por el usuario: solo anotar la unidad minera a la que va el EPP. El mismo EPP puede pasar despues a otra mina; eso no es un reemplazo ni una nueva entrega y no debe restar, reiniciar ni perder sus dias de uso acumulados. No se agrega un sistema de traslados en esta etapa ni se presenta el destino original como ubicacion fisica actual.

## Restricciones globales

- Conservar Registrar entrega, Agregar otro EPP, firma unica y el flujo sin almacen obligatorio.
- Mina de destino y mina del almacen son conceptos distintos. No reutilizar `epp_operaciones.mina_id`, que actualmente se toma del almacen.
- Seleccionar destino no crea habilitacion, asignacion RQ/Man Power, contrato ni asistencia, ni exige habilitacion minera para entregar.
- Conservar permisos del trabajador y agregar validacion del destino autorizado, en servidor, tanto al preparar como al confirmar y consultar/exportar.
- No cambiar bytes, hashes, snapshots ni archivos de aceptaciones historicas.
- No asignar automaticamente una mina a entregas previas por la mina actual del trabajador, su almacen o sus paradas.
- Fecha de entrega y fecha/hora de firma siguen siendo datos diferentes.
- No calcular uso efectivo por dias transcurridos desde la entrega ni por seleccionar una mina. Sin soporte operativo, mostrar 0 dias registrados y "Sin uso operativo registrado"; no afirmar que el EPP no se utilizo fisicamente.
- El uso acumulado pertenece al EPP entregado y conserva los periodos operativos registrados en todas las minas durante su vigencia. No limitarlo a `mina_destino_id` ni al filtro de mina de la pantalla o del Excel. Cambiar la mina del trabajador no inicia otra vida util ni modifica la fecha de entrega. Conservar el calculo historico existente, sin contar dos veces dias solapados. Una futura medicion basada en asistencia real requiere otro alcance.
- Preservar cambios ajenos existentes en el checkout. No modificar dependencias ni ejecutar procesos masivos.

## Diagnostico verificado en el repositorio

- `EppEntrega` no tiene destino propio. `EppService::pageData()` filtra minas mediante RQ Proserge/RQ Mina y cruce de fechas; por eso una entrega sin parada puede desaparecer al filtrar por mina.
- `EppService::calculateUsage()` calcula periodos desde asignaciones RQ; no debe usarse esa fuente para decidir a donde se entrego el EPP.
- `EppDeliverySignatureService` prepara y confirma el flujo habitual `ENTREGAS_CAMBIOS`, con almacen nulo y lotes de hasta 50 articulos.
- `EppPageController::kardexPersonal()` valida paginacion, pero `EppService::personalKardex()` consulta movimientos de todo el historial. El Excel recibe fechas por separado.
- `EppKardexMovementService` construye movimientos firmados y legacy. `EppKardexRowGrouper` agrupa por fecha, movimiento y lote antes de paginar. Estos son los puntos que deben compartir el destino y evitar mezclas entre minas.
- La plantilla oficial es `resources/epp-templates/SGC-FOR-59.xlsx`. Mantener su formato y su manejo de cantidades por fila.

## Experiencia y conteos

1. En Registrar entrega: trabajador, **Mina de destino** obligatoria, fecha y lista de EPP. Mantener destino al agregar articulos; al cambiarlo, invalidar cualquier revision/firma pendiente.
2. En revision, constancia y listado: mostrar mina de destino y fecha de entrega. Mensaje: "La mina indica el destino de esta entrega. El uso operativo se registra por separado".
3. Entregas: reutilizar el filtro de mina con significado explicito **Mina de destino**. Agregar Todas y Sin mina registrada; preservar busqueda, articulo, estado y fechas.
4. Conteos por destino: unidades entregadas en el rango (`cantidad_original` cuando exista; cantidad historica en legado), unidades retornables pendientes actualmente y trabajadores distintos atendidos en el rango. Contar unidades, no filas agrupadas del kardex. Consumibles suman entregas, no pendientes de devolucion. Identificar los pendientes como saldo actual, no saldo historico a la fecha del reporte.
5. Kardex: trabajador + destino + Desde/Hasta. Permitir Todas, una mina o Sin mina registrada. Reiniciar pagina al cambiar filtros; pantalla y Excel deben contener el mismo conjunto de movimientos y conservar los filtros al paginar/descargar.
6. Para una mina seleccionada, Excel SGC-FOR-59 con destino y periodo visibles en un espacio compatible con el formato, y nombre de archivo que identifique la mina. Todas conserva cada movimiento identificable por destino sin agrupar minas distintas. Exportacion masiva de todos los trabajadores no forma parte de esta etapa.
7. Mostrar **Uso acumulado del EPP** independiente del destino filtrado. Ejemplo: el mismo EPP registra 8 dias en una mina y 5 dias posteriores en otra: conserva 13 dias acumulados y su fecha original de entrega. La seleccion de destino por si sola no genera esos dias. Un eventual desglose por mina se etiqueta como parcial y nunca sustituye el acumulado total.

## Tarea 1. Persistencia y alcance de destino

**Archivos:** migracion nueva en `database/migrations/`; `app/Models/EppEntrega.php`; `app/Modules/Epps/Services/EppScopeService.php`; pruebas nuevas `tests/Feature/EppMineDestinationTest.php` y `tests/Feature/EppMineDestinationSchemaTest.php`.

- [x] Escribir pruebas de migracion sobre esquema existente con entregas, y de acceso a destino permitido/no permitido; comprobar fallo antes de implementar.
- [x] Agregar `mina_destino_id` nullable (UUID compatible con `minas.id`) y `mina_destino_nombre_snapshot` nullable a `epp_entregas`, con relacion `minaDestino`. Los nuevos registros del flujo habitual requieren destino en la capa de servicio; el nullable conserva el legado y otros flujos existentes.
- [x] Agregar indices compuestos por destino/fecha y trabajador/destino/fecha, verificando nombres y esquema historico. Ninguna eliminacion de mina debe borrar entregas en cascada.
- [x] Agregar `EppScopeService::assertDestinationAccess(Usuario $actor, string $minaId): void`: mina existente, disponible para nuevas entregas y permitida por `MinaScopeAccess`. Para consulta historica, permitir minas inactivas dentro del alcance.
- [x] Extender el alcance de entregas con destino: ademas de los controles existentes, restringir al destino autorizado. El legado sin destino conserva el alcance actual. Validar tambien evidencia/constancia de operaciones nuevas para evitar que un enlace directo eluda el alcance por destino.
- [x] Verificar migracion aditiva, datos previos intactos y tests sobre MySQL aislado `proserge_app_test`.

## Tarea 2. Registrar y firmar el destino

**Archivos:** `EppPageController.php`, `EppDeliverySignatureService.php`, `EppService.php` en sus directorios actuales; `resources/views/epps/partials/workspace.blade.php`; `resources/js/modules/epp-delivery-batch.js`; `resources/views/epps/delivery-signature.blade.php`; `EppReceiptPdfService.php` y `resources/views/epps/pdf/operation-receipt.blade.php`.

- [x] Agregar regresiones en `EppMineDestinationTest`: entrega sin parada, destino faltante/inexistente/no permitido, lote de varios articulos, reemplazo e intento de alterar destino despues de revisar.
- [x] Validar `mina_destino_id` comun al lote. Cargar opciones desde el catalogo de minas y alcance del actor; no depender de RQ ni reducir opciones a la mina actual del trabajador. Mantener el control de acceso al trabajador.
- [x] Congelar en nuevos resumenes un bloque `destination` con `mine_id`, `mine_name` y `source = MANUAL`. Incluirlo en el hash con el serializador canonico existente; copiar el destino a cada entrega al confirmar dentro de la transaccion actual.
- [x] Revalidar destino al confirmar. La confirmacion usa el resumen persistido, no un destino enviado por el navegador. Mantener idempotencia: mismo UUID y contenido recuperan el resultado; cambiar destino con el mismo UUID se rechaza.
- [x] Mostrar destino en resumen y PDF. Una entrega nueva por reemplazo permite elegir su destino; el cierre mantiene el destino de la entrega anterior.
- [x] Conservar aceptaciones firmadas antiguas verificables. Una revision de entrega aun sin firmar y sin destino debe pedir prepararse nuevamente, sin duplicar entregas; no bloquear devoluciones historicas por no tener destino.
- [x] Ejecutar tests focalizados y ampliar `EppExistingWorkflowTest` con firma unica, replay y rollback completo si falla una linea.

## Tarea 3. Listado, conteos y uso operativo separado

**Archivos:** `EppService.php`, `EppScopeService.php`, `resources/views/epps/partials/workspace.blade.php`; pruebas `EppMineDestinationTest.php` y `LogisticaEppIntegrationTest.php`.

- [x] Probar que una entrega sin RQ aparece y suma en su destino; no aparece en otra mina ni cambia si el trabajador cambia de asignacion.
- [x] Sustituir el criterio operativo del filtro de mina del listado por `mina_destino_id`. Definir filtro comun: `mina_id` ausente = Todas, UUID = destino concreto, `sin_mina` = destino nulo. Validar el UUID y alcance antes de consultar; no convertir destino prohibido en Todas.
- [x] Preparar conteos del conjunto completo filtrado, antes de paginar, mediante consultas agregadas. No convertir el numero de filas SGC-FOR-59 en cantidad de EPP.
- [x] Separar etiquetas de fecha de entrega, uso acumulado del EPP y saldo retornable. Sin periodos operativos, uso registrado cero. Calcular el acumulado con todos los periodos operativos aplicables al mismo EPP, independientemente de su mina de destino o del filtro de consulta. Revisar `presentEntrega()` y `calculateUsage()` para que el filtro de destino no reduzca el acumulado.
- [x] Agregar regresion: mismo EPP entregado para mina A, con 8 dias registrados en A y 5 dias posteriores en B, conserva 13 dias, fecha de entrega e identidad de entrega originales. Filtrar por A no reduce el acumulado a 8; cambiar la asignacion actual del trabajador tampoco lo reinicia. Probar limites de fechas y solapamientos entre minas sin sumar dias dos veces.
- [x] Probar devoluciones parciales, consumibles, anulaciones y reemplazos: pendientes usan saldos vigentes; una compensacion/anulacion no se contabiliza como otra entrega fisica.
- [x] Mantener rendimiento con paginacion y evitar una consulta por fila al resolver nombres de destinos.

## Tarea 4. Kardex y Excel coherentes por destino

**Archivos:** `DownloadEppKardexRequest.php`, request nuevo compartido `EppKardexFilterRequest.php`; `EppPageController.php`, `EppEvidenceController.php`, `EppService.php`, `EppKardexMovementService.php`, `EppKardexExcelService.php`, `EppKardexRowGrouper.php`; `resources/views/logistica/index.blade.php`; modulo nuevo `resources/js/modules/epp-kardex.js` y registro en `resources/js/app.js` si se extrae el bloque ampliado.

- [x] Agregar pruebas en `EppKardexPresentationTest`, `EppKardexEvidenceTest`, `EppExistingWorkflowTest` y `EppKardexRowGrouperTest`: mismas fechas con destinos distintos, filtro sin mina, destino prohibido y coincidencia de cantidades pantalla/Excel.
- [x] Compartir reglas de trabajador, mina y fechas entre consulta y descarga; preservar el mes calendario anterior como rango inicial y fechas inclusivas.
- [x] Extender `EppKardexMovementService::events(..., bool $withEvidence = false, ?string $minaId = null): array` y `EppKardexExcelService::download(..., ?string $minaId = null): StreamedResponse`. El nullable es Todas; `sin_mina` identifica legado sin destino. Propagar el filtro desde ambos controladores y a `personalKardex()` mediante un argumento de filtros separado de la paginacion.
- [x] Cada evento lleva `mina_destino_id` y nombre snapshot. Entrega nueva: destino firmado. Devolucion/cierre/perdida: destino de su entrega de origen. Reemplazo: cierre en destino anterior, nueva entrega en destino elegido. Filtrar ambos lados individualmente, sin perder el cierre cuando la nueva entrega va a otra mina.
- [x] Legado sin destino permanece Sin mina registrada. No usar `warehouse.mine_id` como sustituto automatico. Operaciones antiguas de almacen conservan su evidencia y se muestran sin destino explicitamente registrado.
- [x] Aplicar filtros y alcance antes de agrupar/paginar. Incluir destino en la clave de agrupacion para no mezclar minas en una fila. Conservar pagina 20/50/100 y cantidades completas en Excel.
- [x] Revisar deduplicacion de cierres en `coveredClosures`: un filtro de destino no debe duplicar ni suprimir indebidamente un cierre.
- [x] Probar firmas del Excel: usar exclusivamente evidencia que corresponda a los movimientos incluidos; conservar fechas operativas distintas de fechas de firma y nunca atribuir firma de testigo al trabajador.
- [x] Agregar selector de mina y estado sin resultados en Kardex. Mantener las URL relativas existentes y propagar los filtros a paginacion y descarga. Extraer solo el JS del kardex si se amplia el bloque inline, preservando cambios ajenos de `app.js`.

## Tarea 5. Validacion, documentacion y despliegue

- [x] Actualizar `docs/EPP_FIRMA_OPERATIVA.md`, `docs/EPP_AUTORIZACION.md` y referencias EPP de `docs/MAPA_ARCHIVOS.md` / `docs/ARCHITECTURE_MAP.md`: destino, conteos, limites de uso y legado.
- [x] Agregar escenarios a `tests/Browser/epp-signed-delivery.cjs`, `tests/Browser/epp-kardex-export.cjs` y fixtures sinteticos: registrar sin parada, cambiar filtros, revisar firma y descargar; comprobar desktop y mobile sin solapamientos.
- [x] Confirmar aislamiento MySQL antes de pruebas. Ejecutar primero `php artisan test --filter EppMineDestination`, luego tests EPP/Logistica afectados y `php artisan test --filter EppKardexRowGrouperTest`. Todos deben pasar; reportar cualquier bloqueo sin usar una base real.
- [x] Ejecutar `php -l` en PHP modificado, Pint sobre esos archivos, `php artisan view:cache`, pruebas JavaScript afectadas, `npm run build` y `git diff --check`. Revisar los assets generados sin editarlos manualmente ni incorporar cambios ajenos.
- [ ] Antes de produccion: backup MySQL y archivos privados, probar migracion sobre copia realista, publicar codigo y assets compilados coordinadamente y ejecutar migracion incremental con autorizacion de produccion. No hay backfill automatico.
- [x] Verificar con una entrega controlada: 3 cascos para una mina, sin parada, conservan su fecha, suman 3 unidades, aparecen en su kardex/Excel y muestran 0 dias registrados mientras no exista soporte operativo. Una devolucion de 1 deja saldo 2 sin cambiar la entrega firmada original.
- [x] Verificar continuidad del mismo EPP entre dos minas con fixtures sinteticos: mantiene fecha y dias acumulados anteriores, suma los nuevos periodos validos y no registra otra entrega, devolucion ni reemplazo solo por cambiar la asignacion de mina.

## Review Focus

- Trabajador con acceso compartido entre minas: no permite leer registros de un destino fuera del alcance; pruebas de listado, kardex, Excel y enlaces de evidencia en tareas 1 y 4.
- Firma historica sin destino y revision pendiente anterior al despliegue: preservar evidencia y solicitar nueva revision solo cuando corresponda; tarea 2.
- Reemplazo entre minas y fechas distintas: cada lado conserva destino y fecha; no desaparece el cierre al filtrar; tarea 4.
- Continuidad de uso entre minas: conservar dias anteriores, fecha e identidad del mismo EPP; ningun filtro de destino reduce su acumulado; tarea 3. Cantidades grandes se verifican tambien en tareas 3 y 4.
- Devolucion posterior al periodo consultado: separar entregas del periodo de saldo actual y evitar un saldo historico ficticio; tareas 3 y 5.

## Resultado y limites de esta etapa

Logistica podra trabajar sin esperar Parada: registrar la unidad minera de destino, conocer la fecha de entrega, contar unidades y separar el kardex por mina. El mismo EPP conserva su uso acumulado aunque el trabajador pase a otra mina; seleccionar o filtrar un destino no resta dias ni reinicia su vida util. La mina guardada describe el destino de la entrega, no certifica su ubicacion actual. No se implementa en esta tarea un sistema de traslados, un inventario nuevo, una regularizacion masiva de historicos ni un calculo nuevo de uso efectivo por asistencia.

Estado de ejecucion: codigo, pruebas y documentacion completados. Despliegue en ambiente real pendiente. Ver [informe de verificacion](../reports/2026-11-23-epp-destino-mina.md).
