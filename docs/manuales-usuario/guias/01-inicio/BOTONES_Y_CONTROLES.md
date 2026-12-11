# Cobertura de elementos y controles de Inicio

Se distingue lo informativo de los botones reales. Los controles compartidos se referencian a la guía00 cuando su procedimiento ya está documentado. Un destino inspeccionado no equivale a un proceso de negocio recorrido.

| Código | Nombre | Tipo | Utilidad | Verificación | Captura |
|---|---|---|---|---|---|
| I01 | Bienvenido | Informativo | Reconocer la cuenta | Lectura en tres perfiles | C01 |
| I02 | Hoy es | Informativo | Consultar fecha mostrada | Fecha capturada y fuente now() revisada | C01 |
| I03 | Dashboards disponibles | Informativo | Localizar tarjetas | 10, 0 y 1 tarjetas comprobadas según perfil | C01,C08,C09 |
| I04 | Etiqueta Dashboard | Informativo | Identificar tipo de tarjeta | Comprobado sin enlace ni botón | C02 |
| I05 | Descripción y nota de tarjeta | Informativo | Entender tema y visibilidad | Fuente y pantalla comparadas | C02 |
| I06 | Navegacion | Informativo | Indica dónde abrir módulos | Texto comprobado al desplazar página | C03 |
| I07 | Tu Rol y nombre del rol | Informativo | Reconocer rol principal | Tres roles ficticios capturados | C03,C08,C09 |
| N01 | Inicio del menú | Enlace | Volver a Inicio | Recorrido desde Catálogos y Perfil | C01 |
| N02 | Tres líneas | Botón | Mostrar u ocultar menú | Ambos estados en computadora; control móvil observado | C01,C11 |
| N03 | Flecha del menú | Botón | Ocultar menú en computadora | Clic y aria-expanded=false comprobados | C01 |
| N04 | Borde derecho | Arrastre | Cambiar ancho del menú | Fuente y demostración de guía00; referencia explícita | Guía00 C19 |
| N05 | Desplazar página | Desplazamiento | Ver tarjetas inferiores y rol | Scroll real hasta scrollY699 | C03 |
| N06 | Desplazar menú | Desplazamiento | Encontrar enlaces inferiores | Scroll y acceso Catálogos comprobados | C04 |
| U01 | Tarjeta del usuario | Enlace condicional | Abrir Perfil si está habilitado | Fuente; comportamiento probado en guía00 | C01 |
| U02 | Iniciales | Botón | Abrir opciones | Clics reales | C06 |
| U03 | Ver perfil | Enlace | Consultar la cuenta | Recorrido real a Perfil y vuelta a Inicio | C06 |
| U04 | Cerrar sesión | Botón | Salir y volver al acceso | Usado con los tres perfiles | C06 |
| U05 | Cerrar Sesión del menú | Botón | Misma salida desde pie lateral | Fuente y prueba previa en guía00 | Guía00 C16 |
| B01 | Campana | Botón | Abrir y cerrar bandeja | Bandeja vacía comprobada; no se prueban avisos de negocio aquí | C07 |
| B02 | Cerrar bandeja | Botón | Cerrar sin salir | Comprobado aria-expanded=false | C07 |
| M01 | Más | Botón | Abrir menú móvil | 390x844, estado abierto comprobado | C11,C12 |
| M02 | Inicio inferior | Enlace | Volver en celular | Recorrido real y URL /inicio comprobados | C11 |
| M03 | Fondo gris del menú | Zona interactiva | Cerrar menú móvil | Clic nativo real y estado comprobado | C12 |
| T01 | Personal | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T02 | Mi Asistencia | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T03 | Man Power | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T04 | RQ Mina | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T05 | RQ Proserge | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T06 | Bienestar | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T07 | Evaluaciones | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T08 | Asistencias | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T09 | Faltas | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| T10 | Catalogos | Tarjeta informativa | Describir el módulo; no es entrada | Tarjetas renderizadas; clic sobre tarjeta Personal mantuvo /inicio | C01,C02 |
| L01 | Personal | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L02 | Vencimientos | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L03 | Habilitacion minera | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L04 | Bienestar | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L05 | RQ Mina | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L06 | RQ Proserge | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L07 | Man Power | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L08 | Logistica | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L09 | Mi Asistencia | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L10 | Evaluaciones | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L11 | Asistencias | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L12 | Faltas | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L13 | Catálogos | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L14 | Usuarios | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| L15 | Roles | Enlace del menú | Abrir módulo según permiso | Catálogos recorrido aquí; otros enlaces inspeccionados o condicionales. Utilidad en guía00 y manual propio. | C04 o guía00 |
| MI1 | Personal inferior | Enlace condicional | Abrir pantalla autorizada | Fuente revisada; Inicio fue el recorrido móvil ejecutado. Usuarios no concedido en demo. | C11 o guía00 |
| MI2 | Mi Marca inferior | Enlace condicional | Abrir pantalla autorizada | Fuente revisada; Inicio fue el recorrido móvil ejecutado. Usuarios no concedido en demo. | C11 o guía00 |
| MI3 | Bienestar inferior | Enlace condicional | Abrir pantalla autorizada | Fuente revisada; Inicio fue el recorrido móvil ejecutado. Usuarios no concedido en demo. | C11 o guía00 |
| MI4 | Usuarios inferior | Enlace condicional | Abrir pantalla autorizada | Fuente revisada; Inicio fue el recorrido móvil ejecutado. Usuarios no concedido en demo. | C11 o guía00 |

El contenido de .home-page contiene cero botones, enlaces y campos. No se inventan filtros, formularios ni exportación. Las acciones de avisos no se muestran en la bandeja vacía de esta guía; su tratamiento está en guía00 y se ampliará en guía26.
