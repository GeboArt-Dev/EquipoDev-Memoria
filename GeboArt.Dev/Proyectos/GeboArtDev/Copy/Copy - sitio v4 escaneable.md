---
tipo: copy
proyecto: GeboArtDev
estado: propuesta-para-aprobacion-del-dueno
fecha: 2026-12-11
etapa_tete360: IMPLEMENTAR (textos de sitio, presentación)
autor: copywriter
version: 4.1 (escaneable; hero y portada agnósticos por D2)
sustituye: la presentación de Inicio y Servicios de la v3 (el mensaje y los textos legales no cambian)
tags: [GeboArtDev, copy]
---

# Copy del sitio v4.1: escaneable (Inicio y Servicios)

Índice: [[GeboArtDev]]
Base: [[Copy - sitio FDE v3 condensado]] · [[Diagnostico comercial sitio 2026-12]] · [[MASTER]] (design-system, §3.3 capas de escaneo) · Decisiones D2 y D5 de [[Propuesta consolidada - sitio comercial y movimiento 2026-12]] · [[Spec - sitio comercial y movimiento 1_3_0]]

> **Nota v4.1 (2026-12-11).** Por D2 el hero y la portada dejan de centrarse en IA: hablan a pymes, agencias y empresas, sin depender de una tecnología, y "llevar a producción lo hecho con IA" queda como diferenciador. Por D5 la portada solo muestra los 6 sitios vivos. **Lo que manda es la sección 9.** Las secciones 2.1, 2.2, 2.3, 2.4, 2.9, 2.11 y 5 quedan como texto de respaldo que pasa a /forward-deployed-engineer/ y /como-trabajo/ (no a la portada). Los precios y plazos son huecos marcados `[PRECIO: pendiente]` y `[PLAZO: pendiente]`: los prepara strategy-consultant en `Estrategia\Precios y plazos LATAM 2026-12.md`; no se inventa ninguna cifra.

## 0. Diagnóstico

**La v3 recortó el volumen pero no la forma: Inicio sigue en unas 1.114 palabras visibles porque cada banda mantiene el molde titular + apoyo + tarjetas con frase + nota + enlace.** [Probable: conteo manual sobre el código del tema (`tools/theme/gen/home.mjs`, `paginas-a.mjs`, `paginas-b.mjs`, `v23/*.php`); ±15 %, recontar al maquetar]

Grounding (Paso 0):
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo trae HV-FE-001 (primitivas nativas antes que JS); no hay ángulos descartados. No aplica `[Grounding Memoria]`.
- [Seguro] `plataformas_acordadas` sin definir; esta v4 solo toca el propio sitio. No existe `perfil-marca.md`: el tono sale del copy vigente (tuteo, primera persona, sin superlativos) y de MASTER §3.3. No se ejecutó `brand-safety-filter.mjs`; revisión manual.
- [Seguro] Mensaje intacto: precios (SEO US$700, SEM US$600, WEBSAFE US$650 al mes), SLA, teléfono de emergencias +1 (849) 201-9391, "Auditoría de Producción". La frase ancla del hero v4 queda sustituida por D2 (ver 9.1).

## 1. Inventario de palabras visibles (acordeones cerrados; incluye botones, chips, resúmenes de acordeón y terminal; excluye cabecera, pie y barra de anclas)

### 1.1 Inicio: 1.114 hoy (la v2.3 tenía 2.455)

| Sección | Hoy | Qué pasa | Acción v4 |
|---|---|---|---|
| Hero | 86 | Apoyo de 15 palabras repite el H1; microcopy repetido en el CTA final | Quitar apoyo y microcopy |
| Problema | 126 | 5 síntomas de 5 a 10 palabras; apoyo de 16; cifra con 2 notas | Síntomas ≤5 palabras, quitar apoyo, nota de límite en 1 línea |
| FDE | 103 | 4 tarjetas con frase de 7 a 9 palabras | Solo etiqueta; las frases pasan al acordeón |
| Pilares | 77 | Apoyo de 8 y número decorativo | Quitar apoyo y números |
| Paquetes + Presencia | 233 | Presencia digital completa (122) con aviso de 43 palabras; se repite igual en Servicios | Franja de 3 precios en chips; aviso corto de 19 |
| Proceso | 55 | Frase de 5 a 7 palabras por paso | Frases de 4 palabras |
| Proyectos | 86 | Extractos de 10 palabras por tarjeta; 2 de las 3 tarjetas son maquetas | 3 sitios en línea, sin extracto |
| Escenarios | 78 | 3 tarjetas con "Problema:" visible | Todo a un acordeón |
| Compromisos | 86 | 6 tarjetas con título + frase; cifra + 2 enlaces | Solo etiquetas; frases a acordeón |
| ¿Es para ti? | 91 | 8 viñetas de 6 a 12 palabras | 6 viñetas de ≤11 |
| FAQ | 52 | Preguntas de hasta 9 palabras | Preguntas de ≤5 |
| CTA final | 41 | Dos líneas de apoyo y de agencias | Una línea y un enlace |

Palabras ocultas hoy en acordeones de Inicio: unas 900 (síntomas, Veracode, definición FDE, pilares, escenarios, FAQ). Se conservan.

Dónde falta formato (resumen):
- **Párrafo que debe ser titular + 1 línea:** hero (apoyo), Problema (apoyo), "Por qué importa" en FDE, nota de Veracode.
- **Viñetas cortas:** síntomas, ¿Es para ti?, compromisos.
- **Cifras reales:** 45 % (Veracode), +10 años, precios US$700/600/650. Son las únicas permitidas.
- **Chips:** tecnologías, "Hecho con", paquetes de presencia, otros sitios en línea.
- **Acordeón o página interna:** escenarios, frase por tarjeta de FDE, texto largo del aviso de emergencias, SEO/SEM/WEBSAFE en detalle.
- **Duplicados:** aviso de emergencias (43 palabras) en Inicio, Servicios dos veces, Contratar y Cómo trabajo; Presencia digital entera en Inicio y Servicios; "mismo día hábil" en 4 lugares.

### 1.2 Servicios: 551 hoy (la v3 prometía 370)

El aviso de emergencias aparece dos veces en la página (bloque de Presencia y bloque SLA); Presencia digital va completa; el SLA muestra la severidad dos veces (lista y tabla); los "Para quién" y "Entregable" llevan frases de 9 a 16 palabras.

### 1.3 /forward-deployed-engineer/: 359 hoy

Origen y "Qué hace" repiten frases del hero; la tabla tiene celdas de 7 a 9 palabras; la primera pregunta frecuente viene abierta (24 palabras visibles); el índice de 6 anclas es demasiado para una página corta.

## 2. Copy v4 de Inicio (primera pasada, ≈648 palabras, -42 %; ver la portada v4.1 en la sección 9)

Reglas: titular ≤8 (el H1 del hero es ancla y queda exento); subtítulo ≤20; ítems ≤12; bloque ≤40 salvo hero, paquetes y FAQ; un solo botón naranja por banda.

**Conteo v4:** Hero 60 · Problema 80 · FDE 65 · Pilares 57 · Paquetes y presencia 107 · Proceso 36 · Tecnologías 25 · Proyectos 46 · Escenarios 14 · Compromisos 32 · ¿Es para ti? 62 · FAQ 34 · CTA 30 = **648 (-41,8 % frente a 1.114)**.

### 2.1 Hero (REEMPLAZADO por 9.1)
Versión centrada en IA, retirada de la portada por D2.

### 2.2 Problema (pasa a /forward-deployed-engineer/) (80)
- **Titular:** El prototipo funcionó. ¿Y ahora?
- **Chips:** Cursor · Lovable · Bolt · v0 · Replit · n8n · desarrollador junior
- **5 síntomas (ícono + etiqueta):** Se rompe con usuarios reales · Código que nadie entiende · Seguridad sin revisar · Caídas que avisa tu cliente · Factura que sube sin explicación
- **Acordeón "Qué significa cada síntoma":** texto literal v2.3 / v3.
- **Cifra:** **45 %** de las tareas de código con IA incluyó fallos de seguridad. Veracode, 2025.
- **Límite visible:** Dato de un proveedor de seguridad, sobre tareas de prueba.
- **Acordeón "Cómo leer esta cifra":** texto completo actual (más de 100 modelos, 80 tareas, fuente).
- **Frase destacada:** La IA no es el problema. Usarla sin responsable de producción, sí.

### 2.3 ¿Qué es un Forward Deployed Engineer? (pasa a /forward-deployed-engineer/) (65)
- **Titular:** ¿Qué es un Forward Deployed Engineer?
- **Subtítulo (15):** Un ingeniero senior dentro de tu operación, responsable de que tu software funcione en producción.
- **4 íconos con etiqueta (sin frase):** Desplegado · Dueño del resultado · Puente con el negocio · Criterio sobre la IA
- **Frase destacada (ancla, intacta):** Un freelance entrega código. Una agencia entrega un proyecto. Un consultor entrega una recomendación. Yo me quedo hasta que funciona.
- **Enlaces:** `Ver alcance y límites` · `Leer la guía completa`
- **Acordeón "Ver definición y detalle":** las 4 frases actuales de las tarjetas y la definición completa.

### 2.4 Tres cosas que tu plataforma tiene que cumplir (pasa a FDE o Servicios) (57)
| Pilar | Promesa (literal) | Chips | Acordeón |
|---|---|---|---|
| Estable | Funciona igual el día 1 y el día 300. | Pruebas automatizadas · CI/CD · Monitoreo | Ver detalle |
| Segura | Datos y accesos protegidos desde el diseño. | Revisión del código con IA · Secretos · OWASP | Ver detalle |
| Preparada para crecer | Escala sin reescribir ni disparar costos. | ADR · Observabilidad · Control de costos | Ver detalle |

Se quitan: apoyo "Lo que hago y cómo lo puedes comprobar" y los números 01 a 03. Los acordeones llevan el texto actual ("Qué hago" y "Cómo lo compruebas").

### 2.5 Cuatro formas de trabajar conmigo y presencia digital (107)
**Paquetes (67):** sin apoyo; el primer paquete ya no es el CTA primario de la página (queda como botón de su tarjeta).
| Tarjeta | Resultado | Precio | Botón |
|---|---|---|---|
| Empieza aquí · **Auditoría de Producción** | Sabes qué riesgos tienes y qué hacer primero. | `[PRECIO: pendiente]` · `[PLAZO: pendiente]` | `Agendar Auditoría` |
| **Blindaje** | Sin riesgos críticos conocidos. | `[PRECIO: pendiente]` · `[PLAZO: pendiente]` | `Pedir Blindaje` |
| **Despliegue Embebido** | Tu piloto de IA, en producción y medido. | `[PRECIO: pendiente]` · `[PLAZO: pendiente]` | `Hablar del despliegue` |
| **Operación Responsable** | Alguien responde cuando algo falla. | `[PRECIO: pendiente]` (mensualidad) | `Consultar Operación` |
Enlace: `Ver todos los servicios`. Hasta que el dueño apruebe cifras, los huecos se publican con el texto actual ("Precio fijo tras llamada inicial" / "A consultar"). El resto de cada resultado pasa a /servicios/.

**Presencia digital mensual (40):**
- Titular: Presencia digital mensual · Apoyo: Visibilidad, publicidad y protección web.
- Chips de precio (visibles, nunca en acordeón): SEO US$700/mes · SEM US$600/mes · WEBSAFE US$650/mes. Enlace: `Ver SEO, SEM y WEBSAFE` (a /servicios/#presencia-digital).
- **Aviso corto de emergencias (19):** Emergencias: llámame directamente · **+1 (849) 201-9391** · Solo por llamada. Primera respuesta, no resolución, en 1 hora o menos. Acordeón `Ver condiciones` con el texto actual de 33 palabras, literal.

### 2.6 Cómo trabajo, paso a paso (pasa a /como-trabajo/; la portada usa 3 pasos, ver 9.5) (36)
1. Diagnóstico: código, infraestructura y operación · 2. Plan priorizado: por riesgo e impacto · 3. Despliegue: cambios pequeños y revisables · 4. Verificación: pruebas, seguridad y métricas · 5. Traspaso u operación: documento o sigo operando. Enlace: `Ver cómo trabajo`.

### 2.7 Tecnologías que uso (25)
Una fila de chips, sin párrafo, con el orden por grupo: JavaScript · TypeScript · React · Next.js · Node.js · PHP · Python · Go · Rust · C#/.NET · Kotlin · Swift · Android Studio · WordPress · Shopify · Joomla · Docker · Linux · Windows Server · AWS. WordPress es un chip más, sin protagonismo (D2). Por D4 la fila puede ir en movimiento con pausa y `prefers-reduced-motion`. Los logos de stack solo tras verificar su marca (MASTER §10).

### 2.8 Proyectos que puedo mostrar (ver 9.4 para la portada)
Solo los 6 sitios vivos: OftalmologiaRD · Andamios Dominicanos · ConstruccionesFF · Gilc.do · Payportinc · Iván De León Sax. CheckIn, Smart Logic Solutions y Kelor solo como chips "En desarrollo", con rótulo, nunca como tarjetas de proyecto. Sin la lista de 11 nombres: fuera PwnedDRSecurity, KOMFORK RD, TeteCreativa.com, RogalConstruction, Llanesarias y ContactAmerica (caídos, rotos o "próximamente", D5).

### 2.9 Escenarios típicos de producción (pasa a /como-trabajo/) (14)
Titular · apoyo "Ejemplos ilustrativos, no clientes reales." · un único acordeón `Ver 3 escenarios típicos` con las tres tarjetas actuales (MVP que expone claves · App que se cae en hora pico · Piloto de IA que no sale del chat), con su rótulo "Ejemplo ilustrativo".

### 2.10 Lo que puedes exigirme (ver 9.5) (32)
- 6 íconos con etiqueta: Alcance por escrito · Entregables verificables · Franqueza · Confidencialidad · Tu información es tuya · Cambios reversibles
- Acordeón `Ver los seis compromisos` con las frases actuales. Enlace: `Ver alcance y límites`. Se quita "Aún sin testimonios" (llama la atención sobre lo que falta).

### 2.11 ¿Es para ti? (pasa a las páginas de cada público) (62)
| Es para ti si: | No es para ti si: |
|---|---|
| Tu producto hecho con IA ya tiene usuarios. | Buscas lo más barato o por horas. |
| Conectar IA a tu ERP, CRM o WordPress, sin arriesgar datos. | Solo quieres código, sin desplegar ni operar. |
| Eres agencia y necesitas un responsable técnico. | Quieres equipo grande con gerente de cuenta. |

### 2.12 Preguntas frecuentes (ver 9.6)
Respuestas actuales, literales (la del stack ya lista Rust, Go, React, C#/.NET, Next.js, Node.js, Kotlin y Swift).

### 2.13 CTA final (ver 9.7)

## 3. Copy v4 de Servicios (313 palabras, -43 % frente a 551)

- **H1:** Servicios de ingeniería de producción · **Apoyo (9):** Cuatro paquetes, en orden de contratación. Sin horas sueltas.
- **Barra de anclas:** sin cambio.
- **Ficha (misma estructura):** título · resultado (lead) · precio · `botón` · Para quién · chips · Entregable · acordeón `Ver detalle` (texto v2.3 literal).

| | Auditoría de Producción | Blindaje |
|---|---|---|
| Resultado | Sabes qué riesgo tienes y qué hacer primero. | Sin riesgos críticos conocidos; lista para clientes o revisión. |
| Precio y plazo | `[PRECIO: pendiente]` · `[PLAZO: pendiente]` (hoy: Precio fijo tras llamada inicial) | `[PRECIO: pendiente]` · `[PLAZO: pendiente]` (hoy: Precio fijo tras diagnóstico) |
| Para quién | Fundadores y pymes con producto hecho con IA | Quien ya hizo la Auditoría |
| Chips | Código y repositorio · Infraestructura · Seguridad (OWASP) · Pruebas y despliegue | Hallazgos críticos y altos · Secretos · Autenticación · Dependencias |
| Entregable | Informe con semáforos y plan 30/60/90 días. Es tuyo. | Cambios aplicados e informe de cierre |
| Botón | `Agendar Auditoría` | `Pedir Blindaje` |

| | Despliegue Embebido | Operación Responsable |
|---|---|---|
| Resultado | Tu piloto de IA en producción, medido y transferible. | Alguien responde cuando algo falla, dentro de lo acordado. |
| Precio y plazo | `[PRECIO: pendiente]` · `[PLAZO: pendiente]` (hoy: A consultar, por ciclo; no por hora) | `[PRECIO: pendiente]` mensualidad (hoy: A consultar) |
| Para quién | Equipos con un piloto de IA por desplegar | Plataformas en producción y agencias |
| Chips | Integración con tus sistemas · Pruebas · ADR · Documentación y traspaso | Monitoreo · Incidentes · Parches · Costos de nube y de modelos · Informe mensual |
| Entregable | Producto en producción, probado y documentado. Referencia actual: ciclos de 4 a 12 semanas. | Informe mensual y registro de incidentes |
| Botón | `Hablar del despliegue` | `Consultar Operación` |

- **SLA (visible, nunca en acordeón):** titular "Tiempos de primera respuesta" · tabla: Crítica: caída o brecha, 24/7, 1 hora o menos · Alta, horario extendido, 4 horas · Media, horario extendido, mismo día hábil · Baja, horario extendido, 1 día hábil.
- **Nota (14):** Horario extendido: lun-vie 8:00-20:00, sáb 9:00-13:00 (hora de República Dominicana). Primera respuesta, no resolución.
- **Aviso corto de emergencias (21 con su acordeón):** una sola vez en la página, aquí.
- **Presencia digital (22):** titular, apoyo, los 3 precios en chips, acordeón `Ver qué incluye cada servicio` con las tres tarjetas actuales y botón visible `Cotizar por WhatsApp`.
- **Cierre (14):** ¿No sabes cuál necesitas? Empieza por la Auditoría de Producción. `Agendar Auditoría` · `Escribir por WhatsApp`.

## 4. /forward-deployed-engineer/ (propuesta ligera, ≈255 palabras, -29 % frente a 359)
Quitar el índice y la intro de 10 palabras del hero; "Qué hace" solo con etiquetas; celdas de la tabla ≤5 palabras; "Origen" con fuente en acordeón; FAQ cerradas; cifra Veracode con su límite en una línea. Recibe aquí las secciones 2.2, 2.3 y 2.4 que salen de la portada.

## 5. Hero v4 anterior (REEMPLAZADO por 9.1)
Se conserva solo como histórico: A "Cualquiera puede generar código con IA…" / B "Llevo tu software hecho con IA a producción."

## 6. Implementación (para `frontend-dev`)
- `home.mjs`: portada v4.1 de la sección 9 (8 secciones); tarjetas de proyecto sin extracto con los 6 vivos; CTA primario con el bind `agenda_url` o `whatsapp_enlace` según la variante.
- `partes.mjs`: `aviso-emergencias-corto` (19 palabras + acordeón con el texto actual).
- `paginas-a.mjs`: fichas con resumen más corto, SLA sin lista duplicada, `presencia()` en modo franja; huecos de precio y plazo.
- `paginas-b.mjs`: FDE de la sección 4, que recibe Problema, FDE y Pilares.
- Conteo con herramienta: Inicio ≤650 (spec E1), Servicios ≤331.

## 7. Verificación de integridad
- Sin métricas ni testimonios inventados; cifras: 45 % (Veracode, en la página FDE), +10 años, 4 a 12 semanas (referencia actual), precios SEO/SEM/WEBSAFE y SLA aprobados. Sin cifras nuevas de precio ni plazo.
- Proyectos solo reales: los 6 vivos en portada; CheckIn, Smart Logic Solutions y Kelor solo como "En desarrollo".
- Sin menciones a agentes de IA; "Auditoría de Producción" intacta; precios, teléfono, SLA y CTA fuera de acordeones. El H1 y el subtítulo del hero no contienen "WordPress" ni "Forward Deployed Engineer" (spec HU-01 E3).

## 8. Decisiones que necesito del dueño
1. **Aviso corto de emergencias** en Inicio y Servicios, con el texto completo en acordeón.
2. **CTA primario** del hero: WhatsApp (variante A) o agendar llamada (variante B); mismo texto y destino en hero, tras paquetes y cierre.
3. **Precios y plazos:** aprobar la propuesta de strategy-consultant para rellenar los huecos.
4. **Destino del enrutador** para "Tengo una pyme" (hoy /servicios/) y "Mi software o IA…" (/servicios/#auditoria o /forward-deployed-engineer/).

## 9. Portada v4.1 (agnóstica, D2 y D5)

Orden (8 secciones, spec HU-06): 1 Hero · 2 Enrutador "¿Qué necesitas?" · 3 Franja de tecnologías (2.7) · 4 Paquetes y presencia (2.5) · 5 Proyectos · 6 Cómo empezamos y compromisos · 7 Preguntas frecuentes · 8 Cierre. Salen de la portada y pasan a páginas internas: Problema, FDE, Pilares, Escenarios y ¿Es para ti?.

### 9.1 Hero v4.1 (≤45 palabras visibles; H1 ≤10; subtítulo ≤20)
Visual: collage de 2 o 3 capturas reales (OftalmologiaRD, Andamios Dominicanos, ConstruccionesFF) en marcos de navegador. Sin terminal, sin maquetas. Sin eyebrow.

| | A (WhatsApp primero) | B (llamada primero) |
|---|---|---|
| H1 | **Sitios, apps y software a medida que funcionan en producción.** (10) | **Un responsable para tu web, app o software.** (8) |
| Subtítulo | Para pymes, agencias y empresas. Y si lo hiciste con IA, lo llevo a producción. (15) | Pymes, agencias y empresas: lo diseño, lo construyo y lo opero. También llevo a producción lo hecho con IA. (19) |
| CTA primario | `Escribir por WhatsApp` | `Agendar una llamada` |
| CTA secundario | `Ver paquetes y precios` | `Escribir por WhatsApp` |
| Confianza | +10 años en TI | +10 años en TI |
| Microcopy | Respuesta el mismo día hábil. | Respuesta el mismo día hábil. |
| **Total visible** | **41** | **41** (8+19+3+3+4+4) |

Notas: el diferenciador "lo hecho con IA" va en el subtítulo, no en el titular. B pone el responsable único (diferenciador FDE sin jerga). "Ver paquetes y precios" lleva a Paquetes; si los precios siguen pendientes, usar `Ver paquetes`. Medir clics en wa.me, agenda, y scroll; variables: titular y orden de CTA a la vez (la spec deja las pruebas A/B fuera de esta iteración: publicar A y reservar B).

### 9.2 Enrutador "¿Qué necesitas?" (35 palabras; 3 tarjetas, un destino cada una)
| Tarjeta | Titular | Línea | Enlace → destino |
|---|---|---|---|
| Pyme | Tengo una pyme | Sitio web, app o mantenimiento. | `Ver servicios` → /servicios/ |
| Agencia | Soy agencia | Responsable técnico en marca blanca. | `Ver oferta` → /para-agencias/ |
| Producción e IA | Mi software o IA debe llegar a producción | Auditoría, Blindaje y Operación. | `Ver paquetes` → /servicios/#auditoria |
Titular de sección: ¿Qué necesitas? (2). Hover y foco con el mismo estado visible (spec HU-07 E2). Confirmar que cada destino responde 200.

### 9.3 Paquetes y presencia
Texto de 2.5, con huecos `[PRECIO: pendiente]` y `[PLAZO: pendiente]` hasta aprobar las cifras (≤120 palabras).

### 9.4 Proyectos (55 palabras)
- **Titular:** Proyectos que puedo mostrar
- **6 tarjetas con captura real (nombre + `Ver el sitio`):** OftalmologiaRD · Andamios Dominicanos · ConstruccionesFF · Gilc.do · Payportinc · Iván De León Sax. Sin sector ni extracto hasta que el dueño los confirme.
- **En desarrollo (chips con rótulo visible):** CheckIn · Smart Logic Solutions · Kelor
- **Nota:** Trabajos de mi portafolio. Sin métricas; no implican respaldo ni clientes actuales.
- **Enlace:** `Ver todos los proyectos`

### 9.5 Cómo empezamos y compromisos (39 palabras)
- **Cómo empezamos (3 pasos):** 1. Contacto: llamada o WhatsApp · 2. Propuesta: por escrito, con alcance y precio · 3. Entrega u operación: con SLA
- **Lo que puedes exigirme (6 íconos con etiqueta):** Alcance por escrito · Entregables verificables · Franqueza · Confidencialidad · Tu información es tuya · Cambios reversibles. Enlace `Ver alcance y límites`.

### 9.6 Preguntas frecuentes (≤5, cerradas, 18 palabras)
¿Cuánto cuesta? · ¿Cuánto tarda? `[respuesta de PLAZO: pendiente]` · ¿Trabajas con mi stack? · ¿Emergencia en fin de semana? · ¿Firmas un NDA? Respuestas literales actuales (la de precio se completa al aprobar las cifras). Las otras 4 preguntas pasan a /como-trabajo/.

### 9.7 Cierre (22 palabras)
- **Titular:** Hablemos de tu proyecto.
- **Apoyo:** Cuéntame qué necesitas. Respondo el mismo día hábil.
- **Botones (mismo texto y destino que el hero de la variante publicada):** `Escribir por WhatsApp` · `Agendar una llamada`
- **Teléfono:** +1 (849) 201-9391

### 9.8 Conteo estimado de Inicio v4.1
Hero 41 · Enrutador 35 · Tecnologías 25 · Paquetes y presencia 107 · Proyectos 55 · Cómo empezamos y compromisos 39 · FAQ 18 · Cierre 22 = **≈342 palabras** (-69 % frente a 1.114; spec E1 pide ≤650). [Probable: conteo manual; los huecos de precio y plazo sumarán unas 20 palabras al rellenarse.]

[[GeboArtDev]]
