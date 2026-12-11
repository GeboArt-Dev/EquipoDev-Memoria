---
tipo: copy
proyecto: GeboArtDev
estado: propuesta-para-aprobacion-del-dueno
fecha: 2026-12-08
etapa_tete360: IMPLEMENTAR (textos de sitio, presentación)
autor: copywriter
version: 3 (condensado y estructurado)
sustituye: presentacion de la v2.3
tags: [GeboArtDev, copy]
---

# Copy del sitio FDE, v3: versión condensada y estructurada

Índice: [[Proyectos/GeboArtDev/GeboArtDev]]
Base: Copy - sitio FDE v2.3 (carpeta `Copy/`) · [[Decision - tema WordPress Stitch 2026-11-30]]

> **Nota de alcance.** Esta v3 **sustituye la presentación de la v2.3** (cuánto texto se ve y en qué formato), **no su mensaje**. Siguen vigentes, sin cambio: la frase ancla del hero, los precios (SEO US$700, SEM US$600 y WEBSAFE US$650 al mes), el SLA (crítico 24/7 con primera respuesta en 1 hora o menos; alto 4 horas; medio el mismo día hábil; bajo 1 día hábil), las emergencias de fin de semana por llamada al +1 (849) 201-9391, el paquete "Auditoría de Producción" y su CTA "Solicitar Auditoría". Todo el texto que aquí pasa a acordeón se conserva **literal en la v2.3**; esta versión no lo reescribe, solo lo oculta tras "Ver más". Las secciones 2 a 6 de la v2.3 (formulario no publicado, SEO/Yoast, erratas, A/B, supuestos) no cambian.

## 0. Diagnóstico

**El problema es de presentación, no de cantidad: la v2.3 se volcó 1 a 1 en bloques, y cada sección repite el mismo molde (titular, bajada, párrafo, tarjetas con párrafo, nota, enlace) sin jerarquía visual entre lo esencial y lo accesorio.** [Probable: lectura de los patrones y de la captura de escritorio en modo oscuro; no revisé las capturas móviles]

Hallazgos concretos:
1. **Mismo peso visual en todo.** La captura de escritorio mide unos 12.200 px de alto y casi todas las secciones son cuadrículas de tarjetas con título y párrafo. No hay un solo punto de reposo visual (cifra, ícono, contraste de formato) entre el hero y el CTA. [Seguro, captura]
2. **Se oculta poco.** Solo las preguntas frecuentes usan `wp:details` (acordeón). Los escenarios, los proyectos, los pilares y las notas legales viven completos en la página. [Seguro, patrones]
3. **Repetición.** La nota de emergencias aparece en 6 lugares de la portada y las páginas de servicio; "mismo día hábil, normalmente en menos de 2 horas" en 4; la definición de FDE y la frase de contraste en portada, guía y bio; Veracode con su aviso completo dos veces; los 4 rasgos del FDE se repiten como "qué hace un FDE". [Seguro, v2.3]
4. **Notas aclaratorias al mismo nivel que el mensaje.** Los avisos de integridad (ejemplo ilustrativo, "no implica respaldo", límites del dato de Veracode) están bien y deben quedar, pero hoy ocupan tanto espacio como la propuesta. Se reducen a una línea visible y el detalle pasa a "Ver más".
5. **Párrafos de 3 a 4 líneas dentro de tarjetas** de 3 y 4 columnas: en móvil se apilan y la página se vuelve un muro. [Probable]

### 0.1 Resultado esperado

Conteo manual de palabras visibles en primera lectura (acordeones cerrados). Cifras aproximadas, ±15 %; conviene recontarlas con una herramienta al maquetar. [Probable]

| Página | v2.3 (aprox.) | v3 (aprox.) | Reducción |
|---|---|---|---|
| Portada | 2.455 | 1.080 | 56 % |
| Servicios | 870 | 370 | 57 % |
| Sobre mí | 530 | 190 | 64 % |
| Contratar | 130 | 95 | 27 % (ya era corta; se gana en estructura) |
| /forward-deployed-engineer/ | 520 | 220 | 58 % |
| /como-trabajo/ | 2.100 | 480 | 77 % (la mayor parte es referencia: checklist, ejemplos, legal) |
| /para-agencias/ | 560 | 230 | 59 % |

Nota: el H1 del hero es la frase ancla (21 palabras) y queda exento del tope de 8 palabras por mandato del dueño.

## 1. Investigación: escaneabilidad y microcopy en landings B2B

Resumen de principios aplicados y su fuente. Lo que no pude verificar se marca como tal.

| # | Principio | Fuente | Cómo se aplica aquí |
|---|---|---|---|
| 1 | La gente escanea; solo lee una parte del texto. NN/g estima que en una página media se lee alrededor del 20 % del texto, y que el máximo posible sería cerca del 28 %. La cifra del 20 % es una estimación por tiempo en página, no un estudio de seguimiento ocular. | [NN/g, How Little Do Users Read?](https://www.nngroup.com/articles/how-little-do-users-read/) | Objetivo de recorte del 40 a 60 %: dejar visible lo que de verdad se leerá. |
| 2 | Patrón F: con un estudio de seguimiento ocular de 232 usuarios, NN/g halló una lectura dominante con barra superior, una barra más corta y un tallo vertical a la izquierda. Es la lectura por defecto cuando nada atrae la mirada, y se pierden bloques enteros de contenido. Recomiendan decir lo importante en los dos primeros párrafos y empezar subtítulos y viñetas con palabras que lleven información. | [NN/g, F-Shaped Pattern of Reading](https://www.nngroup.com/articles/f-shaped-pattern-reading-web-content/) | Cada tarjeta empieza con la palabra clave; el borde izquierdo lleva etiquetas, números e íconos; lo esencial va en las primeras líneas. |
| 3 | Estudios clásicos de NN/g: la mayoría escanea toda página nueva y pocos leen palabra por palabra; recomiendan palabras clave resaltadas, listas con viñetas, pirámide invertida y la mitad de palabras que un texto convencional. | [NN/g, How People Read Online](https://www.nngroup.com/articles/how-people-read-online/) | Viñetas y cifras en lugar de párrafos; conclusión primero. [Probable: los porcentajes concretos los vi citados en resultados de búsqueda, no en la página principal] |
| 4 | Patrón Z / diagrama de Gutenberg: en páginas con un objetivo claro y pocos elementos, la mirada recorre una Z (arriba a la izquierda, arriba a la derecha, diagonal, abajo a la derecha) y el CTA debe quedar en los puntos fuertes. En una página larga la Z se puede repetir por sección. **Son fuentes de práctica de diseño, no estudios revisados por pares.** | [UCI, Gutenberg Diagram](https://sites.uci.edu/in4matx282f17/gutenberg-diagram) · [WordStream, F y Z en landings](https://www.wordstream.com/blog/ws/2018/07/31/f-z-patterns-landing-page-design) · [Yoast, Viewing patterns](https://yoast.com/demystifying-viewing-patterns/) | Hero y CTA finales en Z; secciones intermedias en F (titular a la izquierda, etiquetas en columna). |
| 5 | Acordeones y revelado progresivo: encajan en páginas con mucho contenido donde el usuario no necesita abrir varios; reducen la visibilidad del contenido y suman coste de interacción; no son buenos donde importa la lectura continua. | [NN/g, Accordions on Complex Content](https://www.nngroup.com/articles/accordions-complex-content/) · [NN/g, Accordions on Desktop](https://www.nngroup.com/articles/accordions-on-desktop/) · [NN/g, Avoid accordions (video)](https://www.nngroup.com/videos/avoid-accordions/) | **Regla propia derivada:** lo que el visitante necesita para decidir (precio, SLA, teléfono de emergencias, CTA) **nunca** va en acordeón; en acordeón va el detalle de respaldo y los avisos largos. [Probable] |
| 6 | Copy de landing escaneable no es solo "frases más cortas": importan la estructura, la jerarquía y el formato; subtítulos descriptivos, viñetas que amplían la propuesta de valor con pruebas concretas, y pocas viñetas mejor que muchas. Se recomienda probar variantes. **Son blogs de proveedores, opinión de práctica, no evidencia controlada.** | [HubSpot, checklist de copy para landing](https://blog.hubspot.com/blog/tabid/6307/bid/31704/The-7-Point-Checklist-for-Powerful-Landing-Page-Copy.aspx) · [Powered by Search, checklist B2B SaaS](https://www.poweredbysearch.com/learn/b2b-saas-landing-page-checklist/) · [Stripe Atlas, copy para landings](https://stripe.com/en-cn/guides/atlas/landing-page-copy) | Un titular por bloque que se entienda solo; 3 a 5 ítems por lista, no más. |

**Brechas de la investigación (honestidad):**
- No encontré una fuente primaria con un número exacto de palabras por párrafo ni por titular. Los topes que uso (titular ≤8, apoyo ≤20, ítem ≤12, párrafo ≤25 palabras) son **criterio editorial propio**, [Probable], y se validan con la prueba A/B del plan (sección 9).
- No verifiqué una fuente dedicada a microcopy de botones y formularios; las reglas de microcopy de abajo salen de la práctica y de las variantes ya aprobadas en la v2.3. [Especulando] hasta tener datos propios.

### 1.1 Reglas que aplica esta v3

1. **Cada bloque tiene tres capas:** titular (≤8 palabras, se entiende solo, con la palabra clave primero), apoyo (≤20) y 3 a 6 ítems (≤12 palabras) en formato visual. El detalle va en acordeón o "Ver más".
2. **Nada de párrafo de más de 25 palabras** en lo visible. Si hace falta más, es detalle de acordeón.
3. **Un formato por tipo de contenido:**

| Contenido | Formato | Componente del tema (existente o nuevo) |
|---|---|---|
| Cifra o dato | Número grande + 1 línea | `gad-numero` / franja (existe) |
| Beneficio, rasgo, síntoma | Ícono + etiqueta corta + 1 línea | **Nuevo:** `icono-etiqueta` (requiere set de íconos SVG; lo define `ux-designer`) |
| Proceso | Pasos numerados en fila | `franja-pasos` / `numerada` (existe) |
| Comparación | Tabla de 3 columnas con celdas de ≤5 palabras | `fde-comparativa` (existe) |
| Oferta | Tarjeta con precio y 1 botón | `tarjeta` (existe) |
| Sí / no | Dos columnas con check y cruz | `check` / `cruz` (existe) |
| Tecnologías | Chips agrupados | `chips` (existe) |
| Detalle, legal, ejemplos, FAQ | Acordeón | `wp:details` (existe en 5 patrones) |
| Emergencias de fin de semana | **Un solo bloque de aviso reutilizado** en todo el sitio | `aviso-emergencias` (existe) |

4. **Un solo aviso de emergencias** (aviso destacado con ícono de teléfono) que se inserta como patrón en portada, servicios, contratar, como-trabajo y agencias. Texto fijo, abajo.
5. **Una sola vez por página** las frases repetidas ("mismo día hábil", definición de FDE, frase de contraste).
6. **Máximo 2 CTAs por sección** y un CTA principal por pantalla.
7. **Ritmo:** nunca dos secciones seguidas con la misma cuadrícula de tarjetas. Se alterna: cifra, tarjetas, pasos, tabla, dos columnas, aviso destacado.
8. **Accesibilidad:** los acordeones usan `details/summary` nativos (teclado y lector de pantalla); los íconos son decorativos con etiqueta de texto; el contraste debe cumplir AA en los tres modos, como ya exige la decisión del 2026-11-30.

### 1.2 Texto fijo del aviso de emergencias (patrón único)

**Titular:** Emergencias en fin de semana: llámame directamente.
**Línea 1:** **+1 (849) 201-9391**
**Línea 2:** Sábados, domingos y feriados, solo por llamada. No por formulario, correo ni WhatsApp de texto.
**Línea 3:** La primera respuesta en 1 hora o menos cuenta desde la llamada. Es inicio de atención, no resolución.

### 1.3 Variantes A/B de titulares (regla AP-CPY-02)

| Bloque | A (base) | B |
|---|---|---|
| Problema | El prototipo funcionó. ¿Y ahora? | Tu prototipo funciona. ¿Aguantará usuarios reales? |
| Pilares | Tres cosas que tu plataforma tiene que cumplir | Estable, segura y preparada para crecer |
| Paquetes | Cuatro formas de trabajar conmigo | Empieza por saber dónde estás |
| CTA final | Tu prototipo ya funciona. Hagamos que aguante. | ¿Tu prototipo funciona? Hagamos que aguante. |

CTA principal: se conservan A `Solicitar Auditoría`, B `Solicitar mi Auditoría de Producción`, C `Revisar mi plataforma` (v2.3). Una variable a la vez.

---

## 2. PORTADA (página 168)

Eslogan del sitio, sin cambio: **Ingeniero responsable de producción para software hecho con IA.**
Orden de secciones sin cambio. Se añade un **índice de anclas** fijo bajo el hero (Problema · FDE · Servicios · Proceso · Proyectos · Preguntas) para no perderse en una página larga.

### 2.1 Hero

- **Formato:** Z. Texto a la izquierda, terminal ilustrativa a la derecha, CTA abajo a la izquierda.
- **Eyebrow:** Forward Deployed Engineer · ingeniero responsable de producción
- **H1 (ancla, intacta):** Cualquiera puede generar código con IA. Pocos pueden convertirlo en una plataforma estable, segura y preparada para crecer.
- **Subtítulo (ancla, intacto):** No me pagas por programar. Me pagas por asumir la responsabilidad de que funcione de forma segura para todos.
- **Apoyo (15 palabras):** Convierto prototipos y sistemas hechos con IA en plataformas estables, seguras y listas para crecer.
- **CTA:** `Solicitar Auditoría` · secundario `Ver cómo trabajo`. Microcopy: Respuesta el mismo día hábil.
- **Microprueba como chip:** Más de 10 años llevando tecnología a producción.
- **Terminal (con rótulo "Ejemplo ilustrativo"):** `tests: passed · security: 0 critical · deploy: ok`
- **Se elimina de lo visible:** "Me integro a tu equipo como ingeniero responsable de producción" (pasa a la sección FDE) y "Cuéntame qué construiste y dónde falla" del microcopy (se repite en el CTA final).
- Variantes Hero A/B y Eyebrow B: sin cambio (v2.3, sección 1.1).
- **Palabras visibles:** 110 → 70.

### 2.2 Problema

- **Titular:** El prototipo funcionó. ¿Y ahora?
- **Apoyo (16):** Generar la primera versión con IA es rápido. Mantenerla viva con usuarios reales es otro trabajo.
- **Chips "Hecho con":** Cursor · Lovable · Bolt · v0 · Replit · n8n · desarrollador junior. (Sustituye la frase de 24 palabras "Si construiste algo con...".)
- **Ítems (5, formato ícono + etiqueta, sin párrafo):**
  1. Se rompe con usuarios reales
  2. Nadie entiende el código
  3. No sabes qué tan expuesto estás
  4. Te enteras de las caídas por un cliente
  5. La factura de nube o de IA sube sin explicación
- **Acordeón "Qué significa cada síntoma":** las frases de apoyo de la v2.3 (1.2), literales.
- **Cifra (formato número grande):** **45 %** · de las tareas de programación generadas por más de 100 modelos de lenguaje incluyó fallos de seguridad. Veracode, 2025.
  - Línea visible de límite: Medición de un proveedor de seguridad sobre tareas de prueba, no sobre sistemas reales.
  - **Acordeón "Cómo leer esta cifra":** texto completo de la v2.3 y enlace a la fuente.
- **Cierre destacado:** La IA no es el problema. Usarla sin quien responda por producción, sí. Yo me ocupo de esa parte.
- **Palabras visibles:** 220 → 85.

### 2.3 Qué es un Forward Deployed Engineer

- **Formato:** definición corta + 4 íconos con etiqueta + frase destacada.
- **Titular:** ¿Qué es un Forward Deployed Engineer?
- **Apoyo (17):** Un ingeniero senior que se integra a tu operación y responde por llevar tu software a producción.
- **Ítems (ícono + etiqueta + 1 línea):**
  - **Desplegado:** trabajo en tu repositorio, tu nube y tus herramientas.
  - **Dueño del resultado:** entrego un sistema funcionando, medido y documentado.
  - **Puente con el negocio:** traduzco decisiones técnicas a lenguaje de negocio.
  - **Criterio sobre la IA:** la acelero y la gobierno con pruebas y revisión.
- **Frase destacada (intacta):** Un freelance entrega código. Una agencia entrega un proyecto. Un consultor entrega una recomendación. Yo me quedo hasta que funciona.
- **Una línea de límites:** Asumir la responsabilidad tiene límites escritos. `Ver alcance y límites` → /como-trabajo/#alcance-y-limites
- **Acordeón "Definición completa":** el texto de la v2.3 (1.3), incluido "En español lo llamo ingeniero responsable de producción".
- **Enlace:** `Leer la guía completa`.
- **Palabras visibles:** 210 → 85.

### 2.4 Tres pilares

- **Formato:** 3 tarjetas con el mismo molde y chips; sin párrafos.
- **Titular (8):** Tres cosas que tu plataforma tiene que cumplir
- **Apoyo (8):** Lo que hago y cómo lo puedes comprobar.
- **Tarjetas:**

| Pilar | Promesa (literal v2.3) | Chips "Hago" | Cómo lo compruebas |
|---|---|---|---|
| **Estable** | Funciona igual el día 1 y el día 300. | Pruebas automatizadas · CI/CD · Monitoreo | Evidencia al cerrar cada fase |
| **Segura** | Datos y accesos protegidos desde el diseño. | Revisión del código con IA · Secretos · OWASP | Checklist pública · Informe de ejemplo |
| **Preparada para crecer** | Escala sin reescribir ni disparar costos. | ADR · Observabilidad · Control de costos | ADR de ejemplo |

- **Acordeón por tarjeta "Qué hago exactamente":** las listas completas de la v2.3 (1.4), incluida la experiencia declarada (CI/CD, Docker, SonarLint, SonarQube; Sophos, Cloudflare, OpenVAS; AWS, Linux, Windows Server).
- **Se elimina:** la línea de cierre "Cada fase termina con entregables..." (se dice en Proceso y en Compromisos).
- **Palabras visibles:** 240 → 75.

### 2.5 Cuatro paquetes

- **Formato:** 4 tarjetas con nombre, resultado en una línea, precio y botón. La Auditoría lleva la etiqueta "Empieza aquí".
- **Titular:** Cuatro formas de trabajar conmigo
- **Apoyo (10):** Empiezas por saber dónde estás. Después decides qué sigue.

| Tarjeta | Resultado (≤12) | Precio | Botón |
|---|---|---|---|
| **Auditoría de Producción** (Empieza aquí) | Sabes qué riesgos tienes y qué hacer primero. | Precio fijo tras una llamada inicial | `Solicitar Auditoría` |
| **Blindaje** | Sin riesgos críticos conocidos, lista para clientes o una revisión. | Precio fijo tras diagnóstico | `Pedir Blindaje` |
| **Despliegue Embebido** | Tu piloto de IA funcionando en producción, medido y transferible. | A consultar | `Hablar del despliegue` |
| **Operación Responsable** | Alguien responde cuando algo falla, de día o de noche. | A consultar (mensualidad) | `Consultar Operación` |

- **Nota (17):** ¿No sabes por dónde empezar? Empieza por la Auditoría. El informe es tuyo, aunque no sigas conmigo. `Ver todos los servicios`
- **Se mueve a /servicios/:** el "entregable clave" de cada tarjeta.
- **Palabras visibles:** 190 → 110.

### 2.6 SEO, SEM y WEBSAFE

- **Formato:** 3 tarjetas con precio grande; WEBSAFE con chips; aviso de emergencias (patrón único).
- **Titular:** Presencia digital: tres servicios mensuales
- **Apoyo (15):** Que te encuentren, que tu publicidad rinda, que tu sitio esté protegido. También me encargo.
- **Tarjetas:**
  - **SEO · US$700/mes.** Chips: Auditoría · palabras clave · contenido · enlaces · informes. `Cotizar SEO`
  - **SEM · US$600/mes.** Campañas de pago; incluye US$150 de pauta. `Cotizar SEM`
  - **WEBSAFE · US$650/mes. Alerta y solución inmediata.** Chips: Alerta 24/7 · Primera respuesta en 1 hora o menos en críticos · Contención y restauración prioritaria. `Cotizar WEBSAFE`
    - Acordeón "Qué más incluye": mantenimiento, respaldos, hasta 40 cambios al mes, WAF, CDN y protección DDoS.
- **Aviso de emergencias** (patrón único, 1.2), justo debajo de las tarjetas.
- **Línea de límite visible (8):** Es primera respuesta, no resolución. Ver SLA.
- **Acordeón "Qué significa atención inmediata":** la nota completa de la v2.3 (1.5), literal.
- **Palabras visibles:** 270 → 120.

### 2.7 Proceso

- **Formato:** 5 pasos numerados en fila (3 + 2 en móvil).
- **Titular:** Cómo trabajo, paso a paso
- **Apoyo (10):** Quien diagnostica es quien ejecuta. Sin traspasos entre equipos.
- **Pasos:**
  1. **Diagnóstico:** reviso código, infraestructura y operación.
  2. **Plan priorizado:** lista ordenada por riesgo e impacto.
  3. **Despliegue:** cambios pequeños y revisables en tu entorno.
  4. **Verificación:** pruebas, seguridad y métricas antes de cerrar.
  5. **Traspaso u operación:** documentación, o me quedo operándolo.
- `Ver cómo trabajo`
- **Palabras visibles:** 110 → 50.

### 2.8 Proyectos, escenarios y compromisos

Se parte en tres bloques de formato distinto.

**A. Proyectos reales**
- **Titular:** Proyectos que puedo mostrar
- **Apoyo (10):** Sitios publicados en mi portafolio. No publico métricas de ellos.
- **Tarjetas (3, con chip "Sitio web" y 1 línea "Qué me enseñó"):**
  - **PwnedDRSecurity:** un sitio de seguridad debe predicar con el ejemplo.
  - **OftalmologiaRD:** en salud importan la disponibilidad y el cuidado de los datos.
  - **Andamios Dominicanos:** para un negocio local, el sitio es un canal que no puede fallar.
- **Chips con los 11 sitios:** Andamios Dominicanos · KOMFORK RD · TeteCreativa.com · RogalConstruction · PwnedDRSecurity · Gilc.do · Llanesarias · Payportinc · OftalmologiaRD · ContactAmerica · ConstruccionesFF
- **Línea pequeña obligatoria (11):** Trabajos publicados en mi portafolio. No implica respaldo ni que sean clientes actuales.
- **Acordeón "Qué hice y qué puedes verificar":** texto de la v2.3 por proyecto. `Ver todos los proyectos`

**B. Escenarios típicos**
- **Titular:** Escenarios típicos de producción
- **Apoyo (11):** Ejemplos ilustrativos, no clientes reales. El resultado es esperado, no medido.
- **Tarjetas con etiqueta "Ejemplo ilustrativo" y tres filas (problema, intervención, resultado esperado):**
  1. **MVP que expone claves.** Problema: claves de API dentro del repositorio. Intervención: auditoría, rotación y gestor de secretos. Esperado: sin secretos en el código ni en el historial.
  2. **App que se cae en hora pico.** Problema: lenta o caída con picos de uso. Intervención: medir el cuello de botella, monitoreo y pruebas de carga. Esperado: aguanta el uso habitual y avisa antes que un cliente.
  3. **Piloto de IA que no sale del chat.** Problema: funciona en la demo, sin integración ni responsable. Intervención: Despliegue Embebido con permisos mínimos y control de costo. Esperado: opera en producción, medido y mantenible por tu equipo.
- **Acordeón por escenario "Ver el escenario completo":** v2.3 (1.7), literal.

**C. Compromisos**
- **Titular:** Lo que puedes exigirme
- **Apoyo (9):** Aún no muestro testimonios. Prefiero comprometerme por escrito.
- **Seis íconos con etiqueta y 1 línea:**
  - **Alcance por escrito:** qué incluye, qué no y qué entrego.
  - **Entregables verificables:** cada fase cierra con algo revisable.
  - **Franqueza:** si algo no conviene, te lo digo.
  - **Confidencialidad:** puedo firmar un NDA antes de ver tu código.
  - **Tu información es tuya:** informe y documentación, aunque no sigamos.
  - **Cambios reversibles:** empiezo en modo lectura; no toco producción sin tu acuerdo.
- **Cifra:** **+10 años** en gestión de TI y de proyectos de TI. `Ver proyectos` · `Ver alcance y límites completos`
- **Palabras visibles (A+B+C):** 750 → 300.

### 2.9 ¿Es para ti?

- **Formato:** dos columnas con check y cruz.
- **Titular:** ¿Es para ti?
- **Es para ti si:**
  - Hiciste un producto con IA o no-code y ya tiene usuarios.
  - Quieres conectar IA a tu ERP, CRM o WordPress sin arriesgar datos.
  - Eres agencia y necesitas un responsable técnico en marca blanca.
  - Quieres a una sola persona responsable.
- **No es para ti si:**
  - Buscas la web más barata o una tarea por hora.
  - Solo quieres código, sin desplegar ni operar.
  - Esperas garantía absoluta. Me comprometo con proceso y acuerdos por escrito.
  - Quieres un equipo grande con gerente de cuenta.
- `Ver oferta para agencias`
- **Palabras visibles:** 190 → 85.

### 2.10 Preguntas frecuentes

- **Formato:** 9 acordeones, cerrados. Orden por prioridad de decisión (precio y emergencias primero). Respuestas de 12 a 32 palabras; las largas de la v2.3 siguen en /como-trabajo/.
- **Titular:** Preguntas frecuentes

| Pregunta | Respuesta |
|---|---|
| ¿Cuánto cuesta? | La Auditoría tiene precio fijo según el tamaño del sistema, tras una llamada inicial. Blindaje, Despliegue Embebido y Operación Responsable se cotizan tras el diagnóstico. SEO US$700/mes, SEM US$600/mes y WEBSAFE US$650/mes. |
| ¿Cómo reporto una emergencia en fin de semana? | Llámame al +1 (849) 201-9391. Sábados, domingos y feriados, solo por llamada. La primera respuesta en 1 hora o menos cuenta desde la llamada; es inicio de atención, no resolución. |
| ¿Me vas a decir que reescriba todo? | No por defecto. La Auditoría clasifica cada parte: remediar, reforzar o reconstruir. Reconstruyo solo lo que no tiene arreglo razonable. |
| ¿Qué significa "asumir la responsabilidad"? | Respondo por el resultado dentro de lo acordado por escrito: alcance, estándares, tiempos y entregables. No prometo que nunca fallará ni responsabilidad ilimitada. Ver Alcance y límites. |
| ¿Trabajas con mi stack y mi herramienta de IA? | Sí, si puedo acceder al repositorio y al entorno. Web: JavaScript, TypeScript, React, Next.js y Node.js. Backend y sistemas: PHP, Python, Go, Rust, C# y .NET. Móvil: Kotlin y Swift. Además WordPress y, en infraestructura, Docker, Linux, Windows Server y AWS. Si queda fuera, te lo digo en la primera llamada. |
| ¿Y si ya está en producción con clientes? | Es lo más común. Empiezo en modo lectura y todo cambio es gradual y reversible. |
| ¿Firmas un NDA? | Sí, antes de ver tu código o tus datos. Si tienes el tuyo, lo reviso. |
| ¿Trabajas remoto o presencial? | Remoto por defecto, en tu horario. En República Dominicana, presencial por acuerdo si el proyecto lo justifica. |
| ¿Usas IA para trabajar? | Sí, para acelerar, con revisión, pruebas y controles de seguridad. Entiendo y puedo explicar lo que entrego. |

- **Palabras visibles cerradas:** 90 → 60 (abiertas: 480 → 235).

### 2.11 CTA final

- **Titular (7):** Tu prototipo ya funciona. Hagamos que aguante.
- **Apoyo (14):** Cuéntame qué construiste y dónde sientes el riesgo. Te respondo con el siguiente paso.
- **CTA:** `Solicitar Auditoría` · `Escribirme por WhatsApp` → wa.me/message/CLY74P3LTSI7B1
- **Microcopy:** Respuesta el mismo día hábil.
- **Agencias (10):** ¿Eres agencia creativa o de marketing? `Ver oferta para agencias`
- **Palabras visibles:** 75 → 40.

---

## 3. SERVICIOS (página 560)

- **Titular:** Servicios de ingeniería de producción
- **Apoyo (19):** Cuatro paquetes, en el orden en que suelen contratarse. Alcance, entregables y límites por escrito. No vendo horas sueltas.
- **Formato:** 4 fichas con la **misma estructura de 5 filas** (para quién, resultado, incluye en chips, entregable, precio) y botón. El detalle va en un acordeón por ficha.

| | Auditoría de Producción | Blindaje |
|---|---|---|
| **Para quién** | Fundadores y pymes con un producto hecho con IA o no-code | Quien ya hizo la Auditoría y debe cerrar riesgos |
| **Resultado** | Sabes qué riesgo tienes y qué hacer primero | Sin riesgos críticos conocidos; lista para clientes, inversores o revisión |
| **Incluye (chips)** | Código y repositorio · Infraestructura · Seguridad (OWASP) · Pruebas y despliegue · Sesión de resultados | Hallazgos críticos y altos · Secretos · Autenticación · Dependencias · Respaldos con prueba |
| **Entregable** | Informe con semáforos por pilar y plan de 30/60/90 días. Es tuyo, aunque no continúes | Cambios aplicados e informe de cierre |
| **Precio** | Precio fijo según el tamaño, tras una llamada inicial | Precio fijo tras diagnóstico |
| **Botón** | `Solicitar Auditoría` | `Pedir Blindaje` |

| | Despliegue Embebido | Operación Responsable |
|---|---|---|
| **Para quién** | Equipos con un prototipo o un caso de IA por llevar a producción | Plataformas en producción y agencias |
| **Resultado** | Un piloto funcionando en producción, medido y transferible | Alguien responde cuando algo falla, dentro de lo acordado |
| **Incluye (chips)** | Integración con tus sistemas · Pruebas · Decisiones de arquitectura (ADR) · Documentación y traspaso | Monitoreo · Incidentes · Parches · Costos de nube y de modelos · Informe mensual |
| **Entregable** | Producto en producción, con pruebas, documentación y traspaso. Referencia: ciclos de 4 a 12 semanas | Informe mensual y registro de incidentes y cambios |
| **Precio** | A consultar, por ciclo con objetivos acordados, no por hora | A consultar. Mensualidad con cobertura definida |
| **Botón** | `Hablar del despliegue` | `Consultar Operación` |

- **Operación Responsable, SLA visible (tabla de 4 filas, no va en acordeón):**

| Severidad | Cobertura | Primera respuesta |
|---|---|---|
| Crítica (caída o brecha) | 24/7 | 1 hora o menos |
| Alta | Horario extendido | 4 horas |
| Media | Horario extendido | El mismo día hábil |
| Baja | Horario extendido | 1 día hábil |

  Debajo: aviso de emergencias (patrón único) y la línea "Tiempos de inicio de atención, no de resolución. Horario extendido: lunes a viernes de 8:00 a 20:00 y sábados de 9:00 a 13:00, hora de República Dominicana. Ver SLA."
- **Acordeón por ficha "Qué incluye con detalle":** v2.3 (2.1 a 2.4), incluido "Problema" y "Ejemplos".
- **Bloque SEO, SEM y WEBSAFE:** el mismo componente de la portada (2.6), con SEM como "Campañas de pago en buscadores y redes; incluye US$150 de pauta". Una línea: Si tu sitio ya está en producción y necesitas más que mantenimiento, el siguiente paso es Operación Responsable.
- **Cierre:** **¿No sabes cuál necesitas?** Empieza por la Auditoría de Producción. Te dirá qué sigue, con datos. `Solicitar Auditoría` (variante: `Hablemos de tu caso`).
- **Palabras visibles:** 870 → 370.

---

## 4. SOBRE MÍ (página 420)

- **Titular:** Soy GeboArt.Dev, ingeniero responsable de producción
- **Apoyo (14):** Más de 10 años haciendo que la tecnología funcione para quienes dependen de ella.
- **Bio en tres tarjetas** (la bio larga pasa a acordeón):
  - **Quién soy:** dominicano, con más de diez años en TI: gestión de TI y de proyectos, asesoría y asistencia al usuario.
  - **Cómo empecé:** de niño, con computadoras Pentium 4. Me volví autodidacta y desde entonces aprendo y enseño.
  - **Hoy:** como Forward Deployed Engineer me integro en tu equipo y me hago cargo de que tu software funcione, incluido el hecho con IA.
- **Acordeón "Leer mi historia completa":** la bio de la v2.3 (3), literal.
- **Frase destacada (19):** Uso IA para acelerar, siempre con revisión, pruebas y controles. Lo que ves aquí es lo que puedo respaldar.
- **Cifra:** **+10 años** en TI.
- **Lo que hago (4 íconos con etiqueta):** Gestión de TI y proyectos · Sitios y aplicaciones web · Infraestructura y seguridad · Interés en Web 3.0 y Fintech.
- **Herramientas, en chips agrupados (se escanean, no se leen):**
  - Desarrollo: JavaScript · TypeScript · React · Next.js · Node.js · PHP · Python · Go · Rust · C# · .NET · Kotlin · Swift · Android Studio · WordPress · Shopify · Joomla
  - Infraestructura y seguridad: Linux · Windows Server · AWS · WHM · Docker · CI/CD · Sophos · Cloudflare · OpenVAS · SonarLint · SonarQube · PBX (Elastix, Issabel)
  - Gestión: Kanban · Asana · Jira Service Manager · Power Automate · Microsoft Office
- **Contacto (chips con ícono):** Teléfono y WhatsApp +1 (849) 201-9391 · `Agendar una llamada` · `Contratar`
- **CTA:** `Solicitar Auditoría` (variante: `Hablemos de tu plataforma`). `Ver proyectos`.
- **Se elimina:** "Cómo trabajo" (repite el compromiso de franqueza) y "Trayectoria en resumen" (repite la cifra).
- **Palabras visibles:** 530 → 190.

---

## 5. CONTRATAR (página 254)

- **Titular:** Solicitar una Auditoría de Producción
- **Apoyo (13):** Cuéntame qué construiste y dónde sientes el riesgo. Te digo el siguiente paso.
- **Chip de tranquilidad:** Sin acceso a tu código. Sin compromiso.
- **Canales (4 tarjetas con ícono y etiqueta):** `Agendar una llamada` · `Escribirme por WhatsApp` · Teléfono +1 (849) 201-9391 · Correo (los dos actuales, se conservan).
- **Qué pasa después (3 pasos numerados):**
  1. **Respuesta:** te contesto el mismo día hábil, normalmente en menos de 2 horas.
  2. **Llamada corta:** entiendo tu caso.
  3. **Propuesta:** si encaja, alcance y precio fijo. Si no, te lo digo.
- **Línea pequeña de plazo:** Aplica a solicitudes recibidas de lunes a viernes de 8:00 a 20:00 (hora de República Dominicana); las demás, al inicio del siguiente día hábil. Es primera respuesta, no resolución.
- **Aviso de emergencias** (patrón único), con el matiz "Este formulario no es el canal para emergencias" no aplica: no hay formulario en esta iteración (decisión 6), así que la línea queda como "Para emergencias de clientes con servicio de operación, usa la llamada."
- **Confidencialidad (8):** Firmo un NDA antes de ver tu código.
- **Palabras visibles:** 130 → 95.

---

## 6. /forward-deployed-engineer/

- **Titular:** ¿Qué es un Forward Deployed Engineer?
- **Apoyo (17):** El ingeniero responsable de producción: se integra a tu equipo y responde por que tu software funcione.
- **Intro (10):** Hoy cualquiera genera código con IA. Lo difícil viene después.
- **De dónde viene (línea de tiempo de 2 hitos):**
  - **Década de 2010 · Palantir:** ingenieros dentro de los entornos de sus clientes, sobre sus sistemas reales.
  - **Hoy · empresas de IA:** perfiles similares para llevar aplicaciones del prototipo a producción.
  - Enlace: [The Pragmatic Engineer](https://newsletter.pragmaticengineer.com/p/forward-deployed-engineers). Acordeón "Más contexto": texto completo de la v2.3.
- **Qué hace (4 íconos con etiqueta):** Se integra en tu operación · Entiende tu negocio y tus sistemas · Construye, integra y opera · Es dueño del resultado.
- **Comparativa (tabla de 3 columnas, celdas de ≤5 palabras):**

| Modelo | Qué entrega | Hasta dónde llega |
|---|---|---|
| Freelance | Código o tareas | Termina en la entrega |
| Agencia | Un proyecto cerrado | Responsabilidad repartida |
| Consultor de IA | Una recomendación | Rara vez implementa u opera |
| Generadores de IA y no-code | Un prototipo rápido | Sin responsabilidad de producción |
| **Forward Deployed Engineer** | Un sistema funcionando | Se queda hasta que funciona; puede operarlo |

- **Se elimina:** la frase en cursiva bajo la tabla (duplica la tabla y la portada), y la sección "Los tres pilares" (queda un enlace a la portada).
- **Por qué importa con la IA:** cifra **45 %** con la misma línea de límite y el acordeón "Cómo leer esta cifra" de 2.2. Cierre (14): Eso no significa evitar la IA. Significa usarla con quien responda por producción.
- **Qué significa "asumir la responsabilidad" (20):** Es un compromiso de proceso, estándares y servicio, definido por escrito. No es una garantía absoluta. `Ver alcance y límites`
- **Cómo trabajo:** los 4 paquetes como chips + `Ver servicios`.
- **Preguntas frecuentes (4 acordeones, v2.3):** ¿Es lo mismo que un desarrollador? · ¿Es lo mismo que un ingeniero de sistemas embebidos? · ¿Necesito uno si ya tengo desarrolladores? · ¿Es para empresas grandes? (respuestas de la v2.3, literales).
- **CTA:** `Solicitar Auditoría` (variante: `Revisar mi plataforma`).
- **Palabras visibles:** 520 → 220.

---

## 7. /como-trabajo/

Es la página de referencia; aquí el recorte viene de acordeones. **Índice de anclas fijo** en la parte superior: Proceso · Estándares · Checklist · Ejemplos · Alcance · SLA · NDA · Preguntas.

- **Titular:** Cómo trabajo
- **Apoyo (11):** Proceso con entregables en cada fase, estándares conocidos y límites escritos.

### 7.1 Proceso (pasos numerados con dos líneas)

| Fase | Hago | Recibes |
|---|---|---|
| 1. Diagnóstico | Reviso en modo lectura | Mapa del sistema y riesgos iniciales |
| 2. Plan priorizado | Ordeno por riesgo e impacto | Plan de 30/60/90 días |
| 3. Despliegue | Cambios pequeños y revisables | Cambios con registro y rama |
| 4. Verificación | Pruebas, seguridad y métricas | Evidencia de que se cumple |
| 5. Traspaso u operación | Documento y transfiero | Documentación o acuerdo de servicio |

### 7.2 Qué es "terminado" (5 checks)
Alcance acordado hecho y verificado · Pruebas que pasan para lo que cambié · Sin hallazgos críticos abiertos, o documentados · Documentación para que otro lo mantenga · Informe de cierre con lo corregido y lo pendiente.

### 7.3 Estándares (5 chips con una línea al pasar el cursor o al tocar)
OWASP Top 10 y para LLM · Decisiones de arquitectura (ADR) · Pruebas y CI/CD · Mínimo privilegio · Cambios reversibles.

### 7.4 Comunicación (4 íconos con etiqueta)
Un solo interlocutor: yo · Resumen escrito al cierre de cada fase · Canal acordado: correo, WhatsApp o el de tu equipo · Consultas generales: el mismo día hábil. Debajo, aviso de emergencias (patrón único).

### 7.5 Checklist pública {#checklist}
- **Titular:** ¿Tu app hecha con IA está lista para producción?
- **Apoyo (14):** Úsala con o sin mí. Cada "no" o "no lo sé" es tu primer trabajo.
- **Formato:** 5 acordeones por grupo, con casillas: Secretos y accesos (4) · Datos (3) · Código y dependencias (4) · Operación (5) · Documentación (2). Las 18 casillas de la v2.3, literales.

### 7.6 Ejemplos ilustrativos {#ejemplo-informe} {#ejemplo-adr}
- Etiqueta fija "Ejemplo ilustrativo. Datos ficticios. No corresponde a ningún cliente."
- **Informe de auditoría:** visible, solo los 4 semáforos (Estabilidad amarillo · Seguridad rojo · Escalabilidad amarillo · Operación rojo) con su comentario de una línea. Acordeón "Ver hallazgos H-01 y H-02 y el plan 30/60/90": texto de la v2.3.
- **ADR-003:** acordeón cerrado con título y estado visibles ("ADR-003: cola de tareas para procesar documentos con IA · Aceptada"). Contenido de la v2.3 dentro.

### 7.7 Alcance y límites {#alcance-y-limites}
Cinco tarjetas con 2 viñetas visibles y un acordeón "Leer completo" con el texto íntegro de la v2.3 (la revisión legal sigue pendiente):

| Tarjeta | Visibles |
|---|---|
| Alcance | Todo se define por escrito antes de empezar. Los cambios de alcance, solo con tu aprobación. |
| Qué es la Auditoría | Revisión puntual: reduce el riesgo, no lo elimina. No es prueba de penetración completa, certificación ni opinión legal. |
| Exclusiones | No garantizo cero fallos ni cero interrupciones. No cubre proveedores externos ni cambios posteriores de terceros. |
| Límite de responsabilidad | Limitada al monto pagado por el servicio, salvo que la ley aplicable lo impida. No cubre lucro cesante ni daños indirectos. |
| Entregables y propiedad | El informe y la documentación son tuyos desde el pago. No reutilizo tu código ni tus datos. |

### 7.8 SLA {#sla}
- **Titular:** SLA de Operación Responsable y WEBSAFE
- **Apoyo (20):** Tiempos de primera respuesta: confirmo el aviso y empiezo a atender. No son tiempos de resolución.
- **Tabla visible:**

| Severidad | Qué significa | Cobertura | Primera respuesta |
|---|---|---|---|
| Crítica | Caída o brecha, confirmada o probable | 24/7, incluidos fines de semana y feriados | 1 hora o menos |
| Alta | Falla una función importante | Horario extendido | 4 horas |
| Media | Falla parcial con alternativa | Horario extendido | El mismo día hábil |
| Baja | Consulta o mejora menor | Horario extendido | 1 día hábil |

- **Chip:** Horario extendido: lunes a viernes de 8:00 a 20:00 y sábados de 9:00 a 13:00 (hora de República Dominicana).
- **Aviso de emergencias** (patrón único) con 4 viñetas visibles: Cuándo: sábados, domingos y feriados nacionales · Cómo: llamada al +1 (849) 201-9391, único canal · Plazo: 1 hora o menos desde la llamada · Entre semana: canal acordado por escrito.
- **Acordeón "Si no contesto y otras condiciones":** buzón de voz, alta fuera del horario extendido, cómo se mide, qué incluye la atención crítica, requisitos del cliente, qué no promete el SLA, ausencias programadas, informe mensual y alcance (v2.3, literal).

### 7.9 Confidencialidad (3 íconos con etiqueta)
NDA antes de ver tu código o tus datos (o reviso el tuyo) · Uso tu información solo para el servicio y la elimino o devuelvo si lo pides · No publico un proyecto sin tu autorización por escrito.

### 7.10 Preguntas frecuentes
5 acordeones de la v2.3 sin cambio de contenido. **CTA:** `Solicitar Auditoría` (variante: `Revisar mi plataforma`).

- **Palabras visibles de toda la página:** 2.100 → 480.

---

## 8. /para-agencias/

- **Eyebrow:** Para agencias creativas y de marketing
- **Titular (7):** Responsable técnico para agencias, en marca blanca
- **Apoyo (18):** Tú te quedas con la relación con tu cliente. Yo me encargo de que lo que entregas funcione.
- **El problema (3 tarjetas):** Algo se rompe semanas después de entregar · Tu cliente pregunta por seguridad y respaldos · Hay código hecho con IA sin revisar.
- **Qué hago (4 íconos con etiqueta y 1 línea):**
  - **Revisión antes de entregar:** incluido el código generado con IA.
  - **Seguridad y mantenimiento:** respaldos, actualizaciones, monitoreo y parches.
  - **Atención de incidentes:** una persona; críticos 24/7, primera respuesta en 1 hora o menos. Fin de semana: llámame directamente.
  - **Apoyo en reuniones técnicas:** explicaciones en lenguaje de negocio.
- **Marca blanca (4 checks):** Tu cliente te conoce a ti · Solo me comunico a través de ti · NDA contigo y, si hace falta, con tu cliente final · No compito contigo por tus clientes.
- **Cómo empezamos (3 pasos):** 1. Conversación inicial. 2. Auditoría de un proyecto, con entregable y precio fijo. 3. Acuerdo de continuidad: Operación Responsable con cobertura definida.
- **Paquetes aplicables (tabla de 4 filas, ≤9 palabras por celda):** Auditoría: revisar un proyecto antes de entregarlo o renovar · Blindaje: cerrar riesgos antes de una revisión del cliente final · Despliegue Embebido: integrar una función compleja, como IA · Operación Responsable: mantenimiento e incidentes de tus proyectos.
- **Línea:** Volumen, cobertura y precios se acuerdan por escrito. Aplican los mismos límites y SLA.
- **Aviso de emergencias:** patrón único.
- **Preguntas frecuentes (4 acordeones, v2.3).**
- **CTA:** `Hablar de mi agencia` (variante: `Solicitar una auditoría para un proyecto`). Microcopy: Cuéntame qué proyectos entregas. Respuesta el mismo día hábil.
- **Palabras visibles:** 560 → 230.

---

## 9. Lista de verificación para maquetar y medir

1. Recontar las palabras visibles de cada página con una herramienta y compararlas con la tabla 0.1 (meta: entre 40 y 60 % de reducción).
2. Confirmar que **ningún** precio, tiempo de SLA, teléfono ni CTA aprobado queda dentro de un acordeón cerrado.
3. Confirmar que cada acordeón abre con el texto literal de la v2.3 (sin reescrituras de contenido legal o de SLA).
4. Comprobar que el patrón único de emergencias aparece en portada, servicios, contratar, como-trabajo y agencias, con el mismo texto.
5. Revisar en móvil que ningún bloque pase de dos pantallas sin un cambio de formato.
6. Medir con herramienta de mapas de calor y profundidad de scroll durante al menos 30 días antes de decidir; sin umbrales previos (igual que el plan A/B de la v2.3). Probar una variable a la vez; empezar por el titular de Problema (A/B de 1.3).
7. Brand Safety: revisión manual, sin superlativos ni claims nuevos; no se ejecutó `brand-safety-filter.mjs` (no hay `perfil-marca.md`; [Probable] conviene crearlo).
8. Integridad: sin testimonios, clientes ni cifras inventadas. Las únicas cifras son las ya aprobadas: 45 % (Veracode, con fuente), más de 10 años, 4 a 12 semanas, 18 casillas del checklist (conteo de la v2.3), precios y tiempos del SLA. Sin menciones a agentes de IA.

## 10. Decisiones que necesito del dueño

1. **Íconos:** ¿se aprueba incorporar un set de íconos SVG (decorativos, con etiqueta de texto) para el patrón `icono-etiqueta`? Lo define `ux-designer` según el manual de marca.
2. **Escenarios y proyectos en acordeón:** ¿te parece bien que el detalle quede cerrado por defecto? Es el mayor ahorro de texto de la portada.
3. **Veracode:** el límite del dato (proveedor, tareas de prueba) se queda en una línea visible y el aviso completo en acordeón. ¿Lo aceptas?
4. **Índice de anclas** en portada y en /como-trabajo/.

[[Proyectos/GeboArtDev/GeboArtDev]]
