# Autorizacion de operaciones EPP

## Unidad minera de destino (2026-11-23)

Registrar entrega requiere seleccionar una mina activa dentro del alcance del
operador, ademas de conservar el acceso al trabajador. No exige Parada ni
habilitacion aprobada. El servidor revalida el destino al preparar y al confirmar.
La mina del almacen conserva su significado de origen; no reemplaza el destino.

En Logistica, la consulta de entregas y Kardex se autoriza por la mina de
destino registrada en el movimiento, aun cuando el trabajador no tenga una
asignacion activa en Habilitacion minera. La busqueda de trabajadores del
Kardex permite seleccionar a quien tenga una entrega visible. Verificar una
firma o descargar una constancia requiere el permiso correspondiente y acceso
a todos los destinos del documento. El registro, el cierre y los saldos por
devolver mantienen sus reglas de autorizacion operativa.
Las minas inactivas siguen disponibles para consultar historial autorizado.
Los historicos sin destino conservan el alcance previo del trabajador; no se
les atribuye automaticamente su mina actual. Una evidencia que incluye origen
y destino requiere acceso a ambos. Si el documento agrupa un movimiento sin
destino, esa evidencia tambien requiere el alcance previo del trabajador.
El kardex conserva cada movimiento dentro del alcance del usuario aunque su
lote incluya otra mina; en ese caso omite la firma y los identificadores de
la aceptacion compartida. El total de uso conserva los dias entre minas,
pero el detalle de periodos solo muestra las minas autorizadas.

Las operaciones por lote usan permisos directos del modulo `epps`, separados
de la visibilidad de las pestanas de Logistica. El modulo EPP aparece en el
editor de permisos; el menu operativo sigue dentro de Logistica.

## Configurar entregas y devoluciones desde Logistica

En Seguridad > Roles, marcar las acciones generales de Logistica no habilita
los botones `Registrar entrega` y `Registrar devolucion`. Para el flujo habitual:

1. En Logistica, conceder `Ver entregas y cambios de EPP`.
2. En EPPs, conceder `Ver modulo` (`epps.ver`) para buscar trabajadores y
   `Registrar entrega y devolucion` (`epps.registrar`) para ambos botones.
3. Si el operador tambien finaliza con firma, conceder explicitamente
   `Confirmar entrega firmada` y/o `Confirmar devolucion firmada` segun su tarea.

El editor enlaza desde Logistica al bloque EPPs y permite encontrarlo buscando
Logistica, Registrar entrega o Registrar devolucion (con o sin tildes). El enlace
solo navega: no marca checks. Los permisos siguen siendo independientes y no
se conceden Administrar, inventario ni excepcion de firma como requisito.
Guardar actualiza el rol; la siguiente peticion recarga los permisos sin exigir
cerrar sesion. El alcance por mina del usuario sigue aplicandose.

La mejora visual del editor vive en
`resources/views/seguridad/roles/_form.blade.php`. Para desplegar solo esta mejora
por WinSCP, transferir ese archivo conservando su ruta y ejecutar
`php artisan view:clear` en la raiz Laravel. No requiere build ni migracion.
Transferir archivos no modifica los permisos guardados: el rol debe configurarse
en Seguridad > Roles del ambiente correspondiente.

## Capacidades

Capacidades: `ver_operaciones`, `preparar_entrega`, `confirmar_entrega`,
`preparar_devolucion`, `confirmar_devolucion`, `ver_evidencia`,
`descargar_constancia`, `gestionar_inventario`, `ajustar_inventario`,
`corregir`, `anular` y `aprobar_excepcion_firma`.

`ver_logistica_entregas` conserva acceso de lectura legado (`epps.ver`), pero
no concede escrituras ni acceso a evidencia firmada. Los permisos generales
de Logistica no se usan como fallback para estas capacidades. La aprobacion
de testigo autorizado exige `aprobar_excepcion_firma`; no autoriza omitir la
firma real ni su validacion en el flujo de aceptacion.

## Compatibilidad explicita

Al normalizar permisos historicos EPP, solo si la capacidad nueva no existe
en el documento original y el grant antiguo esta explicitamente concedido en
ese documento, se conserva esta equivalencia:

| Grant EPP historico | Capacidad nueva |
|---|---|
| `ver` | `ver_operaciones` |
| `registrar` | `preparar_entrega`, `confirmar_entrega` |
| `devolver` | `preparar_devolucion`, `confirmar_devolucion` |
| `editar`, `actualizar` | `corregir` |
| `eliminar` | `anular` |
| `configurar` | `gestionar_inventario` |
| `administrar` | Todas las capacidades salvo `aprobar_excepcion_firma` |

Un valor nuevo explicitamente `false` prevalece sobre el grant antiguo.
Los valores derivados de la matriz no son fuente de grants historicos:
por ejemplo, solo `confirmar_entrega`, `gestionar_inventario` o
`aprobar_excepcion_firma` no conceden `ver_operaciones` ni otra capacidad.
La normalizacion es idempotente, no escribe roles en la base y admite las
listas antiguas `epps.read`, `epps.write`, `epps.admin`/`epps.manage`.
Las matrices completas creadas con capacidades nuevas en `false` requieren
seleccionar las capacidades deseadas en el editor de roles. No se migra un
permiso de Logistica ni la visibilidad de una pestana a un grant de escritura.

## Alcance y gates

Desde 2026-10-09, el formulario habitual de Entregas y cambios usa operaciones
sin almacen exclusivamente cuando el resumen tiene origen `ENTREGAS_CAMBIOS`.
Preparar requiere `registrar`; los gates de lectura, confirmacion y evidencia
revalidan permiso directo y alcance del trabajador, sin exigir un almacen
inexistente. No habilita correccion/anulacion de inventario ni excepcion de testigo.
Un almacen nulo sin ese origen no concede acceso. Las reglas siguientes de
almacen permanecen para operaciones por inventario.

`EppScopeService` exige usuario `ACTIVO`. ADMIN, GERENTE y SUPERADMIN usan el
criterio comun de `MinaScopeAccess` y ven todos los almacenes/trabajadores.
Los demas usuarios requieren la mina del almacen en `usuario_mina_scope` y,
para un trabajador, al menos una relacion `personal_mina.activo = true` cuya
mina este dentro de su scope. No se exige habilitacion aprobada ni se cambia
el estado laboral. Los almacenes sin mina son exclusivos de privilegiados.

`EppOperationPolicy` se registra para `EppOperacion` en `AppServiceProvider`.
Los gates `view`, `confirmDelivery`, `confirmReturn`, `viewEvidence`,
`downloadReceipt`, `correct`, `cancel` y `approveSignatureException` reciben
una operacion y comprueban tanto su almacen actual como su trabajador.
`prepareDelivery`/`prepareReturn` reciben almacen y trabajador;
`manageInventory`/`adjustInventory` reciben almacen. `viewAny` comprueba la
capacidad de listado; la consulta del listado debe aplicar ademas
`visibleWarehouseIds` y el alcance de trabajador.

Al invocar Laravel Gate, la primera entrada resuelve la policy registrada
para `EppOperacion`. Preparacion e inventario necesitan la clase como primera
entrada; Laravel la retira antes de llamar al metodo de policy:

```php
$gate = Gate::forUser($usuario);
$gate->authorize('viewAny', EppOperacion::class);
$gate->authorize('prepareDelivery', [EppOperacion::class, $almacen, $personal]);
$gate->authorize('prepareReturn', [EppOperacion::class, $almacen, $personal]);
$gate->authorize('manageInventory', [EppOperacion::class, $almacen]);
$gate->authorize('adjustInventory', [EppOperacion::class, $almacen]);
$gate->authorize('viewEvidence', $operacion);
```

Se importa `App\Models\EppOperacion` y
`Illuminate\Support\Facades\Gate`. Para preparar/gestionar, pasar solo
`$almacen` a Gate busca una policy de `EppAlmacen`, que no esta registrada,
y deniega incluso a ADMIN. La llamada directa al objeto `EppOperationPolicy`
recibe usuario, almacen y, cuando aplica, trabajador, sin prefijo de clase.

Las futuras rutas deben usar sesion web propia (`web.auth`), permiso directo
`web.permission:epps,<capacidad>` y la policy/servicio de alcance. Los cambios
de estado, reglas de firma e inventario pertenecen a los servicios de dominio;
esta policy comprueba autorizacion. No hay bypass de estado laboral o de
firma por rol privilegiado.

## Firma por testigo autorizado

`confirmWithWitness()` recibe un aprobador autorizado por
`approveSignatureException` (`epps.aprobar_excepcion_firma`) y revalida el
permiso de confirmar del operador que preparo el lote. Se conserva la semantica
de roles privilegiados de la policy existente. El aprobador debe ser distinto
del operador y del testigo. El testigo debe ser un usuario activo vinculado a
Personal, con nombre/documento e identidad distinta del trabajador receptor.
Se exige motivo y una firma PNG real, con las mismas validaciones de tinta que
la firma normal. La aceptacion identifica expresamente `TESTIGO_AUTORIZADO`,
sin atribuir su dibujo al trabajador. `RECHAZADO` o un evento
`FIRMA_RECHAZADA` impiden convertir una negativa en excepcion.
