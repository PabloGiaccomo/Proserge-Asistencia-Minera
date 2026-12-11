# Prompt 16: Faltas y correcciones

Elabora el manual de usuario de Proserge **16 - Faltas y correcciones** para rr.hh. y responsables autorizados de incidencias de asistencia. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 15.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Buscar la falta y consultar fecha, origen, trabajador y asistencia relacionada.
2. Distinguir una ausencia pendiente de una falta generada al cierre.
3. Consultar motivo, estado y correcciones previas.
4. Corregir o justificar con los datos y motivos que requiera la acción.
5. Anular cuando corresponda y revisar el historial.
6. Comprobar el resultado en la asistencia y reportes relacionados.

**Regla o límite que debes comprobar especialmente:**
No confundir corregir una falta con borrar historial ni con reapertura general de una jornada. Verificar cómo se registra la hora en regularizaciones históricas y qué efecto tiene cada acción.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Faltas
- resources/views/faltas
- docs/asistencia-ejecucion.md
- tests/Feature/FaltasApiTest.php
- tests/Feature/AsistenciaFaltasWebTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Resolver una falta ficticia con sustento y comprobar el antes/después.

Crea docs/manuales-usuario/guias/16-faltas/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/16-faltas/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
