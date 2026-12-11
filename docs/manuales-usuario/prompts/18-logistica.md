# Prompt 18: Logística: navegación, consultas y servicios

Elabora el manual de usuario de Proserge **18 - Logística: navegación, consultas y servicios** para logística y responsables autorizados de recursos. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 00, 11.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Entender las pestañas disponibles según permiso y conservar el contexto de filtros.
2. Usar Dashboard y revisar tallas, cobertura, vencimientos y entregas.
3. Consultar Herramientas y derivar su preparación a la guía 22.
4. Trabajar Servicios y alquileres: datos de unidad, documentos y recepción que ofrezca el formulario.
5. Interpretar Costos y facturación únicamente según sus funciones implementadas.
6. Acceder a EPP, Kardex y cesados por entregar usando las guías especializadas.

**Regla o límite que debes comprobar especialmente:**
Logística integra nueve pestañas, varias del dominio EPP. La pestaña Costos y facturación no demuestra que exista un sistema contable completo. Distinguir necesidad de transporte, datos logísticos y servicio concreto.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Logistica
- resources/views/logistica/index.blade.php
- docs/transporte-operativo.md
- tests/Feature/LogisticaEppIntegrationTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Filtrar una parada ficticia, localizar sus necesidades y revisar una unidad o documento disponible.

Crea docs/manuales-usuario/guias/18-logistica/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/18-logistica/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
