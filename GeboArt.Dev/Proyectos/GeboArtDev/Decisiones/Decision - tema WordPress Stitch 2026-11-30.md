---
tags: [GeboArtDev, decision]
---
# Decisión del dueño: tema WordPress desde la plantilla de Stitch (2026-11-30)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · Spec: [[Spec - tema WordPress FDE]]

Esta decisión **sustituye el punto 2 (diseño)** de [[Decision - aprobacion copy y diseno FDE 2026-11-28]]. El diseño pasa a ser la plantilla de Stitch convertida en tema propio de WordPress.

1. **Alcance de "sin menciones":** el tema no menciona a **ningún agente de IA** (agentes, agentic, multi-agente, etc.). Se mantienen la IA en la propuesta de valor aprobada ("sistemas hechos con IA", LLMs/RAG como tecnología), el paquete "Auditoría de Producción" y el CTA "Solicitar Auditoría".
2. **Manual de marca:** la carpeta `wp-content/themes/stitch_forward_deployed_engineer_portfolio/Logo GeboArt.Dev` es la fuente de verdad de la marca (logo, colores y tipografía), y se complementa con `gebaortdev_design_system.md`. El tema se adapta al manual al 100 %.
3. **Modos de color:** se conservan los 3 modos (oscuro, medio y claro), con selector para el visitante. Sus colores se formalizan como tokens oficiales y deben cumplir AA en los tres.
4. **Elementor y trabajo previo:** se retira todo.
   - Los 7 borradores 8104-8110 van a la papelera, previo respaldo, y su copy pasa al tema.
   - Se cancelan el ADR 001 y el mu-plugin `gad-fde-bridge`, que nunca llegó a subirse.
   - Los plugins de Elementor se desactivan cuando todas las páginas usen el tema.
5. **Sin respuesta del dueño (supuestos por defecto):**
   - Contacto: el del copy aprobado (+1 849 201-9391 y los correos actuales del sitio). Se corrige la errata `gebaort.dev`.
   - Redes: solo URLs que ya existan en el sitio actual.
   - Casos: solo proyectos reales del portafolio y sin cifras. Se descartan "Grupo Caribeño de Carga" y "Red Clínica Metropol", y también las métricas, la bitácora, los KPI ficticios y la línea de cupos.
   - Las confirmaciones falsas de los formularios se retiran.

## Aprobación UX + ADR 002 (2026-11-30)
6. **El ADR 002 queda APROBADO con todos los valores por defecto propuestos:**
   - block theme `geboartdev`;
   - `data-theme` en lugar de `data-mode` (MASTER se actualiza);
   - menús nuevos;
   - el logo se sirve desde el tema;
   - `page_for_posts` = 5730;
   - Marker.io solo con sesión iniciada;
   - modo por defecto = sistema;
   - dependencias de desarrollo locales y Chromium;
   - se quitan del copy "13 sitios" y "Formulario de 2 minutos";
   - el formulario H-16 queda fuera, porque Contratar va sin formulario.
   Siguen vigentes las compuertas G1 a G4.
7. **Fuente:** Plus Jakarta Sans autoalojada hasta que haya licencia de Gilroy. El cambio se hace en un solo token.
8. **Área de respeto del logo:** el doble del diámetro del punto naranja. Ancho mínimo de 120 px.
9. **Carpeta de Stitch:** se ignora en git y se queda en disco como fuente de diseño. Nunca se sube al repo ni al servidor.

## PHP mínimo (2026-12-01)
10. **Versión mínima de PHP del tema: 8.2.35** (`Requires PHP: 8.2.35`), por decisión del dueño. Sustituye el 8.1 del ADR 002 y deja resuelto M8 de [[Review - tema WordPress FDE]]. Las pruebas de integración en Playground pasan a PHP 8.2.
11. **2026-12-08:** el dueño confirma que el servidor tiene PHP 8.2.35 o superior (Salud del sitio). M8 queda cerrado y G1 (subir el zip sin activar) queda habilitado.
12. **2026-12-08, incidencia:** al subir el zip (G1), el tema `geboartdev` quedó **activo** en producción, cuando lo previsto era dejarlo inactivo. Fue sin respaldo de hosting y sin swap de páginas. La REST lo muestra `active` y la portada y el blog sirven `themes/geboartdev`. Acción: el dueño reactiva Hello Elementor (Apariencia > Temas) y purga la caché, y después se verifica por la REST. Lección: subir con el aviso explícito de no activar y verificar el estado justo después.
    - **Resolución:** Hello Elementor reactivado; la REST da `geboartdev inactive` y `hello-elementor active`. Las peticiones sin caché sirven Hello. Caché de atec purgada por el dueño y verificada (`/`, `/blog/`, `/servicios/` y `/sobre-mi/` sirven Hello); antes estaba pendiente purgar la caché de página de atec APCu (`x-cache: HIT`), que seguía sirviendo el HTML del tema nuevo en `/` y `/blog/`. Cloudflare no guarda en caché el HTML (`DYNAMIC`). `/contacto/` da 404 también con Hello, así que no es efecto del tema.
