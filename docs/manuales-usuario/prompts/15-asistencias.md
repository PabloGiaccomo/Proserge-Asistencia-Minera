# Prompt 15: Asistencias: control, cierre y reapertura

Elabora el manual de usuario de Proserge **15 - Asistencias: control, cierre y reapertura** para responsables autorizados de control de asistencia. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 13, 14.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Buscar jornadas por fecha, mina, parada, grupo y responsable según filtros existentes.
2. Abrir el padrón y entender de dónde salen los integrantes.
3. Consultar y corregir estados con las acciones permitidas.
4. Identificar pendientes, ausencias automáticas y marcas existentes.
5. Cerrar y comprender los efectos sobre faltas y ejecución.
6. Reabrir con autorización, revisar las correcciones y cerrar de nuevo sin perder el historial.

**Regla o límite que debes comprobar especialmente:**
El padrón sale de Man Power; los pasajeros de transporte no crean asistencia. Cerrar genera faltas solo para AUSENTE. Reabrir anula las faltas activas de ese cierre conservando eventos históricos. Verificar qué estados ofrece cada pantalla.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Asistencia
- resources/views/asistencia
- docs/asistencia-ejecucion.md
- tests/Feature/AsistenciaApiTest.php
- tests/Feature/AsistenciaFaltasWebTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Revisar una asistencia ficticia cerrada, reabrirla con permiso y comprobar el efecto de un nuevo cierre.

Crea docs/manuales-usuario/guias/15-asistencias/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/15-asistencias/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
