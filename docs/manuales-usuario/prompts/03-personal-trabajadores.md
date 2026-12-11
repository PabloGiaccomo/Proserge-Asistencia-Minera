# Prompt 03: Personal: registro y consulta de trabajadores

Elabora el manual de usuario de Proserge **03 - Personal: registro y consulta de trabajadores** para rr.hh. y personal autorizado para consultar o mantener trabajadores. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 00.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Buscar por documento o nombre y utilizar los filtros del listado.
2. Revisar el detalle y diferenciar datos personales, situación laboral y habilitación minera.
3. Registrar y editar trabajadores según las acciones disponibles.
4. Registrar personal antiguo y regularizar existentes sin duplicarlos.
5. Revisar los controles autorizados de cese, activación y lista negra; derivar el ciclo contractual a la guía 07.
6. Importar y exportar Excel, revisar formato, resultados y errores; administrar puestos si la pantalla lo permite.

**Regla o límite que debes comprobar especialmente:**
Nadie queda ACTIVO sin contrato firmado vigente. No enseñar a forzar estados. El importador general de Personal no debe confundirse con el Master minero ni describirse como si ya tuviera su preview.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Personal/Controllers/PersonalPageController.php
- app/Modules/Personal/Controllers/PersonalImportController.php
- app/Modules/Personal/Services/ImportPersonalService.php
- resources/views/personal
- docs/BUSINESS_RULES_RRHH.md

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Localizar a un trabajador ficticio, revisar sus pendientes y elegir la siguiente acción sin duplicarlo.

Crea docs/manuales-usuario/guias/03-personal-trabajadores/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/03-personal-trabajadores/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
