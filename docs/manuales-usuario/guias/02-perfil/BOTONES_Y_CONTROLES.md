# Botones y controles de Mi Perfil

La vista principal presenta información de consulta. La navegación se realiza mediante los controles del encabezado, el menú lateral y la barra inferior. Playwright comprobó que la zona principal ofrece cero botones, enlaces, campos, pestañas o menús en los escenarios de Perfil examinados.

| Control | Ubicación, requisito y uso | Resultado y evidencia |
|---|---|---|
| Tarjeta con nombre y rol | Menú lateral. Seleccionar con permiso de consulta de Perfil. | Abre **Mi Perfil**. Sin permiso la tarjeta queda informativa. C01, C02, C11. |
| Opciones de usuario | Iniciales del encabezado. Pulsar para abrir sus opciones. | Muestra **Ver perfil** cuando hay permiso y **Cerrar sesión**. C05 y C09. |
| Ver perfil | Desplegable de las iniciales. Elegir con permiso de consulta. | Abre **Mi Perfil**. C05, C02. |
| Cerrar sesión / Cerrar Sesión | Desplegable de las iniciales o pie del menú lateral. Usar al terminar. | Vuelve a la pantalla de ingreso. C05, C11 y guía 00 C13, C14 y C16. |
| Abrir menú / Mostrar menu / Ocultar menu | Botón de tres líneas del encabezado. Pulsar para alternar el menú. | Abre u oculta el lateral. C02, C11, C12 y guía 00 C10, C12. |
| Flecha Ocultar menu | Cabecera del menú lateral, en escritorio. Pulsar si necesitas más espacio. | Oculta el lateral. C02 y guía 00 C10. |
| Borde de ajuste | Borde lateral del menú en escritorio. Arrastrar para ajustar el ancho. | Cambia el ancho del menú. Comprobación y detalle en la guía 00 C19. |
| Inicio y demás enlaces del lateral | Menú lateral. Seleccionar un módulo disponible según el permiso. | Abre la pantalla del módulo elegido. C02, C11 y guía 00 C05. |
| Más | Barra inferior del celular. Pulsar para abrir el lateral. | Muestra la tarjeta y los módulos autorizados. C11 y C12. |
| Inicio y accesos inferiores | Barra inferior del celular. Pulsar el acceso visible según permiso. | Abre el destino seleccionado. Inicio se ve en C12. Personal, Mi Marca, Bienestar y Usuarios pertenecen a sus respectivas guías. |
| Zona gris | Fuera del menú lateral móvil cuando está abierto. Tocar para cerrarlo. | Oculta el menú y conserva la pantalla. C11 y guía 01 C12. |
| Notificaciones | Campana del encabezado. Disponible con el permiso de consulta de avisos. | Despliega la bandeja. Se comprobó la bandeja vacía. C14. |
| Cerrar | Pie de la bandeja de notificaciones. Pulsar al terminar la consulta. | Cierra la bandeja y vuelve a mostrar el perfil. C14 y guía 00 C18. |
| Acciones de avisos | Bandeja con avisos. **Abrir**, **Leida**, **Archivar** y **Marcar todas leidas** aparecen según datos y permisos. | El comportamiento completo pertenece a la guía 26. Referencia de demostración de la guía 00 C07–C09. |
| Desplazamiento | Pantalla de Perfil, especialmente en celular. Deslizar para leer bloques inferiores. | Permite llegar a **Evaluaciones diarias**. C12 y C13. |

Las referencias C01–C14 de esta guía corresponden a su [registro de capturas](imagenes/capturas.json). Las acciones propias de otros módulos se inventarían en el manual de cada destino, incluidos los enlaces del menú que dependen del rol.
