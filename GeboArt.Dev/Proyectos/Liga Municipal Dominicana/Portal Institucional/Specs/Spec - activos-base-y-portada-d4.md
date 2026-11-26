---
tags: [portal-institucional-lmd, spec]
fecha: 2026-11-19
estado: lista para UX y ADR
epicas: [EP-13, EP-14]
historias: [HU-13.1, HU-13.2, HU-13.3, HU-14.1, HU-14.2, HU-14.3, HU-14.4, HU-18.4]
sprint: S4 a S6 (HU-14.3 y HU-18.4 en S8)
requiere_ux: sí (portada D4 y los dos estilos de Actualidad)
---
# Spec - Activos base (tokens, Poppins, sin Tailwind) y portada D4 con estilos de noticias

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Índice: [[Indice de Specs P1]] · ADR de sistema: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-07, DS-08, DS-10; §2.9, §2.11, §3.6) · UX: [[Narrativa-y-UX]] §5.2, §5.9 · Arte: [[Direccion de Arte - Big Idea]] · Decisiones: [[Decision - Aprobacion Estructura 2026-11-19]] (D1 a D5) · [[Decision - Aprobacion ADR Sistema 2026-11-19]] (Q2)

## 1. Objetivo
- **Problema** `[Seguro]`: la portada depende de Tailwind por CDN (bloqueante y sin maquetación con JS desactivado), usa 4 familias tipográficas y unos 8 dominios de terceros, carga `official-header@latest` sin integridad, abre con un carrusel de relleno y cifras sin fuente, y no permite elegir el estilo del bloque de noticias.
- **Beneficiarios**: la ciudadanía (llega antes a su municipio: Territorio primero), las personas sin JS o con conexión lenta, Comunicaciones (cambia el estilo de noticias sin pedir código) y TIC (cadena de suministro controlada).

## 2. Historias de usuario, criterios y prioridad

### HU-13.1 · Tokens, Poppins autoalojada y sprite de iconos · **Must** · S4
Como persona usuaria, quiero una sola tipografía e iconos que no dependan de terceros, para que la página cargue sin servicios externos.
- **CA-10 (parcial)** · Dada cualquier página, cuando se inspecciona la red, entonces hay 0 peticiones a `fonts.googleapis.com`, `fonts.gstatic.com`, `cdnjs.cloudflare.com` y `flagcdn.com`. *Aclaración 2026-11-22 (QA S4b, H-S4b-2): al cierre de S4 el criterio se cumple solo para Bootstrap, Poppins y el sprite de iconos (0 peticiones a CDN de Bootstrap y cdnjs para ellos). Tailwind, DM Sans, el `@import` de Poppins, `ssd-lib`/`official-header` sin SRI y Remix 2.5.0 siguen en CDN a propósito hasta S5 (HU-13.2/HU-13.3). El criterio completo, con 0 peticiones a `fonts.googleapis.com` y `flagcdn.com`, se verifica al cierre de S5.*
- Dadas las 4 fuentes Poppins (400, 500, 600 y 700), cuando se suman, entonces pesan ≤ 100 KB y solo la de peso 400 se precarga.
- Dado el sprite de iconos, cuando se incorpora, entonces el archivo de licencia de la versión elegida está en el repositorio (R9).
- Dados los tokens, cuando se revisa el hijo, entonces solo sobrescribe propiedades `--lmd-*` (0 primitivas SDD redefinidas).
- Requisitos: A2 1.05, 2.01.f, 5.04.2.ii · D2, D3.

### HU-13.2 · Retiro de Tailwind de las piezas de plantilla · **Must** · S5
Como persona con JS desactivado, quiero ver la portada maquetada, para leerla sin scripts (B2).
- **CA-10** · Dado el HTML de cualquier página, cuando se inspecciona, entonces hay 0 peticiones a `cdn.tailwindcss.com`.
- Dada la portada con JS desactivado, cuando se carga a 320, 768 y 1280 px, entonces conserva la maquetación frente a las capturas aprobadas por QA (0 diferencias Bloqueantes en la revisión visual).
- Dados los colores retirados en D2 (`#BB001E`, `#002D5D`, `#0A2540`), cuando se busca en el CSS propio, entonces hay 0 coincidencias.
- Dado el contraste de texto, cuando se mide, entonces todo texto normal tiene ≥ 4,5:1 y todo texto grande ≥ 3:1 (A2 7.01.i · B2 3.01.4.c).

### HU-13.3 · Dependencias de la OGTIC fijadas con integridad · **Must** · S5
Como TIC, quiero las dependencias de la OGTIC fijadas a una versión inmutable, para evitar cambios no revisados.
- **CA-10** · Dados `ssd-lib` y `official-header`, cuando se cargan, entonces usan una versión fija con `integrity` y `crossorigin`, y hay 0 referencias a `@latest`.
- Dada cualquier página sin consentimiento de medición, cuando se cuentan los dominios de terceros, entonces son ≤ 1 (≤ 2 con GA4 tras el consentimiento).

### HU-14.1 · Portada en orden D4 · **Must** · S6
Como ciudadana, quiero encontrar primero el territorio y luego el dato, el servicio, la rendición y la actualidad, para llegar antes a mi municipio.
- Dada la portada, cuando se renderiza, entonces las secciones siguen el orden Territorio, Dato, Servicio, Rendición de cuentas y Actualidad.
- Dada una sección sin contenido, cuando se renderiza, entonces no aparece en el HTML ni en el menú (A2 4.01.h).
- Dada la portada, cuando se inspecciona, entonces hay 1 solo H1 ("Liga Municipal Dominicana" con la frase paraguas aprobada, o solo el H1 si la frase está vacía) y 0 cifras sin fuente, 0 "CUMPLIMIENTO 100%", 0 "A+" y 0 sellos.
- Dado el bloque "Agenda / Mesa de ayuda", cuando sus canales no están confirmados, entonces no se renderiza.
- Requisitos: A2 3.02.e.ii, 4.01.h, 7.01.m, 7.01.w · D4.

### HU-14.2 · Actualidad conmutable entre carrusel y noticia destacada · **Must** · S6
Como editor de Comunicaciones, quiero cambiar el estilo del bloque de noticias desde el Customizer, para adaptarlo sin pedir código (D5).
- **CA-11** · Dado el estilo `carrusel`, cuando se cambia a `destacada` y se publica, entonces la portada muestra la noticia destacada con su lista, sin desplegar código; y a la inversa. El carrusel no se mueve solo por defecto; si se activa la opción de autoplay, el botón Pausa es obligatorio y se anuncia con nombre accesible (decisión 2026-11-21, alineada con [[Direccion de Arte - Big Idea]] §2.7).
- Dado el carrusel, cuando pasan 30 s sin interacción, entonces no ha avanzado ninguna diapositiva; tiene botones Anterior y Siguiente operables con teclado y no hace bucle.
- Dado el carrusel con JS desactivado, cuando se carga, entonces las noticias se ven como lista.
- Dado `prefers-reduced-motion`, cuando se navega el carrusel, entonces no hay animación de desplazamiento.
- Dado el número configurado de noticias (carrusel de 2 a 5; lista de 0 a 3), cuando hay menos noticias publicadas, entonces se muestran solo las existentes, sin relleno.

### HU-14.3 · Sección Dato y consulta pública de cifras · **Should** · S8
Como periodista, quiero cifras con "Datos actualizados al {fecha} · Fuente: {fuente}", para citarlas.
- Dados hasta 4 indicadores válidos destacados, cuando se renderiza la portada, entonces cada tarjeta muestra valor, fuente enlazada y fecha en `<time>`, sin animación del número. Sin ninguno válido, la sección no existe.
- Dada la consulta pública de cifras sin indicadores, cuando se llama, entonces devuelve 200 con `items: []`.

### HU-14.4 · Lugar y fuente en las noticias de portada · **Must** · S6
Como periodista, quiero que cada noticia de portada indique lugar y fuente, para cumplir A2 4.02.d.
- Dada una noticia con lugar, cuando aparece en portada, entonces muestra fecha, lugar y fuente o autor.
- Dada una noticia sin lugar, cuando se arma la portada, entonces no entra en ella, aunque sí aparece en el archivo **(pendiente de confirmar con Comunicaciones; ver pregunta 1)**.

### HU-18.4 · Presupuestos de rendimiento · **Should** · S8
Como TIC, quiero comprobar los presupuestos de rendimiento, para sostener la experiencia en móvil.
- **CA-18** · Dadas la portada y una noticia en móvil, cuando se ejecuta la auditoría de rendimiento, entonces LCP ≤ 2,5 s, CLS ≤ 0,1, CSS propio ≤ 60 KB gzip y JS propio ≤ 40 KB gzip. Sin entorno aislado, queda declarado como no verificado.

## 3. Fuera de alcance
- Retirar el CSS de Bootstrap (EP-35, P2); en P1 queda vendorizado como rejilla.
- Gráficos de datos (ninguno en P1).
- Minificación en CI (EP-36, Won't).
- Cifras derivadas de METM (EP-37).
- El bloque Territorio en sí (directorio): sus estados están en [[Spec - integridad-de-datos-sellos-y-directorio]].
- La barra de herramientas en la portada: está en [[Spec - cabecera-pie-migas-y-herramientas]].
- Carrusel encima de Territorio (descartado por la decisión Q2: el estilo se refiere al bloque de noticias).

## 4. Dependencias
- [[Spec - frontera-padre-hijo-y-opciones-del-tema]] (opciones `portada.*`).
- [[Spec - integridad-de-datos-sellos-y-directorio]] HU-11.3 (indicadores) para HU-14.3.
- HU-05.1 (fichas de indicadores), HU-T6 (logo; si no llega, logo provisional).
- HU-PR2 (UX de la portada) y HU-18.1 (entorno para CA-18).
- Comunicaciones: fotografías con licencia y confirmación de la regla de lugar.

## 5. Riesgos
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R5 | Reescribir las utilidades Tailwind rompe el aspecto de la portada | `[Probable]` · Medio | HU-13.x antes de HU-14.x; regresión visual a 3 anchos |
| R4 | Fijar `official-header` impide recibir correcciones de la OGTIC | `[Probable]` · Medio | Revisión trimestral por TIC |
| R9 | Licencia del set de iconos incompatible | `[Especulando]` · Bajo | Verificar licencia; alternativa con licencia MIT |
| RS-5 | S6 está sin holgura (48 de 48 pts) | `[Probable]` · Alto | HU-14.3 ya está en S8; si S5 se retrasa, HU-14.4 pasa a S7 |

## 6. Interfaz
**Sí. Requiere UX**: portada D4 (móvil y escritorio) y los dos estilos de Actualidad, con estados vacío y sin JS. Base en [[Narrativa-y-UX]] §5.2. HU-13.x no requiere diseño nuevo: aplica los tokens ya definidos en [[Direccion de Arte - Big Idea]].

## 7. Métrica de éxito
- CA-10, CA-11 y CA-18 en verde (CA-18 solo con entorno aislado).
- Dominios de terceros por página: ≤ 1 sin consentimiento (hoy unos 8).
- 0 recursos de terceros bloqueantes en `<head>`.
- Tiempo para cambiar el estilo de noticias por un editor: 1 publicación en el Customizer, 0 despliegues.

## 8. Preguntas abiertas
1. **Comunicaciones**: ¿se confirma que una noticia sin lugar no entra en la portada? Sin confirmación, HU-14.4 se implementa con la regla del ADR y se marca como revisable.
2. ¿Qué frase paraguas (A o B de [[Copy - UVP Voz y Pilares]]) va en el hero? Si no hay decisión, se publica solo el H1.
3. Q9: ¿formato numérico de las cifras (separador de miles y decimales)?

Spec lista para aprobación del dueño.
