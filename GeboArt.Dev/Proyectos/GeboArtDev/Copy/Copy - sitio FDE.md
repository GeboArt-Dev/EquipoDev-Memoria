---
tipo: copy
proyecto: GeboArtDev
estado: version-final-lista-para-borrador-en-sitio
fecha: 2026-11-29
etapa_tete360: IMPLEMENTAR (textos de sitio)
autor: copywriter
version: 2.3
legal: borrador interno, revision legal recomendada antes de publicar las secciones de alcance, limites, SLA y confidencialidad
tags: [GeboArtDev, copy]
---

# Copy final del sitio geboartdev.com como Forward Deployed Engineer

Índice: [[Proyectos/GeboArtDev/GeboArtDev]]
Insumos: [[Estrategia - reposicionamiento FDE]] · [[Decision - aprobacion estrategia FDE 2026-11-28]] · [[Decision - aprobacion copy y diseno FDE 2026-11-28]] · [[Contexto - 2026-11-28 - inventario sitio para reposicionamiento FDE]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]

Versión 2.3 (2026-11-30, decisión 6 del dueño): se quitan "13 sitios" y "Formulario de 2 minutos"; el formulario de Contratar (H-16) no se publica en esta iteración y Contratar va con canales directos. Versión 2.2. Sustituye a la 2.1 (cambio: los sábados, domingos y feriados las emergencias críticas se reportan por llamada telefónica; el plazo de 1 hora cuenta desde la llamada). Cambios de la 2.1 vigentes: SLA competitivo, respuesta a formularios el mismo día hábil y WEBSAFE "Alerta y solución inmediata". Los textos de las secciones 1 a 8 se publican tal cual. Las secciones 9 y 10 son material interno para el dueño y no se publican.

## 0. Diagnóstico y reglas aplicadas

El sitio actual habla como agencia en plural y no ofrece prueba; este copy lo convierte en la voz de un solo ingeniero que responde por producción, firmada solo por la marca GeboArt.Dev. [Seguro, inventario]

- **Marca pública:** solo "GeboArt.Dev". Ningún nombre propio en titulares, bio, formularios, firmas ni metadatos. Voz en primera persona del singular ("yo"), español neutro, tú.
- **Hero:** frase ancla del dueño, palabra por palabra (errata corregida), partida entre H1 y subtítulo.
- **UVP aprobada** presente en el hero y repetida en portada y página FDE.
- **"Forward Deployed Engineer"** siempre junto a "ingeniero responsable de producción". Nunca la sigla sola en un titular.
- **Oferta:** 4 paquetes FDE protagonizan la portada. SEO US$700/mes, SEM US$600/mes y WEBSAFE US$650/mes quedan como servicios secundarios. Sin precios FDE inventados.
- **Integridad de la prueba:** no hay testimonios, clientes, logos, métricas, certificaciones ni casos inventados. Los casos salen de proyectos reales del portafolio, sin cifras. Los escenarios, la muestra de informe y la muestra de ADR están rotulados "Ejemplo ilustrativo". Se retira "ISO 27001".
- **Tiempos de servicio:** siempre se describen como "primera respuesta" o "inicio de atención", nunca como tiempo de resolución. El SLA completo y su alcance viven en los términos (/como-trabajo/#sla). Sin promesas de "100 %" ni "cero caídas".
- **Emergencias en fin de semana:** sábados, domingos y feriados, el único canal para reportar una emergencia crítica es una llamada al teléfono publicado. No sirven formulario, correo ni WhatsApp de texto. El plazo de 1 hora cuenta desde la llamada.
- **Responsabilidad con límites:** alcance, exclusiones, SLA y confidencialidad definidos por escrito. Sin garantías absolutas.
- **Diseño:** se conserva el diseño actual de geboartdev.com (Kit de Elementor). Este documento solo define textos y estructura.
- **Blog:** no se toca.
- **Pre-flight de memoria:** `Hipotesis-Validadas.md` solo contiene HV-FE-001 (técnica); ningún ángulo queda descartado. `plataformas_acordadas` no está definido: este copy es solo para el propio sitio, sin copys de pauta.
- **Brand Safety (revisión manual, no se ejecutó `brand-safety-filter.mjs`):** sin superlativos vacíos, sin promesas milagrosas, sin claims sin sustento. No existe `perfil-marca.md`; la voz se calibró con la estrategia aprobada. [Probable] Conviene crearlo.
- **Datos externos:** solo la cifra de Veracode, verificada con su nota de prensa (sección 1.2).

Nivel de consciencia Schwartz dominante: 3 (solución consciente). Nivel 2 en el Problema y nivel 4 en servicios y CTA.

---

## 1. PORTADA (página 168)

Eslogan del sitio (sustituye al actual): **Ingeniero responsable de producción para software hecho con IA.**

### 1.1 Hero

**Eyebrow (A):** Forward Deployed Engineer · ingeniero responsable de producción
**H1:** Cualquiera puede generar código con IA. Pocos pueden convertirlo en una plataforma estable, segura y preparada para crecer.
**Subtítulo:** No me pagas por programar. Me pagas por asumir la responsabilidad de que funcione de forma segura para todos.
**Apoyo:** Convierto prototipos y sistemas hechos con IA en plataformas estables, seguras y listas para crecer. Me integro a tu equipo como ingeniero responsable de producción.

**CTA principal:** `Solicitar Auditoría` → /contratar/
**Microcopy bajo el botón:** Cuéntame qué construiste y dónde falla. Respuesta el mismo día hábil.
**CTA secundario:** `Ver cómo trabajo` → /como-trabajo/
**Microprueba:** Más de 10 años llevando tecnología a producción.
**Elemento visual (sustituye el efecto C++ "¡Hola! Soy GeboArt.Dev"):** fragmento de terminal con la etiqueta "Ejemplo ilustrativo":
`tests: passed · security: 0 critical · deploy: ok`

#### Variantes A/B del hero
- **Hero A (base):** H1 = primera frase del ancla; subtítulo = segunda frase.
- **Hero B (inversión):** H1 = "No me pagas por programar. Me pagas por asumir la responsabilidad de que funcione de forma segura para todos." Subtítulo = "Cualquiera puede generar código con IA. Pocos pueden convertirlo en una plataforma estable, segura y preparada para crecer." Eyebrow B: "Ingeniero responsable de producción · Forward Deployed Engineer".

### 1.2 Problema: "El prototipo funcionó. ¿Y ahora?"

**Titular:** El prototipo funcionó. ¿Y ahora?
**Subtítulo:** Generar la primera versión con IA es rápido. Mantenerla viva con usuarios reales es otro trabajo.

Si construiste algo con Cursor, Lovable, Bolt, v0, Replit, n8n o con un desarrollador junior, probablemente reconoces alguno de estos síntomas:

- **Funciona en la demo y se rompe con usuarios reales.** Cada pico de uso es una apuesta.
- **Nadie entiende del todo el código.** Cada cambio arregla una cosa y rompe otra.
- **No sabes qué tan expuesto estás.** Claves dentro del código, accesos débiles, datos sin respaldo probado.
- **No hay pruebas, entornos ni monitoreo.** Te enteras de las caídas porque te escribe un cliente.
- **La factura de nube o de modelos de IA sube sin explicación.**

**Dato de contexto:** En su informe de 2025, Veracode puso a prueba más de 100 modelos de lenguaje con 80 tareas de programación y encontró que el código generado introdujo fallos de seguridad en el 45 % de los casos. Es una medición de un proveedor de herramientas de seguridad, sobre tareas de prueba y no sobre sistemas reales, así que la tomo como señal de contexto y no como promesa. Fuente: [Veracode, 2025 GenAI Code Security Report](https://www.veracode.com/press-release/ai-generated-code-poses-major-security-risks-in-nearly-half-of-all-development-tasks-veracode-research-reveals/).

**Cierre:** La IA no es el problema. Usarla sin quien responda por producción, sí. Yo me ocupo de esa parte.

### 1.3 Qué es un Forward Deployed Engineer

**Titular:** ¿Qué es un Forward Deployed Engineer?
**Texto:** Un Forward Deployed Engineer es un ingeniero de software senior que se integra en tu operación, entiende tu negocio y tus sistemas reales, y se hace responsable de llevar el software, incluido el generado con IA, a producción de forma estable, segura y preparada para crecer. En español lo llamo **ingeniero responsable de producción**.

**Cuatro rasgos:**
1. **Desplegado:** trabajo dentro de tu contexto: repositorio, nube, herramientas y reuniones. No desde un brief aislado.
2. **Dueño del resultado:** el entregable es "sistema funcionando, medido y documentado", no "código entregado".
3. **Puente entre negocio y técnica:** traduzco el problema operativo en decisiones técnicas y te las explico en lenguaje de negocio.
4. **Criterio sobre la IA:** uso IA para acelerar y la gobierno con revisión, pruebas, seguridad y observabilidad.

**Frase de contraste (destacada):** Un freelance entrega código. Una agencia entrega un proyecto. Un consultor entrega una recomendación. Yo me quedo hasta que funciona.

**Enlace:** `Leer la guía completa` → /forward-deployed-engineer/

**Nota (texto pequeño):** "Asumir la responsabilidad" tiene límites claros: el alcance, los tiempos de respuesta y los acuerdos de servicio quedan definidos por escrito antes de empezar. Los detalles están en [Alcance y límites](/como-trabajo/#alcance-y-limites).

### 1.4 Tres pilares

**Titular:** Tres cosas que tu plataforma tiene que cumplir
**Subtítulo:** Lo que hago, y cómo lo puedes comprobar.

**Pilar 1: Estable.**
Promesa: funciona igual el día 1 y el día 300.
Qué hago: pruebas automatizadas, CI/CD, entornos separados, refactorización dirigida, monitoreo y guías de operación.
Cómo lo compruebas:
- Trabajo con herramientas que ya manejo: CI/CD, Docker, SonarLint y SonarQube.
- Cada fase termina con evidencia que puedes revisar: resultados de pruebas, registro de cambios y guía de operación.
- Los escenarios típicos de más abajo muestran cómo abordo estos problemas.

**Pilar 2: Segura.**
Promesa: datos y accesos protegidos desde el diseño.
Qué hago: revisión del código generado con IA, gestión de secretos, autenticación y autorización, control de dependencias, respaldos probados y revisión contra OWASP Top 10 y OWASP Top 10 para LLM.
Cómo lo compruebas:
- Metodología declarada (OWASP) y [checklist pública](/como-trabajo/#checklist) que puedes usar con o sin mí.
- Experiencia en herramientas de seguridad: Sophos, Cloudflare y OpenVAS.
- [Extracto de un informe de auditoría](/como-trabajo/#ejemplo-informe) (ejemplo ilustrativo) para que veas cómo se presentan los hallazgos.

**Pilar 3: Preparada para crecer.**
Promesa: escala sin reescribirlo todo ni disparar costos.
Qué hago: arquitectura documentada (ADR), observabilidad, control de costos de nube y de modelos, y documentación de traspaso.
Cómo lo compruebas:
- Experiencia declarada en AWS, Linux y Windows Server.
- [Extracto de una decisión de arquitectura (ADR)](/como-trabajo/#ejemplo-adr) (ejemplo ilustrativo).

**Línea de cierre:** Cada fase termina con entregables que puedes revisar: informe, pruebas, documentación y traspaso.

### 1.5 Servicios FDE (4 paquetes)

**Titular:** Cuatro formas de trabajar conmigo
**Subtítulo:** Empiezas por saber dónde estás. Después decides qué sigue.

| Tarjeta | Resultado en una línea | Entregable clave | Precio | Botón |
|---|---|---|---|---|
| **1. Auditoría de Producción** | Sabes qué riesgos tiene tu plataforma y qué hacer primero. | Informe con semáforos por pilar y plan de 30/60/90 días | Precio fijo según el tamaño del sistema, tras una llamada inicial | `Solicitar Auditoría` |
| **2. Blindaje** | Tu plataforma sin riesgos críticos conocidos, lista para clientes, inversores o una revisión externa. | Remediación de hallazgos críticos y altos + informe de cierre | Precio fijo tras diagnóstico | `Pedir Blindaje` |
| **3. Despliegue Embebido** | Tu prototipo o caso de IA funcionando en producción, medido y transferible a tu equipo. | Ciclo de trabajo con documentación y traspaso | A consultar | `Hablar del despliegue` |
| **4. Operación Responsable** | Alguien responde cuando algo falla, de día o de noche, y el sistema crece sin sorpresas. | Monitoreo, parches e informe mensual | A consultar (mensualidad con cobertura definida) | `Consultar Operación` |

Texto bajo las tarjetas: **No sé por dónde empezar.** Empieza por la Auditoría. El informe es tuyo y te sirve aunque decidas no seguir conmigo.
`Ver todos los servicios` → /servicios/

#### Bloque secundario: SEO, SEM y WEBSAFE

**Titular:** ¿Aún no sabes cómo empezar con la IA o con tu presencia digital?
**Texto:** La IA existe, pero no a todos les toca resolverlo solos. Si necesitas que alguien se encargue de que te encuentren, de que tu publicidad rinda o de que tu sitio esté protegido, también lo hago.

| Servicio | Qué incluye | Precio |
|---|---|---|
| **SEO** | Auditoría, palabras clave, contenido, enlaces e informes | US$700/mes |
| **SEM** | Gestión de campañas de pago; incluye US$150 de pauta | US$600/mes |
| **WEBSAFE** | **Alerta y solución inmediata:** alerta 24/7, primera respuesta en 1 hora o menos ante incidentes críticos, contención y restauración prioritaria. **Emergencias en fin de semana: llámame directamente.** Además: mantenimiento, respaldos, hasta 40 cambios al mes, WAF, CDN y protección DDoS | US$650/mes |

Nota bajo la tabla (texto pequeño): La atención inmediata no equivale a una solución instantánea ni a cero caídas: es respuesta rápida, contención y restauración prioritaria. Sábados, domingos y feriados, las emergencias críticas se reportan por llamada al +1 (849) 201-9391 (no por formulario, correo ni WhatsApp de texto), y la hora de primera respuesta cuenta desde la llamada. Los tiempos son de primera respuesta; ver [SLA](/como-trabajo/#sla).

Botones: `Cotizar SEO` · `Cotizar SEM` · `Cotizar WEBSAFE` (WhatsApp con mensaje prellenado y el mismo precio de la tabla).

### 1.6 Proceso en 5 pasos

**Titular:** Cómo trabajo, paso a paso
**Subtítulo:** Quien diagnostica es quien ejecuta. Sin traspasos entre equipos.

1. **Diagnóstico.** Reviso tu código, tu infraestructura y tu operación para entender qué existe y qué riesgo tiene.
2. **Plan priorizado.** Te entrego una lista ordenada por riesgo e impacto: qué corregir ya, qué reforzar y qué puede esperar.
3. **Despliegue en tu entorno.** Trabajo dentro de tu repositorio, tu nube y tus herramientas, con cambios pequeños y revisables.
4. **Verificación.** Pruebas, revisión de seguridad y métricas antes de dar algo por terminado.
5. **Traspaso u operación.** Te dejo documentación y un sistema que tu equipo entiende, o me quedo operándolo bajo un acuerdo de servicio.

Botón: `Ver cómo trabajo` → /como-trabajo/

### 1.7 Proyectos y escenarios

**Titular:** Proyectos reales y escenarios típicos
**Subtítulo:** Te muestro lo que ya existe públicamente y, aparte, los problemas que más veo, rotulados como ilustrativos.

#### Proyectos reales del portafolio

Estos son sitios que entregué y que ya están publicados en mi portafolio. No publico métricas de negocio ni de tráfico de ellos: no tengo autorización para hacerlo.

**PwnedDRSecurity**
- **Tipo de proyecto:** sitio web.
- **Qué hice:** diseño y desarrollo del sitio, publicado en el portafolio.
- **Qué puedes verificar:** el sitio está en línea; puedes revisarlo en /portafolio/.
- **Qué me enseñó:** un sitio de un proyecto de seguridad tiene que predicar con el ejemplo. Hoy aplico esa misma vara a lo que audito.

**OftalmologiaRD**
- **Tipo de proyecto:** sitio web.
- **Qué hice:** diseño y desarrollo del sitio, publicado en el portafolio.
- **Qué puedes verificar:** el sitio está en línea; puedes revisarlo en /portafolio/.
- **Qué me enseñó:** en un sitio de salud importan la disponibilidad y el cuidado con los datos de las personas. Es el criterio con el que reviso cualquier plataforma que maneje información sensible.

**Andamios Dominicanos**
- **Tipo de proyecto:** sitio web.
- **Qué hice:** diseño y desarrollo del sitio, publicado en el portafolio.
- **Qué puedes verificar:** el sitio está en línea; puedes revisarlo en /portafolio/.
- **Qué me enseñó:** para un negocio local, el sitio es un canal de contacto que no puede fallar. Por eso insisto en mantenimiento y monitoreo desde el primer día.

`Ver todos los proyectos` → /portafolio/

#### Proyectos en los que he trabajado

Andamios Dominicanos · KOMFORK RD · TeteCreativa.com · RogalConstruction · PwnedDRSecurity · Gilc.do · Llanesarias · Payportinc · OftalmologiaRD · ContactAmerica · ConstruccionesFF

Es una lista de trabajos publicados en mi portafolio. No implica que estas organizaciones respalden mi marca ni que sean clientes actuales.

#### Escenarios típicos (ejemplos ilustrativos)

**Ejemplo ilustrativo. Estos escenarios no corresponden a un cliente concreto. Describen problemas frecuentes y cómo los abordo. El resultado es el esperado, no uno medido.**

**Escenario 1: MVP hecho con IA que expone claves**
- **Problema:** una app hecha con una herramienta de IA tiene claves de API y credenciales dentro del código del repositorio, y nadie sabe quién tiene acceso.
- **Intervención:** Auditoría para localizar los secretos y los accesos, rotación de claves, paso de las claves a un gestor de secretos o variables de entorno, limpieza del historial del repositorio y un chequeo automático que impida que vuelva a ocurrir.
- **Resultado esperado:** ya no quedan secretos en el código ni en el historial, los accesos están acotados y el equipo tiene una regla clara para no repetirlo.

**Escenario 2: App que no escala en hora pico**
- **Problema:** la aplicación funciona con pocos usuarios, pero se vuelve lenta o se cae cuando hay picos de uso.
- **Intervención:** medir dónde está el cuello de botella (consultas, servidor, dependencias externas), añadir monitoreo, optimizar lo que más pesa, separar entornos y definir pruebas de carga acordes al uso real.
- **Resultado esperado:** el sistema aguanta el uso habitual con margen, y el equipo ve alertas antes de que lo note un cliente.

**Escenario 3: Piloto de IA que nunca sale del chat**
- **Problema:** un asistente o automatización con IA funciona en una demo, pero no está conectado a los sistemas reales de la empresa ni nadie responde por sus errores o su costo.
- **Intervención:** Despliegue Embebido: integrar con los sistemas existentes con permisos mínimos, definir qué datos puede ver, añadir registros y control de costo por uso, probarlo y documentar el traspaso.
- **Resultado esperado:** el piloto opera en producción con límites claros, se mide y puede mantenerlo tu equipo.

#### Compromisos: lo que puedes exigirme

**Titular:** Lo que puedes exigirme
**Subtítulo:** Aún no muestro testimonios de clientes. Prefiero ponerte por escrito lo que me comprometo a cumplir.

1. **Alcance por escrito.** Antes de empezar sabes qué incluye el trabajo, qué no, y qué entrego.
2. **Entregables verificables.** Cada fase termina con algo que puedes revisar: informe, pruebas, cambios y documentación.
3. **Lo que encuentre, te lo digo.** Si algo no conviene o excede lo que puedo hacer, te lo digo, aunque eso signifique no venderte más trabajo.
4. **Confidencialidad.** Puedo firmar un acuerdo de confidencialidad (NDA) antes de ver tu código o tus datos.
5. **Tu información es tuya.** El informe y la documentación que te entrego son tuyos, aunque no sigamos trabajando juntos.
6. **Cambios pequeños y reversibles.** Empiezo en modo lectura y no toco producción sin tu acuerdo.

`Ver alcance y límites completos` → /como-trabajo/#alcance-y-limites

**Trayectoria verificable:** Más de 10 años en gestión de TI y de proyectos de TI, con sitios publicados en el portafolio. `Ver proyectos` → /portafolio/

### 1.8 Para quién es y para quién no

**Titular:** ¿Es para ti?

**Es para ti si:**
- Tienes un producto o herramienta hecho con IA o no-code, con usuarios reales o a punto de tenerlos, y necesitas que aguante.
- Tienes una empresa con sistemas existentes (ERP, CRM, WordPress, bases de datos) y quieres conectar IA sin poner en riesgo tus datos.
- Eres una agencia creativa o de marketing y necesitas un responsable técnico senior para producción, seguridad y mantenimiento, en marca blanca.
- Quieres a una sola persona responsable, que explique en lenguaje de negocio lo que decide.

**No es para ti si:**
- Buscas la web más barata o una tarea suelta por hora.
- Quieres que solo escriba código sin involucrarme en cómo se despliega y se opera.
- Esperas una garantía absoluta de que nada fallará. Me comprometo con proceso, estándares y acuerdos de servicio definidos por escrito; nadie puede prometer cero fallos.
- Quieres un equipo grande con un gerente de cuenta. Trabajo directamente contigo.

**Agencias:** `Ver oferta para agencias` → /para-agencias/

### 1.9 Preguntas frecuentes (8)

**1. ¿Me vas a decir que reescriba todo?**
No por defecto. La Auditoría clasifica cada parte en tres caminos: remediar, reforzar o reconstruir. Reconstruyo solo lo que no tiene arreglo razonable, y te explico por qué con datos.

**2. ¿Qué significa "asumir la responsabilidad"?**
Significa que respondo por el resultado dentro de lo acordado: alcance, estándares de calidad y seguridad, tiempos de respuesta y entregables, todo por escrito. No significa prometer que nunca fallará nada ni asumir responsabilidad ilimitada. Los límites están en [Alcance y límites](/como-trabajo/#alcance-y-limites).

**3. ¿Trabajas con mi stack y con mi herramienta de IA?**
Sí, si puedo revisar el código y el entorno donde corre. Trabajo con WordPress, PHP, JavaScript, TypeScript, Python, Docker, Linux, Windows Server y AWS. El código puede venir de Cursor, Lovable, Bolt, v0, Replit, n8n o de un equipo humano: lo que importa es que pueda acceder al repositorio. Si tu stack queda fuera de lo que domino, te lo digo en la primera llamada.

**4. ¿Cuánto cuesta?**
La Auditoría tiene precio fijo según el tamaño del sistema, y te lo confirmo tras una llamada inicial. Blindaje, Despliegue Embebido y Operación Responsable se cotizan tras el diagnóstico. SEO cuesta US$700/mes, SEM US$600/mes y WEBSAFE US$650/mes.

**5. ¿Trabajas remoto o presencial?**
Remoto por defecto, con reuniones en tu horario. Si estás en República Dominicana y el proyecto lo justifica, podemos acordar sesiones presenciales.

**6. ¿Firmas un acuerdo de confidencialidad?**
Sí. Puedo firmar un NDA antes de ver tu código o tus datos. Si prefieres usar el tuyo, lo reviso.

**7. ¿Y si mi sistema ya está en producción con clientes?**
Es el caso más común. Empiezo en modo lectura, sin cambiar nada, para no arriesgar tu operación. Cualquier cambio posterior se hace de forma gradual y reversible.

**8. ¿Usas IA para trabajar?**
Sí, para acelerar. La uso con revisión, pruebas y controles de seguridad, y la gobierno yo. Tú recibes software que entiendo y puedo explicar.

**9. ¿Cómo reporto una emergencia en fin de semana?**
Llámame directamente al +1 (849) 201-9391. Los sábados, domingos y feriados las emergencias críticas se reportan únicamente por llamada, no por formulario, correo ni WhatsApp de texto. La primera respuesta en 1 hora o menos cuenta desde la llamada. Es un tiempo de inicio de atención, no de resolución.

### 1.10 CTA final

**Titular:** Si tu prototipo ya funciona, hagamos que también aguante.
**Texto:** Cuéntame qué construiste y dónde sientes el riesgo. Te respondo con el siguiente paso, sin compromiso.
**CTA principal:** `Solicitar Auditoría` → /contratar/
**CTA secundario:** `Escribirme por WhatsApp` → wa.me/message/CLY74P3LTSI7B1
**Microcopy:** Atiendo cada caso personalmente. Respuesta el mismo día hábil, normalmente en menos de 2 horas.
**Bloque agencias:** ¿Eres agencia creativa o de marketing? Sé tu responsable técnico de producción, seguridad y mantenimiento, en marca blanca. `Ver oferta para agencias` → /para-agencias/

#### Variantes A/B del CTA principal
- **CTA A (base):** `Solicitar Auditoría`
- **CTA B (más específico):** `Solicitar mi Auditoría de Producción`
- **CTA C (menor fricción):** `Revisar mi plataforma`
Microcopy B/C: "Cuéntame qué construiste. Sin compromiso."

---

## 2. SERVICIOS (página 560)

**H1:** Servicios de ingeniería de producción
**Intro:** Soy ingeniero responsable de producción. Convierto prototipos y sistemas hechos con IA en plataformas estables, seguras y listas para crecer. Estos son los cuatro paquetes con los que trabajo, en el orden en que suelen contratarse.

**Aviso de alcance:** Cada paquete define por escrito su alcance, entregables, tiempos y límites de responsabilidad. No vendo horas sueltas.

### 2.1 Auditoría de Producción
- **Para quién:** fundadores y pymes con un producto o herramienta hecho con IA o no-code, o con sistemas existentes donde se quiere integrar IA.
- **Problema:** no sabes qué riesgo tiene tu plataforma ni por dónde empezar a arreglarla.
- **Qué incluye:** revisión de código y repositorio, revisión de infraestructura y configuración, revisión de seguridad (OWASP Top 10 y OWASP Top 10 para LLM cuando aplica), revisión de pruebas, despliegue y monitoreo, y sesión de lectura de resultados.
- **Entregable:** informe con semáforos por pilar (estabilidad, seguridad, escalabilidad y operación), hallazgos priorizados por riesgo y plan de remediación de 30/60/90 días. El informe es tuyo, aunque no continúes conmigo.
- **Resultado:** sabes qué riesgo tiene tu sistema y qué hacer primero: remediar, reforzar o reconstruir.
- **Precio:** precio fijo según el tamaño del sistema, tras una llamada inicial.
- **CTA:** `Solicitar Auditoría` | variante: `Solicitar mi Auditoría de Producción`

### 2.2 Blindaje
- **Para quién:** quien ya hizo la Auditoría (conmigo o con otro) y necesita cerrar los riesgos antes de crecer, vender a clientes grandes o pasar una revisión.
- **Problema:** hay hallazgos críticos y altos, y nadie con el tiempo o la experiencia para corregirlos de forma segura.
- **Qué incluye:** remediación de hallazgos críticos y altos, gestión de secretos, autenticación y autorización, actualización de dependencias, respaldos con prueba de restauración y un pipeline con controles mínimos.
- **Entregable:** cambios aplicados en tu repositorio y entorno, más un informe de cierre con lo corregido y lo pendiente.
- **Resultado:** plataforma sin riesgos críticos conocidos al cierre, lista para clientes, inversores o una revisión externa.
- **Precio:** precio fijo tras diagnóstico.
- **CTA:** `Pedir Blindaje` | variante: `Cerrar mis riesgos críticos`

### 2.3 Despliegue Embebido
- **Para quién:** equipos y empresas que tienen un prototipo, un caso de uso de IA o una integración y necesitan llevarlo a producción con sus sistemas reales.
- **Problema:** el piloto funciona en el chat o en la demo, pero nadie lo ha integrado, asegurado ni puesto a operar.
- **Qué incluye:** trabajo dentro de tu entorno por ciclos acordados (referencia: de 4 a 12 semanas, según el objetivo), integración con tus sistemas, pruebas, decisiones de arquitectura documentadas, documentación y traspaso.
- **Entregable:** funcionalidad o producto en producción, con pruebas, documentación y sesión de traspaso a tu equipo.
- **Resultado:** algo que antes era un piloto, funcionando en producción, medido y transferible.
- **Ejemplos:** automatización de un proceso con IA; asistente de conocimiento conectado a tus documentos.
- **Precio:** a consultar. Se cotiza por ciclo con objetivos acordados, no por hora.
- **CTA:** `Hablar del despliegue` | variante: `Planificar mi despliegue`

### 2.4 Operación Responsable
- **Para quién:** clientes que ya tienen su plataforma en producción (con Blindaje o Despliegue) y agencias que necesitan un responsable técnico para los proyectos que entregan.
- **Problema:** cuando algo falla, nadie responde; y cuando crece, los costos y los riesgos crecen sin control.
- **Qué incluye:** monitoreo, atención de incidentes con los tiempos de primera respuesta de la sección [SLA](/como-trabajo/#sla), parches y actualizaciones, control de costos de nube y de modelos, informe mensual y mejoras acotadas.
- **Cobertura y tiempos de primera respuesta:**
  - **Crítica (caída o brecha):** atención 24/7, primera respuesta en 1 hora o menos.
  - **Emergencias en fin de semana: llámame directamente.** Sábados, domingos y feriados, las emergencias críticas se reportan solo por llamada al +1 (849) 201-9391 (no por formulario, correo ni WhatsApp de texto). La hora de primera respuesta cuenta desde la llamada.
  - **Alta:** primera respuesta en 4 horas.
  - **Media:** primera respuesta el mismo día hábil.
  - **Baja:** primera respuesta en 1 día hábil.
  - Lo no crítico se atiende en horario extendido: lunes a viernes de 8:00 a 20:00 y sábados de 9:00 a 13:00 (hora de República Dominicana).
  - Son tiempos de inicio de atención, no de resolución. Detalle y condiciones en el [SLA](/como-trabajo/#sla).
- **Entregable:** informe mensual y registro de incidentes y cambios.
- **Resultado:** alguien responde cuando algo falla, dentro de lo acordado, y el sistema crece sin sorpresas.
- **Precio:** a consultar. Mensualidad con cobertura definida.
- **CTA:** `Consultar Operación` | variante: `Cubrir mi operación`

### 2.5 Servicios secundarios: SEO, SEM y WEBSAFE

**Titular:** Para quien aún no sabe cómo empezar
**Texto:** Aunque la IA ya existe, no todos saben cómo aprovecharla o por dónde comenzar con su presencia digital. Estos tres servicios son para eso: tú me dices qué quieres lograr y yo me encargo.

| Servicio | Qué incluye | Precio | Botón |
|---|---|---|---|
| **SEO** | Auditoría, palabras clave, contenido, enlaces e informes | US$700/mes | `Cotizar SEO` |
| **SEM** | Campañas de pago en buscadores y redes; incluye US$150 de pauta | US$600/mes | `Cotizar SEM` |
| **WEBSAFE** | **Alerta y solución inmediata:** alerta 24/7, primera respuesta en 1 hora o menos ante incidentes críticos, contención y restauración prioritaria desde respaldos. **Emergencias en fin de semana: llámame directamente.** Además: mantenimiento, hasta 40 cambios al mes, WAF, CDN y protección DDoS | US$650/mes | `Cotizar WEBSAFE` |

Nota: con WEBSAFE sabes de inmediato cuando algo falla y empiezo a atenderlo en la primera hora. La atención inmediata no equivale a una solución instantánea ni a cero caídas: lo que hago es contener el problema y restaurar tu sitio de forma prioritaria. Sábados, domingos y feriados, las emergencias críticas se reportan por llamada al +1 (849) 201-9391 (no por formulario, correo ni WhatsApp de texto), y la hora de primera respuesta cuenta desde la llamada. Los tiempos son de primera respuesta (ver [SLA](/como-trabajo/#sla)). Si tu sitio ya está en producción y necesitas ir más allá del mantenimiento, **Operación Responsable** es el siguiente paso.

### 2.6 Cierre de la página
**Titular:** ¿No sabes cuál necesitas?
**Texto:** Empieza por la Auditoría de Producción. Te dirá qué sigue, con datos.
**CTA:** `Solicitar Auditoría` | variante: `Hablemos de tu caso`

---

## 3. SOBRE MÍ (página 420)

**H1:** Soy GeboArt.Dev, ingeniero responsable de producción
**Subtítulo:** Más de 10 años haciendo que la tecnología funcione para quienes dependen de ella.

**Bio:**

Soy dominicano y llevo más de diez años trabajando en tecnologías de la información como gestor de TI, gestor de proyectos de TI, asesor y proveedor de asistencia al usuario. Mi enfoque siempre ha sido el mismo: automatizar procesos para que el servicio sea más eficiente y que lo que construyo siga funcionando cuando el entusiasmo del lanzamiento pasa.

Empecé de niño, destrozando computadoras con Pentium 4 hasta los 14 años y descubriendo los sistemas operativos, la web y el HTML. El sistema educativo no me mostraba todo lo que necesitaba aprender, así que me volví autodidacta. Desde entonces aprendo y enseño sobre tecnología y desarrollo web.

Hoy trabajo como Forward Deployed Engineer, es decir, como ingeniero responsable de producción. Me integro en tu equipo y me hago cargo de que tu software, incluido el que hiciste con IA, funcione de forma estable, segura y preparada para crecer. Mi trayectoria en soporte, gestión de proyectos y operación de servicios me enseñó que el código es una parte pequeña del problema: lo difícil es que siga funcionando cuando llegan usuarios reales.

Uso herramientas de IA para acelerar mi trabajo, y siempre con revisión, pruebas y controles de seguridad. No presento casos de IA que no pueda mostrarte: lo que ves en este sitio es lo que puedo respaldar.

**Lo que hago, en una línea cada cosa:**
- Gestiono tecnología y proyectos con enfoque en servicio y automatización.
- Desarrollo y mantengo sitios y aplicaciones web (WordPress, PHP, JavaScript, TypeScript, Python, entre otros).
- Cuido la infraestructura y la seguridad (Linux, Windows Server, AWS, Docker, CI/CD, Sophos, Cloudflare, OpenVAS).
- Interés activo en Web 3.0 y tecnologías Fintech.

**Herramientas con las que trabajo:** Android Studio, Microsoft Office, Windows Server, Linux, AWS, WHM, Kanban, SonarLint y SonarQube, WordPress, Shopify, Joomla, PBX (Elastix, Issabel), Asana, Jira Service Manager y Power Automate.

**Trayectoria en resumen:** gestión de TI, gestión de proyectos de TI, asesoría y asistencia al usuario, más de 10 años. Sitios y aplicaciones web publicados en mi portafolio: `Ver proyectos` → /portafolio/

**Contacto:** teléfono y WhatsApp +1 (849) 201-9391, formulario en /contratar/ y agenda de llamada.

**Cómo trabajo:** hablo claro, documento lo que hago y te digo cuando algo no conviene, aunque eso signifique no venderte más trabajo.

**CTA:** `Solicitar Auditoría` | variante: `Hablemos de tu plataforma`

---

## 4. CONTRATAR (página 254)

**H1:** Solicitar una Auditoría de Producción
**Subtítulo:** Cuéntame qué construiste y dónde sientes el riesgo. Con eso te digo cuál es el siguiente paso.

**Intro:** Elige el canal que prefieras. No necesito acceso a tu código para esta primera conversación. Tampoco te comprometes a nada.

**Qué pasa después (3 pasos):**
1. Reviso tu respuesta y te contesto el mismo día hábil, normalmente en menos de 2 horas.
2. Te propongo una llamada corta para entender tu caso.
3. Si encaja, te envío el alcance y el precio fijo de la Auditoría. Si no encaja, te lo digo y, si puedo, te recomiendo una mejor opción.

### Formulario de calificación (NO se publica en esta iteración; decisión 6, H-16 fuera)

1. **Nombre** (obligatorio)
2. **Correo electrónico** (obligatorio)
3. **WhatsApp o teléfono** (opcional)
4. **Empresa o proyecto** (opcional)
5. **¿Cuál es tu rol?** Fundador o dueño · Responsable técnico (CTO o líder) · Gerente de operaciones · Agencia o freelance · Otro
6. **¿Cómo se construyó tu plataforma?** (selección múltiple) Cursor · Lovable · Bolt · v0 · Replit · n8n · Desarrollador o equipo propio · Otro · No lo sé
7. **¿Qué tecnologías o nube usa?** (texto libre; "No lo sé" es válido)
8. **Enlace al sitio o al repositorio** (opcional; "no compartas credenciales, solo el enlace")
9. **¿Ya tiene usuarios o clientes reales?** Sí, muchos · Sí, pocos · Está por lanzar · Todavía no
10. **¿Qué es lo que más te preocupa?** (hasta 2) Se cae o se rompe · Seguridad o datos · Nadie entiende el código · Costos de nube o de IA · Lentitud · Integrarlo con otros sistemas · Pasar una revisión de cliente o inversor · Otro
11. **¿Qué te llevó a escribir ahora?** (texto libre: un incidente, un cliente grande, una ronda de inversión, etc.)
12. **¿Qué tan urgente es?** Esta semana · Este mes · En 1 a 3 meses · Estoy explorando
13. **¿Qué te interesa?** Auditoría de Producción · Blindaje · Despliegue Embebido · Operación Responsable · SEO · SEM · WEBSAFE · No lo sé
14. **¿Tienes un presupuesto asignado?** Sí · No · No lo sé aún
15. **¿Cómo prefieres que te contacte?** Correo · WhatsApp · Llamada
16. **Casilla de consentimiento (obligatoria):** Acepto que uses estos datos para responderme, según la [Política de privacidad](/politica-de-privacidad/).

**Botón de envío (A):** `Enviar y solicitar Auditoría`
**Botón de envío (B):** `Contarle mi caso a GeboArt.Dev`
**Mensaje de éxito:** Recibido. Te escribo el mismo día hábil, normalmente en menos de 2 horas, para proponerte el siguiente paso.
**Mensaje de error:** No se pudo enviar. Revisa los campos marcados o escríbeme por WhatsApp.
**Errores de campo:** "Escribe un correo válido." · "Este campo es obligatorio."

**Nota sobre el plazo:** "Mismo día hábil" aplica a solicitudes recibidas en el horario extendido (lunes a viernes de 8:00 a 20:00, hora de República Dominicana). Las recibidas fuera de ese horario se responden al inicio del siguiente día hábil. Es un tiempo de primera respuesta, no de resolución.

**Aviso para clientes con servicio de operación:** Emergencias en fin de semana: llámame directamente al +1 (849) 201-9391. Este formulario no es el canal para emergencias.

**Otras vías (secundarias):**
- `Agendar una llamada` → Google Calendar (se mantiene el enlace actual)
- `Escribirme por WhatsApp` → wa.me/message/CLY74P3LTSI7B1
- Teléfono: +1 (849) 201-9391
- Correos: los dos actuales de la página (se conservan tal cual)

**Nota de confidencialidad:** Si lo necesitas, firmo un acuerdo de confidencialidad antes de ver tu código.

---

## 5. PÁGINA NUEVA: /forward-deployed-engineer/

**H1:** ¿Qué es un Forward Deployed Engineer?
**Subtítulo:** El ingeniero responsable de producción: quien se integra a tu equipo y responde por que tu software funcione.

**Intro:** Hoy cualquiera puede generar código con IA. Lo difícil empieza después: integrarlo con tus sistemas, asegurarlo, operarlo y hacerlo crecer. Ahí entra el Forward Deployed Engineer, o ingeniero responsable de producción.

### De dónde viene
El rol surgió en Palantir, a comienzos de la década de 2010, con ingenieros que trabajaban dentro de los entornos de sus clientes para construir y operar software sobre sus datos y sistemas reales. En los últimos años, empresas de IA como OpenAI y Anthropic han incorporado perfiles similares para llevar aplicaciones de IA del prototipo a producción con sus clientes. Fuente: [The Pragmatic Engineer, "What are Forward Deployed Engineers"](https://newsletter.pragmaticengineer.com/p/forward-deployed-engineers).

### Qué hace un FDE
- Se integra en tu operación: tu repositorio, tu nube, tus herramientas y tus reuniones.
- Entiende tu negocio y tus sistemas reales, no solo un documento de requisitos.
- Construye, integra y opera lo que lleva a producción.
- Es dueño del resultado: sistema funcionando, medido y documentado.

### FDE frente a otros modelos

| Modelo | Qué entrega | Hasta dónde llega |
|---|---|---|
| Freelance | Código o tareas | Termina en la entrega |
| Agencia | Un proyecto cerrado | La responsabilidad se reparte entre varios roles |
| Consultor de IA | Una recomendación | Rara vez implementa u opera |
| Generadores de IA y no-code | Un prototipo rápido | No se hacen responsables de producción |
| **Forward Deployed Engineer** | Un sistema funcionando | Se queda hasta que funciona, y puede operarlo después |

*Un freelance entrega código. Una agencia entrega un proyecto. Un consultor entrega una recomendación. Yo me quedo hasta que funciona.*

### Por qué importa con la IA
La IA abarata el prototipo, pero no resuelve por sí sola la seguridad, las pruebas, la operación ni los costos. Como señal de contexto, el informe de 2025 de Veracode encontró fallos de seguridad en el 45 % de las tareas de programación generadas por más de 100 modelos de lenguaje. Es una medición de un proveedor de herramientas de seguridad sobre tareas de prueba: [Veracode, 2025 GenAI Code Security Report](https://www.veracode.com/press-release/ai-generated-code-poses-major-security-risks-in-nearly-half-of-all-development-tasks-veracode-research-reveals/). Eso no significa evitar la IA. Significa usarla con alguien que responda por lo que sale a producción.

### Los tres pilares
**Estable:** funciona igual el día 1 y el día 300. **Segura:** datos y accesos protegidos desde el diseño. **Preparada para crecer:** escala sin reescribir ni disparar costos.

### Qué significa "asumir la responsabilidad"
Es un compromiso de proceso, estándares y servicio: lo que se hace, cómo se verifica y en cuánto tiempo se responde. Todo queda definido por escrito. No es una garantía absoluta de que nada fallará. Consulta [Alcance y límites](/como-trabajo/#alcance-y-limites).

### Cómo trabajo yo
Cuatro paquetes: Auditoría de Producción, Blindaje, Despliegue Embebido y Operación Responsable. `Ver servicios` → /servicios/

### Preguntas frecuentes de la página
1. **¿Un FDE es lo mismo que un desarrollador?** No. Un desarrollador entrega código; un FDE también responde por que ese código funcione, sea seguro y siga funcionando en producción.
2. **¿Es lo mismo que un ingeniero de sistemas embebidos?** No. "Embebido" aquí significa integrado en tu equipo, no relacionado con hardware.
3. **¿Necesito un FDE si ya tengo desarrolladores?** Depende. Si tu equipo ya sostiene producción, probablemente no. Si nadie es responsable de seguridad, operación y escala, probablemente sí.
4. **¿Es para empresas grandes?** No necesariamente. Trabajo con fundadores, pymes y agencias.

**CTA:** `Solicitar Auditoría` | variante: `Revisar mi plataforma`

---

## 5B. PÁGINA NUEVA: /como-trabajo/

**H1:** Cómo trabajo
**Subtítulo:** Un proceso con entregables en cada fase, estándares conocidos y límites escritos. Así sabes qué esperar antes de contratar.

### Mi proceso en cinco fases

| Fase | Qué hago | Qué recibes |
|---|---|---|
| 1. Diagnóstico | Reviso código, infraestructura y operación, en modo lectura | Mapa del sistema y lista de riesgos iniciales |
| 2. Plan priorizado | Ordeno por riesgo e impacto | Plan de 30/60/90 días con decisiones: remediar, reforzar o reconstruir |
| 3. Despliegue en tu entorno | Aplico cambios pequeños y revisables en tu repositorio y tu nube | Cambios con registro y rama de trabajo |
| 4. Verificación | Pruebas, revisión de seguridad y métricas | Evidencia de que lo prometido se cumple |
| 5. Traspaso u operación | Documento y transfiero, o paso a Operación Responsable | Documentación y sesión de traspaso, o acuerdo de servicio |

### Qué entiendo por "terminado"
Un trabajo está terminado cuando se cumple todo lo siguiente:
- Lo acordado en el alcance está hecho y verificado.
- Hay pruebas que pasan para lo que cambié.
- No quedan hallazgos críticos abiertos dentro del alcance, o están documentados con su decisión.
- Existe documentación suficiente para que otra persona pueda mantenerlo.
- Entregué un informe de cierre con lo corregido y lo pendiente.

### Estándares que sigo
- **OWASP Top 10** y **OWASP Top 10 para aplicaciones con LLM** como referencia de seguridad.
- **Decisiones de arquitectura documentadas (ADR)** para que se entienda el porqué de cada decisión.
- **Pruebas automatizadas y CI/CD** para que cada cambio se verifique antes de llegar a producción.
- **Principio de mínimo privilegio** para los accesos que me das.
- **Cambios reversibles:** cada cambio importante tiene un plan para deshacerlo.

### Comunicación
- Un solo interlocutor: yo.
- Resumen por escrito al cierre de cada fase.
- Canal acordado: correo, WhatsApp o el que use tu equipo.
- Respuesta a consultas generales el mismo día hábil, normalmente en menos de 2 horas, en el horario extendido. Los incidentes de un acuerdo de servicio siguen los tiempos del SLA.
- **Emergencias en fin de semana: llámame directamente** al +1 (849) 201-9391.

### Checklist pública: ¿tu app hecha con IA está lista para producción? {#checklist}

Úsala con o sin mí. Si respondes "no" o "no lo sé" a varios puntos, ahí está tu primer trabajo.

**Secretos y accesos**
- [ ] Ninguna clave, token o contraseña está dentro del código ni del historial del repositorio.
- [ ] Las claves se pueden rotar sin cambiar el código.
- [ ] Cada persona y cada servicio tiene solo los permisos que necesita.
- [ ] El inicio de sesión tiene protección contra intentos repetidos y, cuando aplica, verificación en dos pasos.

**Datos**
- [ ] Sabes qué datos personales guardas y dónde.
- [ ] Hay respaldos automáticos y has probado restaurar uno.
- [ ] Los datos viajan cifrados (HTTPS) y los sensibles se guardan protegidos.

**Código y dependencias**
- [ ] Alguien revisó el código que generó la IA antes de publicarlo.
- [ ] Las entradas de usuario se validan en el servidor (no solo en el navegador).
- [ ] Las dependencias están actualizadas y revisadas por vulnerabilidades conocidas.
- [ ] Si usas modelos de IA, revisaste los riesgos de OWASP para LLM (inyección de instrucciones, fuga de datos, uso excesivo de permisos).

**Operación**
- [ ] Existen entornos separados de desarrollo y producción.
- [ ] Hay pruebas automáticas para lo que no puede romperse.
- [ ] Un despliegue se puede deshacer.
- [ ] Hay monitoreo y alertas que llegan a una persona concreta.
- [ ] Sabes cuánto cuestan la nube y los modelos de IA, y tienes un límite de gasto.

**Documentación**
- [ ] Hay una guía para desplegar y restaurar el sistema.
- [ ] Más de una persona entiende cómo funciona.

### Extracto de informe de auditoría {#ejemplo-informe}

**Ejemplo ilustrativo. Datos ficticios. No corresponde a ningún cliente.**

> **Informe de Auditoría de Producción. Sistema: "Aplicación Ejemplo" (web con API y base de datos)**
>
> **Resumen por pilar**
> | Pilar | Semáforo | Comentario |
> |---|---|---|
> | Estabilidad | Amarillo | Sin pruebas automatizadas; despliegue manual |
> | Seguridad | Rojo | Claves de API dentro del repositorio; sin límite de intentos de inicio de sesión |
> | Escalabilidad | Amarillo | Consultas sin índices en las tablas de mayor uso |
> | Operación | Rojo | Sin monitoreo ni respaldos probados |
>
> **Hallazgo H-01 (Crítico): secretos en el repositorio**
> - **Evidencia:** archivo de configuración con credenciales de la base de datos en el historial.
> - **Riesgo:** quien acceda al repositorio puede acceder a los datos.
> - **Recomendación:** rotar las credenciales, moverlas a variables de entorno y limpiar el historial.
> - **Esfuerzo estimado:** bajo.
>
> **Hallazgo H-02 (Alto): sin respaldo probado**
> - **Evidencia:** existen copias, pero no hay registro de una restauración exitosa.
> - **Riesgo:** una pérdida de datos podría no ser recuperable.
> - **Recomendación:** automatizar respaldos y probar la restauración cada mes.
> - **Esfuerzo estimado:** medio.
>
> **Plan 30/60/90:** 30 días, cerrar H-01 y H-02; 60 días, pruebas automatizadas y monitoreo; 90 días, optimización de consultas y documentación de traspaso.
>
> **Decisión por componente:** API, remediar; base de datos, reforzar; panel de administración, reconstruir.

### Extracto de decisión de arquitectura (ADR) {#ejemplo-adr}

**Ejemplo ilustrativo. Datos ficticios. No corresponde a ningún cliente.**

> **ADR-003: Cola de tareas para el procesamiento de documentos con IA**
> - **Estado:** aceptada.
> - **Contexto:** el procesamiento de documentos con un modelo de IA tarda entre 10 y 40 segundos y hoy bloquea la petición del usuario; en horas de mayor uso se agotan las conexiones.
> - **Opciones consideradas:**
>   1. Mantener el procesamiento síncrono y aumentar el servidor. Es simple, pero el costo crece con cada usuario y el problema persiste.
>   2. Cola de tareas con procesamiento en segundo plano. Requiere más piezas, pero desacopla al usuario del tiempo de IA.
>   3. Servicio de terceros gestionado. Menos mantenimiento, pero depende de otro proveedor y de su costo.
> - **Decisión:** opción 2.
> - **Consecuencias:** el usuario recibe una respuesta inmediata y ve el estado del trabajo; se añade monitoreo de la cola y límite de gasto por usuario; el equipo debe aprender a operar la cola.
> - **Cómo se revisará:** si la cola supera el tiempo de espera acordado, se reevaluará la opción 3.

### Alcance y límites {#alcance-y-limites}

Esta sección explica qué cubro y qué no. Se complementa con el contrato o la propuesta de cada servicio, que prevalece en caso de diferencia.

**Alcance**
- Cada servicio se define por escrito antes de empezar: objetivos, entregables, plazos, accesos necesarios y qué queda fuera.
- Los cambios al alcance se acuerdan por escrito. No hago trabajo fuera de lo acordado sin tu aprobación.
- Necesito acceso a lo que se va a revisar. Si el acceso es parcial, el informe lo dirá.

**Qué incluye y qué no la Auditoría**
- Es una revisión de lo que puedo ver, en una fecha concreta. Reduce el riesgo; no lo elimina.
- No es una prueba de penetración completa, salvo que se contrate expresamente.
- No es una certificación de cumplimiento (por ejemplo, PCI DSS, SOC 2 o ISO 27001), ni una opinión legal.

**Exclusiones generales**
- No garantizo que un sistema no tendrá fallos, vulnerabilidades ni interrupciones.
- No respondo por fallos de proveedores externos (nube, pasarelas de pago, modelos de IA, DNS) fuera de mi control.
- No respondo por cambios hechos por terceros o por tu equipo después de mi entrega, ni por incumplir recomendaciones críticas que te hice por escrito.
- No respondo por daños derivados de accesos, datos o información incompletos o incorrectos que no me hayas proporcionado.
- No incluyo licencias, hosting ni servicios de terceros, salvo que se indique en la propuesta.
- No cubro lucro cesante ni daños indirectos.

**Límite de responsabilidad**
- Mi responsabilidad económica por un servicio se limita al monto que hayas pagado por ese servicio, salvo que la ley aplicable no permita ese límite.
- Ninguna parte es responsable por hechos de fuerza mayor.

**Entregables y propiedad**
- El informe y la documentación que te entrego son tuyos desde el pago correspondiente.
- Conservo mi know-how y mis herramientas generales. No reutilizo tu código ni tus datos para otros clientes.

### SLA de Operación Responsable y WEBSAFE {#sla}

Estos son los tiempos de **primera respuesta** (inicio de atención) que ofrezco a quien contrata Operación Responsable o WEBSAFE. Los tiempos exactos y su ámbito se ratifican por escrito en el acuerdo de cada cliente.

**Qué significa "primera respuesta":** es el momento en que confirmo que recibí el aviso y empiezo a atender el incidente (diagnóstico, contención o restauración). No es el tiempo en que el problema queda resuelto.

| Severidad | Qué significa | Cobertura | Primera respuesta |
|---|---|---|---|
| Crítica | Caída del servicio o brecha de seguridad confirmada o probable | 24/7, incluidos fines de semana y feriados | 1 hora o menos (desde el aviso por el canal que corresponda, ver abajo) |
| Alta | Una función importante falla, sin servicio caído | Horario extendido | 4 horas |
| Media | Falla parcial con alternativa | Horario extendido | El mismo día hábil |
| Baja | Consulta o mejora menor | Horario extendido | 1 día hábil |

#### Emergencias en fin de semana: llámame directamente

- **Cuándo:** sábados, domingos y feriados nacionales.
- **Cómo:** llamada telefónica al **+1 (849) 201-9391**. Es el único canal para reportar una emergencia crítica en esos días: no sirven el formulario, el correo ni WhatsApp de texto.
- **Plazo:** para incidentes críticos, la primera respuesta en 1 hora o menos **cuenta desde la llamada**.
- **Entre semana (lunes a viernes no feriados):** el aviso puede llegar por el canal acordado por escrito (alerta del monitoreo, WhatsApp o llamada). La hora cuenta desde que el aviso llega a ese canal.
- **Si no contesto de inmediato:** deja tu nombre, tu empresa y qué falla en el buzón de voz o vuelve a llamar; el plazo cuenta desde la primera llamada que quede registrada.

#### Condiciones generales

- **Horario extendido (lo no crítico):** lunes a viernes de 8:00 a 20:00 y sábados de 9:00 a 13:00, hora de República Dominicana.
- **Alta fuera del horario extendido:** el plazo de 4 horas cuenta desde que arranca el siguiente horario extendido, salvo que el incidente se reclasifique como crítico.
- **Cómo se mide:** desde que el aviso llega al canal que corresponde (ver arriba). Un aviso por un canal no válido puede tardar más.
- **Qué incluye la atención crítica:** alerta 24/7, respuesta inmediata, contención del problema (por ejemplo, aislar el componente afectado o bloquear un acceso) y restauración prioritaria desde respaldos o la última versión estable.
- **Requisitos del cliente:** accesos y alertas configurados y vigentes, respaldos activos y un contacto autorizado para aprobar cambios urgentes. Sin ellos, la primera respuesta se mantiene, pero la contención y restauración pueden demorar o no ser posibles.
- **Qué no promete el SLA:** tiempo de resolución, disponibilidad del sistema ni "cero caídas". Los tiempos de solución dependen de la causa, del estado de los respaldos y de terceros (nube, proveedores, modelos de IA).
- **Ausencias programadas:** te aviso con antelación y acordamos cómo cubrir ese periodo.
- **Informe mensual:** incidentes, tiempos de primera respuesta reales, cambios, estado de respaldos y parches, y costos de nube y de modelos.
- **Alcance:** aplica a los sistemas y componentes listados en el acuerdo. No cubre sistemas fuera del alcance ni incidentes causados por cambios no comunicados.

### Confidencialidad (NDA)

- Firmo un acuerdo de confidencialidad antes de ver tu código o tus datos. Si ya tienes un modelo, lo reviso.
- Trato tu información solo para el servicio contratado y la elimino o devuelvo al terminar, si así lo pides.
- Para publicar un proyecto en mi portafolio o como caso, necesito tu autorización por escrito. Sin ella, no publico nada.

### Preguntas frecuentes de la página
1. **¿Trabajas con mi equipo o en paralelo?** Con tu equipo: trabajo en tu repositorio y tus herramientas, con cambios revisables.
2. **¿Qué accesos necesito darte?** Los mínimos para el alcance acordado. Prefiero accesos de solo lectura al inicio y puedes revocarlos al terminar.
3. **¿Qué pasa si encuentras algo grave?** Te aviso de inmediato y por escrito, antes de continuar con el resto.
4. **¿"Primera respuesta en 1 hora" significa que se resuelve en 1 hora?** No. Significa que en una hora o menos empiezo a atender el incidente. La resolución depende de la causa.
5. **¿Cómo reporto una emergencia en fin de semana?** Llámame directamente al +1 (849) 201-9391. Sábados, domingos y feriados, las emergencias críticas se reportan solo por llamada: no sirven el formulario, el correo ni WhatsApp de texto. La primera respuesta en 1 hora o menos cuenta desde la llamada.

**CTA:** `Solicitar Auditoría` | variante: `Revisar mi plataforma`

---

## 5C. PÁGINA NUEVA: /para-agencias/

**H1:** Responsable técnico de producción para agencias, en marca blanca
**Subtítulo:** Tú te quedas con la relación con tu cliente. Yo me encargo de que lo que entregas funcione, sea seguro y siga funcionando.
**Eyebrow:** Para agencias creativas y de marketing

### El problema que veo en las agencias
- Entregas una web o una app y, semanas después, algo se rompe y tu equipo no tiene a quién acudir.
- Tu cliente final empieza a preguntar por seguridad, respaldos y mantenimiento, y tu agencia no tiene ingeniería senior propia.
- Algunos proyectos incluyen código hecho con IA que nadie ha revisado antes de publicarse.

### Qué hago por tu agencia
- **Revisión antes de entregar:** reviso lo que construyes (incluido el código generado con IA) antes de que llegue a tu cliente.
- **Seguridad y mantenimiento:** respaldos, actualizaciones, monitoreo y parches de los proyectos que entregas.
- **Atención de incidentes:** una sola persona a quien escribir cuando algo falla. Incidentes críticos con atención 24/7 y primera respuesta en 1 hora o menos, según el [SLA](/como-trabajo/#sla). Emergencias en fin de semana: llámame directamente.
- **Soporte técnico en reuniones:** si tu cliente necesita una explicación técnica, la preparo en lenguaje de negocio.

### Marca blanca: cómo funciona
- **Tu cliente te conoce a ti.** Trabajo bajo tu marca, sin mencionar la mía, salvo que tú lo decidas.
- **Comunicación a través de ti.** No contacto a tu cliente sin tu autorización.
- **Confidencialidad.** Firmo un NDA contigo y, si lo necesitas, uno que cubra a tu cliente final.
- **Sin competir contigo.** No ofrezco mis servicios a los clientes de tu agencia por mi cuenta.

### Cómo empezamos
1. **Conversación inicial.** Me cuentas qué entregas, con qué tecnologías y qué te preocupa.
2. **Auditoría de un proyecto.** Empezamos con un proyecto concreto, con entregable y precio fijo.
3. **Acuerdo de continuidad.** Si funciona, acordamos Operación Responsable para tus proyectos, con cobertura definida.

### Paquetes aplicables
| Paquete | Para qué lo usa una agencia |
|---|---|
| Auditoría de Producción | Revisar un proyecto antes de entregarlo o antes de renovar con un cliente |
| Blindaje | Cerrar riesgos antes de una revisión de seguridad del cliente final |
| Despliegue Embebido | Integrar una función compleja (por ejemplo, IA) en un proyecto |
| Operación Responsable | Mantenimiento y atención de incidentes de tus proyectos |

Las condiciones para agencias (volumen, cobertura y precios) se acuerdan por escrito. Aplican los mismos [límites y SLA](/como-trabajo/#alcance-y-limites).

### Preguntas frecuentes
1. **¿Haces diseño o producción creativa?** No. Me ocupo de la parte de ingeniería: producción, seguridad y mantenimiento.
2. **¿Puedes trabajar con WordPress, Elementor, Shopify o Joomla?** Sí. También con desarrollos a medida (PHP, JavaScript, TypeScript, Python).
3. **¿Qué pasa con la responsabilidad frente a mi cliente?** Mi responsabilidad es contigo, dentro del alcance y los límites escritos. Tú sigues siendo quien responde ante tu cliente final.
4. **¿Y si ya trabajo con otro técnico?** Puedo complementarlo o hacer una segunda revisión independiente.

**CTA principal:** `Hablar de mi agencia` | variante: `Solicitar una auditoría para un proyecto` → /contratar/
**Microcopy:** Cuéntame qué proyectos entregas. Respuesta el mismo día hábil, normalmente en menos de 2 horas.

---

## 6. SEO: metadatos para Yoast

Estos textos deben fijarse manualmente en Yoast. El sufijo del sitio lo añade la plantilla de Yoast. Longitudes por conteo manual; revisar el contador de Yoast.

| Página | Meta title (≤60) | Meta description (≤155) |
|---|---|---|
| Portada (168) | **Forward Deployed Engineer \| Ingeniero de producción** | **Convierto prototipos y sistemas hechos con IA en plataformas estables, seguras y listas para crecer. Ingeniero responsable de producción.** |
| Servicios (560) | **Auditoría, blindaje y operación de software hecho con IA** | **Cuatro paquetes: Auditoría de Producción, Blindaje, Despliegue Embebido y Operación Responsable. Además SEO, SEM y WEBSAFE.** |
| Sobre mí (420) | **GeboArt.Dev: ingeniero responsable de producción** | **Más de 10 años en TI, soporte y automatización. Llevo software, incluido el hecho con IA, a producción de forma estable y segura.** |
| Contratar (254) | **Solicitar Auditoría de Producción \| Contratar** | **Cuéntame qué construiste y dónde falla. Respondo con el siguiente paso para auditar tu plataforma. Sin compromiso.** |
| /forward-deployed-engineer/ | **¿Qué es un Forward Deployed Engineer? Guía en español** | **Un Forward Deployed Engineer es un ingeniero responsable de producción: se integra a tu equipo y lleva el software a producción.** |
| /como-trabajo/ | **Cómo trabajo: proceso, estándares y alcance** | **Diagnóstico, plan, despliegue, verificación y traspaso. Estándares OWASP, ADR y pruebas, con alcance y límites definidos por escrito.** |
| /para-agencias/ | **Responsable técnico en marca blanca para agencias** | **Si eres agencia creativa o de marketing, me encargo de producción, seguridad y mantenimiento de lo que entregas, en marca blanca.** |

Notas: palabra clave de la página FDE: "forward deployed engineer" e "ingeniero responsable de producción". Para el resto, palabras de dolor (auditoría de código IA, app hecha con IA segura). Slug de la página nueva: `/forward-deployed-engineer/`.

---

## 7. Erratas y correcciones del inventario

Texto y ortografía:
1. "SErvicios" (portada) → "Servicios".
2. "SOBRE gebaort.dev" → "Sobre mí" (typo "gebaort" y marca incorrecta).
3. "Sobre mi" (título de página, menú) → "Sobre mí".
4. "Contactame" (botón de portada) → "Contáctame" (el botón se elimina en el nuevo hero).
5. "¿Eres Agencia Creativa o DE Marketing?" → "¿Eres agencia creativa o de marketing?".
6. "ELIJA COMO QUIERE COMUNICARSE" (Contratar) → "Elige cómo quieres comunicarte".
7. "Conozca de mis inicios" → "Conoce mis inicios".
8. Mezcla de "usted" ("Su éxito", "Descubra", "Elija") con "tú" → unificar en tú.
9. Voz plural ("Lo que hacemos", "Nuestros servicios", "nosotros", "Nuestro equipo de expertos", "Inicia tu proyecto con nosotros") → primera persona del singular.
10. "Proyectos realizados" / "…los proyectos más recientes y creativos sin confidencialidad." → "Proyectos que puedo mostrar públicamente".
11. "Evitando gastos innecesarios, aplicando mantenimientos preventivos." (sin sujeto) → oración completa.
12. "Orgullosas colaboraciones con / Empresas y Profesionales" → "Proyectos en los que he trabajado" (solo proyectos del portafolio, sin nombres de personas, sin implicar respaldo).
13. Mayúsculas de "GRANDES PROYECTOS", "CONTRATAR", "COTIZAR", "OBTENER" → capitalización normal.
14. Eslogan "Transformamos tus ideas en tecnología efectiva y rentable." → "Ingeniero responsable de producción para software hecho con IA."
15. Metadescripción de Yoast ("Nuestro equipo de expertos…") → la de la sección 6.

Contenido y coherencia:
16. **Precios en WhatsApp** (SEO US$600, SEM US$500, Mantenimiento US$350) no coinciden con la web (SEO US$700, SEM US$600, WEBSAFE US$650). Corregir los mensajes prellenados; valen los precios de la web (decisión del dueño). El mensaje de WEBSAFE debe usar el nuevo nombre "Alerta y solución inmediata".
17. **"ISO 27001"** en WEBSAFE: retirado; no hay certificación documentada.
18. "SEM US$600/Ads (incluye US$150 de pauta)" → "US$600/mes, incluye US$150 de pauta".
19. URL del portafolio con carácter invisible U+200B → eliminar.
20. Botón "Descargar CV" (apunta a geboart.github.io): se retira del hero. El CV puede quedar como enlace secundario en Sobre mí si el dueño lo desea.
21. Barras de progreso de lenguajes en Sobre mí → sustituir por lista de herramientas.
22. "Proyectos" (título) frente a "Portafolio" (etiqueta) y anclas `/#sobre-mi`, `/#servicios` → coherencia de nombres y enlaces.
23. Tarjeta de contacto en Sobre mí con nombre propio → retirar el nombre; dejar solo la marca GeboArt.Dev.
24. Nombres de personas en la sección de colaboraciones de la portada → retirar.

No se incluye el blog: no se toca.

---

## 8. Plan de pruebas A/B (resumen)

| Elemento | A | B | C |
|---|---|---|---|
| Hero (H1 y subtítulo) | Frase 1 como H1; frase 2 como subtítulo | Frase 2 como H1; frase 1 como subtítulo | n/a |
| Eyebrow | "Forward Deployed Engineer · ingeniero responsable de producción" | "Ingeniero responsable de producción · Forward Deployed Engineer" | n/a |
| CTA principal | Solicitar Auditoría | Solicitar mi Auditoría de Producción | Revisar mi plataforma |
| Envío del formulario | Enviar y solicitar Auditoría | Contarle mi caso a GeboArt.Dev | n/a |
| CTA /para-agencias/ | Hablar de mi agencia | Solicitar una auditoría para un proyecto | n/a |
| Asunto de correo de confirmación | "Recibí tu solicitud de Auditoría" | "Tu solicitud: siguiente paso" | n/a |

Métrica: CVR de visita a solicitud de auditoría; sin umbrales hasta tener 30 días de línea base. Una variable a la vez.
Correo de confirmación (cuerpo): "Hola, {nombre}. Recibí tu solicitud. Voy a revisarla y te escribo hoy mismo, dentro del horario hábil, con el siguiente paso. Si es urgente, escríbeme por WhatsApp. GeboArt.Dev."

---

## 9. Supuestos para confirmar por el dueño (interno, no se publica)

**Confirmados por el dueño (2026-11-29):** 3 (proyectos reales del portafolio y su descripción), 4 (checklist OWASP), 5 (informe de muestra), 7 (el informe es del cliente), 8 (texto de SEO, SEM y WEBSAFE), 10 (lista de 11 sitios, sin personas), 11 (compromisos en vez de testimonios) y 12 (copys de /como-trabajo/ y /para-agencias/).
**Pendiente:** 9 (correos). Por ahora se conservan los dos correos actuales tal cual.

**Cambios de la v2.1 pedidos por el dueño**
- **SLA de Operación Responsable (y WEBSAFE):** crítica (caída o brecha) 24/7 con primera respuesta en 1 hora o menos; alta en 4 horas; media el mismo día hábil; baja en 1 día hábil. Horario extendido para lo no crítico: lunes a viernes 8:00 a 20:00 y sábados 9:00 a 13:00 (hora RD). Es un solo nivel; si prefieres dos niveles (Estándar y Prioritario), se puede dividir sin cambiar el texto base.
- **Respuesta a formularios y mensajes:** el mismo día hábil, normalmente en menos de 2 horas (dentro del horario extendido; fuera de él, al inicio del siguiente día hábil).
- **WEBSAFE:** "Alerta y solución inmediata" = alerta 24/7, primera respuesta en 1 hora o menos ante críticos, contención y restauración prioritaria desde respaldos. Sin "100 %" ni "cero caídas"; aviso en la tabla y en el SLA.
- **Reglas de integridad aplicadas:** los tiempos son de "primera respuesta" o "inicio de atención", nunca de resolución; el SLA completo y su alcance viven en /como-trabajo/#sla.

**Cambio de la v2.2 pedido por el dueño**
- **Emergencias en fin de semana:** sábados, domingos y feriados, el canal para reportar una emergencia crítica es una llamada al +1 (849) 201-9391. No sirven formulario, correo ni WhatsApp de texto. La hora de primera respuesta cuenta desde la llamada. Aplicado en: SLA (/como-trabajo/), WEBSAFE (portada y servicios), Operación Responsable (servicios), FAQ (portada y /como-trabajo/), /contratar/ (aviso), comunicación y /para-agencias/.
- **Supuestos que añadí y debes confirmar:** (a) entre semana el aviso puede llegar por el canal acordado por escrito (alerta, WhatsApp o llamada); (b) si no contestas de inmediato, el plazo cuenta desde la primera llamada registrada y se invita a dejar mensaje de voz; (c) las alertas automáticas del monitoreo en fin de semana no inician el reloj del SLA, aunque puedas actuar por iniciativa propia; (d) "feriados" son los feriados nacionales de República Dominicana.
- **Riesgo:** tener un solo teléfono como canal único de emergencia exige que el móvil esté siempre encendido, con buen servicio y notificaciones de llamada que despierten. Considera un número de guardia dedicado y un buzón de voz con instrucciones.

**Riesgos y valores a revisar (el dueño debe confirmarlos antes de publicar)**
- Una sola persona sosteniendo guardia 24/7 con 1 hora de primera respuesta es un compromiso exigente. Confirma que puedes cumplirlo (canal de alerta con notificación a tu teléfono, suplente o plan para vacaciones y enfermedad). Si no, usa dos niveles: Estándar (crítica en 4 horas hábiles, sin 24/7) y Prioritario (24/7, 1 hora, con cargo adicional).
- La mensualidad de Operación Responsable y WEBSAFE (US$650) debe cubrir el costo de la guardia 24/7. Revisa el precio o limita la guardia a un número de incidentes críticos al mes.
- Los incidentes críticos fuera de horario cuentan con la primera respuesta de 1 hora aun en feriados; confirma que lo aceptas.
- El horario extendido (lunes a viernes 8:00 a 20:00, sábados 9:00 a 13:00) es una propuesta mía; ajústalo.
- "Normalmente en menos de 2 horas" para formularios es una expectativa, no un compromiso. Confirma que es cierta en tu operación real; si no, usa "el mismo día hábil" solo.
- Límite de responsabilidad igual al monto pagado, exclusiones y SLA: revisión legal recomendada antes de publicar. No afirmo que tengas seguro profesional.

**Valores heredados de la v2.0 que siguen vigentes**
- Modalidad: remoto por defecto, presencial en RD por acuerdo. Ciclos de Despliegue de 4 a 12 semanas.
- NDA estándar o revisión del NDA del cliente. Sin precio "desde" para la Auditoría. SEM = US$600/mes con US$150 de pauta.
- Marca pública solo GeboArt.Dev. Uso de IA con revisión (no se afirman casos de IA ni agentes). Sin certificaciones, timeline ni foto.
- Teléfono +1 (849) 201-9391. Origen del FDE citado con The Pragmatic Engineer. Cifra de Veracode citada con enlace.
- "13 sitios" en el portafolio (tomado del inventario): verifica el número. CV (geboart.github.io) fuera del hero: dime si quieres un enlace secundario en Sobre mí.
- Compromiso de /para-agencias/ de no competir con los clientes de la agencia: debes aceptarlo explícitamente.

**Mapeo de los 27 marcadores originales**
1 dato de seguridad (Veracode, con enlace); 2 Core Web Vitals (retirado); 3 y 9 casos (proyectos reales y escenarios ilustrativos); 4 checklist; 5 y 6 muestras (informe y ADR, ficticios); 7 informe del cliente; 8 SEO/SEM/WEBSAFE; 10 colaboraciones; 11 testimonios; 12 páginas nuevas; 13 cupos (eliminados); 14 límites legales; 15 stacks; 16 modalidad; 17 NDA; 18 ciclos; 19 SLA (actualizado en v2.1 y v2.2); 20 precio "desde" (no se publica); 21 marca; 22 experiencia con IA; 23 timeline y certificaciones; 24 foto y contacto; 25 plazo de respuesta (actualizado en v2.1); 26 origen del FDE; 27 CV.

---

## 10. Plantilla para pedir testimonios a clientes reales (interno, no se publica)

**Asunto:** ¿Me ayudas con un testimonio breve?

Hola, {nombre}:

Gracias por haber trabajado conmigo en {proyecto}. Estoy actualizando mi sitio y quiero incluir la experiencia de personas con las que he trabajado. ¿Me regalas unos minutos para responder estas preguntas?

1. ¿Qué problema tenías cuando me contactaste?
2. ¿Qué hicimos juntos y cómo fue trabajar conmigo?
3. ¿Qué cambió después (si puedes, con un dato real que puedas compartir)?
4. ¿Qué le dirías a alguien que dude en contratarme?

Para publicarlo necesito tu autorización por escrito. Marca lo que prefieras:
- [ ] Puedes publicar mi nombre y cargo.
- [ ] Puedes publicar mi empresa y su logo.
- [ ] Prefiero que sea anónimo (por ejemplo, "Fundadora de una startup de salud").
- [ ] Puedo revisar el texto final antes de que se publique.

Puedes retirar tu autorización en cualquier momento escribiéndome.

Gracias,
GeboArt.Dev

Reglas de uso: publicar solo textos aprobados por escrito, sin editar el sentido, sin añadir cifras que la persona no haya dado, y conservar el correo de autorización.

[[Proyectos/GeboArtDev/GeboArtDev]]
