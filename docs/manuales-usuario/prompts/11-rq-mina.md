# Prompt 11: RQ Mina, paradas y plan operativo

Elabora el manual de usuario de Proserge **11 - RQ Mina, paradas y plan operativo** para operaciones, supervisión y responsables de requerimientos. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 00.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Buscar, crear y revisar una parada o requerimiento por mina y fechas.
2. Registrar necesidades de personal y enviar el requerimiento.
3. Crear o seleccionar planes y trabajar grupos, actividades SAIT, áreas y sectores.
4. Registrar cantidades por fecha o semana y turnos A/Día y B/Noche.
5. Registrar necesidades de transporte y consultar el tablero de la parada.
6. Editar, archivar o eliminar únicamente mediante controles autorizados y comprobar efectos en flujos relacionados.

**Regla o límite que debes comprobar especialmente:**
La pantalla de importar plan operativo tiene la carga deshabilitada en la versión revisada: no redactar una importación funcional. Diferenciar cantidad planificada, personal asignado y ejecución real. Verificar los cambios locales antes de dar reglas definitivas de eliminación.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/RQMina
- resources/views/rq-mina
- docs/rq-mina-eliminacion.md
- tests/Feature/RQMinaPlanManagementTest.php
- tests/Feature/RQMinaDeletionSafetyTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Crear una parada ficticia con un plan, dos actividades y necesidades de personal/transporte.

Crea docs/manuales-usuario/guias/11-rq-mina/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/11-rq-mina/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
