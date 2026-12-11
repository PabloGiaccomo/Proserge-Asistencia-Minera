# Prompt 19: EPP: entregas, cambios, devoluciones y Kardex

Elabora el manual de usuario de Proserge **19 - EPP: entregas, cambios, devoluciones y Kardex** para responsables de entrega de epp y trabajadores que firman. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 03, 18.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Buscar al trabajador y revisar ítems, cantidades y saldos.
2. Preparar entrega o cambio y revisar el resumen antes de firmar.
3. Registrar firma y comprobar que la operación quedó confirmada.
4. Preparar devoluciones parciales o completas y comprobar los saldos.
5. Consultar vencimientos, cesados por entregar, Kardex, constancias y Excel.
6. Gestionar pérdida, corrección, compensación o excepción únicamente desde sus acciones autorizadas.

**Regla o límite que debes comprobar especialmente:**
En Entregas y cambios, registrar o cerrar prepara la revisión; la firma confirma el movimiento. Este flujo no exige inventario por almacén. Conservar evidencia de origen en devoluciones y no enseñar edición destructiva de historial firmado.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Epps
- resources/views/epps
- resources/views/logistica/index.blade.php
- docs/EPP_FIRMA_OPERATIVA.md
- tests/Feature/EppExistingWorkflowTest.php

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Preparar una entrega ficticia con varios ítems, firmarla, devolver parcialmente y comprobar Kardex y saldo.

Crea docs/manuales-usuario/guias/19-epp-operacion-diaria/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/19-epp-operacion-diaria/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
