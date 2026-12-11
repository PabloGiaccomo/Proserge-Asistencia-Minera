# Prompt 06: Documentos del trabajador

Elabora el manual de usuario de Proserge **06 - Documentos del trabajador** para rr.hh. y revisores documentales autorizados. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 03.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Abrir los documentos de un trabajador y revisar pendientes.
2. Cargar y consultar archivos según tipo.
3. Entender PENDIENTE, CARGADO, OBSERVADO, APROBADO y NO_APLICA.
4. Observar o aprobar con los permisos correspondientes.
5. Descargar documentos individuales o una selección y reconocer las carpetas del ZIP.
6. Identificar el contrato firmado y las evidencias de otros procesos sin confundir su finalidad.

**Regla o límite que debes comprobar especialmente:**
Un archivo CARGADO no equivale a APROBADO. La documentación personal y los contratos son privados. No enseñar sustitución o eliminación de historial sin una acción vigente y autorizada.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Personal/Controllers/PersonalDocumentoController.php
- resources/views/personal/documentos
- app/Modules/Personal/Services/PersonalDocumentoDownloadService.php
- docs/BUSINESS_RULES_RRHH.md

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Cargar un documento ficticio, revisarlo, observarlo o aprobarlo y descargarlo.

Crea docs/manuales-usuario/guias/06-documentos-personal/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/06-documentos-personal/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
