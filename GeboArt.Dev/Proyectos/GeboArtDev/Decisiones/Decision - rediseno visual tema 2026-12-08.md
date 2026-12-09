---
tags: [GeboArtDev, decision]
---
# Decisión: rediseño visual del tema (2026-12-08)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · [[Direccion de arte - rediseno visual tema FDE]] · [[Copy - sitio FDE v3 condensado]]

Encargo del dueño, tras ver la vista previa G1b: "Mucho texto, poco atractivo… investiguen sobre los mejores patrones de diseño y estilos, luego implementen". El dueño autorizó la implementación, así que el orquestador fija estos valores por defecto. Cualquiera se puede revertir si el dueño lo pide:

1. Se aprueba el concepto "Evidencia a la vista" y los 3 tamaños tipográficos nuevos (`statement`, `lead`, `cifra`).
2. Se aprueba el copy v3 condensado. El texto completo de la v2.3 se conserva en acordeones. Precio, SLA, teléfono y CTA quedan siempre visibles.
3. Se aceptan los 2 cambios de posición del copy: el apoyo del hero baja a la sección FDE y la línea común de Proyectos se agrupa.
4. **WordPress mínimo: 6.9** (producción tiene 7.1.5). Se puede usar el bloque Acordeón del núcleo. Pestañas solo si existe en 7.1. **Revocado el 2026-12-09 por la enmienda 16.**
5. Iconos: Lucide (ISC), en un sprite autoalojado. Logos del stack: Simple Icons (CC0), con uso nominativo, monocromos y sin sugerir patrocinio. Antes se verifica la licencia.
6. Capturas de proyectos: hasta que el dueño las aporte, marcos de navegador con la imagen real si ya existe en Medios, o el isotipo sin contenido ficticio.
7. Decisiones del copywriter:
   - set de iconos: Lucide;
   - escenarios y proyectos: el detalle queda cerrado por defecto;
   - Veracode: se muestra una línea visible y el aviso va en el acordeón;
   - índice de anclas: solo en las páginas largas (Servicios y FDE).
8. Siguen vigentes las restricciones del 2026-11-30: no se mencionan agentes de IA, no hay testimonios ni cifras inventadas, no hay CDN y se cumple AA en los 3 modos.

## Preguntas abiertas de la UX (§23), resueltas por defecto por el orquestador
9. "Cómo trabajo": sin índice de anclas (se aplica 7.4).
10. Dos botones naranjas en la primera pantalla (cabecera y hero, mismo destino): aceptado.
11. Sticky de los pilares: se quita en la portada y se queda solo en FDE. Aceptado.
12. Rótulos de los diagramas D1 y D7: se usa el texto literal de la v3. Si hay que acortar algo, se toma del propio copy, sin inventar.

## ADR 003 (2026-12-08)
13. El orquestador da por **aprobado el ADR 003 para la implementación local**, con la orden expresa del dueño ("investiguen… luego implementen"). Eso incluye las dos dependencias de desarrollo (`lucide-static`, `simple-icons`, versión fija, $0) y la retirada del canvas `topologia.js`, que es reversible. Se le informa al dueño, que puede revertir cualquier punto.
14. Siguen en manos del dueño, de forma explícita: subir el zip 1.1.0 sin activarlo (G1) y reescribir los borradores 8144-8151 (G1c, nueva), tras ver el dry-run. Nada se escribe en producción sin su OK.
15. **Tope de altura de la portada en escritorio: 7.500 px** (1440×900 y 1280×800), no 7.000. Lo fijó el orquestador en la continuación del encargo ("si L1-L4 no llegan a 7.000 sin dañar la legibilidad, para en 7.500 y documenta la desviación; no comprimas la tipografía por debajo de MASTER"). Móvil sigue en 12.000 px. El dueño puede revertirlo pidiendo las palancas L2-L4. Medido tras la revisión 2: 7.470 px a 1440 y 7.494 px a 1280, en los 3 modos.

## Enmienda 2026-12-09 (respuestas del dueño al ADR 004)
16. **WordPress mínimo: 7.2.** El dueño respondió que sí a P1 del [[ADR 004 - aprovechamiento WordPress 7_2]]. Esta enmienda **revoca el punto 4** ("WordPress mínimo: 6.9"). Producción ya está en 7.2. A partir del tema 1.2.0: `Requires at least: 7.2`, `Tested up to: 7.2` y pruebas de integración solo contra 7.2. El acordeón y las pestañas del núcleo siguen sin usarse (HV-FE-001, ADR 003 §2.2).
17. **Principio: el tema no depende de Yoast; el SEO estructural se resuelve con métodos internos.** Lo dijo el dueño al aprobar el ADR 004 el 2026-12-09: "Utilizaremos otros métodos internos. No quiero depender de Yoast." Consecuencias:
    - Ninguna función, plantilla ni prueba del tema puede *requerir* Yoast. Mientras Yoast siga activo, el tema solo lo *neutraliza* donde haría falta para no duplicar salida.
    - Primera aplicación (tema 1.2.0): las migas visibles salen de `core/breadcrumbs`, y el `BreadcrumbList` JSON-LD lo genera el tema con la misma lista de elementos. La pieza de migas de Yoast se quita de su grafo.
    - Las demás dependencias de Yoast (títulos, meta description, canonical, Open Graph, sitemap, grafo Organization/WebSite, robots y metas por página) se recogen en ADR 004 §10.4 como trabajo futuro, para que el dueño decida más adelante.
