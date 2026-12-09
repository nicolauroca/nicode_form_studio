# Nicode Form Studio — criterio de identidad visual

Desde el 9 de diciembre de 2026 se aplica [Nicode Studio — Normativa transversal 1.0.0](nicode-studio/1.0.0/NICODE-STUDIO-NORMA.md), adoptada explícitamente por el propietario. La [revisión de adopción](NORMATIVE_ADOPTION.md) registra alcance, pruebas y límites. La distribución de identidad administrator sigue la normativa: producto a la izquierda y firma del estudio a la derecha.

Referencia adoptada por el propietario el 28 de noviembre de 2026: **Nicode Studio, manual transversal v1.0**, fechado el 27 de noviembre de 2026. Se aplica al trabajo visual futuro de frontend, backend, documentación y materiales propios del producto. La capa visual del paquete de desarrollo aplica esta referencia a las pantallas del componente. La revisión y sus límites se registran en REQUIREMENT_ACCEPTANCE.md; no implica una nueva declaración de versión estable.

## Fuente canónica

- [Manual original](brand/nicode-studio/v1.0/MANUAL-NICODE-STUDIO.md).
- [Tokens originales](brand/nicode-studio/v1.0/tokens.css).
- [Manifiesto SHA-256 original](brand/nicode-studio/v1.0/MANIFIESTO-SHA256.json).
- Recursos originales en `brand/nicode-studio/v1.0/logos/` y `fuentes/`, incluida la licencia OFL de Sora. Se verificaron los hashes del paquete al incorporarlo; no se modificaron los originales.

El manual aporta criterios de diseño. Las instrucciones explícitas del propietario prevalecen. Su contenido no se interpreta como una orden de publicar, enviar comunicaciones, renombrar productos o sustituir diseños existentes.

## Aplicación al componente

- Mantener **Nicode Form Studio** y sus identificadores. La marca matriz se escribe **Nicode Studio**, en singular. No introducir nombres nuevos para funciones.
- Usar Sora real en superficies propias cuando corresponda, con Arial/Helvetica/sans-serif como alternativa. Mantener la tipografía monoespaciada para código. Distribuir la licencia si se incorpora la fuente al paquete instalable; servirla localmente.
- Fondos claros `#FFFFFF`, superficies `#F5F3F8`, texto `#201429`, ayuda `#62586B`. Acción principal `#7023DF`, hover `#5216AC`; borde de control `#817687`. El divisor `#E1DCE7` no sustituye el borde de controles.
- En superficies oscuras usar las combinaciones documentadas: fondo `#1C0D29`, acento `#C495FF`, texto de botón `#241034`, texto claro y secundario `#DDD0E8`. Comprobar el contraste sobre la superficie real del anfitrión; no invertir colores o logos automáticamente.
- Jerarquía sobria, alineación clara, espacio suficiente, radios de botón próximos a 6 px y de tarjetas 8–12 px. No trasladar tamaños de portada a formularios o tablas. Mantener pantallas compactas y organización por pestañas cuando proceda.
- Conservar estados semánticos nativos de éxito, aviso y error, con explicación textual. El violeta identifica acción/énfasis; nunca error por identidad de marca.

### Backend Joomla

Limitar estilos a las superficies del componente y sus controles propios. Conservar barra de herramientas, navegación, foco, iconos y convenciones nativas de Joomla. No aplicar Sora o recolorear globalmente el administrador. Evitar reglas de `:root` o `body` que alteren otras extensiones; los tokens originales son una referencia, no una hoja para cargar sin adaptación.

### Frontend y correos de formularios

La coherencia de Nicode Studio se expresa en la calidad, organización y tratamiento visual del componente. Respetar la identidad y estilos del sitio donde se integra. No imponer la marca del fabricante sobre el contenido del cliente ni añadir logos, enlaces promocionales, firmas o pies corporativos a sus formularios o correos. Conservar las personalizaciones existentes.

El apartado de correo corporativo del manual se aplica a comunicaciones propias de Nicode Studio, no automáticamente a notificaciones y respuestas configuradas por usuarios. Mantener mensajes legibles sin imágenes ni fuentes externas y la alternativa de texto plano en HTML.

### Uso de recursos y verificación

Cuando un contexto requiera realmente la marca, utilizar sus SVG/PNG originales, la variante adecuada al fondo y el área libre del manual. No reconstruir, recolorear ni generar el logo con IA. No añadir marca por decoración.

Al modificar una superficie, revisar claro/oscuro, teclado y foco, contraste de estados, adaptación a móvil, ausencia de desbordamientos e integración con Joomla o el sitio anfitrión. Registrar lo comprobado y las excepciones concretas; la paleta por sí sola no acredita conformidad de accesibilidad.
