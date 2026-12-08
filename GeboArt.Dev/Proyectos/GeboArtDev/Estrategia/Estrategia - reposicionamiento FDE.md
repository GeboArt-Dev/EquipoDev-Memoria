---
tipo: estrategia
proyecto: GeboArtDev
estado: borrador-para-aprobacion
fecha: 2026-11-28
etapa_tete360: DISEÑAR (con insumos de DESCUBRIR)
autor: strategy-consultant
tags: [GeboArtDev, estrategia]
---

# Estrategia: reposicionamiento de GeboArt Dev como Forward Deployed Engineer (FDE)

Enlace al índice: [[Proyectos/GeboArtDev/GeboArtDev]]
Insumo de inventario: [[GeboArt.Dev/Proyectos/GeboArtDev/Contexto/Contexto - 2026-11-28 - inventario sitio para reposicionamiento FDE|Inventario del sitio (2026-11-28)]]

## 0. Diagnóstico de partida y grounding

**Diagnóstico:** el sitio actual se presenta como agencia o freelance de diseño web. Habla en plural ("Lo que hacemos", "Nuestro equipo de expertos"), abre con un "¡Hola! Soy GeboArt.Dev" en código C++, y ofrece seis servicios más SEO, SEM y WEBSAFE sin un comprador ni un resultado priorizado. No hay IA, casos de estudio ni métricas [Seguro, inventario]. El reposicionamiento FDE pasa de "hacemos muchas cosas técnicas" a "yo me hago responsable de que tu software, incluido el hecho con IA, funcione en producción de forma segura".

Memoria que consulté:
- [Seguro] `Perfil-Cliente.md` (2026-10-30): 8 ejes en Amarillo por evidencia incompleta. Faltan tráfico, CAC, ROAS, LTV, presupuesto, margen y capacidad. `plataformas_acordadas` no está definido. Sigue vigente el plan Starter provisional.
- [Seguro] `Contexto - 2026-10-31 - modernizacion oferta IA`: más de 10 años en TI y automatización de procesos declarada. Ese documento prohibió presentar experiencia en IA sin casos verificables. **Esta estrategia hereda esa restricción.**
- [Seguro] `Contexto - 2026-11-28 - inventario sitio`: lo incorporé completo. El mapeo página por página está en la sección 5.4.
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md`: solo contiene HV-FE-001 (técnica, frontend Baseline). Ninguna hipótesis comercial fallida choca con el ángulo FDE, así que no descarto alternativas por memoria. HV-FE-001 se aplica al rediseño (LCP < 2.5 s, INP < 150 ms): el propio sitio es evidencia del pilar "estable".

Relación con la propuesta del 2026-10-31: FDE **no la reemplaza, la reencuadra**. Automatización e IA pasan a ser *tipos de despliegue* dentro del enfoque FDE.

Mercado: [Seguro] el titular es dominicano, usa teléfono +1 (849), tiene clientes y colaboradores en República Dominicana (Andamios Dominicanos, KOMFORK RD, Gilc.do, OftalmologiaRD, We Media RD) y precios en USD. [Probable] El mercado inicial es República Dominicana y LATAM/hispanos de EE. UU. en español, con el inglés como extensión vía GTranslate o versión propia.

## 1. Definición FDE adaptada a GeboArt Dev

### 1.1 Qué es el rol en el mercado (anclaje)
- [Seguro] El modelo nace en Palantir. Un ingeniero de software trabaja dentro del entorno del cliente, construye y opera software de producción sobre sus datos y sistemas reales, y es dueño del resultado, no solo del código.
- [Seguro] Los laboratorios de IA lo adoptaron entre 2025 y 2026. OpenAI montó un equipo FDE en 2025. Las vacantes de Anthropic describen FDEs que se integran con clientes estratégicos para llevar agentes y aplicaciones de IA del prototipo al despliegue en producción, con patrones reutilizables. Databricks, ElevenLabs, IBM y Rackspace lo usan como modelo de entrega.
- [Probable] El rol existe por la brecha entre piloto y producción. La IA abarata el prototipo, pero integrar, asegurar, operar y escalar sigue siendo difícil. (Las cifras de "el X % de proyectos de IA no llega a producción" vienen de proveedores; no las uso como dato duro.)
- [Seguro] Las investigaciones sobre código generado por IA (Veracode 2025 vía CSA, Escape.tech, Georgia Tech Vibe Security Radar) reportan tasas altas de fallos de seguridad, secretos expuestos y CVEs atribuibles. Las cifras varían según la metodología y parte proviene de vendedores de herramientas. En el sitio se usan como contexto citado, nunca como promesa.

### 1.2 Definición propia (para el sitio)
> **Un Forward Deployed Engineer es un ingeniero de software senior que se integra en tu operación, entiende tu negocio y tus sistemas reales, y se hace responsable de llevar el software (incluido el generado con IA) a producción de forma estable, segura y preparada para crecer.**

En GeboArt Dev esto significa:
1. **Desplegado:** trabajo dentro de tu contexto (repositorio, nube, herramientas, reuniones), no desde un brief aislado.
2. **Dueño del resultado:** el entregable es "sistema funcionando, medido y documentado", no "código entregado".
3. **Puente negocio-técnica:** traduzco el problema operativo a decisiones técnicas y las explico en lenguaje de negocio. Los más de 10 años como gestor de TI y de proyectos [Seguro, Sobre mí] respaldan este punto.
4. **Criterio sobre la IA:** uso IA para acelerar y la gobierno con revisión, pruebas, seguridad y observabilidad.

### 1.3 Diferenciación

| Modelo | Qué vende | Qué cobra | Responsabilidad sobre producción | Diferencia FDE GeboArt Dev |
|---|---|---|---|---|
| Freelance dev | Horas o tareas | Por hora o por entrega | Termina en la entrega | FDE cobra por resultado operativo y se queda hasta que funciona y se mide |
| Agencia | Proyectos cerrados, equipo rotativo | Proyecto o retainer | Diluida entre roles; el senior vende y el junior ejecuta | Un solo responsable senior: quien diagnostica es quien ejecuta |
| Consultor IA | Estrategia, casos de uso, presentaciones | Honorarios | Rara vez implementa u opera | FDE implementa, integra con sistemas reales y responde por seguridad y operación |
| Generadores IA o no-code | Velocidad de prototipo | Suscripción | Ninguna | FDE convierte ese prototipo en plataforma |

Frase de contraste: *"Un freelance entrega código. Una agencia entrega un proyecto. Un consultor entrega una recomendación. Yo me quedo hasta que funciona."*

**Implicación directa:** el sitio pasa de la voz plural de agencia a la **primera persona singular**. El ancla ("me pagas") lo exige, y el inventario muestra que hoy la voz es plural.

## 2. Cliente ideal (ICP) y dolores

[Especulando] Ningún segmento está validado con demanda ni margen. Abajo van en orden de encaje con el mensaje ancla.

### ICP-1 (prioritario): fundador o pyme con producto o herramienta hecho con IA o no-code
- Perfil: startup temprana, pyme digital o emprendedor con MVP construido con Cursor, Lovable, Bolt, v0, Replit, n8n o desarrollo junior, con usuarios reales o próximos.
- Disparadores: primer cliente grande, ronda o due diligence, incidente (caída, fuga, factura de nube), cambios que nadie se atreve a tocar.
- Dolores: "funciona en demo, se rompe con usuarios reales"; deuda técnica (nadie entiende el código y cada cambio rompe otra cosa); seguridad desconocida (claves en el código, autenticación débil, datos expuestos, sin backups); sin tests, CI/CD, entornos ni monitoreo; costos de nube o de API de modelos sin control.
- Objeciones: "ya funciona, ¿para qué pagar?", "me dirán que lo reescriba todo", "es caro".
- Motivadores: dormir tranquilo, pasar una revisión técnica de inversor o cliente, contratar equipo sobre una base sana.

### ICP-2: empresa de servicios o pyme con sistemas existentes que quiere integrar IA
- Perfil: empresa con ERP, CRM, WordPress, bases de datos o procesos manuales que quiere IA conectada a sus sistemas reales. Hereda el segmento del 2026-10-31. La experiencia en Windows Server, PBX, Jira Service Manager y Power Automate [Seguro, Sobre mí] da credibilidad aquí.
- Dolores: pilotos de IA que no salen del chat, integración con sistemas legados, permisos y privacidad de datos, falta de responsable técnico interno.
- Objeción: "no sabemos si la IA sirve para nosotros". Motivador: ahorro operativo medible con riesgo controlado.

### ICP-3: agencias creativas o de marketing (canal partner)
- Perfil: agencias que venden webs o apps y necesitan un responsable técnico senior de marca blanca para producción, seguridad y mantenimiento. [Seguro] Ya existen colaboraciones (Téte Creativa, Anlogic, Creative Empire Corp, We Media RD) y la portada cierra hoy con "¿Eres Agencia Creativa o de Marketing?".
- Dolores: entregan proyectos que luego fallan, sin ingeniería senior propia, y el cliente final exige seguridad.
- [Probable] Es el canal de menor CAC por relaciones existentes. Hay que validarlo con datos del dueño.

**Se excluye explícitamente:** quien busca "la web más barata" o tareas sueltas por hora. El mensaje "no me pagas por programar" filtra a propósito.

## 3. Propuesta de valor (UVP) y pilares

### 3.1 Mensaje ancla (errata corregida)
> **Cualquiera puede generar código con IA. Pocos pueden convertirlo en una plataforma estable, segura y preparada para crecer.**
> **No me pagas por programar. Me pagas por asumir la responsabilidad de que funcione de forma segura para todos.**

### 3.2 UVP (hero, eslogan y meta descripción)
> **Convierto prototipos y sistemas hechos con IA en plataformas estables, seguras y listas para crecer. Me integro a tu equipo como ingeniero responsable de producción.**

Nuevo eslogan del sitio (sustituye "Transformamos tus ideas en tecnología efectiva y rentable."): *"Ingeniero responsable de producción para software hecho con IA."*

### 3.3 Tres pilares y la evidencia que el sitio debe mostrar

| Pilar | Promesa | Qué se hace | Evidencias que debe mostrar el sitio |
|---|---|---|---|
| **Estable** | Funciona igual el día 1 y el día 300 | Tests, CI/CD, entornos, refactor dirigido, monitoreo, runbooks | Caso antes/después (tiempo de despliegue, incidentes, cobertura de tests); pipeline o dashboard anonimizado; el propio sitio con Core Web Vitals en verde (HV-FE-001); herramientas reales ya declaradas (CI/CD, Docker, SonarQube) |
| **Segura** | Datos y accesos protegidos por diseño | Revisión de código IA, gestión de secretos, auth y autorización, dependencias, OWASP Top 10 y OWASP LLM Top 10, backups | Informe de auditoría de muestra anonimizado, checklist pública, metodología OWASP declarada, stack de seguridad ya declarado (Sophos, Cloudflare, OpenVAS), tipos de hallazgo frecuentes |
| **Preparada para crecer** | Escala sin reescribir ni disparar costos | Arquitectura, ADR, observabilidad, control de costos de nube y modelos, documentación de traspaso | ADR de ejemplo, diagrama antes/después, nota sobre costo por usuario o tarea, experiencia AWS declarada |

Prueba transversal de "responsabilidad": proceso documentado con entregables por fase, DoD pública, testimonios que hablen de confianza y continuidad, más de 10 años de trayectoria, 13 sitios en portafolio y colaboraciones con agencias [Seguro].

**Regla de honestidad (bloqueante):** no se publica ningún caso, métrica ni logo sin autorización y datos reales. Mientras no haya casos FDE con IA, se usan casos de la trayectoria (integración, soporte, mantenimiento, WEBSAFE) etiquetados por pilar, más contenido de método.

**Regla de coherencia (bloqueante):** un sitio que vende "estable y seguro" no puede publicar precios contradictorios (WhatsApp vs. página), typos ("SErvicios", "gebaort.dev"), URLs con caracteres invisibles ni miles de entradas autopublicadas. Ver 5.4.

## 4. Oferta productizada FDE

[Especulando] Los alcances son borradores. Los precios no se fijan hasta conocer margen, capacidad y ticket (ver Preguntas Abiertas). Recomiendo publicar **"desde"** o **"precio cerrado tras diagnóstico"**, nunca tarifa por hora, porque la tarifa horaria contradice el ancla.

| # | Servicio | Para quién | Entregable | Resultado para el cliente | Modelo de cobro sugerido |
|---|---|---|---|---|---|
| 1 | **Auditoría de Producción** (diagnóstico de código y plataforma hecha con IA) | ICP-1, ICP-2 | Informe con semáforos por pilar (estabilidad, seguridad, escalabilidad, operación), hallazgos priorizados por riesgo, plan de remediación de 30/60/90 días y sesión de lectura | Saber qué riesgo tiene el sistema y qué hacer primero: remediar, reforzar o reconstruir | Precio fijo por tamaño del sistema; producto de entrada |
| 2 | **Blindaje** (hardening y seguridad) | ICP-1 tras la auditoría | Remediación de hallazgos críticos y altos, secretos, auth, dependencias, backups probados, pipeline con controles mínimos, informe de cierre | Plataforma sin riesgos críticos conocidos, lista para clientes, inversores o auditoría externa | Precio fijo por alcance definido en la auditoría |
| 3 | **Despliegue Embebido** (FDE en tu equipo) | ICP-1, ICP-2, ICP-3 | Ciclos de 4 a 12 semanas para llevar un prototipo o caso de uso IA a producción, integrado con sistemas reales, con ADR, tests, documentación y traspaso | Funcionalidad o producto en producción, medido y transferible al equipo interno | Por ciclo con objetivos acordados, no por hora |
| 4 | **Operación Responsable** (escalado y continuidad) | Clientes de 2 o 3; agencias (ICP-3) | Monitoreo, respuesta a incidentes con SLA acordado, parches, control de costos de nube y modelos, informe mensual y mejoras acotadas | Alguien responde cuando algo falla y el sistema crece sin sorpresas | Mensualidad con cobertura definida (recurrencia y LTV) |

Embudo: **1 (entrada, bajo riesgo) → 2 o 3 (proyecto) → 4 (recurrencia)**. La auditoría genera el alcance con datos, sin cifras mágicas.

Encaje con la oferta actual [Seguro, inventario]:
- **WEBSAFE (US$650/mes visible)** es el antecedente natural de *Operación Responsable*. Se reformula; no hace falta inventarlo de cero. Hay que confirmar el precio real, porque WhatsApp dice US$350, y validar la afirmación "ISO 27001": si no hay certificación propia o del proveedor documentada, se retira (riesgo reputacional en un posicionamiento de seguridad).
- **Asesoría** evoluciona a *Auditoría de Producción*; **Mesa de ayuda** se integra en *Operación Responsable*.
- **Automatización de un proceso** y **Asistente de conocimiento** (2026-10-31) quedan como ejemplos dentro de *Despliegue Embebido*.
- **SEO, SEM, Blockchain, UI/UX suelto y Diseño web**: [Probable] salen de la portada. Diseño web puede quedar como capacidad para agencias (ICP-3). SEO y SEM no encajan con FDE: se decide con datos de margen si quedan en una página secundaria o se retiran.

## 5. Arquitectura de mensajes del sitio

### 5.1 Portada, sección por sección
1. **Hero**: eyebrow *"Forward Deployed Engineer · Ingeniería de producción para software hecho con IA"*. H1: *"Cualquiera puede generar código con IA. Pocos pueden convertirlo en una plataforma estable, segura y preparada para crecer."* Subtítulo: *"No me pagas por programar. Me pagas por asumir la responsabilidad de que funcione de forma segura para todos."* CTA primario: **Solicitar Auditoría de Producción**. CTA secundario: *Ver cómo trabajo*. Microprueba: "+10 años llevando tecnología a producción". Se recomienda retirar el efecto de código C++ "¡Hola! Soy GeboArt.Dev" y, si se quiere un guiño técnico, usar un fragmento de terminal o pipeline (por ejemplo, `tests: passed · security: 0 critical · deploy: ok`) que refuerce el pilar.
2. **Problema** ("El prototipo funcionó. ¿Y ahora?"): 3 o 4 síntomas del ICP-1 y un dato de contexto citado sobre la seguridad del código IA.
3. **Enfoque FDE** ("Qué es un Forward Deployed Engineer"): definición de 1.2 y frase de contraste.
4. **Tres pilares**: Estable, Segura y Preparada para crecer, cada uno con promesa, qué hago y prueba.
5. **Servicios**: 4 tarjetas con resultado, entregable y "desde" o "precio tras diagnóstico".
6. **Proceso** (5 pasos, evolución del actual Análisis, Diseño, Ejecución, Documentación): Diagnóstico → Plan priorizado → Despliegue en tu entorno → Verificación (tests, seguridad, métricas) → Traspaso u operación.
7. **Prueba social y casos**: 3 casos del portafolio con formato problema / intervención / resultado; logos de colaboraciones con autorización; testimonios.
8. **Para quién es (y para quién no)**: los tres ICP y la exclusión explícita.
9. **FAQ de objeciones**: "¿Me dirás que lo reescriba todo?", "¿Trabajas con mi stack o herramienta IA?", "¿Qué significa asumir la responsabilidad?" (alcance contractual), "¿Remoto o presencial?", "¿NDA?".
10. **CTA final**: ancla corta, formulario breve (URL o repositorio opcional, stack, síntoma, urgencia) y agenda. WhatsApp como secundario. Se conserva el bloque para agencias, reescrito como enlace a `/para-agencias/`.

### 5.2 Páginas necesarias
- `/forward-deployed-engineer/`: página pilar explicativa (SEO informacional y educación del mercado).
- `/servicios/` reestructurada como hub, con 4 landings: `auditoria-produccion`, `blindaje-seguridad`, `despliegue-embebido`, `operacion` (resultado, alcance, entregables, proceso, FAQ, CTA).
- `/para-agencias/`: oferta partner de marca blanca (ICP-3).
- `/casos/` (evolución de `/portafolio/`): casos por pilar.
- `/como-trabajo/`: proceso, DoD, estándares (OWASP, ADR, tests) y confidencialidad.
- `/sobre-mi/`: historia de responsabilidad técnica.
- `/recursos/` (blog curado): lead magnet "¿Tu app hecha con IA está lista para producción?" y artículos propios.
- `/contratar/`: inicio de la auditoría con formulario de calificación (hoy no tiene formulario).
- Legales (801, 820, 1129): revisarlos para definir el alcance de la responsabilidad y la confidencialidad. Su última edición es de 2025-01-30.

### 5.3 Directrices de diseño (para creative-director / ux-designer)
[Probable] Estética de "ingeniería confiable": sobria, alto contraste, tipografía técnica legible, diagramas, terminal y dashboards como recurso visual. Menos "creativo" y más "sala de control". Las barras de progreso de lenguajes en Sobre mí se sustituyen por evidencias (proyectos, herramientas, certificaciones), porque en un perfil senior las barras de porcentaje restan credibilidad. El sitio debe cumplir HV-FE-001 y aligerar plugins: hay ~20 activos sobre Elementor más 4 addons, y es una contradicción visible con el pilar "estable" que conviene revisar con architect.

### 5.4 Mapeo con el inventario actual (acciones)

| Elemento actual | Acción | Prioridad |
|---|---|---|
| Portada 168: voz plural, hero C++, 3 tarjetas, cierre agencias | Reescribir según 5.1; voz singular | P1 |
| Eslogan y meta descripción Yoast autogenerada ("Nuestro equipo de expertos…") | Fijar metatítulo y descripción FDE manualmente | P1 |
| Servicios 560: 6 tarjetas + SEO/SEM/WEBSAFE, precios contradictorios con WhatsApp | Reestructurar en 4 servicios FDE; unificar o retirar precios ya; validar "ISO 27001" | P1 (los precios son una corrección inmediata, independiente del rediseño) |
| Sobre mí 420: CV, barras, sin IA ni resultados; el nombre real aparece aquí | Reescribir como historia de responsabilidad; añadir experiencia IA solo si es verificable; decidir si la marca es "GeboArt Dev" o el nombre propio (marca personal FDE) | P1 |
| Contratar 254: lista de contactos, sin formulario | Formulario de calificación para la auditoría + agenda | P1 |
| Portafolio 2063: 13 sitios sin casos ni métricas | Convertir 3 en casos por pilar (candidato a validar: PwnedDRSecurity para "Segura", si el dueño lo autoriza) | P2 |
| Menú Main con anclas `/#servicios` y sin ubicación asignada | Rehacer menú: FDE, Servicios, Casos, Cómo trabajo, Sobre mí, Recursos, CTA "Auditoría" | P1 |
| Blog: 2712 entradas autopublicadas por WP Automatic (Trucos 2002, InfoTech 558, CryptoTech 141) | **Pausar WP Automatic**; evaluar con seo-specialist noindex, poda o redirección del contenido ajeno; iniciar `/recursos/` con contenido propio | P1 (riesgo alto: el contenido masivo ajeno contradice la marca "responsable" y diluye la autoridad temática) |
| Typos y URL con U+200B | Corregir | P1 (rápido) |
| Colaboraciones (8 nombres) | Mantener como prueba social con autorización y orientarlas a ICP-3 | P2 |
| GTranslate | Mantener temporalmente; evaluar versión inglesa curada si se apunta a EE. UU. | P3 |

Nota de ejecución (para architect y frontend-dev): el inventario documenta la vía segura de edición (respaldo de `_elementor_data`, edición por id de widget, borrador primero, purgar caché y GTranslate). La decisión entre mantener Elementor y reconstruir con una base más ligera la toma architect en un ADR; la estrategia no la condiciona.

## 6. KPIs y riesgos

### 6.1 KPIs
No fijo metas numéricas porque no hay línea base (tráfico, CVR, ticket, CAC y LTV no disponibles). Primero se miden 30 días y después se fijan los umbrales.

Modelo econométrico de referencia: **Ingresos = Sesiones cualificadas × CVR a lead × % lead cualificado × % cierre de Auditoría × Ticket Auditoría + (Auditorías × % conversión a proyecto × Ticket proyecto) + (Clientes en Operación × Mensualidad × Meses de retención)**.

| Nivel | KPI | Fuente |
|---|---|---|
| Atracción | Sesiones a la página FDE y a las landings; impresiones por consultas de dolor ("auditoría código IA", "app hecha con IA segura") y por "forward deployed engineer" | GSC, Site Kit/GA4 (verificar recepción de eventos, pendiente) |
| Conversión | CVR visita→solicitud de auditoría; descargas del checklist; reservas de agenda; clics a WhatsApp | GA4 + formulario |
| Calidad | % de leads en el ICP; % de leads "web barata"; % de reclutadores o candidatos | Etiquetado manual en CRM |
| Comercial | Auditorías vendidas por mes; % auditoría→proyecto; ticket medio; CAC por canal | CRM, facturación |
| Retención | Clientes en Operación; meses de retención; LTV; migración de clientes WEBSAFE | Facturación |
| Posicionamiento | % de prospectos que describen la oferta como "responsable de producción o seguridad" | Notas de discovery |
| Higiene | Core Web Vitals en verde; 0 incoherencias de precio; % de contenido indexado propio frente a autopublicado | PSI/CrUX, GSC |

### 6.2 Riesgos y mitigación

| Riesgo | Sev. | Mitigación |
|---|---|---|
| Término FDE poco conocido en el mercado hispano | Alta | Ver 6.3 |
| Intención de búsqueda equivocada: "forward deployed engineer" atrae sobre todo candidatos y reclutadores | Alta | SEO de conversión por dolor; la página FDE queda como autoridad |
| "Asumir la responsabilidad" leído como garantía o responsabilidad legal ilimitada | Alta | FAQ y términos que definan la responsabilidad como compromiso de proceso, estándares y SLA acordados, con límites; revisión legal |
| Sin casos FDE/IA verificables | Alta | Auditoría de muestra, checklist, casos históricos por pilar; 2 o 3 primeros clientes con caso publicable autorizado a cambio de precio de lanzamiento |
| Contenido autopublicado masivo (2712 entradas) e incoherencias (precios, ISO 27001, typos) | Alta | Correcciones P1 de 5.4 antes del lanzamiento |
| Impacto SEO de podar o desindexar el blog y cambiar URLs | Media-Alta | Plan con seo-specialist: redirecciones 301, medir tráfico actual por sección antes de podar |
| Capacidad de una sola persona frente a Embebido + Operación con SLA | Media-Alta | Cupos limitados y visibles; SLA realista |
| Tono "anti-IA" | Media | El mensaje valida la IA: "úsala, yo la llevo a producción" |
| Dilución por mantener todos los servicios antiguos | Media | Portada solo FDE |

### 6.3 Recomendación sobre el término
**Usar "Forward Deployed Engineer" como etiqueta de categoría, siempre con traducción funcional, y vender en español por el resultado.**
- [Probable] Da autoridad y actualidad (Palantir, OpenAI, Anthropic) ante fundadores, perfiles técnicos y agencias, y diferencia frente a "freelance".
- [Probable] Sin explicación confunde al comprador pyme. Por eso nunca va solo en el H1: va en el eyebrow o subtítulo con "ingeniero integrado en tu equipo, responsable de que tu software funcione en producción".
- Término español de apoyo: **"ingeniero responsable de producción"** o **"ingeniería de producción"**. Evitar "ingeniero embebido" (se confunde con sistemas embebidos) y traducciones literales como "ingeniero de despliegue avanzado".
- A/B en el hero cuando haya tráfico: (A) "Forward Deployed Engineer" frente a (B) "Ingeniero responsable de producción". KPI: CVR a solicitud de auditoría.

## 7. Preguntas abiertas (datos no inventados)
1. Ticket medio, margen y precio objetivo por servicio; ¿se publican precios "desde"? ¿Cuál es el precio real vigente de WEBSAFE, SEO y SEM?
2. Capacidad mensual (horas o cupos) y disponibilidad para despliegue embebido, presencial o remoto.
3. Confirmar el mercado prioritario (República Dominicana, LATAM, hispanos de EE. UU.) y si habrá versión en inglés curada.
4. Casos reales con autorización y métricas antes/después; ¿hay experiencia IA verificable publicable?
5. Volumen de leads y cierres de los últimos 6 a 12 meses y peso de las agencias partner (línea base de CAC y CVR).
6. `plataformas_acordadas` para promoción: no hay ninguna acordada, así que no asigno canales pagados.
7. Alcance legal de "asumir la responsabilidad" (seguro profesional, límites contractuales) y sustento de la mención "ISO 27001".
8. Marca: ¿"GeboArt Dev" como estudio o nombre propio como marca personal FDE?
9. Destino de SEO, SEM, Blockchain y del blog autopublicado (tráfico actual por sección antes de decidir).

## 8. Handoff y gobernanza
- Requiere **aprobación del dueño (Nivel 3)** sobre UVP, término, ICP prioritario, oferta y destino de servicios legados antes de pasar a producción.
- Siguientes roles: `copywriter` (textos por sección), `ux-designer` / `creative-director` (rediseño), `seo-specialist` (URLs, keywords de dolor, poda del blog, 301), `data-analyst` (eventos y línea base de 30 días), `architect` (ADR Elementor vs. base ligera, limpieza de plugins, child theme para Marker.io), `frontend-dev` con HV-FE-001.
- Correcciones inmediatas sugeridas que no dependen del rediseño: unificar precios, typos, URL U+200B, pausar WP Automatic (requieren la autorización del dueño).
- No se modificó el sitio ni el Perfil-Cliente.

## Fuentes externas consultadas
- https://builtin.com/articles/forward-deployed-engineers
- https://thenewstack.io/why-the-forward-deployed-engineer-is-techs-hottest-job/
- https://www.anthropic.com/careers/jobs/4985877008
- https://job-boards.greenhouse.io/anthropic/jobs/5012991008
- https://www.databricks.com/es/blog/forward-deployed-engineering-delivering-business-outcomes-ai
- https://www.ibm.com/think/perspectives/how-forward-deployed-engineering-is-redefining-client-transformation
- https://elevenlabs.io/es/blog/forward-deployed-engineers
- https://www.genbeta.com/laboral/hay-trabajo-que-se-esta-disparando-grandes-empresas-ia-1158-hace-dos-anos
- https://labs.cloudsecurityalliance.org/research/csa-research-note-ai-generated-code-vulnerability-surge-2026/
- https://arxiv.org/pdf/2606.23130
- https://www.kaspersky.com/blog/vibe-coding-2025-risks/54584/

[[Proyectos/GeboArtDev/GeboArtDev]]
