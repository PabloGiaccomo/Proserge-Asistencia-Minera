# Prompt 09: Citas EMO y control de cursos programados

Elabora el manual de usuario de Proserge **09 - Citas EMO y control de cursos programados** para responsables de programación, registro de resultados y seguimiento. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 08.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Distinguir programar una cita, registrar asistencia y registrar resultado.
2. Programar, reprogramar, anular o regularizar citas según permiso.
3. Registrar resultados EMO y el detalle de observaciones o restricciones.
4. Consultar cursos y citas programadas por fecha, mina, clínica y estado.
5. Exportar el control filtrado e interpretar su alcance.
6. Administrar clínicas o categorías y revisar la carga masiva de cursos/EMO si está disponible.

**Regla o límite que debes comprobar especialmente:**
El Master no crea citas EMO. Varias minas solo comparten cita bajo las reglas vigentes del mismo examen y enlaces explícitos. El reporte de programados no es la asistencia operativa de un grupo.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Personal/Services/EmoAppointmentService.php
- app/Modules/Personal/Services/PersonalMinaScheduledControlService.php
- app/Modules/Personal/Controllers/PersonalMinaScheduledControlExportController.php
- resources/views/personal/habilitacion-minera
- docs/HABILITACION_CARGA_MASIVA.md

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Programar y reprogramar una cita ficticia, completarla y ubicarla en el control exportado.

Crea docs/manuales-usuario/guias/09-citas-emo-control/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/09-citas-emo-control/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
