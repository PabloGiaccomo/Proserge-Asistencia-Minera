# Prompt 24: Administración de usuarios

Elabora el manual de usuario de Proserge **24 - Administración de usuarios** para administradores autorizados de cuentas. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 00, 25.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Buscar, crear y consultar cuentas.
2. Vincular al trabajador y asignar roles según el formulario vigente.
3. Actualizar datos y activar o desactivar cuentas.
4. Administrar el alcance por mina sin confundirlo con habilitación del trabajador.
5. Restablecer contraseña y configurar preferencias de notificaciones si existe permiso.
6. Verificar el acceso usando un perfil de prueba con las capacidades esperadas.

**Regla o límite que debes comprobar especialmente:**
No confundir cuenta con trabajador ni alcance de mina con habilitación minera. Preferencias de notificación no conceden permisos. Explicar controles de eliminación sin proponer borrar auditoría.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Seguridad
- resources/views/seguridad/usuarios
- app/Support/Rbac/PermissionCatalog.php
- tests/Feature/WebPermissionMiddlewareTest.php
- tests/Feature/UsuarioNotificationTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Preparar una cuenta ficticia con acceso limitado y comprobar sus pantallas y acciones.

Crea docs/manuales-usuario/guias/24-usuarios/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/24-usuarios/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
