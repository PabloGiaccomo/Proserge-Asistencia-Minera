# Prompt 05: Completar la ficha: postulante o trabajador

Elabora el manual de usuario de Proserge **05 - Completar la ficha: postulante o trabajador** para postulantes y trabajadores que reciben acceso a una ficha. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** ninguna; debe poder utilizarse de forma independiente.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Reconocer cómo abrir el enlace o acceso recibido.
2. Completar datos por sección y revisar los campos obligatorios.
3. Seleccionar y cargar documentos legibles, foto, firma y huella cuando correspondan.
4. Revisar antes de enviar y reconocer la confirmación.
5. Corregir observaciones y reenviar cuando el flujo lo permita.
6. Resolver enlace vencido, clave incorrecta, archivo rechazado y envío incompleto desde computadora o celular.

**Regla o límite que debes comprobar especialmente:**
No exigir una cuenta interna al flujo público si no corresponde. No prometer autoguardado ni recuperación de un borrador sin comprobarlo. Nunca publicar claves, tokens o enlaces reales en capturas.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Personal/Controllers/PublicPersonalFichaController.php
- app/Modules/Personal/Controllers/PublicPersonalIngresoController.php
- resources/views/ficha-public
- tests/Feature/PublicPersonalIngresoMobileViewTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Completar una ficha ficticia en celular y reconocer el comprobante de envío.

Crea docs/manuales-usuario/guias/05-ficha-trabajador/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/05-ficha-trabajador/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
