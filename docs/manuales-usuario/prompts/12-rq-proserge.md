# Prompt 12: RQ Proserge y asignación de personal

Elabora el manual de usuario de Proserge **12 - RQ Proserge y asignación de personal** para rr.hh., reclutamiento y coordinación de operaciones. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 03, 08, 11.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Ubicar el requerimiento recibido de RQ Mina.
2. Entender puestos, cantidades solicitadas, asignadas y pendientes.
3. Buscar trabajadores disponibles y revisar los motivos de no disponibilidad.
4. Asignar personal a una posición con el periodo correspondiente.
5. Reemplazar, retirar o actualizar asignaciones mediante acciones disponibles.
6. Comprobar la cobertura y la disponibilidad de la asignación en Man Power.

**Regla o límite que debes comprobar especialmente:**
La documentación antigua sobre ausencia de enlace con Man Power está desactualizada. No prometer que asignar aquí equivale a integrar un grupo diario, tener transporte o contar como asistencia.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/RQProserge
- resources/views/rq-proserge
- docs/rq-proserge-asignaciones.md
- docs/man-power-planificacion.md
- tests/Feature/RQProsergeApiTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Cubrir parcialmente un requerimiento ficticio y comprobar la asignación que puede usar Man Power.

Crea docs/manuales-usuario/guias/12-rq-proserge/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/12-rq-proserge/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
