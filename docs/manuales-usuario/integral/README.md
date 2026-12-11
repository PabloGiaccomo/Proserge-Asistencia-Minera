# Manual integral de Proserge

La edición 0.3 reúne los 27 temas de usuario y 3 capítulos técnicos en un solo documento CDPERU. La portada da acceso directo a Logística y al mapa del menú. Los archivos Markdown de `capitulos/` son la fuente editable del texto. La correspondencia entre el menú, los módulos y los capítulos vive en `navegacion.json`. El Word, el PDF y los anexos se guardan en [la carpeta de entrega](../../../outputs/manuales-usuario/integral/).

## Entrega y trazabilidad

- [Manual Word](../../../outputs/manuales-usuario/integral/Manual_Integral_Proserge_CDPERU.docx) y [manual PDF](../../../outputs/manuales-usuario/integral/Manual_Integral_Proserge_CDPERU.pdf), con un índice navegable y figuras numeradas.
- [Paquete con el manual, capturas y anexos](../../../outputs/manuales-usuario/integral/Manual_Integral_Proserge_CDPERU.zip) y [mapa de cobertura](../../../outputs/manuales-usuario/integral/Cobertura_y_revision.md).
- [Mapa de módulos y accesos](../../../outputs/manuales-usuario/integral/Mapa_de_modulos.md). Ubica todo el menú, los 20 módulos del repositorio y las nueve pestañas de Logística por capítulo y página del PDF.
- [Registro de capturas](../../../outputs/manuales-usuario/integral/Registro_de_capturas.csv). Identifica figura, escenario, archivo, procedencia y observaciones.
- [Controles observados en Playwright](../../../outputs/manuales-usuario/integral/Controles_observados_Playwright.csv). Contiene las etiquetas y estados observados. Una fila registra la presencia del control en el escenario y puede repetir una acción disponible en varias filas.
- [Controles en Blade](../../../outputs/manuales-usuario/integral/Controles_en_codigo_Blade.csv). Facilita el cotejo de ramas por archivo y línea. Contiene candidatos declarados, incluidos los que requieren determinada combinación de permiso, estado y datos.
- [Inventario web y API](../../../outputs/manuales-usuario/integral/Rutas_web_y_API.csv). Incluye método, URI, nombre y middleware registrados.
- [Auditoría de rutas](../../../outputs/manuales-usuario/integral/Auditoria_de_rutas.csv) y [auditoría de etiquetas](../../../outputs/manuales-usuario/integral/Auditoria_de_etiquetas.csv). Indican qué rutas y controles tienen evidencia directa o dónde buscar una validación adicional.

## Cómo se verificó

La referencia es el árbol local del 30 de noviembre de 2026, basado en `033ffdf` con cambios locales previos. Playwright generó capturas desde vistas Blade con escenarios ficticios y desde HTML de pruebas de los tableros. También se integraron capturas ficticias de acceso y Perfil ya verificadas. La herramienta de la edición integral intercepta las peticiones del navegador y bloquea las escrituras. Las interacciones realizadas dentro de páginas renderizadas comprueban el aspecto y la respuesta en el navegador.

La comprobación de la edición coteja los nombres y destinos del menú observado con el inventario de rutas, los módulos con el árbol de Laravel y las nueve pestañas con la selección mostrada en el navegador. También comprueba los formularios de transporte abiertos desde el módulo de Logística.

## Revisión pendiente

- Confirmar la coincidencia con la versión desplegada y probar con cuentas operativas autorizadas de consulta, edición y alcance por mina.
- Comprobar de extremo a extremo las escrituras, envíos, cargas, descargas y transiciones condicionadas por permisos o estados. Las capturas de los escenarios de demostración no acreditan estos efectos en servidor.
- Incorporar las capturas de combinaciones condicionadas que no se reproducen en las demostraciones. El inventario Blade sirve de punto de partida para cotejarlas con el inventario observado. Los componentes que se crean dinámicamente con JavaScript requieren un recorrido adicional.

La edición incorpora el detalle de Faltas después de corregir la directiva Blade que impedía abrirlo. Notificaciones muestra la campana vigente. El Master minero y la carga masiva de cursos y EMO tienen figuras propias en sus capítulos.

## Reproducir la edición

Desde la raíz, usa Node con Playwright y PHP con SQLite. El script de capturas no necesita una conexión a un servidor externo.

```powershell
node docs/manuales-usuario/herramientas/inventario-rutas.cjs
node docs/manuales-usuario/herramientas/integral/capturar.cjs
python docs/manuales-usuario/herramientas/integral/inventariar.py
python docs/manuales-usuario/herramientas/integral/maquetar.py <ruta-del-acta-CDPERU.docx>
./docs/manuales-usuario/herramientas/integral/renderizar.ps1 -Carpeta outputs/manuales-usuario/integral
python docs/manuales-usuario/herramientas/integral/verificar.py <ruta-del-acta-CDPERU.docx>
```

Los pasos de Python requieren Pillow y python-docx. La exportación a PDF usa Word de escritorio. La plantilla de referencia es el acta CDPERU ya usada por el proyecto. El generador comprueba su huella y conserva su membrete y geometría.
