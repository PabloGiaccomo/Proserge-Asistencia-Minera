# Lote de rendimiento publicado por FTPS

Fecha: 2026-11-25, aproximadamente 08:52 America/Lima.
Estado: **19 archivos publicados y verificados** en sistema.proserge.com.

## Alcance y conciliacion

Se publicaron los 19 PHP/Blade enumerados en
`2026-11-25-rendimiento-ftps-preparacion.md`: servicios y pantallas de Man Power,
Asistencia, Faltas, RQ Proserge, Personal/Ingresos, Logistica, Herramientas,
Transporte, Evaluaciones/Perfil, Bienestar, dashboards, Notificaciones, Usuarios
y editor RQ Mina. No se publicaron el resto de cambios locales del checkout.

Los 19 originales se descargaron antes de cualquier sustitucion. Diecisiete
coincidian con la base esperada. Transporte y editor RQ Mina no contenian los
cambios OT locales; se generaron versiones conciliadas aplicando exclusivamente
la optimizacion de rendimiento sobre los originales remotos. No se subieron
esos cambios OT ni sus migraciones. El editor conciliado paso nuevamente la
prueba Chrome a 1440 y 390 px con AIT, plegado, edicion, turnos y transporte.

Paquete conciliado local:
`storage/deploy-fixes/proserge-rendimiento-20261125-remoto.zip`.
SHA256: `9aaa52b2a8b0f57404a88514954f631d7b27b88b86620503af4d291b4da67610`.

## Respaldo y publicacion

Respaldo remoto privado, fuera del directorio del sitio:
`/.proserge-performance-20261125-29355489/originals.zip`.
SHA256: `dea501b9874ad5b65f28875f0559f87fa70b3d678d33c85d224a3c8f22caf74f`.

Se verifico el respaldo mediante descarga de retorno. Tambien se descargaron
los 19 archivos de staging y se verificaron sus hashes; una segunda lectura de
los archivos activos confirmo que no habian cambiado durante la preparacion.

Con el mantenimiento temporal activo, los archivos se sustituyeron mediante
renombrado desde staging privado. Los servicios se instalaron antes de sus
consumidores. Se descargaron nuevamente los 19 destinos y se verificaron sus
hashes contra el manifiesto conciliado.

Se uso el auxiliar de mantenimiento ya existente del servidor para limpiar
223 vistas compiladas y reiniciar OPcache, que confirmo `true`. No se instalo
un nuevo ejecutor web. Se retiro el marcador de mantenimiento y se verifico
su ausencia en el listado remoto.

El comprobante `deployment-receipt.json` y el manifiesto permanecen junto al
respaldo remoto privado. El comprobante tambien se verifico mediante descarga.
La copia temporal local de autenticacion cifrada de WinSCP fue eliminada;
la sesion guardada original del usuario no se modifico.

## Comprobaciones y limites

- Conexion FTPS con huella exacta verificada. El certificado corresponde a
  bh8702.banahosting.com; se valido su cadena y nombre, junto con el DNS inverso
  del servidor y los nameservers del dominio. No se acepto un certificado comodin
  ni se enviaron credenciales por FTP sin cifrar.
- `/up` y `/login`: HTTP 200 antes y despues.
- `/usuarios`, `/faltas`, `/personal` y `/rq-mina`: redireccion al login sin
  autenticacion, con respuesta final HTTP 200.
- Los 19 hashes finales y el respaldo remoto fueron comprobados.
- Validacion previa local: 466 tests integrados y 3632 comprobaciones; validacion
  ampliada posterior de Logistica, 46 tests y 402 comprobaciones. Las suites se
  solapan y no se suman como pruebas unicas.
- No se ejecutaron migraciones, semillas, importaciones ni cambios de datos de
  negocio. Tampoco se cambiaron .env, dependencias, assets o archivos privados.
- No se crearon trabajadores, contratos o marcaciones reales como prueba. La
  validacion autenticada de los flujos operativos y las mediciones de latencia
  en dispositivos reales siguen pendientes; salud/login/hashes no las sustituyen.

Los archivos de ejecucion anteriores y el comprobante bastan para revertir
este lote de codigo sin modificar el esquema. No borrar el respaldo privado
como si fuera un temporal de acceso.
