# Adopción de la normativa Nicode Studio

- **Producto:** Nicode Form Studio, versión de manifiestos 1.0.4.
- **Fase:** desarrollo; esta adaptación no publica una versión estable.
- **Normativa:** transversal 1.0.0, de 2026-12-08; adoptada por el propietario el **2026-12-09** («sí, aplica todo»).
- **Revisión:** Codex, 2026-12-09, Europe/Madrid.
- **Referencia congelada:** [entrada del paquete](nicode-studio/1.0.0/EMPEZAR-AQUI.md), [norma](nicode-studio/1.0.0/NICODE-STUDIO-NORMA.md), [licencias](nicode-studio/1.0.0/LICENCIAS-Y-PROCEDENCIA.md).
- **ZIP recibido:** `NICODE-STUDIO-NORMATIVA-v1.0.0.zip`, SHA-256 `9fb0dc0b5d58b1f349252fc045886d562e182b61ba08966f33c2872425e77ebc`.

## Aplicabilidad

| Soporte | Aplicación |
| --- | --- |
| Administrator propio | Franja, identidad, ancho, toolbar nativa, cinco secciones fijas, migas, retorno, controles, estados, ACL y revisión adaptable. |
| Instalador | Mensaje con identidad, requisitos, próximos pasos, versión real y fase Desarrollo. Instalación nativa Joomla. |
| Configuración nativa de módulo/plugins | Mantener el editor y permisos de Joomla; nombre del autor Nicode Studio. No se crea una pantalla de marca adicional. |
| Frontend y correos de clientes | Se mantienen estilos acotados, identidad del sitio, texto plano/alternativa de texto y controles seguros. No se añade firma ni símbolo corporativo a los contenidos del cliente. |
| API, trabajos, exportaciones y CLI | Sin franja ni decoración: se conservan JSON/CSV, códigos, autorización y diagnóstico. |
| Documentos, presentaciones y campañas nuevas | No aplica como entrega de este cambio: no se crean estas piezas. La norma queda registrada para futuros encargos. |

## Cambios realizados

1. Referencia completa congelada, con sus 64 entradas de manifiesto verificadas, lista SHA256SUMS y recursos originales. `tools/verify-normative.php` repite la verificación y compara el símbolo, Sora y OFL distribuidos con los originales. Las plantillas se adaptan en `src/`, nunca en la referencia.
2. Franja de 56 px en todas las vistas propias: icono documental ya utilizado por Form Studio, nombre/sección a la izquierda; versión de manifiesto y Desarrollo; documentación e incidencias; isotipo oscuro original y Nicode Studio al extremo derecho. Símbolo de 24 px, caja de 36 px. No se utiliza el icono del ejemplo Web Monitor.
3. Un h1 dentro del componente; títulos de contenido h2. El h1 nativo de Joomla se conserva como parte del anfitrión. La cabecera nativa muestra el nombre del producto sin repetir títulos extensos de sección.
4. Ancho útil completo, cuerpo de 24 px/16 px, estilos locales mediante WebAssetManager y versiones de CSS por contenido. Sin CDN ni plugin global de identidad. Menú de información compacto con texto accesible, Intro/Espacio, Escape y cierre por clic exterior.
5. Se conserva el acuerdo previo de cinco secciones fijas en toolbar: Inicio, Formularios, Respuestas, Recursos y Sistema. Los centros de Recursos/Sistema son accesibles a usuarios con acceso al componente y filtran sus destinos según ACL; no se muestran enlaces directos a operaciones denegadas.
6. Migas en todas las vistas y Volver al padre conocido. Los detalles conservan filtros y cursor del listado mediante un contexto acotado: solo claves permitidas, padre conocido, sin URL externa, `task`, opción arbitraria ni parámetros de credenciales. Máximo 8 KiB; si falta o es inválido, se usa el padre por defecto. Los controladores siguen validando filtros y ACL.
7. Dirección propia por pestaña del editor y Atrás/Adelante sin reiniciar controles. En móvil las pestañas tienen desplazamiento horizontal y navegación de teclado, evitando una columna de doce opciones.
8. Una vista desconocida devuelve HTTP 404 y muestra un enlace de regreso, sin abrir otro formulario. Recuentos visibles identificados como resultados **de esta página**; nunca como total global inventado.
9. Documentación activa corregida: paquete actual en `build/development-package/`, entregas de EasyForms en `dist/` claramente históricas, fase de desarrollo explícita. Los archivos históricos se conservan sin cambios.

## Lista de revisión de entrega

«Sí» indica implementación/evidencia en el alcance señalado, no certificación exhaustiva de todas las combinaciones posibles.

| ID | Resultado y evidencia |
| --- | --- |
| A1 | Sí. Matriz de soportes anterior; componente Joomla 6 con biblioteca, módulo y plugins propios. |
| A2 | Sí. Versión y rutas incorporadas a AGENTS.md y BRAND_GUIDELINES.md. |
| M1 | Sí. Nombre e icono documental existentes, separados del isotipo del estudio. AdminShell/AdminNavigation. |
| M2 | Sí. Hash del SVG original idéntico; variante oscura sobre franja oscura. Medición de 24 px/36 px en navegador. |
| M3 | Sí. Sora WOFF2 local y OFL verificadas; tokens por función, código monoespaciado y fallback. |
| J1 | Sí. Shell al 100 % del contenedor útil; navegación y acciones registradas en toolbar Joomla. |
| J2 | Sí. Medición de 56 px a 1440/390/320; símbolo a la derecha y menú compacto dentro del ancho del componente. |
| N1 | Sí. Sección activa, h1 y migas en las vistas existentes; toolbar con Volver y acciones contextuales. |
| N2 | Sí, estructura existente conservada: directorios/detalles y pestañas del editor. Recursos/Sistema guían a una tarea concreta. No se añaden formularios ajenos. |
| N3 | Sí. Integración nativa en once secciones, dos centros y cinco detalles; 404 con salida útil. Prueba de Atrás/Adelante entre pestañas en navegador. |
| N4 | Sí para paginación por cursor existente y filtros autorizados: retorno filtrado probado por HTTP, parámetros no confiables probados en unidad. Véase adaptación de recuentos debajo. |
| F1 | Sí en controles afectados: etiquetas/nombres existentes, foco de menú y validación del editor preservados; suites PHP/JS y escenario funcional. |
| F2 | Sí. Acciones nativas diferenciadas, guardado explícito y confirmaciones destructivas existentes. No se añaden acciones de escritura a GET. |
| F3 | Sí, guardas existentes conservadas para editor, listas de opciones, fuentes y plantillas de correo. El nuevo código no guarda valores de campos; el historial solo registra nombres de pestaña. Sin JavaScript se requiere guardar antes de salir. |
| E1 | Sí. Estados de ejecución, error, vacío y publicación existentes preservados; el resultado visual de marca no cambia su significado. |
| E2 | Sí. Instalador declara Desarrollo y próximo paso; sección inexistente ofrece recuperación. No se afirma entrega externa de correo: el escenario usa captura local. |
| S1 | Sí en el alcance modificado. Acceso core.manage antes de renderizar, destinos internos autorizados, regreso de solo lectura y validación negativa de parámetros. La adaptación no sustituye ACL/CSRF del servidor. |
| S2 | Sí. Flujos existentes de eliminación/purga y sus confirmaciones permanecen. La nueva navegación no ejecuta operaciones. |
| S3 | Sí. Paquete auditado contra inventario exacto de fuentes; pruebas, configuración, bases de datos y documentación de referencia no son entradas del ZIP instalable. Sin nuevos destinos de envío. |
| X1 | Sí para revisión dirigida de reflujo 1440/390/320 y teclado: foco, nombre accesible completo cuando se trunca, navegación del menú y pestañas. No se atribuye una nueva sesión de lector de pantalla ni una auditoría completa de zoom/asistencias. |
| X2 | Sí para claro/oscuro y combinaciones utilizadas. La paleta existente mantiene sus contrastes medidos; la franja usa texto claro sobre #1C0D29. No se añade movimiento animado. |
| D1 | Sí. Guía de uso, README, fase del instalador, estado y changelog actualizados. Versión de normativa separada de versión de software. |
| D2 | Sí. Recursos/licencias conservados, verificador reproducible y auditoría del ZIP; sin dependencia funcional de Web Monitor ni servicio global de marca. |
| D3 | Sí. Resultados y límites a continuación; no se atribuyen pruebas realizadas en Web Monitor. |

## Pruebas y límites

- PHP: **302 pruebas, 0 fallos**, con integración Joomla (`JOOMLA_TEST_ROOT=build/brand-joomla`).
- JavaScript: **173 pruebas, 0 fallos**, incluidas navegación por historial y cierre del menú con retorno de foco.
- Escenario de producto: **40 pasos** en Joomla 6.0.0/MariaDB aislados, con publicación, envío, correo capturado, archivos y exportación.
- Instalación web nativa, navegación fija, franja/migas/h1, retorno filtrado, enlaces de los detalles y 404 comprobados por HTTP. `tests/joomla-admin-navigation.php`; configuración aislada equivalente en `build/brand-admin-navigation.php`.
- Auditoría reproducible: dos compilaciones iguales, integridad de archivos anidados y rechazo de archivos añadidos, cambiados o ausentes. `tests/build-package.php`.
- Referencia y recursos: `php tools/verify-normative.php`.
- Revisión visual en navegador integrado: editor claro/oscuro, 1440/390/320 px, sin desbordamiento de página. En 320 px se midió ancho de documento 305 px (descontando scrollbar) y popover de 249 px dentro del contenedor. Intro abre; Escape cierra y devuelve el foco. Atrás/Adelante restaura Campos/Lógica sin sustituir el DOM.
- Las vistas visuales son capturas HTML de respuestas autenticadas reales y usan los recursos instalados. Se omiten únicamente peticiones de tours/estadísticas ajenas que requieren sesión; no acreditan guardado en un navegador autenticado. La instalación y los cambios funcionales se comprueban por separado en rutas nativas.

### Adaptaciones y decisiones conservadas

- La paginación usa cursores acotados y ACL por formulario. Se muestra el recuento real de la página y Siguiente cuando existe continuación; no se añade un barrido global de datos para calcular un total, ni se presenta el tamaño de página como total. Se preserva el contrato de consultas del proyecto.
- El menú principal mantiene las cinco secciones fijas acordadas con el propietario; los permisos se aplican dentro de sus centros y siempre en servidor.
- El icono de producto sigue siendo el documento nativo ya existente, no una nueva identidad inventada. La firma usa el original del estudio.
- No aplica la franja de 56 px a frontend, correo del cliente, API, CSV, CLI ni editores nativos de plugins. No se añade publicidad.
- No se declara nueva certificación WCAG, revisión completa de seguridad, compatibilidad con todas las versiones Joomla ni versión estable. La aceptación previa de accesibilidad y su dispensa de lector de pantalla permanecen como antecedentes, sin afirmar una prueba nueva.

**Resultado:** normativa incorporada y adaptación implementada/revisada para este paquete de desarrollo. Las nuevas interfaces deberán seguir el mismo acuerdo; una entrega estable mantiene sus comprobaciones propias.


## Ampliación: plantillas iniciales (2026-12-09)

- Selector propio dentro de Formularios: diez bases y En blanco, seguido de una
  pantalla de configuración. No se añade una sexta sección ni otro menú global.
- Franja, tipografía local, tokens y toolbar nativa existentes; selector de radio
  con etiqueta completa y foco, resumen de campos, ayudas y límites visibles.
- Claro a 1440/320 px y oscuro a 390 px revisados en navegador. Sin desbordamiento
  horizontal (305/375 px de documento descontando scrollbar). Teclado selecciona
  tarjetas; Siguiente lleva el foco al título; cambiar base conserva nombres propios.
- Revisión visual sobre respuestas HTML reales del fixture, con recursos instalados
  y sin scripts de tours/estadísticas ajenos. El editor carga los siete campos del
  contacto avanzado. La escritura se verifica por HTTP autenticado, no se atribuye
  un envío de correo externo ni una creación mediante el navegador de capturas.
- `tests/joomla-starter-forms.php`: diez creaciones, recarga y preview, copia independiente,
  borrador sin publicación, persistencia predeterminada, CSRF, rollback, alias repetido,
  correo opcional e idioma inglés. Contacto simple publicado y despublicado en pruebas.
- `tests/database-starter-forms.php`: permisos create/edit/manage y rollback de assets;
  suite MariaDB de `tests/database.php` superada en formstudio_test, separada del sitio.
- PHP: 305 pruebas; JavaScript: 174 pruebas. Catálogo compilado en ambos idiomas,
  con y sin correo. No se añaden cuentas Joomla, pagos, reservas ni servicios externos.
- El registro Joomla queda expresamente fuera del catálogo funcional: requiere una
  integración propia con activación y políticas del sitio. La interfaz lo explica.


## Ampliación: orientación opcional y ayuda contextual (2026-12-09)

- Inicio prioriza crear, consultar respuestas y leer la guía. El estado vacío habla
  de formularios visibles para el actor, sin revelar existencia de objetos ocultos.
  Los avisos siguen visibles; métricas y actividad se agrupan como detalle opcional.
- Ayuda nativa y franja abren siete temas locales, en español e inglés, con URL por
  tema y recuperación 404 para temas desconocidos. No se añade sección al menú
  principal, tour, modal, almacenamiento del navegador ni progreso obligatorio.
- Campos, lógica, validación, acciones, privacidad, seguridad, confirmación,
  traducciones, publicación y preview incluyen ayuda contextual. Los enlaces del
  editor abren otra pestaña para conservar el borrador y sus protecciones existentes.
- Publicación confirmada revela y enfoca el detalle de colocación. Al reabrir el
  editor aparece plegado; despublicar lo oculta. Menús y módulos solo se enlazan si
  la identidad tiene core.manage en sus componentes nativos. Los enlaces no crean
  contenido ni eluden la autorización de Joomla. Fechas/acceso se comprueban aparte.
- Navegador: Inicio claro en escritorio, guía oscura a 320 px y detalle de publicación
  claro a 390 px, sin desbordamiento de página. Temas móviles en una fila de ~77 px.
  Apertura del detalle con Intro y foco visible; enlace de ayuda de Acciones correcto.
  Son HTML reales capturados del fixture con recursos instalados, sin scripts de
  tours/estadísticas ajenos. No se atribuye publicación mediante el navegador de capturas.
- `tests/joomla-guidance.php` comprueba Inicio, siete temas, navegación estable, 404,
  enlaces en otra pestaña y estados borrador/publicado/despublicado por HTTP autenticado.
  `tests/js/publication-help.test.mjs` comprueba revelado, apertura/foco y desactivación.
- PHP **306 pruebas** y JavaScript **175 pruebas**, sin fallos. Instalación nativa,
  navegación previa, integridad de recursos y compilación reproducible verificadas.
- La guía explica las funciones existentes: no añade registro Joomla, simulación
  integral, entrega externa de correo, creación automática de módulos ni una nueva
  certificación de accesibilidad. El paquete continúa en desarrollo.


## Expanded beta — 2026-12-09

The existing five main sections are unchanged. Canvas cards, session-only Undo/Redo, an optional email recipe panel and response ownership reuse scoped controls and semantic labels. Registration remains a form action/template, not another navigation section. Preview → Test everything explicitly distinguishes successful validation, planned actions and outstanding live checks. No customer form or email branding was added. Browser checks on native-rendered fixtures covered label Undo/Redo, recipe insertion and undo, privacy restoration across tabs, light canvas, dark Actions at 390 px (375 px content width, no document overflow), and no console errors during these operations. The underlying Joomla writes and permissions were tested separately by native HTTP acceptance.
