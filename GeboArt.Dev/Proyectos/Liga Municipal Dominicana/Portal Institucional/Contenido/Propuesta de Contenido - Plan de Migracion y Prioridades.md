---
tags: [portal-institucional-lmd, contenido]
tipo: propuesta-contenido
etapa_respira: "Producir (P) e Implementar (I)"
fecha: 2026-11-21
autor: copywriter
estado: borrador para aprobación del dueño
---

# Propuesta de Contenido: Plan de migración y prioridades

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Inventario: [[Inventario de Paginas Internas]] · Arquitectura: [[Propuesta de Contenido - Arquitectura y Plantilla de Pagina Interna]] · Normas: [[Brechas - A2 2023 y B2 2017]] · Plan general: [[Backlog-y-Presupuesto]] · Documentos legales: [[Checklist HU-T4 Paquete Documental A2]]

Notas hermanas: [[Propuesta de Contenido - Sobre Nosotros]] · [[Propuesta de Contenido - Servicios]] · [[Propuesta de Contenido - Datos Abiertos, Noticias, Reportes y Contacto]]

**Diagnóstico de comunicación:** el mayor riesgo para la recertificación A2 no es el diseño sino el contenido: al menos 6 de las 25 páginas WordPress están vacías o en "actualización", las 8 fichas de servicio no tienen los 15 campos que pide A2 4.02.b y Marco legal y Mapa del sitio no existen, y lo que lo completa depende de áreas de la LMD (Comunicaciones, Jurídica, OAI, TIC, Planificación, RR. HH. y Despacho) que hoy no tienen asignada la tarea para el portal `[Probable]` (Inventario, §3 y §5; [[Checklist HU-T4 Paquete Documental A2]], ítems 14 y 15).

Taxonomía: `[Seguro]` visto en el sitio, el vault o la norma · `[Probable]` inferido · `[Especulando]` hipótesis.

Regla de ejecución: todo cambio en producción (crear, mover, retirar, redirigir) lo autoriza el dueño (Nivel 3). En `Development` el equipo prepara textos, plantillas y redirecciones sin consultar ([[Decision - Autonomia de Ejecucion 2026-11-19]]). Fecha del plan: 2026-11-21. El Sprint 1 del backlog empieza el 2026-11-23 ([[Backlog-y-Presupuesto]]).

---

## 1. Criterio de orden

Se ordena por cuánto reduce el riesgo de no conformidad A2 por unidad de esfuerzo, no por tamaño de la página:

1. **Incumplimientos directos y visibles** (A2 4.01.h: secciones vacías o en actualización; C7 de la matriz).
2. **Secciones obligatorias de 4.02 que faltan o están incompletas** (Sobre nosotros, Contactos, Noticias, Servicios, pie legal).
3. **Evidencia que audita OGTIC** (marco legal, organigrama descargable, mapa del sitio, política de privacidad y términos).
4. **Calidad y mantenimiento** (reportes, datos abiertos, FAQ, taxonomía, redirecciones).

Fecha crítica: la A3 vence el 2027-04-01; no tocar las URL de `/transparencia/` ni los recursos que datos.gob.do enlaza `[Seguro]` ([[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]).

---

## 2. Plan por olas

### Ola 0: quitar lo que incumple (ahora; esfuerzo bajo)

| # | Acción | Brecha A2 / hallazgo | Quién hace | Quién aprueba | Dependencia |
|---|---|---|---|---|---|
| 0.1 | Retirar el aviso "Contenido en Actualización" de Organigrama y Subsecretarías (o despublicar la página mientras se rehace) | 4.01.h (C7) | Equipo del portal (frontend) | Dueño | Ninguna |
| 0.2 | Despublicar `/secretario-general/` (vacía desde 2022, logo del dominio antiguo) hasta decidir su destino | 4.01.h | Equipo del portal | Dueño | Pregunta 1 |
| 0.3 | Quitar de la navegación y despublicar `/foro/` y `/extensiones/` si la LMD lo decide | A2 4.01.h; datos personales (Ley 172-13) | Equipo del portal | Dueño, Jurídica | Pregunta 18 |
| 0.4 | Corregir la errata `/sesion-cerrada-por-inactvidiad/` con 301 | Ortografía (U9) | Equipo del portal | Dueño | Ninguna |
| 0.5 | Retirar el carácter invisible U+200B de los títulos de Asistencia técnica y Obras públicas | Calidad | Equipo del portal | Dueño | Ninguna |

### Ola 1: Sobre nosotros y Contactos (esfuerzo medio; alto impacto)

| # | Página | Brecha A2 | Quién redacta | Quién aprueba | Dependencia de la LMD |
|---|---|---|---|---|---|
| 1.1 | Sobre nosotros (madre) y ¿Quiénes somos? con misión, visión, valores y funciones | 4.02.a (C8) | Copywriter con [[Datos Institucionales Oficiales]] | Comunicaciones | Foto de la sede (Comunicaciones); validación de la redacción de Ley 176-07 (Jurídica) |
| 1.2 | Contactos completos | 4.02.e (C12) | Copywriter | Comunicaciones | Apartado postal, fax, otras oficinas, horario oficial (Comunicaciones) |
| 1.3 | Organigrama con lista accesible y descarga | 4.02.a (C8) | Copywriter y frontend | Planificación y RR. HH. | Organigrama oficial vigente y jerarquía (Planificación, RR. HH.) |
| 1.4 | Conoce al Presidente (fusión con Secretario General) | 4.02.a (C8) | Copywriter | Despacho y Comunicaciones | Título oficial, mensaje, foto y validación de la semblanza (Despacho) |
| 1.5 | Marco legal | 4.02.a (C8) | Copywriter con Jurídica | Jurídica | Lista oficial de normas y archivos (Jurídica) |
| 1.6 | Subsecretarías | 4.02.a (estructura, indirecto) | Copywriter | Planificación | Lista oficial y responsables (Planificación) |
| 1.7 | Redirecciones 301 de las páginas movidas | A2 6.01.g.ii (E5) | Equipo del portal | Dueño | Ola 1 publicada |

### Ola 2: pie legal y servicios (esfuerzo medio; depende de Jurídica y de las áreas)

| # | Página | Brecha A2 | Quién redacta | Quién aprueba | Dependencia |
|---|---|---|---|---|---|
| 2.1 | Política de privacidad, Política de cookies y Términos de uso (publicar con URL reales en el pie) | 4.02.g, 3.02.f (C13, D12) | Borradores existentes ([[Politica de Privacidad]], [[Politica de Cookies y Banner]], [[Terminos de Uso]]) | Jurídica de la LMD | Revisión de Jurídica; auditoría de cookies reales (TIC) |
| 2.2 | Preguntas frecuentes (reescritas) | 4.02.h (C14) | Copywriter con OAI | OAI y Comunicaciones | Histórico de consultas (OAI) |
| 2.3 | Catálogo de servicios y las 8 fichas | 4.02.b (C9) | Copywriter | Cada área responsable | Datos de la ficha (preguntas 5 y 6); orden: Placas, ICAM, SIGEF, SISMAP, Observatorio, Asistencia técnica, Obras, Jurídico-legal |
| 2.4 | Carta Compromiso (texto) | 4.02.b (relacionado) | Copywriter | Planificación | PDF fuente editable y resumen de compromisos |

### Ola 3: noticias, datos y reportes (esfuerzo medio; continuo)

| # | Página | Brecha A2 | Quién | Dependencia |
|---|---|---|---|---|
| 3.1 | Noticias: H1, categorías limpias, plantilla con lugar y fuente | 4.02.d (C11) | Equipo del portal (plantilla) y Comunicaciones (campos) | Responsable de publicar al menos 1 noticia al mes (Comunicaciones) |
| 3.2 | Reportes de la Carta Compromiso: catálogo con título, período, fecha, tamaño y formato | 2.01.b.xiii (U8) | Copywriter y Planificación | Medir tamaños, confirmar períodos y corregir el enlace roto del informe del tercer trimestre de 2026 |
| 3.3 | Datos abiertos: catálogo en texto, enlaces y alternativa al tablero Power BI | A3 y A2 7.01.a | Copywriter, TIC y OAI | URL de los 3 conjuntos, descripción del tablero (TIC, Planificación) |
| 3.4 | Cómo publicamos los datos | Pilar 2 | Copywriter | Plazo de correcciones del CIGETIC `[por definir]` |

### Ola 4: soporte y cierre

| # | Página | Quién | Dependencia |
|---|---|---|---|
| 4.1 | Historia | Copywriter y Comunicaciones | Hitos y fotos de archivo; puede ser la última por su dependencia de la LMD |
| 4.2 | Himno | Copywriter | Letra, audio y autoría |
| 4.3 | Declaración de accesibilidad | Copywriter | Revisión de TIC; no se publica hasta que haya pruebas de conformidad ([[Declaracion de Accesibilidad]]) |
| 4.4 | Mapa del sitio y 404 | Equipo del portal | [[Spec - seo-busqueda-y-mapa-del-sitio]]; crea la página el dueño |
| 4.5 | Dependencias | Copywriter | Solo si la LMD tiene organismos bajo su supervisión |
| 4.6 | Eliminar 10 categorías de plantilla | Equipo del portal | Reasignar entradas |

---

## 3. Matriz de responsables

| Rol | Quién es | Qué hace en este plan |
|---|---|---|
| Redacción | Copywriter (equipo del portal) | Textos, esqueletos, reglas editoriales, microcopy |
| Maquetación | Frontend-dev | Plantilla, migas, herramientas, listas accesibles, redirecciones |
| Aprobación final de textos | Comunicaciones LMD | Voz, vocabulario, foto, historia, noticias |
| Aprobación legal | Jurídica LMD | Marco legal, términos, privacidad, cookies, vigencia de normas |
| Datos y acceso a la información | OAI LMD | FAQ, datos abiertos, procedimiento de solicitud de información |
| Datos técnicos | TIC LMD | SIGEF, SISMAP, Power BI, Cloudflare, cookies reales |
| Estructura y servicios | Planificación y Desarrollo LMD | Organigrama, fichas, Carta Compromiso y reportes |
| Máxima autoridad | Despacho | Mensaje, semblanza y título oficial |
| Recursos humanos | RR. HH. LMD | Organigrama, nombres y cargos |
| Autorización de cambios en producción | Dueño del proyecto | Todo lo que toque producción |

`[Probable]` Las áreas de la LMD son las que nombran el CIGETIC de A2 5.03 y la lista de [[Checklist HU-T4 Paquete Documental A2]]; el reparto exacto por persona lo define la LMD.

---

## 4. Dependencias críticas con la LMD

| Dependencia | Bloquea | Riesgo si se retrasa |
|---|---|---|
| Comunicaciones: textos oficiales faltantes, foto de la sede, historia, himno, política de publicación de noticias | Quiénes somos (foto), Historia, Himno, Noticias | Páginas sin publicar; A2 4.02.a incompleta |
| Jurídica: lista y archivos del marco legal; revisión de privacidad, cookies y términos | Marco legal, pie legal | Evidencia de A2 4.02.a y 4.02.g incompleta (C13, D12) |
| Despacho: título oficial, mensaje y validación de semblanza | Conoce al Presidente | Texto con datos no validados |
| Planificación: organigrama oficial, fichas y Carta Compromiso | Organigrama, Subsecretarías, Servicios, Reportes | Fichas incompletas no se publican |
| OAI: histórico de consultas y procedimiento de solicitud de información | FAQ, datos abiertos | FAQ sin preguntas reales |
| TIC: fichas técnicas, Power BI, Cloudflare, cookies | Datos abiertos, Contacto, Servicios técnicos | Bloqueo de `/contacto/` a lectores y auditores |
| Dueño: autorizar producción | Todo | Nada se publica |

---

## 5. Criterio de "listo" por página

Una página se da por migrada cuando cumple el checklist de [[Propuesta de Contenido - Arquitectura y Plantilla de Pagina Interna]] §5 y, además:

1. Su 301 desde la URL anterior responde 301 y llega a 200.
2. Ningún enlace interno apunta a la URL vieja.
3. Aparece en el menú o en el mapa del sitio.
4. Tiene fecha de revisión y aprobador anotados.
5. Pasó prueba con teclado, zoom y lector de pantalla.

Indicadores de cierre (con las metas de los pilares de [[Copy - UVP Voz y Pilares]]): 0 páginas vacías o "en actualización" visibles; 100 % de páginas con migas, fecha y fuente; 0 enlaces `#`; 100 % de noticias nuevas con los 5 campos.

---

## 6. Qué contenido necesita información de la LMD: preguntas concretas

Las 8 primeras son las que más bloquean la certificación. Cada pregunta indica la página que desbloquea y el área a la que se dirige.

### Las 8 más importantes

1. **Título y cargo de la máxima autoridad.** ¿La persona que dirige la LMD se llama oficialmente "Presidente" o "Secretario General"? ¿Son el mismo cargo? Con eso se decide el nombre de la página "Conoce al…" y qué pasa con `/secretario-general/`. Además: ¿cuál es su mensaje sobre la institución y hay foto oficial aprobada? *(Despacho y Comunicaciones; desbloquea 1.4 y A2 4.02.a)*
2. **Datos de contacto que faltan.** ¿Existe apartado postal? ¿Hay fax? ¿Hay otras oficinas o sucursales? ¿Existe una línea de atención ciudadana? ¿Cuál es el horario oficial: de 08:00 o de 08:30 de la mañana hasta las 04:00 de la tarde? ¿Cuál es el contacto de prensa? *(Comunicaciones; desbloquea 1.2 y A2 4.02.e)*
3. **Organigrama oficial.** ¿Cuál es el organigrama vigente (archivo, fecha de aprobación e instancia)? ¿Cómo dependen entre sí las 46 unidades que hoy aparecen en la página? ¿Qué nombres de personas se pueden publicar? *(Planificación y RR. HH.; desbloquea 1.3)*
4. **Marco legal.** ¿Cuál es la lista oficial de leyes, decretos, resoluciones, reglamentos y convenios que rigen a la LMD, con sus archivos? ¿Cuál es el número y la fecha correctos de la ley de 1954 que le da personalidad jurídica (hoy aparece como "38-96 de 1954")? *(Jurídica; desbloquea 1.5)*
5. **Fichas de servicio.** Para cada uno de los 8 servicios: área responsable, teléfono y correo del área, requisitos, pasos, costo, horario, plazo de respuesta, plazo de realización, canal y base legal. En concreto: ¿el bloque que repiten 5 fichas ("lunes a viernes de 8:30 am a 4:00 pm, gratuito, inmediata según programación anual, presencial y web") es correcto para cada servicio? *(Planificación y cada área; desbloquea 2.3 y A2 4.02.b)*
6. **Placas oficiales.** ¿Cuál es el procedimiento completo después de los requisitos, sigue vigente la tasa de RD$ 2,000.00, quién recibe el expediente y en cuánto tiempo responde? *(Planificación y el área responsable; desbloquea la ficha de Placas)*
7. **Historia y fotos.** ¿Qué hitos con fecha y respaldo documental cuenta la LMD (precedentes, 1938, 1954, 2007, programas y proyectos)? ¿Hay una fotografía en alta calidad de la sede y fotos de archivo con permiso de uso? *(Comunicaciones; desbloquea 4.1 y la foto de ¿Quiénes somos?)*
8. **Responsable y ritmo de las noticias.** ¿Quién publica, quién aprueba y con qué frecuencia? ¿Quién es el contacto de prensa? ¿Quién puede completar lugar y fuente en las 301 entradas antiguas? *(Comunicaciones; desbloquea 3.1 y A2 4.02.d)*

### Otras preguntas

9. **Dependencias.** ¿La LMD supervisa organismos? Si responde sí: nombre, descripción, funciones, dirección, teléfono y URL de cada uno. Si no, se omite la sección. ¿El ICAM es una dependencia o una unidad interna? *(Planificación)*
10. **Subsecretarías.** ¿Cuáles son las subsecretarías oficiales y sus responsables? ¿Qué cargo tienen los tres nombres que hoy aparecen sin cargo? ¿Autorizan su publicación? *(Planificación y RR. HH.)*
11. **Mensaje y semblanza del presidente.** ¿Valida el Despacho cada dato de la semblanza actual? ¿Se mantienen la mención de militancia partidaria, el pasaporte diplomático y la cifra del Barómetro de las Américas (sin fuente)? *(Despacho y Jurídica)*
12. **Himno.** ¿Existe letra oficial en texto, audio y partitura? ¿Autoría, año y norma que lo adopta? *(Comunicaciones)*
13. **Carta Compromiso.** ¿Cuál es la versión vigente? ¿Existe el archivo editable para publicar un resumen en texto con los compromisos y plazos? ¿Cuál es la fecha real de publicación de cada uno de los 13 informes? *(Planificación)*
14. **Datos abiertos.** URL de cada uno de los 3 conjuntos en datos.gob.do, descripción de qué contienen y su fecha de última actualización. ¿Qué muestra el tablero de Power BI, con qué fuente y fecha de corte? ¿Instala cookies de terceros? *(OAI, TIC y Planificación)*
15. **Misión, visión y valores.** ¿Con qué resolución o acta se aprobaron y qué fecha tienen? ¿Hay definición oficial de cada valor? *(Planificación y Comunicaciones)*
16. **Órganos de dirección y PEI.** ¿La composición actual del Comité Ejecutivo que hoy publica la página de Preguntas frecuentes sigue vigente? ¿Hay un Plan Estratégico Institucional posterior al de 2017-2021? *(Planificación y Jurídica)*
17. **Preguntas frecuentes y quejas.** ¿Cuál es el procedimiento para solicitar información pública, presentar quejas y sugerencias, y ejercer derechos sobre datos personales? ¿Quién atiende y en cuánto tiempo? *(OAI y Jurídica)*
18. **Foro y Extensiones.** ¿Se mantienen el foro y el directorio de extensiones? Si se mantienen: ¿quién modera el foro, bajo qué reglas, y qué datos de empleados pueden mostrarse? *(TIC, Jurídica y Comunicaciones)*
19. **Sesiones de usuario.** ¿El portal tiene sesiones de usuario (por qué existe la página "sesión cerrada")? *(TIC)*
20. **Canal de correcciones.** ¿Qué correo o formulario recibirá los avisos de datos incorrectos y en cuánto plazo se responde? *(OAI o Comunicaciones; el plazo lo fija el CIGETIC)*
21. **Cloudflare.** ¿Puede `/contacto/` quedar fuera del desafío anti-bot? *(TIC)*
22. **Estado de las certificaciones NORTIC.** Verificar manualmente en OGTIC el estado de A2, E1 y A3 antes de mostrar cualquier sello. *(Dueño y TIC)*

---

## 7. Riesgos del plan

| Riesgo | Efecto | Mitigación |
|---|---|---|
| Las respuestas de la LMD llegan tarde | Páginas sin publicar; A2 4.02 incompleta | Publicar primero lo que ya se tiene (Quiénes somos con [[Datos Institucionales Oficiales]], Contactos con los datos existentes) y no publicar páginas incompletas |
| Presión por publicar con datos sin confirmar | Contenido ficticio o erróneo (A2 4.01.h) | Regla "sin fuente y fecha, no se publica" |
| Redirecciones mal configuradas | Enlaces rotos, pérdida de enlaces externos | Prueba una por una; no encadenar |
| Cambios en `/transparencia/` | Rompe datos.gob.do y A3 | No tocar sus URL hasta renovar A3 (2027-04-01) |
| Dato legal erróneo (leyes con número o año inconsistente) | Pérdida de credibilidad | Jurídica valida cada norma |

---

## 8. Control de calidad de este documento

- No se afirma ninguna cifra institucional ni fecha que no esté en el sitio o en el vault.
- Filtro automático de brand safety no ejecutado en esta entrega `[por ejecutar]`.
- El plan no verifica nada en producción: se basa en [[Inventario de Paginas Internas]] (2026-11-19) y en HTML guardado.
