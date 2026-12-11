# Prompt 17: Evaluaciones y consulta de resultados

Elabora el manual de usuario de Proserge **17 - Evaluaciones y consulta de resultados** para evaluadores autorizados, supervisión, residentes y gerencia según permiso. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 15.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Distinguir evaluación diaria, de supervisores y de residentes.
2. Identificar pendientes, personas evaluables y evaluaciones registradas.
3. Completar criterios, incidencias y observaciones; guardar y comprobar el resultado.
4. Explicar los requisitos vigentes de evaluación desde asistencia y el flujo directo si está expuesto.
5. Consultar historial propio o ampliado, promedios, comparación y Dashboard.
6. Importar históricos solo si existe acceso operativo y describir validaciones y resultados.

**Regla o límite que debes comprobar especialmente:**
Diaria y residentes usan escala sobre 20; supervisores sobre 100. No mezclar los promedios como si fueran comparables. Verificar ausencia de autoevaluación, duplicados, permiso y vínculo del evaluador; separar flujos diarios desde asistencia y directos.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Evaluaciones
- resources/views/evaluaciones
- docs/evaluaciones.md
- tests/Feature/EvaluacionDiariaDirectaTest.php
- tests/Feature/EvaluacionesWebTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Completar una evaluación ficticia del tipo permitido y consultar su resultado con los mismos filtros.

Crea docs/manuales-usuario/guias/17-evaluaciones/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/17-evaluaciones/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
