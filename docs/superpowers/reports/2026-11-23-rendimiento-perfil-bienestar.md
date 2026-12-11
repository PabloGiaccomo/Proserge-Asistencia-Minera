# Rendimiento: Perfil y resumen diario de Bienestar

Fecha: 2026-11-23. Alcance: lecturas, sin cambios de reglas operativas,
contratos, archivos privados, vistas, assets ni migraciones del repositorio.

## Causa y cambios

- Perfil obtenia todo el historial diario del trabajador y autorizaba cada
  modelo antes de calcular tres indicadores. `EvaluacionDesempenoService`
  comparte ahora una consulta de lectura autorizada entre listado y resumen;
  `summaryForWorker` devuelve conteo, promedio condicionado a 0..20 y fecha
  maxima mediante un agregado SQL, solo de revisiones `VALIDA`.
- La autorizacion conserva el autor usuario (no el supervisor), acceso propio
  directo, privilegio de administracion, alcance del destino y excepcion de
  historicos sin mina. No introduce fallback de `destino_id` a `mina_id`.
  `find()` conserva su autorizacion individual y sirve de control independiente.
- Bienestar repetia cinco veces el mismo filtro de bloqueos diarios. Un agregado
  condicional calcula los cinco contadores; conserva `visiblesEnRango`, personas
  existentes, visibilidad, estado y fechas inclusivas. Los indicadores diarios
  siguen siendo independientes del buscador y del periodo del listado.

## Evidencia y verificacion

- TDD Perfil: con 100 evaluaciones, regresion roja por hidratar 100 modelos
  cuando el presupuesto esperado era cero. Verde con 1, 10 y 100 evaluaciones:
  cero modelos hidratados y una consulta agregada de evaluaciones por resumen.
  El fixture incluye una revision anulada mas reciente y un puntaje fuera de
  escala; ninguno altera indebidamente los indicadores.
- Matriz de 56 decisiones de lectura comparadas contra `find()` y expectativas
  explicitas: permiso de ver otros activado/desactivado, privilegio de
  administracion activado/desactivado, historicos, destinos y autor propio.
- La revision cruzada detecto diferencias entre igualdad PHP exacta y collation
  MySQL insensible a mayusculas y espacios finales. Regresiones rojas cubrieron
  `directa`, `historica`, `DIRECTA `, `HISTORICA ` y destino `MINA `; otra roja
  demostro que `valida` y `VALIDA ` no deben contar como `VALIDA`. Comparaciones
  binarias en esos puntos conservan la semantica PHP anterior sin cambiar policy.
- TDD Bienestar: roja por cinco consultas de indicadores frente a presupuesto
  de una; verde con los mismos resultados, incluidos bloqueos de persona cesada
  y un buscador que no devuelve filas.
- Comando focalizado: `php vendor/phpunit/phpunit/phpunit --configuration
  phpunit.xml tests/Feature/PerfilResumenTest.php
  tests/Feature/BienestarSummaryPerformanceTest.php
  tests/Feature/EvaluacionesApiTest.php
  tests/Feature/EvaluacionDiariaDirectaTest.php
  tests/Feature/EvaluacionesWebTest.php`.
- Resultado final: **55 tests, 381 assertions, aprobados**; 23.363 s y 62 MB
  del proceso completo. Una ejecucion previa encontro un deadlock al crear
  usuario en `EvaluacionesApiTest::test_supervisor_y_residente_respetan_reglas_acceso`
  mientras otros procesos usaban la misma base; la repeticion individual y la
  suite relevante completa pasaron. Esos tiempos no son un benchmark HTTP.
- Verificacion posterior a corregir collation: Perfil y Bienestar **7 tests,
  96 assertions, aprobados**; no se repitio la suite amplia para evitar competir
  con la verificacion global central.
- `php -l`: aprobado en los tres archivos productivos y dos tests.
  `git diff --check`: aprobado en el alcance. Pint aplicado a ambos tests;
  los controladores/servicio conservan diferencias de estilo preexistentes.

## Entorno, pendientes y despliegue

MySQL exclusivamente `127.0.0.1:3306/proserge_app_test`, usuario root sin clave;
variables de testing exportadas explicitamente. La base carecia inicialmente
de `estado_revision`: el test Perfil existente tambien fallaba. Tras revision
y pausa coordinada de otros tests, se ejecuto **solo** `up()` de la migracion
existente `2026_11_04_000900_add_revision_to_evaluaciones_de_asistencia.php`, con
verificacion previa de host y `SELECT DATABASE()`. No se ejecuto migracion
general, DDL contra produccion ni se agregaron migraciones.

No se midieron HTTP, p95, EXPLAIN, concurrencia ni dispositivos reales; tampoco
se afirma una velocidad de produccion. La suite global se coordina en el agente
principal para evitar procesos de pruebas simultaneos. El listado de Bienestar
continua materializando su detalle completo; este cambio solo optimiza sus
indicadores. Listado de Evaluaciones conserva contrato y orden por fecha.

Despliegue: los tres archivos PHP productivos. Requiere el esquema de revision
de evaluaciones ya definido por la migracion existente. No requiere build ni
cambios de vistas. Rollback: restaurar esos tres archivos de forma conjunta.
