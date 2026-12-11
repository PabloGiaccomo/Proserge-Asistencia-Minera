# Prompt 20: EPP: catálogo e inventario por almacén

Elabora el manual de usuario de Proserge **20 - EPP: catálogo e inventario por almacén** para administradores de catálogo y responsables de almacén con permisos específicos. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 19.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Consultar catálogo e identificación de ítems y características realmente configurables.
2. Distinguir catálogo, saldo del trabajador y existencia de un almacén.
3. Consultar almacenes y existencias del alcance permitido.
4. Registrar apertura o ajuste mediante revisión y confirmación.
5. Preparar entregas y devoluciones del flujo con inventario.
6. Consultar movimientos y tramitar correcciones o excepciones permitidas.

**Regla o límite que debes comprobar especialmente:**
/epps/inventario es un flujo distinto del registro habitual de Entregas y cambios. No exigir una apertura de almacén para todas las entregas ni conceder inventario a quien solo puede operar EPP diario.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Epps/Controllers/EppInventoryPageController.php
- app/Modules/Epps/Services
- resources/views/epps
- docs/EPP_INVENTARIO.md
- docs/EPP_AUTORIZACION.md

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Revisar una existencia ficticia, registrar un ajuste autorizado con motivo y comprobar el movimiento.

Crea docs/manuales-usuario/guias/20-epp-inventario/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/20-epp-inventario/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
