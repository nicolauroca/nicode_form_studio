# Guía de administración

## Orientación y ayuda opcional

**Inicio** da acceso a crear un formulario, consultar respuestas y leer la
[guía por tareas](TASK_GUIDE.md). Los avisos permanecen visibles; las métricas,
trabajos y tablas de actividad se consultan en **Ver detalle operativo y actividad
reciente**. Si no hay formularios visibles, se explica cómo empezar o revisar el acceso.

El botón nativo **Ayuda** y el enlace de la franja abren la guía incluida en el
componente, disponible en español e inglés sin depender de un servicio externo.
Sus siete temas tienen direcciones propias. Los enlaces del editor se abren en
otra pestaña para conservar el borrador; no hay tours ni recorridos obligatorios.

Las pestañas del editor incluyen ayuda breve sobre la decisión de cada sección.
Después de publicar se abre **Versión publicada: cómo mostrarla en tu web**,
con instrucciones y enlaces para abrir la versión pública, los menús y los módulos.
Los accesos a gestores nativos solo se muestran con sus permisos correspondientes.
Al volver a editar un formulario publicado este detalle permanece plegado para
no interrumpir; al despublicar desaparece. No se crean menús ni módulos automáticamente.

Publicación, visibilidad pública y ejecución de acciones son comprobaciones distintas.
La vista previa no envía datos. Una prueba desde la web pública es un envío real y
puede ejecutar las acciones configuradas; usa datos ficticios y destinatarios controlados.

## Organización del editor

Las pestañas superiores separan Campos, Lógica, Validación, Acciones, Privacidad,
Seguridad, Después del envío, Traducciones, Publicación, Permisos, Vista previa y
Versiones. Las secciones de Publicación y Permisos dependen de los permisos del
administrador. Solo se muestra una sección cada vez y los cambios del borrador
se conservan al pasar de una a otra.

**Vista previa** y **Versiones** abren su pestaña y cargan el resultado automáticamente.
Los errores de validación y los enlaces para localizar diagnósticos revelan la
pestaña del control afectado. Las flechas, Inicio y Fin permiten recorrer las
pestañas con el teclado; Intro o Espacio activa la seleccionada.

## Instalación y primera configuración

Instale el ZIP del paquete desde el instalador de extensiones de Joomla 6. El
paquete contiene componente, biblioteca, módulo y plugins de tareas y extensiones.
El paquete actual de desarrollo está en `build/development-package/pkg_nicode_form_studio.zip`; los ZIP de `dist/` son entregas históricas de EasyForms. Consulte
[el estado y la aceptación](IMPLEMENTATION_STATUS.md).

El resumen del instalador muestra la versión, el contenido del paquete, los próximos pasos y enlaces a documentación y soporte.

Abra **Componentes → Nicode Form Studio**. La navegación principal mantiene siempre cinco secciones en el mismo orden: **Inicio**, **Formularios**, **Respuestas**, **Recursos** y **Sistema**. La misma organización aparece en el submenú lateral de Joomla. La sección actual permanece marcada al abrir sus detalles. Recursos guía hacia plantillas, listas de opciones y fuentes de datos; Sistema reúne trabajos, diagnóstico y mantenimiento avanzado. Los destinos internos respetan los permisos y explican qué permiten hacer.

La fila inferior de la barra nativa contiene las acciones de la pantalla: **Volver**, **Ayuda**, **Opciones** y, en el editor, **Guardar borrador**, **Compilar y publicar**, **Vista previa** y **Más acciones**. Estas acciones cambian con el contexto sin desplazar ni mezclar las secciones del menú. Volver desde un detalle conduce a su listado y desde una herramienta a su sección; los cambios pendientes mantienen el aviso de salida. Configure directorios
privados de archivos y exportaciones fuera del directorio público de Joomla,
permisos de acceso, persistencia predeterminada y límites de recursos. Configure
el correo y, si lo necesita, un proveedor CAPTCHA en Joomla. **Diagnóstico**
muestra los problemas de configuración; comprobar la configuración de correo
no equivale a probar una entrega.

Asigne los permisos de Joomla según el trabajo de cada administrador. Consultar
respuestas, revelar datos sensibles, exportar, reindexar y eliminar tienen
permisos independientes. Los permisos efectivos también dependen del formulario.

## Plantillas iniciales incluidas

En **Formularios → Nuevo**, elige **En blanco** o una de las diez bases incluidas:
contacto simple, contacto avanzado, solicitud de presupuesto, solicitud de cita,
inscripción a un evento, candidatura con CV, solicitud de soporte, encuesta de
satisfacción, solicitud de llamada y solicitud de información.

Pulsa **Siguiente**, revisa los campos y las indicaciones de la base, y personaliza
nombre, alias e idioma del contenido (español o inglés). El alias se propone desde
el nombre y puedes modificarlo. Si ya existe, se conserva lo introducido y se pide
otro alias. Opcionalmente indica el destinatario de avisos: se prepara un correo
con las respuestas permitidas en texto plano, sin adjuntos; podrás cambiarlo a HTML
y personalizarlo en Acciones. Si lo dejas vacío no se añade ninguna acción de correo.

**Crear borrador y editar** crea una copia independiente y abre el editor con sus
campos ya cargados. No publica ni envía mensajes. Respeta la persistencia
predeterminada configurada en el componente. Revisa privacidad, límites, destinatarios
y configuración del sitio antes de publicar. Las plantillas son puntos de partida,
no textos legales ni declaraciones de cumplimiento.

La candidatura acepta un PDF de hasta 5 MB en almacenamiento privado; el CV no se
adjunta a correos. Las citas no reservan huecos y las inscripciones no controlan aforo
ni cobran entradas. La solicitud de información exige teléfono al elegir ese canal.
La encuesta no pide datos de contacto, pero no promete anonimato de los metadatos.

**Registro de usuarios Joomla:** no está implementado como acción del componente.
Para crear cuentas y gestionar activación usa el registro nativo de Joomla. La base
de inscripción a un evento no crea usuarios. Las plantillas propias guardadas siguen
en **Recursos → Plantillas de formularios**, enlazadas también desde el selector.

El selector requiere JavaScript. La navegación global conserva las cinco secciones;
Volver regresa a Formularios. Cambiar plantilla dentro del asistente conserva el
nombre y alias que hayas personalizado. No se guardan borradores en el navegador.

## Crear, revisar y publicar

1. En **Formularios → Nuevo**, elija una base o En blanco y cree el borrador con nombre y alias.
2. Añada campos desde la paleta y configure etiquetas, ayuda, opciones y
   validaciones en el inspector. Los nombres de máquina deben ser únicos;
   cambiar una etiqueta no cambia la identidad del campo.
3. Organice secciones, grupos, columnas, pasos o grupos repetibles. Puede usar
   arrastrar y soltar o los controles de contenedor y mover arriba/abajo. Defina
   mínimos y máximos para grupos repetibles.
4. Configure reglas, fuentes de opciones, traducciones y acciones según el flujo.
   Las reglas pueden mostrar, ocultar, habilitar o modificar campos; la validación
   del servidor sigue siendo obligatoria.
5. Guarde y compruebe la vista previa. Publicar valida la definición y crea una
   versión inmutable. Corregir el borrador no cambia el formulario ya publicado.

Si otro administrador ha guardado desde que abrió el editor, recargue y revise
sus cambios antes de guardar de nuevo. El historial permite consultar versiones
y restaurarlas como borrador; la restauración necesita una nueva publicación.
Duplicar e importar crean identidades propias. Exportar una definición no exporta
respuestas ni valores de secretos.

Para mostrar el formulario, cree un elemento de menú del componente o publique
un módulo Nicode Form Studio y seleccione el formulario. Ajuste en Joomla acceso,
idioma, posición y asignación de páginas. El módulo permite mostrar título y
descripción y elegir qué hacer si el formulario no está disponible.

## Datos, acciones y confirmación

Elija persistencia completa, solo metadatos o ninguna antes de publicar. Marque
campos sensibles y seleccione explícitamente su uso en correo, exportación o
índices. Las contraseñas no se conservan. La información no guardada no puede
recuperarse más tarde mediante un reintento.

Las acciones se ejecutan en el orden configurado y pueden tener condiciones y
fallos bloqueantes. Configure destinatarios, plantillas y adjuntos de correo de
forma explícita. Los webhooks usan HTTPS y referencias a secretos configurados
en el servidor, nunca el valor del secreto escrito en la definición. No se
reintenta automáticamente una entrega cuyo resultado sea incierto.

En la configuración posterior al envío, defina encabezado, mensajes, resumen
autorizado y comportamiento: conservar, ocultar, reiniciar o navegar al destino
permitido. Puede añadir mensajes condicionales y traducciones. El resumen solo
incluye los campos seleccionados que permiten su presentación pública.

## Consultar y gestionar respuestas

En **Respuestas**, seleccione el formulario y los filtros de metadatos o valores.
Las fechas se introducen en UTC. Los filtros por valores necesitan campos
indexados; todas las condiciones deben coincidir. Las columnas y vistas guardadas
facilitan consultas habituales. Cada respuesta conserva su versión original.

Abra una respuesta para revisar valores, archivos y resultados de acciones.
Revelar datos sensibles requiere permiso y queda auditado. Descargue archivos
mediante los enlaces protegidos. Un fallo definitivo elegible puede reintentarse;
las acciones completadas o con entrega incierta no se repiten.

Las operaciones masivas se aplican al resultado autorizado del filtro y se
ejecutan por lotes. Las exportaciones CSV/JSON aparecen en **Trabajos**; descárguelas
cuando finalicen, antes de su caducidad de 24 horas. La anonimización elimina los
valores personales y la eliminación retira la respuesta; compruebe la selección
antes de confirmar operaciones irreversibles.

## Reindexar y supervisar trabajos

En **Exportación y acciones masivas**, reindexe el formulario entero dejando
vacíos los selectores, o indique ID de respuesta y/o intervalo UTC. Estos
selectores son independientes de los filtros del explorador. Sin formulario
seleccionado, un administrador con permiso global puede reconstruir todos los
índices. El trabajador revalida además el permiso sobre cada formulario.

Publicar un cambio de indexación marca las respuestas antiguas como pendientes
y crea un trabajo de reconstrucción. El dashboard muestra cuántas quedan; los
filtros por valores las excluyen mientras están pendientes. El trabajo conserva
los datos originales y su privacidad histórica. Si el publicador no tiene permiso
de reindexar, un administrador autorizado debe solicitar la reconstrucción.

**Trabajos** muestra estado, procesados y fallos. Puede procesar un lote desde
esa pantalla o configurar la tarea programada Nicode Form Studio en el planificador
de Joomla. Un trabajo interrumpido puede continuar desde su cursor. Cancelarlo
detiene lotes posteriores; no deshace los lotes completados.

Consulte **Registro técnico**, **Auditoría** y **Diagnóstico** ante problemas.
Use el identificador de correlación para relacionar incidencias, sin copiar
respuestas privadas o secretos en solicitudes de soporte. Los índices pendientes
por un valor histórico fuera de los límites admitidos no se truncan automáticamente.

## Retención, actualización y desinstalación

Configure el plazo y la operación de retención antes de publicar. Se aplica la
política de la versión con la que se recibió cada respuesta. Las tareas de Joomla
ejecutan la retención y las limpiezas pendientes; compruebe que están habilitadas.

Realice una copia de seguridad antes de actualizar. Instale el nuevo paquete
completo. Compruebe Diagnóstico y un envío de prueba tras la actualización.
Despublicar, archivar o enviar a papelera no borra el historial. La eliminación
permanente del formulario exige revisión y confirmación y limpia sus archivos
mediante trabajos. La desinstalación conserva datos salvo preparación explícita
de purga; siga el flujo de revisión y espere la limpieza antes de desinstalar.

Para construir paquetes y ejecutar verificaciones, consulte
[Build and release](BUILD_AND_RELEASE.md) y [Testing guide](TESTING_GUIDE.md).


## Composing notification and autoresponse emails

In **Actions**, open an email notification or autoresponse. In **Email content**, choose **Send as: Plain text** or **HTML with a plain text alternative**. Existing configurations retain their previous delivery behavior until you change this selection. Switching to plain text preserves the stored HTML for later editing but does not send it.

Write the subject and message. Place the cursor where an answer belongs, choose a **Form field**, and click **Insert selected field**. **Include field label** inserts the field name with its answer; clear it for just the answer. **Insert all answers** inserts a dynamic summary of all submitted fields allowed in email, including eligible fields added to the form later. Passwords and fields excluded from email remain excluded. Individual dropdown/choice insertions use their option labels. Repeated values retain the existing ordered representation. File attachments remain an explicit, separate selection.

**Insert into** chooses the subject, plain text body or HTML body. The subject supports individual values; the multi-line all-answer summary is available only in message bodies. Inserted variables are replaced at delivery, so you never need to copy field UUIDs by hand.

HTML mode provides paragraph, heading, bold and italic controls around selected content, an editable HTML body and an isolated layout preview. The preview displays placeholders, not real responses, and blocks scripts and external resources. Plain text content is escaped when first converted to HTML. Open **Plain text alternative** to supply a separate message for clients that cannot display HTML; leave it empty to generate one from the HTML at delivery. Submitted values are HTML-escaped during substitution. Save the draft and publish to activate the changes.

## Identidad visual del paquete de desarrollo

Las pantallas propias del administrador usan Sora local y la paleta Nicode Studio, con variantes claras y oscuras según Joomla. La barra de herramientas y la navegación siguen siendo nativas. Los formularios públicos heredan la tipografía del sitio y permiten personalizar `--nfs-action`, `--nfs-action-hover`, `--nfs-on-action`, `--nfs-control-border` y `--nfs-focus` desde el CSS del cliente. No se añaden logos ni firmas a formularios o correos.

## Normativa e identidad del administrador

Se aplica la normativa Nicode Studio 1.0.0, adoptada el 9 de diciembre de 2026. La franja de 56 px identifica Nicode Form Studio y la sección, con la firma original de Nicode Studio a la derecha. Muestra la versión real y la fase **Desarrollo**; en móvil, el botón de información reúne versión, documentación e incidencias. Se abre con Intro/Espacio y se cierra con Escape.

Las migas y Volver conducen al padre conocido. Cuando se entra desde un listado, Volver conserva filtros y cursor mediante un contexto limitado a ese listado (hasta 8 KiB); sin ese contexto, usa el padre por defecto. No guarda borradores ni secretos en almacenamiento del navegador. Los recuentos se etiquetan como resultados de la página, no como totales globales. La búsqueda se aplica al conjunto autorizado; Siguiente continúa el cursor, y Atrás del navegador regresa a la página anterior.

Las pestañas del editor tienen un fragmento propio en la URL y responden a Atrás/Adelante sin reiniciar el borrador. En móvil se recorren horizontalmente, también con el teclado. Sin JavaScript se deben guardar los cambios antes de abandonar las pantallas; la protección de borradores y el constructor son mejoras de cliente y no sustituyen permisos ni validación del servidor.


## Expanded beta 1.1.0-beta.1

See [this build’s install and test guide](TEST_THIS_BUILD.md) for Joomla registration, visual draft history, Preview → Test everything, email automation recipes and response ownership. Assignment is audited and requires native permissions. Test everything is a read-only simulation, not evidence of delivery.
