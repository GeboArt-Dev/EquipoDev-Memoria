---
tipo: copy
proyecto: GeboArtDev
estado: propuesta-para-aprobacion-del-dueno
fecha: 2026-12-11
etapa_tete360: IMPLEMENTAR (textos de sitio, presentación)
autor: copywriter
version: 4 (escaneable)
sustituye: la presentación de Inicio y Servicios de la v3 (el mensaje y los textos legales no cambian)
tags: [GeboArtDev, copy]
---

# Copy del sitio v4: escaneable (Inicio y Servicios)

Índice: [[GeboArtDev]]
Base: [[Copy - sitio FDE v3 condensado]] · [[Diagnostico comercial sitio 2026-12]] · [[MASTER]] (design-system, §3.3 capas de escaneo)

## 0. Diagnóstico

**La v3 recortó el volumen pero no la forma: Inicio sigue en unas 1.114 palabras visibles porque cada banda mantiene el molde titular + apoyo + tarjetas con frase + nota + enlace.** [Probable: conteo manual sobre el código del tema (`tools/theme/gen/home.mjs`, `paginas-a.mjs`, `paginas-b.mjs`, `v23/*.php`); ±15 %, recontar al maquetar]

Grounding (Paso 0):
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo trae HV-FE-001 (primitivas nativas antes que JS); no hay ángulos descartados. No aplica `[Grounding Memoria]`.
- [Seguro] `plataformas_acordadas` sin definir; esta v4 solo toca el propio sitio. No existe `perfil-marca.md`: el tono sale del copy vigente (tuteo, primera persona, sin superlativos) y de MASTER §3.3. No se ejecutó `brand-safety-filter.mjs`; revisión manual.
- [Seguro] Mensaje intacto: frase ancla del hero, precios (SEO US$700, SEM US$600, WEBSAFE US$650 al mes), SLA, teléfono de emergencias +1 (849) 201-9391, "Auditoría de Producción".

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

## 2. Copy v4 de Inicio (≈648 palabras, -42 %)

Reglas: titular ≤8 (el H1 del hero es ancla y queda exento); subtítulo ≤20; ítems ≤12; bloque ≤40 salvo hero, paquetes y FAQ; un solo botón naranja por banda.

**Conteo v4:** Hero 60 · Problema 80 · FDE 65 · Pilares 57 · Paquetes y presencia 107 · Proceso 36 · Tecnologías 25 · Proyectos 46 · Escenarios 14 · Compromisos 32 · ¿Es para ti? 62 · FAQ 34 · CTA 30 = **648 (-41,8 % frente a 1.114)**.

### 2.1 Hero (60)
- Eyebrow: Ingeniero responsable de producción
- H1 (ancla): Cualquiera puede generar código con IA. **Pocos pueden convertirlo en una plataforma _estable, segura y preparada para crecer._**
- Subtítulo (ancla): No me pagas por programar. Me pagas por asumir la responsabilidad de que funcione de forma segura para todos.
- CTA primario: `Agendar mi Auditoría` · secundario: `Escribir por WhatsApp`
- Chip: +10 años en TI
- Terminal (rótulo "Ejemplo ilustrativo"): tests: passed · security: 0 critical · deploy: ok
- Se quita: apoyo de 15 palabras y "Respuesta el mismo día hábil" (queda en el CTA final).
- Variantes A/B: ver sección 5.

### 2.2 Problema (80)
- **Titular:** El prototipo funcionó. ¿Y ahora?
- **Chips:** Cursor · Lovable · Bolt · v0 · Replit · n8n · desarrollador junior
- **5 síntomas (ícono + etiqueta):** Se rompe con usuarios reales · Código que nadie entiende · Seguridad sin revisar · Caídas que avisa tu cliente · Factura que sube sin explicación
- **Acordeón "Qué significa cada síntoma":** texto literal v2.3 / v3.
- **Cifra:** **45 %** de las tareas de código con IA incluyó fallos de seguridad. Veracode, 2025.
- **Límite visible:** Dato de un proveedor de seguridad, sobre tareas de prueba.
- **Acordeón "Cómo leer esta cifra":** texto completo actual (más de 100 modelos, 80 tareas, fuente).
- **Frase destacada:** La IA no es el problema. Usarla sin responsable de producción, sí.

### 2.3 ¿Qué es un Forward Deployed Engineer? (65)
- **Titular:** ¿Qué es un Forward Deployed Engineer?
- **Subtítulo (15):** Un ingeniero senior dentro de tu operación, responsable de que tu software funcione en producción.
- **4 íconos con etiqueta (sin frase):** Desplegado · Dueño del resultado · Puente con el negocio · Criterio sobre la IA
- **Frase destacada (ancla, intacta):** Un freelance entrega código. Una agencia entrega un proyecto. Un consultor entrega una recomendación. Yo me quedo hasta que funciona.
- **Enlaces:** `Ver alcance y límites` · `Leer la guía completa`
- **Acordeón "Ver definición y detalle":** las 4 frases actuales de las tarjetas y la definición completa.

### 2.4 Tres cosas que tu plataforma tiene que cumplir (57)
| Pilar | Promesa (literal) | Chips | Acordeón |
|---|---|---|---|
| Estable | Funciona igual el día 1 y el día 300. | Pruebas automatizadas · CI/CD · Monitoreo | Ver detalle |
| Segura | Datos y accesos protegidos desde el diseño. | Revisión del código con IA · Secretos · OWASP | Ver detalle |
| Preparada para crecer | Escala sin reescribir ni disparar costos. | ADR · Observabilidad · Control de costos | Ver detalle |

Se quitan: apoyo "Lo que hago y cómo lo puedes comprobar" y los números 01 a 03. Los acordeones llevan el texto actual ("Qué hago" y "Cómo lo compruebas").

### 2.5 Cuatro formas de trabajar conmigo y presencia digital (107)
**Paquetes (67):** sin apoyo; botón de la Auditoría hacia la agenda.
| Tarjeta | Resultado | Precio | Botón |
|---|---|---|---|
| Empieza aquí · **Auditoría de Producción** | Sabes qué riesgos tienes y qué hacer primero. | Precio fijo tras llamada inicial | `Agendar Auditoría` |
| **Blindaje** | Sin riesgos críticos conocidos. | Precio fijo tras diagnóstico | `Pedir Blindaje` |
| **Despliegue Embebido** | Tu piloto de IA, en producción y medido. | A consultar | `Hablar del despliegue` |
| **Operación Responsable** | Alguien responde cuando algo falla. | A consultar (mensualidad) | `Consultar Operación` |
Enlace: `Ver todos los servicios`. El resto de cada resultado ("lista para clientes o una revisión", "transferible", "de día o de noche") pasa a /servicios/.

**Presencia digital mensual (40):**
- Titular: Presencia digital mensual · Apoyo: Visibilidad, publicidad y protección web.
- Chips de precio (visibles, nunca en acordeón): SEO US$700/mes · SEM US$600/mes · WEBSAFE US$650/mes. Enlace: `Ver SEO, SEM y WEBSAFE` (a /servicios/#presencia-digital).
- **Aviso corto de emergencias (19):** Emergencias: llámame directamente · **+1 (849) 201-9391** · Solo por llamada. Primera respuesta, no resolución, en 1 hora o menos. Acordeón `Ver condiciones` con el texto actual de 33 palabras, literal.

### 2.6 Cómo trabajo, paso a paso (36)
1. Diagnóstico: código, infraestructura y operación · 2. Plan priorizado: por riesgo e impacto · 3. Despliegue: cambios pequeños y revisables · 4. Verificación: pruebas, seguridad y métricas · 5. Traspaso u operación: documento o sigo operando. Enlace: `Ver cómo trabajo`. (Se quita el apoyo; "quien diagnostica es quien ejecuta" ya está en la frase de FDE.)

### 2.7 Tecnologías que uso (25) — nuevo
Una fila de chips, sin párrafo, con el orden por grupo: JavaScript · TypeScript · React · Next.js · Node.js · PHP · Python · Go · Rust · C#/.NET · Kotlin · Swift · Android Studio · WordPress · Shopify · Joomla · Docker · Linux · Windows Server · AWS. Los logos de stack solo tras verificar su marca (MASTER §10). Ya figuran en Sobre mí, la FAQ y Para agencias (fix 1.2.2); aquí se hacen visibles.

### 2.8 Proyectos que puedo mostrar (46)
- **Titular:** Proyectos que puedo mostrar
- **3 tarjetas con captura real (título + `Ver el sitio`, sin extracto):** OftalmologiaRD · Andamios Dominicanos · ConstruccionesFF
- **Otros sitios en línea (chips):** Gilc.do · Payportinc · Iván De León Sax
- **En desarrollo (chips con rótulo):** CheckIn · Smart Logic Solutions · Kelor
- **Nota:** Trabajos de mi portafolio. Sin métricas; no implican respaldo ni clientes actuales.
- **Enlace:** `Ver todos los proyectos`
- Cambio de orden en el CPT: hoy las 3 primeras son CheckIn, OftalmologiaRD y Smart Logic (dos maquetas); pasar a OftalmologiaRD, Andamios, ConstruccionesFF. Se retira de la portada la lista de 11 nombres (incluía sitios que el diagnóstico marca como caídos o en "próximamente").

### 2.9 Escenarios típicos de producción (14)
Titular · apoyo "Ejemplos ilustrativos, no clientes reales." · un único acordeón `Ver 3 escenarios típicos` con las tres tarjetas actuales (MVP que expone claves · App que se cae en hora pico · Piloto de IA que no sale del chat), con su rótulo "Ejemplo ilustrativo".

### 2.10 Lo que puedes exigirme (32)
- Titular · apoyo: Aún sin testimonios, me comprometo por escrito.
- 6 íconos con etiqueta: Alcance por escrito · Entregables verificables · Franqueza · Confidencialidad · Tu información es tuya · Cambios reversibles
- Acordeón `Ver los seis compromisos` con las frases actuales. Enlace: `Ver alcance y límites`. (La cifra +10 años ya está en el hero.)

### 2.11 ¿Es para ti? (62)
| Es para ti si: | No es para ti si: |
|---|---|
| Tu producto hecho con IA ya tiene usuarios. | Buscas lo más barato o por horas. |
| Conectar IA a tu ERP, CRM o WordPress, sin arriesgar datos. | Solo quieres código, sin desplegar ni operar. |
| Eres agencia y necesitas un responsable técnico. | Quieres equipo grande con gerente de cuenta. |
Acordeón `Ver criterios completos` con las 8 viñetas actuales (incluye "Esperas garantía absoluta" y "una sola persona responsable").

### 2.12 Preguntas frecuentes (34, cerradas)
¿Cuánto cuesta? · ¿Emergencia en fin de semana? · ¿Tengo que reescribirlo todo? · ¿Qué significa asumir la responsabilidad? · ¿Trabajas con mi stack? · ¿Y si ya tiene clientes? · ¿Firmas un NDA? · ¿Remoto o presencial? · ¿Usas IA? Respuestas actuales, literales (la del stack ya lista Rust, Go, React, C#/.NET, Next.js, Node.js, Kotlin y Swift).

### 2.13 CTA final (30)
- **Titular:** Tu prototipo ya funciona. Hagamos que aguante.
- **Apoyo:** Cuéntame qué construiste y dónde sientes el riesgo.
- **Botones:** `Agendar mi Auditoría` · `Escribir por WhatsApp`. Microcopy: Respuesta el mismo día hábil.
- **Enlace:** `Ver oferta para agencias`.

## 3. Copy v4 de Servicios (313 palabras, -43 % frente a 551)

- **H1:** Servicios de ingeniería de producción · **Apoyo (9):** Cuatro paquetes, en orden de contratación. Sin horas sueltas.
- **Barra de anclas:** sin cambio.
- **Ficha (misma estructura de 4 filas):** título · resultado (lead) · precio · `botón` · Para quién · chips · Entregable · acordeón `Ver detalle` (texto v2.3 literal).

| | Auditoría de Producción | Blindaje |
|---|---|---|
| Resultado | Sabes qué riesgo tienes y qué hacer primero. | Sin riesgos críticos conocidos; lista para clientes o revisión. |
| Precio | Precio fijo tras llamada inicial | Precio fijo tras diagnóstico |
| Para quién | Fundadores y pymes con producto hecho con IA | Quien ya hizo la Auditoría |
| Chips | Código y repositorio · Infraestructura · Seguridad (OWASP) · Pruebas y despliegue | Hallazgos críticos y altos · Secretos · Autenticación · Dependencias |
| Entregable | Informe con semáforos y plan 30/60/90 días. Es tuyo. | Cambios aplicados e informe de cierre |
| Botón | `Agendar Auditoría` | `Pedir Blindaje` |

| | Despliegue Embebido | Operación Responsable |
|---|---|---|
| Resultado | Tu piloto de IA en producción, medido y transferible. | Alguien responde cuando algo falla, dentro de lo acordado. |
| Precio | A consultar, por ciclo; no por hora | A consultar. Mensualidad |
| Para quién | Equipos con un piloto de IA por desplegar | Plataformas en producción y agencias |
| Chips | Integración con tus sistemas · Pruebas · ADR · Documentación y traspaso | Monitoreo · Incidentes · Parches · Costos de nube y de modelos · Informe mensual |
| Entregable | Producto en producción, probado y documentado. Ciclos de 4 a 12 semanas. | Informe mensual y registro de incidentes |
| Botón | `Hablar del despliegue` | `Consultar Operación` |

- **SLA (visible, nunca en acordeón):** titular "Tiempos de primera respuesta" · tabla: Crítica: caída o brecha, 24/7, 1 hora o menos · Alta, horario extendido, 4 horas · Media, horario extendido, mismo día hábil · Baja, horario extendido, 1 día hábil. Se quita la lista duplicada de severidades.
- **Nota (14):** Horario extendido: lun-vie 8:00-20:00, sáb 9:00-13:00 (hora de República Dominicana). Primera respuesta, no resolución.
- **Aviso corto de emergencias (21 con su acordeón):** una sola vez en la página, aquí.
- **Presencia digital (22):** titular, apoyo, los 3 precios en chips, acordeón `Ver qué incluye cada servicio` con las tres tarjetas actuales (SEO, SEM con US$150 de pauta, WEBSAFE con sus chips y `Cotizar`) y botón visible `Cotizar por WhatsApp`.
- **Cierre (14):** ¿No sabes cuál necesitas? Empieza por la Auditoría de Producción. `Agendar Auditoría` · `Escribir por WhatsApp`.
- Pendiente del dueño (Diagnóstico P2): precio "desde" y plazo por ficha; no se inventan aquí.

## 4. /forward-deployed-engineer/ (propuesta ligera, ≈255 palabras, -29 % frente a 359)
Quitar el índice y la intro de 10 palabras del hero; "Qué hace" solo con etiquetas; celdas de la tabla ≤5 palabras; "Origen" con fuente en acordeón; FAQ cerradas (hoy la primera viene abierta); cifra Veracode con su límite en una línea.

## 5. Hero: dos variantes A/B (regla AP-CPY-02)

| | A (control: frase ancla) | B (directa, titular de 8) |
|---|---|---|
| Titular | Cualquiera puede generar código con IA. Pocos pueden convertirlo en una plataforma estable, segura y preparada para crecer. (ancla, 18) | Llevo tu software hecho con IA a producción. (8) |
| Subtítulo | No me pagas por programar. Me pagas por asumir la responsabilidad de que funcione de forma segura para todos. (19) | Convierto prototipos hechos con IA en plataformas estables, seguras y preparadas para crecer, con alcance por escrito. (17) |
| CTA | Primario `Agendar mi Auditoría` · secundario `Escribir por WhatsApp` | Primario `Escribir por WhatsApp` · secundario `Agendar mi Auditoría` |

Medir: clics en agenda y en wa.me, profundidad de scroll, 30 días mínimo, sin umbrales previos. Dos variables a la vez (titular y orden de CTA); si el dueño prefiere una sola, probar primero el titular con el CTA de A.

A/B adicional de CTA final: A `Agendar mi Auditoría` / B `Hablemos de tu caso`.

## 6. Implementación (para `frontend-dev`)
- `home.mjs`: recortes de 2.1 a 2.13; nueva banda de chips de tecnologías; tarjetas de proyecto sin extracto y orden del CPT; botón de la Auditoría y del hero con el bind `agenda_url`, y WhatsApp con `whatsapp_enlace`.
- `partes.mjs`: añadir `aviso-emergencias-corto` (19 palabras + acordeón con el texto actual); usarlo en Inicio y Servicios.
- `paginas-a.mjs`: fichas con resumen más corto, SLA sin lista duplicada, `presencia()` en modo franja.
- `paginas-b.mjs`: ajustes de FDE de la sección 4.
- Conteo: recontar con herramienta; meta Inicio ≤ 668 (-40 %), Servicios ≤ 331.

## 7. Verificación de integridad
- Sin métricas ni testimonios inventados; cifras: 45 % (Veracode, con fuente), +10 años, 4 a 12 semanas, precios y SLA aprobados.
- Proyectos solo reales: OftalmologiaRD, Andamios Dominicanos, ConstruccionesFF, Gilc.do, Payportinc, Iván De León Sax; en desarrollo CheckIn, Smart Logic Solutions y Kelor, con rótulo. La v3 (2.8) nombraba también PwnedDRSecurity, KOMFORK RD, TeteCreativa.com, RogalConstruction, Llanesarias y ContactAmerica: no aparecen en esta v4.
- Sin menciones a agentes de IA; "Auditoría de Producción" intacta; precios, teléfono, SLA y CTA fuera de acordeones.
- [Probable] Un aviso corto en Inicio es una variante del "patrón único" de la v3 (1.2); el texto completo sigue literal dentro de su acordeón.

## 8. Decisiones que necesito del dueño
1. **Aviso corto de emergencias** en Inicio y Servicios, con el texto completo en acordeón.
2. **Tecnologías en Inicio** como fila de chips (25 palabras) y con logos solo si se verifica cada marca.
3. **Palancas de reserva** si se quiere acercar al tope de 550 palabras del diagnóstico comercial: ¿Es para ti? a acordeón (-59), escenarios a /como-trabajo/ (-14), terminal fuera (-9): quedaría en unas 566 (-49 %).
4. **Hero A/B:** una o dos variables a la vez.
5. **Precio "desde" y plazo** por paquete (P2 del diagnóstico) para sumarlos a las fichas.

[[GeboArtDev]]
