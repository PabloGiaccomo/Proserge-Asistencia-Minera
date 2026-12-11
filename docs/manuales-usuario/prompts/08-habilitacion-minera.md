# Prompt 08: Habilitación minera

Elabora el manual de usuario de Proserge **08 - Habilitación minera** para rr.hh., ssoma y responsables autorizados de habilitación. Está dirigido a personas con poca experiencia digital: usa español sencillo, trato respetuoso, una acción por paso, etiquetas exactas y comprobaciones visibles.

Trabaja en C:\proserge_app. Lee AGENTS.md, docs/CODEX_CONTEXT.md, docs/manuales-usuario/PLAN_MAESTRO.md y docs/manuales-usuario/ESTANDAR_REDACCION.md. Aplica ese estándar completo. Consulta los mapas y el grafo existente como orientación y verifica lo crítico en rutas, vistas, servicios y pruebas. Conserva los cambios ajenos.

**Guías relacionadas o previas:** 03.

**Contenido que debes desarrollar:**

Prepara BOTONES_Y_CONTROLES.md con todos los botones, enlaces de acción, iconos, pestañas y controles de estas pantallas. Para cada uno explica ubicación, utilidad, cuándo usarlo, requisitos, pasos y resultado; compruébalo y asocia una captura. Incluye menús, modales, filas y celular. Entrega esta guía en su propio PDF con sus capturas; trabaja una guía por vez.

1. Buscar trabajador, asignar mina y consultar requisitos.
2. Generar exámenes y registrar intentos, fechas, resultado, costo y evidencia.
3. Entender EN_PROCESO, HABILITADO, NO_HABILITADO y la siguiente acción.
4. Registrar NO_APLICA y gestionar vigencia, renovación y restricciones.
5. Revisar y confirmar convalidaciones según origen y destino.
6. Configurar exámenes, equivalencias y requisitos; importar Master con preview, resumen y confirmación.

**Regla o límite que debes comprobar especialmente:**
La habilitación minera no cambia contratos ni situación laboral. El máximo de intentos es una referencia, incluso si aparece 3/2. Hay textos históricos contradictorios sobre propagación entre minas: verificar código y reglas recientes antes de describirla. Explicar que confirmar el Master puede reemplazar la configuración activa de requisitos.

**Fuentes iniciales; confirma que siguen vigentes al redactar:**

- app/Modules/Personal/Controllers/PersonalMinaHabilitacionController.php
- app/Modules/Personal/Services/PersonalMinaHabilitacionService.php
- resources/views/personal/habilitacion-minera
- docs/BUSINESS_RULES_RRHH.md
- docs/HABILITACION_CARGA_MASIVA.md

Por cada tarea explica quién puede hacerla, qué necesita, cómo entrar desde una pantalla reconocible, qué botón pulsar, qué escribir, qué revisar antes de confirmar, cómo saber que terminó y cómo actuar ante un bloqueo. Incluye tabla de campos cuando ayude, estados con siguiente acción, errores frecuentes y un ejemplo ficticio. Separa las instrucciones de cada público cuando sus acciones difieran.

Comprueba recorridos en un entorno de demostración con datos ficticios y el perfil adecuado, si está disponible. Las capturas deben corresponder al sistema real; no inventes botones, acceso por menú, guardado automático, datos ni pantallas. Una función solo de API o deshabilitada no es un procedimiento disponible para el usuario. Registra discrepancias y versión comprobada. No modifiques reglas ni datos reales para documentar.

**Práctica mínima:** Seguir un trabajador ficticio desde asignación hasta habilitación y otro con intento desaprobado.

Crea docs/manuales-usuario/guias/08-habilitacion-minera/ con MANUAL.md, GUIA_RAPIDA.md, CAPTURAS_PENDIENTES.md y EVIDENCIAS.md; guarda capturas comprobadas en imagenes/. Si falta acceso al navegador, a una cuenta de prueba o a un dato organizativo, completa el borrador verificable y deja el pendiente identificado sin afirmar que el manual está listo para publicar.

Prepara Word editable, PDF y guía rápida en PDF en outputs/manuales-usuario/08-habilitacion-minera/ solo después de completar la validación de contenido y capturas. Revisa visualmente esos archivos. Al terminar informa qué entregaste, qué comprobaste realmente y qué falta para publicar.
