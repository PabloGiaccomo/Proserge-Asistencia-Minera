# Estándar de los manuales de usuario de Proserge

Actualizado el 30 de noviembre de 2026.
Aplicación: todas las guías del [plan maestro](PLAN_MAESTRO.md).
Público: personas con poca experiencia digital. El tono será respetuoso, directo y paciente.

## 1. Qué debe conseguir cada guía

Una persona debe poder completar una tarea real sin ayuda del autor. El manual debe indicar dónde empezar, qué necesita, qué hacer, qué resultado comprobar y qué hacer si no puede continuar.

La guía de usuario explica pantallas y decisiones operativas. Los archivos de código, rutas técnicas, pruebas y dudas de implementación se guardan en EVIDENCIAS.md, fuera del cuerpo destinado al usuario.

## 2. Lenguaje y presentación

- Escribir en español claro. Usar “Haz clic”, “Selecciona”, “Escribe”, “Revisa” y “Pulsa Guardar”.
- Usar el nombre exacto del botón o campo visible. No cambiar “Enviar” por “Guardar” ni “Cerrar” por “Finalizar”.
- Explicar una sigla la primera vez que aparezca. Conservar RQ, SAIT, EMO, EPP y Man Power cuando sean los términos operativos utilizados.
- Una acción principal por paso numerado. Dividir procedimientos largos en etapas con un resultado reconocible.
- Evitar “simplemente”, “obviamente”, “como todos saben” y cualquier expresión que culpe al usuario.
- Explicar los campos en el orden de la pantalla, señalando cuáles son obligatorios y cuáles pueden dejarse vacíos.
- Acompañar estados con significado y siguiente paso. No depender solo del color o de un icono.
- Dar un ejemplo ficticio completo por tarea principal. No copiar personas, documentos, salarios, diagnósticos, firmas, teléfonos o correos reales.
- Usar párrafos cortos y capturas legibles. Una imagen de toda la pantalla sirve para orientarse; un recorte sirve para indicar la acción.
- No fijar un número de páginas: dividir por tarea y por público antes de comprimir instrucciones.

## 3. Estructura obligatoria de MANUAL.md

### Cobertura de todos los controles

Cada guía debe inventariar todos los botones, enlaces de acción, iconos interactivos, pestañas y controles visibles de sus pantallas, incluidos los que aparecen en menús, modales, filas y vistas de celular. Para cada control explicar su nombre exacto, ubicación, para qué sirve, cuándo usarlo, requisitos o permisos, pasos y resultado esperado. Explicar también por qué puede no aparecer o estar deshabilitado. Marcar su comprobación y captura en BOTONES_Y_CONTROLES.md; no dar la guía por completa con controles omitidos.

El manual integral se entrega en Word y en un PDF común con índice navegable. Cada capítulo reúne sus propias capturas. Los controles compartidos se explican en el capítulo 00 y se referencian cuando reaparecen. Las acciones propias de cada módulo se documentan en su capítulo.

### Formato CDPERU

Usar como fuente visual el acta CDPERU `ActaGestiondeCambios20-05-2026.docx`, ya aplicada al [informe de noviembre](../../storage/codex_outputs/Informe_Avance_Noviembre_2026_CDPERU.docx). Conservar el membrete, la geometría y las franjas azules. Adaptar el bloque de identificación al manual con guía, código, versión, fecha, destinatarios y estado editorial. Guardar las figuras en proporción original, con pie numerado y cerca del paso. Usar una vista general para ubicación y un recorte cuando el texto o el control pierdan legibilidad al reducir la imagen.

1. Portada: título, código de guía, versión, fecha, versión del sistema comprobada y estado editorial.
2. Para quién es y para qué sirve: tareas que permite completar y quién interviene.
3. Antes de empezar: acceso, permiso necesario, datos/documentos y proceso previo.
4. Cómo entrar: recorrido desde una pantalla reconocible y alternativa real si no hay enlace en el menú.
5. Reconocer la pantalla: filtros, pestañas, tabla, acciones y mensajes.
6. Procedimientos: uno por tarea, con pasos, ejemplos y resultados.
7. Estados y pendientes: qué significan y cuál es la siguiente acción.
8. Errores y dudas frecuentes: síntoma, comprobación y acción recomendada.
9. Operaciones delicadas: efecto de confirmar, enviar, firmar, cerrar, reemplazar o anular, según el módulo.
10. Guía para pedir ayuda: información mínima del problema y área responsable por confirmar con la empresa.
11. Práctica con datos ficticios y lista de comprobación.
12. Guías relacionadas y registro de versión.

Las secciones que no apliquen se pueden omitir con una justificación en EVIDENCIAS.md. No rellenarlas con funciones inventadas.

## 4. Plantilla para cada procedimiento

**Quiero:** una tarea concreta, por ejemplo “Registrar una devolución parcial de EPP”.

**Antes de empezar:** qué registro debe existir, quién puede hacerlo y qué información preparar.

**Cómo entrar:** menú o enlace realmente comprobado.

| Paso | Qué haces | Qué debes ver |
|---|---|---|
| 1 | Una acción concreta con la etiqueta visible. | La pantalla o selección esperada. |
| 2 | La siguiente acción concreta. | La comprobación correspondiente. |

**Antes de confirmar:** qué cambia y qué conviene revisar, cuando exista impacto operativo.

**Terminaste cuando:** dato, mensaje, estado, archivo o saldo que demuestra que se completó.

**Si no puedes continuar:** comprobaciones seguras y área a la que corresponde derivar el caso.

**Capturas:** identificadores y pies de imagen asociados a los pasos.

**Ejemplo:** caso ficticio, sin datos reales y con resultado coherente con el sistema.

## 5. Capturas y uso desde celular

- Capturar la versión que se vaya a usar para capacitación, con una cuenta de prueba del público descrito.
- Mostrar los permisos reales de ese perfil; una captura de administrador no prueba lo que puede hacer un supervisor.
- Usar datos ficticios preparados en un entorno aislado. No hacer movimientos reales solo para conseguir una captura.
- No generar pantallas con IA ni presentar maquetas como evidencia del sistema.
- Señalar con números o recuadros la acción. No tapar etiquetas, mensajes o resultados.
- Capturar entrada a la pantalla, operación principal, revisión/confirmación, resultado y al menos un bloqueo o error útil.
- Para flujos usados en campo, verificar computadora y celular. En cámara o lector, indicar si falta comprobar el equipo físico.
- Guardar imágenes en guias/CODIGO-NOMBRE/imagenes/ con nombres como G14-C03-cerrar-asistencia.png.
- Por captura registrar: pantalla, perfil, tamaño de pantalla, paso, pie de imagen y fecha.
- Si faltan capturas, registrar el hueco en CAPTURAS_PENDIENTES.md. El texto puede avanzar como BORRADOR; el manual no queda listo para publicar hasta completar la comprobación visual.

## 6. Evidencia y límites de lo que se afirma

Leer AGENTS.md, docs/CODEX_CONTEXT.md, los mapas y la regla del módulo. Consultar el grafo existente como orientación y comprobar los puntos críticos en el código vigente.

Para cada procedimiento registrar en EVIDENCIAS.md:

| Procedimiento | Pantalla y entrada | Perfil/permiso | Fuente de comportamiento | Prueba existente | Verificación en navegador | Pendientes |
|---|---|---|---|---|---|---|

Distinguir:

- **Código revisado:** comportamiento inferido de rutas, controladores, servicios, vistas y pruebas leídas.
- **Pantalla comprobada:** recorrido ejecutado en entorno de demostración.
- **Versión desplegada comprobada:** recorrido comparado con la versión usada por la empresa.
- **Pendiente de confirmación:** contradicción, dato organizativo o acción que todavía no puede explicarse con certeza.

Una API o un servicio no prueba que exista un botón. Una prueba leída no equivale a una prueba ejecutada. Una ruta accesible directamente no prueba que esté en el menú. No publicar instrucciones para funciones futuras, controles deshabilitados o pantallas sin acceso comprobado.

Si la documentación contradice al código o a otra regla, registrar el conflicto y su fuente; comprobar el comportamiento y resolver con el responsable cuando afecte una regla operativa. No cambiar la aplicación ni establecer una nueva política para terminar el manual.

## 7. Entregables por guía

Fuente revisable:

- MANUAL.md: manual completo.
- GUIA_RAPIDA.md: consulta de una o dos páginas al maquetar, centrada en las tareas más frecuentes.
- CAPTURAS_PENDIENTES.md: lista de imágenes necesarias y estado de cada una; puede quedar sin pendientes al completar la guía.
- EVIDENCIAS.md: fuentes, permisos, verificación, discrepancias y datos por confirmar.
- BOTONES_Y_CONTROLES.md: inventario completo de controles y cobertura de uso, comprobación y captura.
- imagenes/: capturas de demostración verificadas.

Entrega para capacitación, cuando el contenido esté validado:

- Word editable y PDF con índice navegable, numeración y capturas legibles.
- Guía rápida en PDF.
- Archivos generados en outputs/manuales-usuario/CODIGO-NOMBRE/, fuera de los fuentes documentales. No agregarlos al repositorio accidentalmente.

Si el formato final todavía no está disponible, entregar el borrador editable y enumerar lo pendiente. No afirmar que existe un Word, PDF o captura que no se haya generado y revisado.

## 8. Criterio para publicar

- Todas las tareas del alcance están cubiertas o la limitación está explicada.
- Los nombres de campos, pasos y permisos corresponden a la versión comprobada.
- Los procedimientos críticos se recorrieron en demostración con resultados antes/después.
- Hay ejemplos y capturas ficticios, sin datos privados.
- Los estados, errores y siguientes acciones son entendibles.
- Una persona del área revisó la regla operativa.
- Una persona que no conoce la pantalla pudo completar la práctica sin indicaciones orales; se incorporaron sus dificultades.
- Word y PDF fueron abiertos y revisados: sin cortes de tablas, texto diminuto ni capturas ilegibles.
- Versión, fecha, responsable y pendientes aparecen explícitos.

Estados editoriales: PENDIENTE -> BORRADOR -> EN REVISIÓN OPERATIVA -> EN PRUEBA CON USUARIO -> LISTO PARA PUBLICAR -> PUBLICADO. Un cambio de pantalla o regla devuelve la guía afectada a revisión.
