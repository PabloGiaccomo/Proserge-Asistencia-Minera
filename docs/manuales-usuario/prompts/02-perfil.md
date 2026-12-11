# Prompt 02: Mi Perfil

Elabora el manual de usuario de Proserge **02 - Mi Perfil** para usuarios con acceso a perfil. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 00.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Abrir Mi Perfil desde la tarjeta de usuario.
2. Consultar nombre, correo, rol y estado de la cuenta.
3. Entender la información de accesos y minas que presenta la pantalla.
4. Distinguir una consulta de perfil de una modificación de datos personales.
5. Solicitar corrección de datos al área responsable.

**Regla o límite que debes comprobar especialmente:**
La pantalla es de consulta. La vista vigente separa Alcance por mina y Habilitación del trabajador. Evaluaciones diarias presenta cantidad, promedio, fecha y estados sin datos, según cuenta y permisos. Documentar estos casos y las entradas desde la tarjeta de usuario y Ver perfil.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Perfil/Controllers/PerfilPageController.php
- resources/views/perfil/index.blade.php
- resources/views/partials/sidebar.blade.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Identificar la cuenta activa y reconocer a quién reportar un dato incorrecto.

Crea docs/manuales-usuario/guias/02-perfil/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/02-perfil/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
