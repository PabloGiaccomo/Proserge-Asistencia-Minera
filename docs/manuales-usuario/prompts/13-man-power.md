# Prompt 13: Man Power y distribución diaria

Elabora el manual de usuario de Proserge **13 - Man Power y distribución diaria** para coordinación de operaciones y responsables de grupos. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 11, 12.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Seleccionar parada, plan, actividad SAIT, fecha y turno.
2. Crear o preparar el grupo diario con destino, horario y responsable.
3. Distribuir integrantes desde asignaciones activas de RQ Proserge.
4. Interpretar cantidad planificada, distribuida y diferencia.
5. Retirar, reubicar o cancelar conservando trazabilidad.
6. Copiar o pegar estructura entre días o SAIT y revisar exactamente el destino antes de confirmar.

**Regla o límite que debes comprobar especialmente:**
La selección por defecto puede ser el siguiente día operativo. Un grupo pertenece a un solo SAIT. Copiar sobre otro destino puede reemplazar grupos vigentes de ese SAIT; no debe afectar otros SAIT. Verificar restricciones cuando ya existe asistencia.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/ManPower
- resources/views/man-power
- docs/man-power-planificacion.md
- docs/asistencia-ejecucion.md
- tests/Feature/ManPowerApiTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Preparar dos grupos ficticios y comprobar día, turno, SAIT, responsable e integrantes antes de programarlos.

Crea docs/manuales-usuario/guias/13-man-power/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/13-man-power/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
