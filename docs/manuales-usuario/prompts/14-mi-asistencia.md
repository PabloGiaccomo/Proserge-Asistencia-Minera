# Prompt 14: Mi Asistencia: tomar asistencia del grupo

Elabora el manual de usuario de Proserge **14 - Mi Asistencia: tomar asistencia del grupo** para responsables de asistencia y usuarios con alcance ampliado autorizado. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 00, 13.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Confirmar la cuenta, fecha, turno y grupo antes de marcar.
2. Consultar solo grupos propios o el alcance ampliado cuando corresponda.
3. Registrar presente, tardanza, ausencia y justificación según acciones visibles.
4. Usar lector de DNI o cámara y resolver integrante no encontrado.
5. Aplicar marcación masiva con revisión previa y entender el límite horario.
6. Revisar pendientes, registrar actividad o suceso y cerrar; utilizar la vista móvil cuando esté habilitada.

**Regla o límite que debes comprobar especialmente:**
Mi Asistencia incluye registro del grupo, no solo consulta del propio trabajador. La hora de marcación la determina el servidor; después del límite no se fuerza PRESENTE. No inventar cámara obligatoria ni prometer disponibilidad de NO_CORRESPONDE en esta pantalla.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/MiAsistencia/Controllers/MiAsistenciaPageController.php
- resources/views/mi-asistencia
- docs/asistencia-ejecucion.md
- tests/Feature/MiAsistenciaWebTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Tomar asistencia de un grupo ficticio con un presente, una tardanza y una justificación, y revisar antes del cierre.

Crea docs/manuales-usuario/guias/14-mi-asistencia/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/14-mi-asistencia/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
