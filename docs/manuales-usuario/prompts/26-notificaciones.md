# Prompt 26: Notificaciones y seguimiento de avisos

Elabora el manual de usuario de Proserge **26 - Notificaciones y seguimiento de avisos** para usuarios con acceso a notificaciones; administradores en un anexo. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 00.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Abrir la campana y reconocer pendientes, prioridad y fecha.
2. Consultar un aviso y abrir la tarea de origen.
3. Marcar como leído, marcar todos o archivar si el usuario puede actualizar.
4. Entender la diferencia entre leer un aviso y resolver la tarea.
5. Reconocer por qué un aviso o una acción puede dejar de estar disponible.
6. Configurar preferencias únicamente donde esté implementado y con el permiso correspondiente.

**Regla o límite que debes comprobar especialmente:**
Abrir un aviso no equivale automáticamente a marcarlo leído ni a resolver la tarea. Respetar permisos de origen y de actualización. No prometer mensajes por correo, WhatsApp u otros canales sin evidencia.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Notificaciones
- resources/views/partials/header.blade.php
- app/Modules/Seguridad
- tests/Feature/NotificationAuthorizationTest.php
- tests/Feature/NotificationUserPreferencesTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Abrir un aviso ficticio, revisar la tarea de origen y marcarlo o archivarlo sin confundirlo con tarea resuelta.

Crea docs/manuales-usuario/guias/26-notificaciones/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/26-notificaciones/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
