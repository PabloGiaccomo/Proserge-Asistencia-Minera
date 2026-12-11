# Inventario de botones y controles de la guía 00

El alcance incluye acceso, controles compartidos, enlaces de navegación y controles móviles. Los controles de negocio se desarrollan en sus guías. No se presentan los enlaces inspeccionados como procesos completos probados.

| Código | Control | Utilidad | Comprobación real | Captura |
|---|---|---|---|---|
| A01 | Correo Electronico | Escribir el correo de la cuenta | Ingreso real en SQLite aislado | C01 |
| A02 | Contrasena | Escribir la clave y validar obligatoriedad | Ingreso real y error de credenciales | C01 |
| A03 | Mostrar contrasena / Ocultar contrasena | Revisar y ocultar texto escrito | Tipo password/text y vuelta a password | C02 |
| A04 | Iniciar Sesion | Enviar credenciales | Error y éxito con controlador original | C01,C03 |
| N01 | Tres líneas de cabecera | Mostrar u ocultar menú | Comprobados ambos estados | C04,C10 |
| N02 | Flecha Ocultar menu | Ocultar menú en computadora | Comprobado y recuperado con N01 | C17 |
| N03 | Borde derecho ajustable | Cambiar ancho de menú | Arrastre comprobado de 280 a 325 px | C19 |
| N04 | Tarjeta del usuario | Entrar al perfil cuando tiene enlace | Navegación real a /perfil | C17 |
| U01 | Iniciales | Abrir/cerrar opciones de usuario | Clic, clic fuera y Escape comprobados | C05 |
| U02 | Ver perfil | Consultar cuenta | Navegación real, datos ficticios | C05,C06 |
| U03 | Cerrar sesión del desplegable | Salir de la cuenta | Controlador logout original y regreso a login | C13,C14 |
| U04 | Cerrar Sesión del menú | Salir de la cuenta | Controlador logout original y regreso a login | C16 |
| B01 | Campana | Abrir/cerrar avisos | Abierto/cerrado comprobados | C07 |
| B02 | Marcar todas leidas | Actualizar pendientes de lectura | Probado contra fixture de avisos en sesión | C07,C09 |
| B03 | Leida | Marcar un aviso leído | Probado contra fixture; resultado comprobado tras recarga | C07,C08 |
| B04 | Archivar | Retirar aviso de bandeja activa | Probado contra fixture; resultado comprobado tras recarga | C07,C09 |
| B05 | Abrir o texto de acción | Abrir pantalla del aviso | Fixture abre perfil; no valida tarea de negocio real | C07 |
| B06 | Cerrar pie de bandeja | Cerrar panel sin salir | Comprobado aria-expanded=false | C18 |
| B07 | Fondo de bandeja y Escape | Descartar panel | Código original revisado; Cerrar comprobado en UI | C07 |
| M01 | Más | Abrir menú en celular | Comprobado en 390x844 | C11,C12 |
| M02 | Tres líneas en celular | Abrir/cerrar menú | Control original, estado leído y menú abierto con Más | C11 |
| M03 | Zona gris fuera del menú | Cerrar menú móvil | Clic de coordenada comprobado | C12 |
| G01 | Desplazar menú | Encontrar opciones inferiores | Scroll nativo y pie de menú comprobados | C16 |
| G02 | Tarjetas Dashboard en Inicio | Información visible según permiso | Comprobadas como contenedores sin enlace | C04 |
| L01 | Inicio | Volver a Inicio | UI original recorrida | C04 |
| L02 | Personal | Abrir trabajadores | Enlace original inspeccionado; procedimiento completo en guía03 | C17 |
| L03 | Vencimientos | Abrir seguimiento contractual | Enlace original inspeccionado; guía07 | C17 |
| L04 | Habilitacion minera | Abrir habilitación | Enlace original inspeccionado; guía08 | C17 |
| L05 | Bienestar | Abrir restricciones | Enlace original inspeccionado; guía10 | C04 |
| L06 | RQ Mina | Abrir requerimientos de mina | Enlace original inspeccionado; guía11 | C16 |
| L07 | RQ Proserge | Abrir asignaciones | Enlace original inspeccionado; guía12 | C16 |
| L08 | Man Power | Abrir grupos diarios | Enlace original inspeccionado; guía13 | C16 |
| L09 | Logistica | Abrir recursos | Enlace original inspeccionado; guía18 | C16 |
| L10 | Mi Asistencia | Abrir jornadas autorizadas | Enlace original inspeccionado; guía14 | C16 |
| L11 | Evaluaciones | Abrir evaluaciones | Enlace original inspeccionado; guía17 | C16 |
| L12 | Asistencias | Abrir control de jornadas | Enlace original inspeccionado; guía15 | C16 |
| L13 | Faltas | Abrir incidencias | Enlace original inspeccionado; guía16 | C16 |
| L14 | Catálogos | Abrir datos maestros | Enlace original inspeccionado; guía23 | C16 |
| L15 | Usuarios | Abrir cuentas | Condicional no concedido en demo; fuente revisada; guía24 | No aplica al perfil |
| L16 | Roles | Abrir permisos | Condicional no concedido en demo; fuente revisada; guía25 | No aplica al perfil |
| MI1 | Inicio inferior | Ir a Inicio | Recorrido en UI | C11 |
| MI2 | Personal inferior | Ir a Personal | Enlace inspeccionado | C11 |
| MI3 | Mi Marca inferior | Ir a Mi Asistencia | Destino /mi-asistencia comprobado en DOM | C11 |
| MI4 | Bienestar inferior | Ir a Bienestar | Destino comprobado en DOM | C11 |
| MI5 | Usuarios inferior | Ir a Usuarios | Condicional no concedido; fuente revisada | C11 |

En el PDF las capturas se numeran por orden de aparición; los códigos Cxx de esta tabla corresponden al archivo G00-Cxx de imagen. Los conceptos generales de búsqueda, filtros, archivos y formularios se introducen como orientación en la página 12; su cobertura concreta pertenece al manual de cada módulo.
