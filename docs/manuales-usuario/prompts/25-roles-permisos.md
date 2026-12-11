# Prompt 25: Roles, permisos y alcance

Elabora el manual de usuario de Proserge **25 - Roles, permisos y alcance** para administradores autorizados de seguridad. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 00.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Consultar, crear, duplicar y editar roles según acciones disponibles.
2. Entender Ver, Dashboard y cada permiso de acción independiente.
3. Distinguir rol principal, roles adicionales y roles activos/inactivos.
4. Asignar el mínimo acceso operativo y revisar el alcance de mina.
5. Guardar la matriz completa y comprobar lo que el usuario realmente puede ver y hacer.
6. Documentar excepciones administrativas existentes y mantener un registro de cambios.

**Regla o límite que debes comprobar especialmente:**
Los checks son independientes; lo ausente en el formulario puede guardarse como false. Otro rol activo puede seguir concediendo un permiso. GERENTE no equivale a acceso total por su nombre. El alcance por mina no concede por sí solo marcar o cerrar asistencia.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Seguridad/Services/RoleManagementService.php
- app/Support/Rbac/PermissionCatalog.php
- app/Support/Rbac/PermissionMatrix.php
- resources/views/seguridad/roles
- tests/Feature/RolePermissionCheckboxTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Configurar un rol de prueba que consulte un módulo sin poder escribir y comprobar ambos resultados.

Crea docs/manuales-usuario/guias/25-roles-permisos/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/25-roles-permisos/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
