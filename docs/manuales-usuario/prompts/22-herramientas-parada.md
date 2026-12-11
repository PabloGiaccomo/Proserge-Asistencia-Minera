# Prompt 22: Herramientas por parada

Elabora el manual de usuario de Proserge **22 - Herramientas por parada** para supervisores, responsables de grupos y logística. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 11, 13.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Abrir la parada y seleccionar el grupo correspondiente.
2. Preparar la lista por grupo con ítem, cantidad y observaciones.
3. Usar sugerencias del catálogo y revisar importaciones de formato si están disponibles.
4. Guardar borrador, enviar y comprobar estado o confirmación del pedido.
5. Actualizar atención o pedido según el rol y la pantalla.
6. Consultar seguimiento y generar recordatorios solo cuando corresponda.

**Regla o límite que debes comprobar especialmente:**
Distinguir guardar de enviar y de confirmar atención. Un recordatorio no es un pedido atendido. Explicar en qué momento se muestra cada acción y quién puede ejecutarla.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/ParadaHerramientas
- resources/views/parada-herramientas
- routes/web.php
- tests/Feature/ParadaHerramientaServiceTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Preparar y enviar una lista ficticia, después comprobar su recepción o estado.

Crea docs/manuales-usuario/guias/22-herramientas-parada/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/22-herramientas-parada/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
