---
tipo: estrategia
proyecto: GeboArtDev
estado: PROPUESTA PENDIENTE DE APROBACIÓN DEL DUEÑO
fecha: 2026-12-11
etapa_tete360: DISEÑAR (estructura comercial: precios y plazos)
autor: strategy-consultant
tags: [GeboArtDev, estrategia]
---

# Precios "desde" y plazos por paquete: mercado LATAM (2026-12)

Índice: [[GeboArtDev]] · Base: [[Diagnostico comercial sitio 2026-12]] (P2) · [[Propuesta consolidada - sitio comercial y movimiento 2026-12]] (D3) · [[Copy - sitio v4 escaneable]] · [[Estrategia - reposicionamiento FDE]]

> **PROPUESTA PENDIENTE DE APROBACIÓN DEL DUEÑO.** Ninguna cifra de este documento se publica sin su visto bueno. No se proponen garantías nuevas (devolución, resultados, plazos garantizados): solo los compromisos ya aprobados (alcance y precio por escrito, NDA, informe tuyo, SLA de primera respuesta).

**Diagnóstico en una línea:** el mercado LATAM está partido en dos pisos: el local barato (sitio de pyme de US$400 a US$1.400, freelance senior de US$30 a US$45/h) y el nearshore senior (US$50 a US$90/h). GeboArtDev debe anclar en el segundo, publicar pisos "desde" sostenibles en los paquetes acotados y dejar "a cotizar" todo lo que supere unos US$25.000 o tenga riesgo regulatorio. [Probable: fuentes 2025-2026, casi todas de proveedores; ver §6]

## 0. Grounding y límites

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md`: solo HV-FE-001 (técnica). No hay hipótesis comerciales fallidas sobre precio. No aplica `[Grounding Memoria]`.
- [Seguro] `Perfil-Cliente.md`: CAC, ticket medio, margen, capacidad (horas/mes) y `plataformas_acordadas` **no disponibles**. Por eso: **no se proyectan ventas ni facturación** (AP-STR-02) y los pisos se derivan del mercado y de una **tarifa efectiva interna de referencia**, no de costos reales del dueño (AP-STR-05: ver Preguntas abiertas).
- [Seguro] Decisión D2 (2026-12-11): el mensaje es **agnóstico de tecnología**; WordPress, Shopify, React, etc. son herramientas según el proyecto. Los nombres de paquete no mencionan plataformas.
- [Seguro] Canales: no se añaden canales; los precios se publican solo en el propio sitio y se comunican por WhatsApp, teléfono, correo y agenda (canales ya en uso).

### 0.1 Precios existentes en la documentación y en los ajustes

| Clave en `gad_ajustes` (plugin `geboartdev-core`) | Valor por defecto en código | Estado documental |
|---|---|---|
| `precio_seo` | 700 (US$/mes) | Aprobado, publicado [Seguro, `includes/ajustes.php` l. 32; copy v4] |
| `precio_sem` | 600 (US$/mes) | Aprobado, publicado [Seguro] |
| `pauta_sem` | 150 (US$ de pauta incluida en SEM) | Aprobado, publicado [Seguro] |
| `precio_websafe` | 650 (US$/mes) | Aprobado; la Estrategia FDE (2026-11-28) detectó que WhatsApp decía US$350: **incoherencia por confirmar** [Seguro] |
| Auditoría, Blindaje, Despliegue Embebido, Operación Responsable | Sin campo | "Precio fijo tras llamada/diagnóstico" o "A consultar" |
| Despliegue Embebido | — | Plazo aprobado: ciclos de 4 a 12 semanas |
| SLA | — | Crítica 24/7 ≤1 h; Alta 4 h; Media mismo día hábil; Baja 1 día hábil (primera respuesta, no resolución) |

Los valores de producción en wp-admin no se verificaron; los de la tabla son los por defecto del código y los del copy aprobado.

### 0.2 Semáforo de preparación para publicar precios (4×4 resumido)

| Eje comercial | Semáforo | Eje técnico/operativo | Semáforo |
|---|---|---|---|
| Propuesta de valor (paquetes definidos) | Amarillo: 4 paquetes FDE + 3 mensuales; faltan web, tienda, app y agencias | Capacidad de entrega (horas/mes) | Rojo: desconocida |
| Precio visible | Rojo: solo 3 servicios secundarios con precio | Coherencia de precios entre canales | Amarillo: WEBSAFE 650 vs 350 |
| Embudo (CTA → propuesta) | Amarillo: sin agenda ni formulario en portada | Campos de ajustes para precios nuevos | Amarillo: solo 4 claves; nuevos precios necesitarían campos (decisión de `architect`) |
| Retención (mensualidades) | Amarillo: WEBSAFE/SEO/SEM sin línea base de recurrencia | Moneda y facturación (USD/DOP, ITBIS) | Rojo: no definido |

## 1. Base de mercado (resumen; detalle de fuentes en §6)

| Referencia | Rango 2025-2026 | Lectura |
|---|---|---|
| Senior LATAM nearshore (para EE. UU.) | US$50-90/h; FullStack US$60-75/h | Ancla de posicionamiento senior [Probable] |
| Freelance senior por país | México US$29-45/h; Colombia US$34-43/h (mediana y fuerte, Lemon.io); Chile US$60-90/h (fuente débil); Argentina US$25-50/h | Piso del mercado local de talento [Probable] |
| Agencias de desarrollo (Clutch, global) | Mayoría US$25-49/h | Competencia "agencia barata" [Probable] |
| Sitio corporativo pyme México | MXN 7.000-24.000 (≈ US$400-1.350) | Mercado local de bajo costo; no es el segmento objetivo [Probable] |
| Rediseño/sitio pyme | 4-12 semanas; corporativo 2-3 meses | Plazos de referencia [Probable] |
| Tienda en línea | Tema configurado US$3.000-5.000; a medida US$5.000-20.000 | [Probable] |
| MVP web LATAM | US$12.000-35.000 (8-10 semanas, 2-3 devs); otra fuente US$20.000-60.000 | [Probable] |
| App móvil multiplataforma (MVP) | US$25.000-60.000 global; Argentina desde US$1.500 (simple) hasta >US$50.000 | Rango extremadamente disperso [Probable] |
| Pentest web pyme | US$5.000-15.000 (1-3 semanas) | Referencia superior; la Auditoría de Producción **no es un pentest** [Probable] |
| Mantenimiento mensual pyme | US$50-500/mes; agencias US$500-3.000+ | WEBSAFE (650) queda por encima de la banda pyme [Probable] |
| Emergencia (sitio hackeado) | Desde US$149 por incidente (limpieza simple) hasta US$300-500/h en respuesta a incidentes | [Probable] |
| IA en producción | Bot a medida US$2.000-10.000; LLM con CRM US$10.000-35.000; 8-14 semanas; consultor IA US$150-500/h, retainer US$3.000-20.000/mes | [Probable] |
| Marca blanca | Sitio por proyecto US$500-5.000; agencias buscan 50-70 % de margen bruto al revender | [Especulando: fuente de proveedor] |

**Tarifa efectiva interna de referencia (no se publica): US$65-75/h.** Está en el centro del rango nearshore senior y por encima del freelance local (≈1,5-2× México/Colombia). Los pisos de la tabla son ≈ horas mínimas del alcance base × esa tarifa. [Especulando: falta validar con el margen y la capacidad reales del dueño]

## 2. Tabla de paquetes propuesta (USD, sin impuestos)

Público: **P** = pyme, **A** = agencia, **E** = empresa/equipo de producto.

| # | Paquete | Para quién | Qué incluye | Precio "desde" | Rango de mercado | Plazo típico | Modalidad |
|---|---|---|---|---|---|---|---|
| 1 | **Auditoría de Producción** (puerta de entrada) | P, E, A | · Revisión de código, infraestructura y operación · Seguridad (OWASP) y dependencias · Informe con semáforos y plan 30/60/90 · Reunión de lectura del informe | **US$900** | Revisión senior 10-25 h × US$45-90 = US$450-2.250; pentest formal US$5.000-15.000 (otro alcance) | 5-10 días hábiles desde el acceso | Fijo |
| 2 | **Blindaje** | Quien hizo la Auditoría | · Corrección de hallazgos críticos y altos · Secretos, autenticación y dependencias · Pruebas de regresión · Informe de cierre | **US$2.500** | 30-80 h × US$50-90 ≈ US$1.500-7.200 | 2-6 semanas | Fijo tras Auditoría |
| 3 | **Sitio web profesional** | P | · Hasta 8 páginas, diseño a medida de la marca · Rendimiento, accesibilidad y SEO técnico base · Analítica y formularios/WhatsApp · Capacitación para editar contenido | **US$2.500** | Local MX US$400-1.350; pyme/corporativo agencias EE. UU. US$5.000+ | 4-8 semanas (con contenido listo) | Fijo (50 % inicio / 50 % entrega, a confirmar) |
| 4 | **Tienda en línea** | P | · Catálogo, carrito y pasarela de pago local · Envíos, impuestos y correos transaccionales · Carga inicial de productos (cantidad a definir) · Analítica de ventas | **US$4.500** | Tema configurado US$3.000-5.000; a medida US$5.000-20.000 | 6-10 semanas | Fijo |
| 5 | **Aplicación web a medida / MVP** | E, P en crecimiento | · Descubrimiento y alcance cerrado de la fase 1 · Desarrollo con pruebas automatizadas y CI/CD · Despliegue en producción y monitoreo · Documentación y traspaso | **US$8.000** | LATAM US$12.000-35.000 (equipo de 2-3); US$20.000-60.000 | 6-12 semanas (fase 1) | Fijo por fase |
| 6 | **App móvil** (iOS y Android) | E, P | · App multiplataforma o nativa según el caso · Backend/API y autenticación · Publicación en tiendas · Pruebas en dispositivos reales | **US$12.000** | Multiplataforma MVP US$25.000-60.000 global; LATAM desde ~US$1.500 (simple) | 8-16 semanas | Fijo por fase |
| 7 | **IA en producción** (Despliegue Embebido) | E, P, A | · Integración con tus sistemas (CRM, ERP, web) · Controles de datos, costos y calidad de respuestas · Pruebas y medición en producción · Documentación y traspaso | **US$6.000 por ciclo** | Bot a medida US$2.000-10.000; LLM + CRM US$10.000-35.000 | 4-12 semanas (aprobado) | Fijo por ciclo; costos de modelos y nube aparte |
| 8 | **Operación Responsable** (software y apps) | E, A | · Monitoreo, parches y respuesta con el SLA publicado · Control de costos de nube y modelos · Mejoras acotadas (horas incluidas a definir) · Informe mensual | **US$900/mes** | Agencias US$500-3.000+/mes; retainer consultor IA US$3.000-20.000/mes | Alta en 1-2 semanas; mínimo 3 meses (a confirmar) | Mensual |
| 9 | **Colaboración para agencias** (marca blanca) | A | · NDA y trabajo bajo tu marca · Precio mayorista en los paquetes 1-7 · Bolsa mensual de horas con prioridad · Un responsable técnico | **Bolsa desde US$1.500/mes** (20 h) o paquetes con tarifa de agencia | Agencias US$25-49/h; senior nearshore US$50-90/h | Inicio en 1-2 semanas | Mensual (bolsa) o fijo por proyecto |
| 10 | **Emergencia puntual** (sin contrato vigente) | P, A | · Diagnóstico y contención inicial · Restauración desde respaldo si existe · Informe breve de causa · Plan de prevención | **US$350 por incidente** (incluye las primeras 3 h) | Limpieza simple desde US$149; respuesta a incidentes US$300-500/h | Primera respuesta según disponibilidad; con contrato aplica el SLA | Por incidente + hora adicional (tarifa a definir, ref. US$100/h) |

Mensualidades vigentes (se mantienen; **no** se cambian aquí):

| Servicio | Precio actual | Lectura de mercado |
|---|---|---|
| SEO | US$700/mes | No contrastado en esta investigación (fuera del encargo central) |
| SEM | US$600/mes + US$150 de pauta incluida | [Especulando] US$150 de pauta es poco para aprender en Google Ads; revisar con `media-buyer` si se reactiva |
| WEBSAFE (protección y mantenimiento de sitios) | US$650/mes | [Probable] Por encima de la banda pyme (US$50-500/mes). Se sostiene solo si incluye el SLA de emergencias. Alternativa a decidir: WEBSAFE para sitios desde US$450/mes y Operación Responsable (US$900) para software y apps. Resolver la incoherencia con WhatsApp (US$350) |

### 2.1 Por qué estas cifras (posicionamiento senior, no low-cost)

- **Sitio web US$2.500**: ≈2-6× el mercado local de México, ≈½ del piso de agencias de EE. UU. Deja fuera al comprador "la web más barata" (ya excluido en el copy) y es accesible para una pyme formal. [Probable] Equivale a ≈35 h a la tarifa interna: suficiente para 5-8 páginas solo si el contenido llega listo; por eso el plazo depende del contenido.
- **Auditoría US$900**: entrada de bajo riesgo para el cliente (menos de un décimo de un pentest formal) y suficiente para que el informe sea serio (12-14 h). Se cobra aparte del Blindaje para que el diagnóstico tenga valor propio. [Probable]
- **MVP US$8.000 y app US$12.000**: por debajo de los rangos de equipos LATAM (US$12.000-60.000) porque es un solo senior con alcance de fase 1 cerrado; el "desde" se defiende solo con alcance mínimo explícito. [Especulando: riesgo de que el piso atraiga alcances que no caben; ver regla R3]
- **IA US$6.000 por ciclo**: dentro del rango de bot a medida y en el piso del LLM con integración; coherente con el ciclo aprobado de 4-12 semanas.
- **Operación Responsable US$900/mes**: por encima de WEBSAFE porque cubre software, SLA crítico 24/7 y costos de nube/modelos; muy por debajo del retainer de consultor IA. [Especulando] Con una sola persona, el número de clientes con SLA 24/7 debe tener tope (pregunta abierta).
- **Agencias**: la bolsa a US$75/h efectivos queda en el rango senior nearshore y por encima de la agencia promedio (US$25-49/h), lo que es coherente: la agencia paga por un responsable senior, no por volumen. La tarifa de agencia en paquetes (sugerida: 15 % bajo el precio publicado) le deja margen para revender. [Especulando]

### 2.2 Nota de precio local (DOP), opcional

Tasa de referencia BCRD de venta del 8-12-2026: RD$62,05 por US$ (compra RD$61,61); el peso se apreció 5,43 % en 2026. Equivalentes redondeados a RD$62:

| Paquete | USD | DOP aprox. |
|---|---|---|
| Auditoría | 900 | RD$56.000 |
| Sitio web profesional | 2.500 | RD$155.000 |
| Tienda en línea | 4.500 | RD$280.000 |
| IA en producción | 6.000 | RD$375.000 |
| Operación Responsable | 900/mes | RD$56.000/mes |
| Emergencia puntual | 350 | RD$22.000 |

Recomendación [Probable]: **publicar solo en USD** (público LATAM y EE. UU.; evita reimprimir precios con cada movimiento cambiario) y añadir en la FAQ: "Si estás en República Dominicana, puedes pagar en pesos a la tasa de venta del Banco Central del día de la factura". No publicar la tabla DOP; usarla en propuestas por WhatsApp.

## 3. Reglas de publicación

**R1. Qué se publica con precio "desde"**: solo paquetes con alcance base definible (1-10). El "desde" debe ir acompañado del alcance mínimo en una línea (por ejemplo, "hasta 8 páginas", "fase 1 de hasta N pantallas").

**R2. Qué NO se publica con precio (va como "a cotizar" o "precio fijo tras diagnóstico")**:
- Proyectos que previsiblemente superen US$25.000 o 16 semanas.
- Integraciones con ERP/core bancario, multiempresa, migraciones de datos grandes.
- Requisitos regulatorios (salud, pagos con datos de tarjeta propios, datos sensibles).
- Pentest formal o certificaciones: no se ofrecen; si el cliente lo exige, se refiere a un especialista.
- Precios de agencia (mayoristas): solo en propuesta privada, nunca en la web pública.
- Costos de terceros (dominio, hosting, nube, licencias, pauta, tokens de modelos): siempre "aparte".

**R3. "Desde" honesto**: publicar solo pisos que el dueño acepte cobrar de verdad; el primer precio visto ancla la expectativa (NN/g, ya citado en el Diagnóstico). Si en 3 propuestas seguidas el precio real supera 2× el "desde", subir el piso.

**R4. Redondeos**: cifras redondas en centenas o miles (US$900, US$2.500), **nunca** terminaciones en 9 o 7 (US$2.499): en servicios B2B de valor alto las terminaciones "de oferta" restan seriedad. [Probable: guías de práctica (Umbrex, DealHub, Pricefx); no encontré un estudio controlado B2B] Mensualidades con "/mes". Un solo formato de miles en todo el sitio (hoy el sitio usa US$700 sin separador; recomendado: US$2,500 con coma, convención de RD, México y EE. UU. [Probable]).

**R5. Impuestos y moneda**: "Precios en USD, sin impuestos". Definir con el contador si se factura ITBIS (18 % en RD) antes de publicar.

## 4. Cómo presentar plazos sin prometer de más

- **Rangos, nunca un número único**: "4-8 semanas", no "en 4 semanas".
- **Plazo típico, no garantizado**: etiqueta "Plazo típico" y nota única: "Cuenta desde que recibo accesos y contenido. Lo confirmo por escrito en la propuesta".
- **Dependencias visibles**: el contenido sin preparar añade de 3 a 6 semanas y las revisiones lentas alargan el proyecto (fuentes de práctica, §6). Línea sugerida: "Tu parte: contenido y respuestas en 3-5 días hábiles".
- **Días hábiles** para plazos cortos (Auditoría), **semanas** para proyectos.
- **SLA = primera respuesta, no resolución** (ya aprobado). No usar "entrega garantizada", "en tiempo récord", "24 h" fuera del SLA.
- **Fases**: en MVP, app e IA el plazo publicado es de la fase 1; las fases siguientes se cotizan aparte.

## 5. Anti-patrones revisados

- AP-STR-01/05: sin CAC, margen ni capacidad; los pisos se basan en mercado + tarifa de referencia declarada como [Especulando]; todo lo financiero del dueño va a Preguntas abiertas → cumple.
- AP-STR-02: sin proyecciones de ventas ni facturación → cumple.
- AP-STR-03: se apoya en el Diagnóstico comercial y en el semáforo §0.2 → cumple.
- AP-STR-04: sin canales nuevos → cumple.
- Integridad: sin garantías nuevas, sin cifras de clientes ni testimonios; mensaje agnóstico de tecnología (D2) → cumple.

## 6. Fuentes (2025-2026; casi todas de proveedores: lectura direccional)

- Tarifas nearshore senior: [FullStack, Nearshore engineering economics 2026](https://www.fullstack.com/labs/resources/guides/nearshore-engineering-economics-2026), [FullStack, 2026 price guide](https://www.fullstack.com/blog/software-development-price-guide-hourly-rate-comparison), [Empat](https://www.empat.tech/blog/nearshore-software-development-cost-2026), [HireInSouth](https://www.hireinsouth.com/post/nearshore-development-rates), [ParallelStaff](https://parallelstaff.com/?p=55844), [Terminal](https://www.terminal.io/hire-developers/nearshore-software-development-rates)
- Freelance por país: [Lemon.io México](https://lemon.io/rate-calculator/mexico/), [Lemon.io Colombia](https://lemon.io/rate-calculator/colombia/), [Lemon.io Chile](https://lemon.io/rate-calculator/chile/), [Second Talent Colombia](https://www.secondtalent.com/cost-to-hire/colombia/), [Second Talent México](https://www.secondtalent.com/cost-to-hire/mexico/), [Abbacus LATAM 2026](https://www.abbacustechnologies.com/developer-rates-in-latam-in-2026/), [Devico](https://devico.io/blog/cost-of-hiring-software-developers-in-latin-america-breakdown-by-country), [Develop Argentina, app móvil 2026](https://developargentina.com/blog/desarrollo-aplicacion-movil-argentina-costo-guia-2026)
- Sitio web: [Appy Pie (ES/MX) 2026](https://www.appypie.com/es/?p=2729867), [Cronoshare MX](https://www.cronoshare.com.mx/cuanto-cuesta/diseno-web-empresas), [GoDaddy LATAM](https://www.godaddy.com/resources/latam/clientes/cuanto-cuesta-una-pagina-web-mexico). No encontré cifras fiables en RD$ ([Neolo RD](https://www.neolo.com/blog/cuanto-cuesta-una-pagina-web-en-republica-dominicana.php) sin cifras visibles).
- Plazos de sitio: [LowCode Agency](https://www.lowcode.agency/blog/website-redesign-timeline), [Cuberto](https://cuberto.com/blog/how-long-does-a-website-redesign-take/), [B12](https://www.b12.io/resource-center/website-design/how-long-does-it-take-to-redesign-a-website.html)
- Tienda en línea: [OuterBox Shopify 2026](https://www.outerboxdesign.com/articles/web-design/shopify-website-design-pricing/), [DesignRush](https://www.designrush.com/agency/ecommerce/trends/cost-of-an-ecommerce-website), [Clutch e-commerce](https://clutch.co/developers/ecommerce/pricing)
- MVP web: [Tekrevol](https://www.tekrevol.com/blogs/mvp-development-cost/), [CMARIX](https://www.cmarix.com/blog/mvp-development-cost/), [GoodFirms](https://www.goodfirms.co/blog/mvp-development-cost-guide)
- App móvil: [Netguru](https://www.netguru.com/blog/mobile-app-development-cost-how-to-estimate-your-mobile-project), [Droids On Roids](https://www.thedroidsonroids.com/blog/mobile-app-development-cost), [RaftLabs](https://raftlabs.com/blog/mobile-app-development-cost)
- Auditoría/pentest: [Astra](https://www.getastra.com/blog/penetration-testing/cost/), [Andersen](https://andersenlab.com/blueprint/penetration-testing-costs-2026), [Bright Defense](https://www.brightdefense.com/resources/penetration-testing-pricing)
- Mantenimiento: [WebFX](https://www.webfx.com/web-development/pricing/website-maintenance), [UENI](https://ueni.com/blog/website-maintenance-cost/), [Redefine Web](https://redefineweb.com/blog/website-maintenance-package-pricing/)
- Emergencias: [Sucuri](https://sucuri.net/one-time-cleanup), [eSEOspace](https://eseospace.com/blog/hacked-website-cost/), [InMotion](https://www.inmotionhosting.com/services/hacked-website-repair)
- IA: [Biz4Group](https://www.biz4group.com/blog/ai-integration-cost), [RaftLabs chatbot](https://www.raftlabs.com/blog/chatbot-development-cost), [Lilach Bullock](https://www.lilachbullock.com/ai-consultant-cost-small-business/), [neuraplus](https://neuraplus-ai.github.io/blog/ai-consulting-services-pricing-2026.html)
- Marca blanca: [Krisha Web](https://www.krishaweb.com/?p=45332), [10Web](https://10web.io/blog/white-label-website-development-services/), [Clutch web developers](https://clutch.co/web-developers/pricing)
- Redondeo: [Umbrex](https://umbrex.com/resources/frameworks/pricing-frameworks/charm-pricing/), [DealHub](https://dealhub.io/glossary/charm-pricing/), [Pricefx](https://www.pricefx.com/learning-center/b2b-psychological-pricing-strategies-examples-pros-cons)
- Tasa de cambio: [Revista Mercado, 9-12-2026 (BCRD)](https://revistamercado.do/money-invest/daily-news/precio-del-dolar-hoy-9-de-diciembre-de-2026-rd/), [Revista Mercado, peso +5,43 %](https://revistamercado.do/market-brief/finanzas/el-peso-dominicano-gana-5-43-frente-al-dolar-en-2026-por-que-se-fortalece-y-a-quien-le-conviene/)

## 7. Preguntas abiertas para el dueño

1. ¿Aprueba los 10 pisos o cuáles cambia? En especial: Sitio US$2.500 (¿quiere un "Sitio esencial" desde US$1.500 para pymes sensibles al precio?) y Auditoría US$900.
2. Tarifa efectiva mínima aceptable por hora y capacidad mensual (horas facturables) para validar los pisos.
3. ¿Cuántos clientes de Operación Responsable con SLA crítico 24/7 puede atender a la vez? ¿Compromiso mínimo de 3 meses?
4. WEBSAFE: ¿confirma US$650 (y qué incluye) o pasa a US$450 para sitios? ¿Corrige el US$350 de WhatsApp?
5. Formas de pago y anticipo (¿50/50? ¿hitos en proyectos >US$8.000?), monedas aceptadas e ITBIS.
6. Descuento de agencia (¿15 %?) y tarifa de hora adicional en emergencias (¿US$100/h?).
7. ¿Publica App móvil con precio o la deja "a cotizar" hasta tener un caso propio publicable?

Siguiente paso tras la aprobación: `copywriter` incorpora precio, plazo y alcance mínimo en las fichas (copy v4 §3); `architect` decide si los precios nuevos van como campos en `gad_ajustes` (hoy solo existen `precio_seo`, `precio_sem`, `pauta_sem`, `precio_websafe`).

[[GeboArtDev]]

## Decisión del dueño (2026-12-11): precios no redondos
El dueño pide no usar precios redondos (precio psicológico). Sustituye la regla "cifras redondas, nunca terminadas en 9". Tabla revisada (pendiente de aprobación final):

| Paquete | Antes | Revisado (USD) |
|---|---|---|
| Auditoría de Producción | 900 | 890 |
| Blindaje | 2.500 | 2.490 |
| Sitio web profesional | 2.500 | 2.490 |
| Tienda en línea | 4.500 | 4.490 |
| App web / MVP | 8.000 | 7.990 |
| App móvil | 12.000 | 11.990 |
| IA en producción (por ciclo) | 6.000 | 5.990 |
| Operación Responsable (mes) | 900 | 890 |
| Agencias marca blanca (mes, 20 h) | 1.500 | 1.490 |
| Emergencia puntual | 350 | 349 |
| SEO (ajuste actual) | 700 | 690 |
| SEM (ajuste actual) | 600 | 590 |
| WebSafe | 650 / 350 en WhatsApp | pendiente: el dueño elige base |
La inversión en pauta (pauta_sem) no es precio del servicio y no se modifica.

**APROBADO por el dueño (2026-12-11)**: tabla revisada de precios no redondos y plazos. WebSafe sigue pendiente (650 en ajustes / 350 en WhatsApp); hasta que el dueño decida, el sitio usa el valor de Ajustes.
