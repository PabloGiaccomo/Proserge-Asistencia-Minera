# Prompt 10: Bienestar y restricciones del personal

Elabora el manual de usuario de Proserge **10 - Bienestar y restricciones del personal** para bienestar, rr.hh. y responsables autorizados. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 03.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Buscar trabajador y consultar bloqueos o restricciones.
2. Registrar el tipo, periodo, motivo y evidencia que permita el formulario.
3. Consultar descansos médicos, gestación, vacaciones u otros tipos realmente disponibles.
4. Actualizar o finalizar una restricción mediante acciones existentes.
5. Revisar historial y la información que afecta disponibilidad operativa.
6. Coordinar con RR.HH. u Operaciones ante un bloqueo.

**Regla o límite que debes comprobar especialmente:**
Explicar el efecto real de cada tipo; no equiparar una restricción con cese ni suponer que todos los tipos bloquean de la misma manera. Usar casos ficticios sin datos médicos reales.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Bienestar
- resources/views/bienestar
- tests/Feature/BienestarBloqueosTest.php
- docs/BUSINESS_RULES_RRHH.md

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Registrar una restricción ficticia con fechas y verificar cómo se consulta y finaliza.

Crea docs/manuales-usuario/guias/10-bienestar/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/10-bienestar/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
