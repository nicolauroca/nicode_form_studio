# Guía por tareas de Nicode Form Studio

Disponible también dentro de administrator mediante **Ayuda**. No requiere completar un asistente.

<a id="start"></a>

## Crear tu primer formulario

Empieza con una plantilla o en blanco. La guía es opcional: puedes ir directamente a la tarea que necesitas.

1. En Formularios → Nuevo elige una de las diez bases o En blanco. Revisa sus campos, idioma, nombre y alias. El destinatario de avisos es opcional.
2. Pulsa Crear borrador y editar. En Campos, selecciona un elemento de Estructura para ver sus propiedades. Ajusta etiquetas, opciones y campos obligatorios.
3. En Acciones configura lo que debe ocurrir al recibir una respuesta. Si no añades una acción de correo, no se enviarán avisos. Revisa también Datos y privacidad.
4. Guarda el borrador y abre Vista previa. Comprueba los campos y condiciones en escritorio y móvil; la vista previa no realiza un envío real.
5. Compila y publica cuando esté revisado. Después debes mostrarlo mediante un elemento de menú o un módulo. El borrador y la versión publicada son independientes.

**Comprueba:** Debes poder abrir el editor de nuevo y encontrar los campos guardados. Las plantillas no crean cuentas Joomla ni reservan o cobran automáticamente.

<a id="publish"></a>

## Mostrar el formulario en tu web

Publicar activa una versión del formulario. No crea automáticamente un menú ni coloca un módulo en tu plantilla.

1. Para una página propia: abre Menús → el menú deseado → Nuevo. En Tipo de elemento selecciona Nicode Form Studio y su formulario. Elige el formulario, título, idioma, acceso y estado; guarda el elemento.
2. Para una posición de la plantilla: abre los módulos del sitio → Nuevo → Nicode Form Studio. Elige el formulario, una posición que exista en tu plantilla y las páginas de asignación. Publica el módulo y guarda.
3. Para incluirlo dentro de un artículo puedes usar la inserción nativa de módulos de Joomla, si el plugin de carga de módulos está habilitado. Primero crea y configura el módulo; no uses un shortcode propio de otra extensión.
4. Abre la página como visitante. Revisa tanto el acceso y calendario del formulario como los del menú o módulo. La sesión de administrador no demuestra que todos los visitantes puedan verlo.
5. Realiza un envío con datos ficticios. Es un envío real: puede guardar datos y ejecutar los correos o conexiones configurados. Comprueba el resultado en Respuestas y, si corresponde, en el buzón destinatario.

**Comprueba:** La página pública debe mostrar el formulario correcto. Abrir la versión publicada directamente sirve para comprobarla, pero no sustituye su colocación en la navegación del sitio.

<a id="email"></a>

## Recibir respuestas por correo

Los correos se configuran en Acciones. Guardar o publicar no envía un correo de prueba.

1. Añade una notificación para destinatarios fijos o una autorespuesta para el visitante. En una autorespuesta selecciona el campo de tipo correo electrónico, no un campo de texto genérico.
2. Escribe el asunto y el contenido. Usa los controles de inserción para añadir un campo, su etiqueta o todas las respuestas autorizadas, sin escribir identificadores manualmente.
3. Elige texto plano o HTML y revisa la vista previa. En HTML conserva una alternativa de texto útil. Los adjuntos se seleccionan expresamente y requieren almacenamiento configurado.
4. Revisa qué campos permiten incluir sus datos en correos. Los campos sensibles se excluyen por defecto y las contraseñas no se incluyen. No uses la dirección del visitante como remitente del sitio; usa el campo de respuesta cuando corresponda.
5. Comprueba el correo de Joomla y publica los cambios. Haz un envío real con datos ficticios y comprueba la acción y el buzón. Una entrega aceptada por el servidor no garantiza llegada a la bandeja de entrada.

**Comprueba:** Una notificación necesita destinatario. Una autorespuesta necesita un campo de correo válido. Si falta un mensaje, consulta la guía de resolución antes de repetir envíos.

<a id="logic"></a>

## Añadir condiciones sin perderte

Lógica cambia el comportamiento de los campos; Validación comprueba si las respuestas son válidas.

1. Empieza por crear los campos y sus opciones. Usa nombres y etiquetas que te permitan reconocerlos al configurar condiciones.
2. En Lógica elige el campo de origen, una condición y un efecto. Por ejemplo: si Canal de contacto es Teléfono, hacer obligatorio el campo Teléfono.
3. Usa Validación para comparar campos, como confirmar un correo. Hacer obligatorio un campo y comparar dos respuestas son operaciones diferentes.
4. En Vista previa prueba ambos caminos: cuando se cumple la condición y cuando deja de cumplirse. Revisa también campos ocultos, pasos y grupos repetibles si los utilizas.
5. Guarda y publica. Si aparece un diagnóstico, utiliza su enlace para llegar al campo o regla y corregirlo; una publicación fallida conserva la versión activa anterior.

**Comprueba:** El visitante debe poder terminar cada recorrido previsto. La validación también se ejecuta en el servidor, no solo en el navegador.

<a id="privacy"></a>

## Elegir qué datos guardar

La persistencia, los campos sensibles y la conservación son decisiones distintas. Revísalas antes de aceptar respuestas reales.

1. En Datos y privacidad elige persistencia completa, solo metadatos o ninguna. Las plantillas respetan el valor predeterminado del componente; no lo cambian por ti.
2. Con persistencia completa puedes consultar los valores guardados. Con solo metadatos o ninguna, los valores no conservados no se pueden recuperar después para exportarlos o repetir acciones.
3. Marca los campos sensibles y decide explícitamente si pueden aparecer en correos, exportaciones e índices. Recoge únicamente los datos necesarios para la tarea.
4. Si admites archivos, configura almacenamiento privado fuera de la raíz pública y límites de tipo, tamaño y cantidad. Configura también el directorio privado de exportaciones cuando lo uses.
5. Define los permisos y la conservación apropiados. Ajusta tus textos informativos a tu caso real: añadir una casilla de consentimiento no equivale por sí solo a cumplir todas las obligaciones.

**Comprueba:** Comprueba qué ve cada perfil de administrador. No prometas anonimato solo porque el formulario no pida nombre o correo.

<a id="responses"></a>

## Consultar respuestas y acciones

Respuestas reúne los envíos a los que tienes acceso. Lo disponible depende de la persistencia y de tus permisos.

1. Abre Respuestas y elige el formulario. Usa filtros de fecha, estado o valores para localizar el envío. Si no hay resultados, revisa los filtros y el formulario seleccionado.
2. Abre una respuesta para consultar sus datos permitidos y el estado de las acciones. Un envío recibido y un correo entregado no son el mismo resultado.
3. Para exportar, revisa los campos y los datos sensibles autorizados. La exportación puede ejecutarse como trabajo; consulta su estado y descarga el resultado cuando esté terminado.
4. Si una acción ha fallado, identifica primero la causa. No vuelvas a enviar todo el formulario ni repitas automáticamente una operación cuyo resultado sea incierto.
5. Si no ves los datos esperados, comprueba los permisos, la persistencia elegida y la política de conservación. No se pueden recuperar valores que no se almacenaron.

**Comprueba:** Usa datos ficticios para probar el recorrido completo y evita compartir exportaciones o diagnósticos con datos privados.

<a id="troubleshooting"></a>

## Resolver problemas frecuentes

Empieza por el síntoma y conserva los datos y la versión activa mientras investigas.

1. No aparece el formulario: revisa publicación, fechas e idioma, nivel de acceso, selección del formulario y asignación del menú o módulo. Prueba como visitante.
2. No llega el correo: comprueba que existe una acción de correo, que su condición se cumple y que tiene destinatario. Revisa el estado de la acción, la configuración de correo Joomla y la carpeta de spam. Un estado incierto requiere comprobar el destino antes de reintentar.
3. No se puede publicar: lee los diagnósticos y abre el campo o configuración indicada. Comprueba los proveedores, CAPTCHA y directorios necesarios. El fallo no sustituye la versión publicada anterior.
4. Falla un archivo: comprueba extensión, MIME, tamaño y número permitido, además de los límites PHP y el directorio privado. No abras permisos públicos para solucionar un problema de almacenamiento.
5. Faltan datos o un trabajo no termina: revisa persistencia, permisos, filtros y conservación; después consulta Sistema → Diagnóstico y Trabajos. Un trabajo pendiente no es un trabajo completado.
6. Para pedir soporte, describe los pasos, el resultado esperado, la versión y el mensaje o referencia de error. No incluyas contraseñas, secretos, respuestas reales ni archivos privados.

**Comprueba:** Diagnóstico indica configuración y estado; no certifica por sí solo la entrega de correo ni la visibilidad pública de una página.
