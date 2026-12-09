# Nicode Form Studio 1.1.0-beta.1 — paquete para probar

Entrega del 9 de diciembre de 2026. Instala **`dist/pkg_nicode_form_studio-1.1.0-beta.1.zip`** desde Sistema → Instalar → Extensiones. Es el paquete completo: no instales por separado sus ZIP internos. La beta identifica esta entrega ampliada; no reutiliza la aceptación de las antiguas versiones de EasyForms.

Si ya tienes Nicode Form Studio, instala encima para actualizar conservando formularios y respuestas. La migración añade un responsable opcional a las respuestas. Si quedan tablas antiguas de EasyForms tras desinstalarlo, no hace falta borrarlas. No hay migración automática desde EasyForms; este producto utiliza sus propios identificadores y datos.

## Qué incluye esta entrega

- Once plantillas iniciales y formulario en blanco. La nueva plantilla de registro crea cuentas mediante Joomla, con su grupo predeterminado, validación de contraseña, plugins y activación inmediata, por usuario o por administrador.
- Editor con tarjetas de campos, propiedades cargadas al abrir y deshacer/rehacer del diseño durante la sesión. Conserva hasta 60 estados en memoria; no guarda contenido en el almacenamiento del navegador. Publicación, permisos y ajustes generales tienen sus propias operaciones.
- Vista previa → **Probar todo**: compilación, validación real de respuestas ficticias, condiciones de acciones y contenido de correos con los valores sustituidos. Comprueba también la configuración básica de correo y si Joomla permite registros. No crea respuestas, cuentas ni entregas de correo.
- Automatizaciones habituales: notificar al equipo, responder al visitante o ambas. Las acciones resultantes son editables; siguen disponibles condiciones, HTML/texto, archivos autorizados y webhooks.
- Gestión de solicitudes en Respuestas: responsable, filtro «Asignadas a mí»/«Sin asignar», estados, notas y auditoría. Solo se puede asignar a personas activas autorizadas para gestionar ese formulario. Los cambios simultáneos se detectan.
- Reutilización existente: duplicar formularios, plantillas propias, recursos compartidos e importación/exportación. Las referencias del registro también se renuevan al duplicar.
- Navegación fija, ayuda contextual, marca y mensaje de instalación integrados con Joomla.

## Recorrido recomendado

1. Crea Contacto simple, cambia una etiqueta y prueba Deshacer/Rehacer. Vuelve a abrir el borrador y revisa sus pestañas.
2. En Acciones, añade «Notificar y responder», con tu correo de pruebas y el campo de correo del visitante. Revisa el contenido antes de publicar.
3. Abre Vista previa, rellena datos ficticios y pulsa Probar todo. Prueba también un correo inválido o un obligatorio vacío. No confundas «Se ejecutaría» con «Enviado».
4. Publica e inserta el formulario con el menú o módulo Joomla. Haz un envío real y comprueba la bandeja de entrada, Respuestas y el historial de acciones.
5. Asigna la respuesta a un administrador autorizado, añade una nota y cambia su estado. Comprueba el filtro «Asignadas a mí».
6. Para probar registro, habilítalo en Usuarios → Opciones y crea la plantilla Registro de usuario Joomla. Usa una dirección de pruebas que puedas consultar. Verifica los pasos correspondientes a la activación elegida en Joomla.
7. Prueba un archivo real si tus formularios los admiten y comprueba el directorio privado, CAPTCHA, permisos de visitante y límites del alojamiento.

## Límites concretos

La simulación no acredita entrega SMTP, ejecución de webhooks, acceso público, CAPTCHA ni subida de archivos: exige un envío real para esos puntos. Las acciones de registro no se reintentan desde el historial porque las contraseñas no se almacenan; un resultado incierto requiere revisar Usuarios antes de intentar un registro nuevo. Sus cinco campos se sitúan en el nivel principal, sin grupos repetibles. Los plugins de perfil Joomla que añadan campos obligatorios extra necesitan una integración específica; no se omiten sus validaciones.

Comprobaciones actuales sobre Joomla 6.0.0, PHP 8.5.8 y MariaDB 11.4.5 en entorno aislado. La compatibilidad histórica con otros motores/versiones no se presenta como una repetición de esta beta. La aceptación previa de accesibilidad del propietario sigue vigente; no se atribuye una nueva auditoría manual.

El SHA-256 y el JSON junto al ZIP identifican sus bytes y evidencias. No se instalan en Joomla.

Registro de comprobaciones: [acceptance-1.1.0-beta.1.json](acceptance-1.1.0-beta.1.json).
