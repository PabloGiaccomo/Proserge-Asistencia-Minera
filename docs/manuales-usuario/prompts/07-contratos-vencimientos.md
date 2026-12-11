# Prompt 07: Contratos y vencimientos

Elabora el manual de usuario de Proserge **07 - Contratos y vencimientos** para rr.hh. y responsables autorizados de contratos. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 03, 06.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Preparar datos del contrato y descargar formatos disponibles.
2. Subir el contrato firmado y comprobar la vigencia y situación laboral.
3. Consultar contratos actuales e históricos.
4. Trabajar con Vencimientos: filtros, fechas y decisiones pendientes.
5. Preparar renovación, renovar o registrar reingreso sin sobrescribir el contrato anterior.
6. Registrar no renovación, cierre, cese o anulación controlada cuando exista autorización.

**Regla o límite que debes comprobar especialmente:**
Los contratos históricos o cerrados no se sobrescriben. Una renovación futura no debe desactivar el contrato vigente. Diferenciar editar datos, subir firmado y cambiar la situación laboral.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Personal/Controllers/PersonalContratoController.php
- app/Modules/Personal/Controllers/PersonalContratoDatoController.php
- app/Modules/Personal/Controllers/PersonalContratoFormatoController.php
- app/Modules/Personal/Services/PersonalContratoService.php
- resources/views/personal/contratos

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Resolver tres casos ficticios: primer contrato, renovación futura y no renovación al vencimiento.

Crea docs/manuales-usuario/guias/07-contratos-vencimientos/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/07-contratos-vencimientos/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
