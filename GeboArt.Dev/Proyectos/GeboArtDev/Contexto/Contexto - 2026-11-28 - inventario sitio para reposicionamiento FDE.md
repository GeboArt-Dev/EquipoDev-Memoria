---
tipo: contexto
proyecto: GeboArtDev
fecha: 2026-11-28
tags: [GeboArtDev, contexto]
---
# Inventario del sitio geboartdev.com (solo lectura) para reposicionamiento a Forward Deployed Engineer

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]]. Método: solo peticiones GET a la API REST (autenticada) y revisión del repo. Nada modificado.

## 1. Stack
- Tema activo: **Hello Elementor 3.5.2** (sin child theme; repo `wp-content/themes/hello-elementor`, rama Production). Cambio propio conocido: script Marker.io en `header.php` del tema (se perdería al actualizar el tema).
- Page builder: **Elementor**. Las 9 páginas tienen `_elementor_edit_mode=builder`, `_elementor_template_type=wp-page` y `_elementor_data`. Complementos: Essential Addons for Elementor, ElementsKit Lite, Header-Footer Elementor, Essential Blocks.
- Plugins activos: Yoast SEO, Jetpack (+Search, +Social), Google Site Kit, Chatway live chat, GTranslate, BetterDocs, Akismet, Loginizer, Pojo Accessibility, atec-cache-apcu, atec-cache-info, atec-webp, Health Check, Better Search Replace y **WP Automatic** (autopublica entradas). En el repo también hay hide-my-wp y atec-deploy (no activos según la API).
- Ajustes: título "GeboArt.Dev", eslogan "Transformamos tus ideas en tecnología efectiva y rentable.", idioma es_ES, portada estática = página **168**, `page_for_posts=0`.
- Menús: **Main** (id 5, sin ubicación asignada) y **Footer** (id 6, ubicación menu-2). Items Main: Inicio (`/#inicio`, custom), Sobre mi (`/#sobre-mi`, custom), Servicios (`/#servicios`, custom), Blog (pág 5730), Proyectos (pág 2063), Contratar (pág 254), `[gtranslate]`. Footer: Política de privacidad (801), Términos y condiciones (820).

## 2. Páginas publicadas (9)
| ID | Slug | Título | Rol | En menú |
|---|---|---|---|---|
| 168 | inicio | Inicio | Portada (page_on_front), editada 2026-07-17 | Sí (ancla) |
| 560 | servicios | Servicios | Catálogo y planes, editada 2026-03-16 | Sí (ancla a portada) |
| 420 | sobre-mi | Sobre mi | CV, habilidades, timeline | Sí (ancla) |
| 254 | contratar | Contratar | Contacto | Sí |
| 2063 | portafolio | Proyectos | Portafolio de 13 sitios | Sí |
| 5730 | blog | Blog | Listado de entradas | Sí |
| 801, 820, 1129 | politica-de-privacidad, terminos-y-condiciones, politicas-de-cancelacion | Legales | Legales | 801 y 820 en Footer |

Ninguna usa plantilla de página específica. Títulos SEO "<Título> - GeboArt.Dev".

## 3. Contenido textual
### Portada (168), literal
- Hero: titular con efecto de código C++ (`include <iostream> using namespace std; int main () { cout << "` / **"¡Hola! Soy GeboArt.Dev"** / `" << endl; return 0; }`). CTAs: "Agendar Cita" (Google Calendar appointments), "Contactame", "Descargar CV" (https://geboart.github.io/).
- "SErvicios": "Lo que hacemos por nuestros clientes". Texto: "Su éxito es nuestro éxito. Descubra cómo podemos hacer que sus sueños se conviertan en realidad y lograr resultados excepcionales." Tarjetas: **Asesoría** ("Inicia tu proyecto de forma correcta. Aprende a distribuir los recursos en tu proyecto."), **Mesa de ayuda** ("Evitando gastos innecesarios, aplicando mantenimientos preventivos."), **Diseño y Programación Web** ("Tu empresa, negocio o marca en el mundo digital."). Botón "Otros servicios" a /servicios/.
- Portafolio: "Proyectos realizados" / "De la imaginación a la realidad, los proyectos más recientes y creativos sin confidencialidad." Ivan De Leon Sax, Andamios Dominicanos, KOMFORK RD, Thaisconcepcion.com, TeteCreativa.com, OQ Lucia Roque. Botón "Otros proyectos".
- "SOBRE gebaort.dev" (typo original): "Conozca de mis inicios" / "...Y es que todo empieza por lo básico, cuando conocí los Sistemas Operativos y el acceso a la red de redes me cautivó, junto con esta la WWW, el HTML/CSS/DOM..." Viñetas: "Arruiné varios ordenadores Pentium 4 hasta mis 14 años.", "Desde niño, aprendo y enseño sobre tecnologías y Web Dev.", "El sistema educativo no me muestra todo lo que necesito y me convierto en autodidacta." Botón "Leer más".
- "Orgullosas colaboraciones con" / "Empresas y Profesionales": Téte Creativa, Anlogic (Consultores Lógicos), Creative Empire Corp, We Media RD, Enmanuel Encarnación, Thais Concepción, Aldry Garcia, Antony Antigua.
- Cierre: "¿Eres Agencia Creativa o DE Marketing?" / "Trabajemos por proyecto para tu empresa" con botón CONTRATAR (WhatsApp wa.me/message/CLY74P3LTSI7B1).
- Meta description (Yoast, autogenerada): "En GeboArt.Dev transformamos tus ideas en tecnología efectiva y rentable. Nuestro equipo de expertos en desarrollo y diseño web..." (voz plural/agencia).

### Servicios (560)
Títulos: "Nuestros servicios", "GRANDES PROYECTOS", "¿Qué servicios necesitas?". Seis tarjetas: Asesoría, Mesa de ayuda, Diseño y Programación Web, Blockchain Smart Contract ("Reduce costos, aumenta la seguridad y confiabilidad de tus procesos empresariales."), App Development ("Desarrollando para mitigar tus necesidades."), UI/UX Design. Botón COTIZAR (WhatsApp).
"optimizaciones y mejoras" / "Máximo impacto, mínimo gasto": **SEO US$700/mes** (auditoría, keywords, contenido, enlaces, informes), **SEM US$600/Ads** (incluye US$150 de pauta), **WEBSAFE US$650/mes** (mantenimiento, backups, monitoreo 24/7, hasta 40 cambios/mes, WAF, CDN, DDoS, ISO 27001). Botones OBTENER con mensaje WhatsApp prellenado. Incoherencia: los mensajes WhatsApp dicen SEO US$600, SEM US$500 y Mantenimiento US$350, distintos de los precios visibles.
Proceso "¿Cómo obtenemos soluciones efectivas?": Análisis, Diseño, Ejecución, Documentación.

### Sobre mi (420)
"La costumbre se hace ley." (GeboArt.Dev, Desarrollador); tarjeta con nombre Arturo Bueno, dominicano, teléfono y correo. Historia de inicios (igual que portada). Texto clave: "más de 10 años de experiencia como Gestor de Tecnologías de la Información, Gestor de Proyectos de Tecnologías de la Información, asesor y proveedor de asistencia al usuario... Mi enfoque está en la automatización de procesos para hacer más eficiente el servicio..." Habilidades: "Experimentado en tecnología, orientado a la gestión de TI y desarrollo web con más de 10 años de experiencia. Entusiasta experimentado en Web3.0 y desarrollo de tecnologías Fintech." Herramientas: Android Studio, MsOffice, Windows Server, Linux, AWS, WHM, Kanban, SonarLint/SonarQube, WordPress, Shopify, Joomla, PBX (Elastix, Issabel), Asana, Jira Service Manager, Power Automate. Barras de progreso: SQL, Solidity, Python, PHP, JavaScript, TypeScript, Java, RoR, C++; HTML, XML, CSS3/SCSS, JSON; CI/CD; Hardware, Redes, Seguridad (Sophos/Cloudflare/OpenVAS); Docker, VM. "Experiencias laborales": timeline en widget HTML con CSS propio (no transcrita). Ausente: IA, agentes, integración en cliente, resultados.

### Contratar (254)
"Contacto" / "ELIJA COMO QUIERE COMUNICARSE" / "Inicia tu proyecto con nosotros" / "Desde el primer contacto, empezamos con la realización de tus sueños." Lista de teléfono +1 (849) 201-9391 y dos correos. Botón de Google Calendar scheduling. Sin formulario.

### Proyectos (2063)
"PORTAFOLIO / Proyectos realizados": 13 sitios (Andamios Dominicanos, Komfork, OQ Lucia Roque, TeteCreativa, RogalConstruction, PwnedDRSecurity, Gilc.do, Llanesarias, Payportinc, OftalmologiaRD, ContactAmerica, ConstruccionesFF). Solo nombre y giro; sin casos de estudio ni métricas.

### Legales
801, 820 y 1129: texto estático largo, editado por última vez 2025-01-30.

## 4. Blog
- **2712 entradas**. Categorías: Trucos 2002, InfoTech 558, CryptoTech 141, Ciberseguridad 9, Herramientas 4, AI 2, Productividad 2, Marketing 0.
- Autopublicadas por **WP Automatic** (noticias tech, p. ej. "La IA agéntica transforma el desarrollo de software", 2026-10-24). No son de autoría propia: diluyen la marca personal FDE; evaluar pausar el plugin y curar.
- Página Blog (5730) en Elementor, con buscador; `page_for_posts=0`.

## 5. Almacenamiento y vía de edición segura
- Contenido en **Elementor**: `post_meta._elementor_data` (JSON sección/columna/widget, estructura legacy) más `post_content` generado. `GET /wp/v2/pages/{id}?context=edit` expone `meta._elementor_data`; `/wp/v2/templates` y `elementor_library` devuelven 401, así que header/footer globales no son editables por REST.
- Vía recomendada: (1) respaldo previo de cada página (JSON con `_elementor_data`) en el vault; (2) modificar solo textos de widgets heading, text-editor, image-box, button e icon-list por id de widget, conservando la estructura, vía `POST /wp/v2/pages/{id}` con `meta._elementor_data`; probar primero en una copia en borrador y revisar visualmente; (3) luego regenerar CSS de Elementor y purgar caché (atec/APCu, Jetpack); (4) menús vía `/wp/v2/menu-items`.
- Pendiente de verificar: si la REST acepta escribir `_elementor_data` (meta con prefijo `_` suele estar protegido). Si no, hará falta un mu-plugin que lo registre con `show_in_rest` o usar WP-CLI. Probar con un cambio mínimo en borrador.
- Tema: el contenido no requiere tocar archivos del tema. Si se edita `header.php` (Marker.io) crear antes un child theme.
- Riesgos: Yoast SEO tiene metas propias (`_yoast_wpseo_*`) que no aparecen en `meta` de la REST; hoy la descripción se autogenera, conviene fijar metatítulo y descripción FDE (editor Yoast o registrar los metas). Caché y GTranslate pueden servir textos viejos o traducciones previas. Los items de menú `/#servicios` son anclas a la portada. Precios de WhatsApp inconsistentes. Widget HTML de timeline en Sobre mi con CSS global (`body{...}`). Typos ("SErvicios", "gebaort.dev") y URL con carácter invisible U+200B en Proyectos. Chatway y Google Tag activos. WP Automatic seguirá publicando entradas ajenas a la marca.
- No reemplazar el JSON entero de Elementor: editar por id de widget.

## 6. Brecha frente a FDE
Posicionamiento actual: agencia/freelance de desarrollo y diseño web, mesa de ayuda y SEO/SEM/mantenimiento, en voz plural y orientado a agencias creativas. FDE requiere voz personal, despliegue de IA y agentes dentro del cliente, integración con sus sistemas y resultados medibles. Hoy no hay IA, casos de estudio ni métricas.
