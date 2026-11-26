---
tags: [portal-institucional-lmd, spec]
fecha: 2026-11-21
estado: lista para UX y ADR (condicionada a HU-00.2)
epicas: [EP-17]
historias: [HU-17.1, HU-17.2, HU-17.3, HU-17.4]
sprint: S6 a S7 (HU-17.4 en S9)
requiere_ux: sí (banner de consentimiento)
---
# Spec - Medición con GA4 y banner de consentimiento

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Índice: [[Indice de Specs P1]] · ADR de sistema: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-13; §4.3, §4.5) · Medición: [[Matriz de Eventos de Medicion]] · Decisión: [[Decision - Aprobacion ADR Sistema 2026-11-19]] (GA4 con Consent Mode v2, banner obligatorio)

## 1. Objetivo
- **Problema** `[Seguro]`: el portal no tiene herramienta estadística, que A2 5.04.3 exige con informes al CIGETIC, ni mecanismo de consentimiento conforme a la Ley 172-13. El dueño decidió usar GA4, cargado solo tras el consentimiento.
- **Beneficiarios**: la persona que visita el portal (decide libremente), la LMD (cumple A2 5.04.3 y la Ley 172-13) y data-analyst (reporta K1 a K15 sin datos personales).

**Nota de vigencia** `[Seguro]`: el ADR §2.4, §4.2 y §4.3 todavía describen Matomo y guardan el ID de medición en opciones. Esta Spec sigue la decisión del dueño (GA4, ID como constante de configuración). HU-00.2 debe ajustar ADR y Matriz antes del ADR de esta feature.

## 2. Historias de usuario, criterios y prioridad

### HU-17.1 · Banner de consentimiento propio · **Must** · S6
> Ajuste 2026-11-21 ([[Decision - Ajustes UX P1 2026-11-21]]): botones "Aceptar" y "Rechazar" (antes "Aceptar medición"/"Solo necesarias") con igual peso visual.
Como persona que visita el portal, quiero aceptar o rechazar la medición con la misma facilidad, para decidir libremente.
- Dado el banner, cuando se revisa, entonces "Aceptar" y "Rechazar" tienen el mismo tamaño, color y peso tipográfico, son operables con teclado y no tapan el foco (WCAG 2.4.11).
- Dado el banner, cuando aparece, entonces no bloquea la lectura ni la navegación, es un contenedor `role="region"` (no un diálogo modal) con nombre accesible "Preferencias de privacidad" y enlaza a la política de privacidad.
- Dado el enlace "Preferencias de privacidad" del pie, cuando se pulsa, entonces el banner se reabre.
- Dada una nueva versión del consentimiento, cuando la persona vuelve, entonces el banner aparece de nuevo.
- Dada una decisión registrada, cuando se inspecciona, entonces se guarda solo en una cookie propia necesaria con duración ≤ 12 meses y sin identificar a la persona.
- Dado el microcopy, cuando se publica, entonces es el aprobado por Jurídica (HU-04.1).

### HU-17.2 · GA4 cargado solo tras el consentimiento · **Must** · S7
Como LMD, quiero que GA4 solo se cargue tras el consentimiento, para cumplir la Ley 172-13 y A2 5.04.3.
- **CA-12** · Dada una primera visita con perfil limpio, cuando todavía no hay decisión, entonces hay 0 peticiones a dominios de Google y 0 cookies `_ga*`.
- Dada la decisión "Rechazar", cuando se navega por 5 páginas, entonces no se emite ningún evento.
- Dada una revocación tras haber aceptado, cuando se confirma, entonces se borran las cookies `_ga*` y no se emite ningún evento posterior.
- Dado el código del tema, cuando se busca el ID de medición, entonces aparece 0 veces: se lee de una constante de configuración; sin constante, no se carga GA4.
- Dada la configuración de la propiedad, cuando se audita, entonces no hay User-ID, Google Signals está desactivado y no hay vínculos publicitarios.

### HU-17.3 · Eventos P0 de la Matriz ajustada · **Must** · S7
Como data-analyst, quiero los eventos del embudo del directorio, de contacto, de descargas, de búsqueda, de 404 y de vista de página, para reportar al CIGETIC.
- Dado el recorrido F1 (provincia, escritura, selección, error simulado, reintento), cuando se ejecuta, entonces se emite 1 evento por acción y ninguno por tecla.
- **CA-13** · Dada la carga de cada evento, cuando se valida contra la lista blanca, entonces hay 0 campos fuera de la lista, 0 cadenas con `@`, 0 teléfonos o cédulas y 0 `?` en la ruta normalizada.
- Dado un término de búsqueda con correo, cédula o teléfono, cuando se mide, entonces se sustituye por `[correo]`, `[cedula]` o `[telefono]`, se recorta a 100 caracteres y, si queda vacío, no se envía.
- Dados los nombres de eventos y parámetros, cuando se revisan, entonces cumplen los límites de GA4 fijados en la Matriz ajustada (HU-00.2).

### HU-17.4 · Eventos P1 de la Matriz · **Should** · S9
Como data-analyst, quiero medir los enlaces externos, el uso de imprimir, PDF y correo y la apertura de noticias, para completar los KPI K7 a K10 y K15.
- Dada la barra de herramientas, cuando se pulsan Imprimir, PDF o Correo, entonces se emite el evento correspondiente.
- Dado un cambio de tamaño de texto o de contraste, cuando ocurre, entonces se emiten 0 eventos (decisión del dueño: pueden inferir discapacidad).

## 3. Fuera de alcance
- Matomo y el modo de medición sin cookies previo al consentimiento (descartados por la decisión GA4).
- Site Kit como mecanismo de carga (hasta auditarlo).
- CAPI, píxeles publicitarios, remarketing y User-ID.
- Medición del lado del servidor (EP-34, Won't).
- Activar GA4 en producción con el ID real (HU-T9, Nivel 3).
- Redacción de la política de privacidad (HU-04.1 y HU-T5).

## 4. Dependencias
- **HU-00.2** (ADR y Matriz ajustados a GA4): bloqueante para el ADR de feature.
- HU-04.1 (textos aprobados por Jurídica, ≤ 2026-12-31) y HU-04.2 (propiedad GA4 e ID en staging).
- [[Spec - cabecera-pie-migas-y-herramientas]] (enlace del pie y barra de herramientas).
- [[Spec - seo-busqueda-y-mapa-del-sitio]] HU-15.4 (eventos de búsqueda).
- HU-PR2 (UX del banner).

## 5. Riesgos
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R6 / RC-4 | Jurídica aprueba tarde y A2 5.04.3 queda abierto | `[Probable]` · Medio | Adaptador listo con proveedor "ninguno"; la solicitud declara 5.04.3 en curso |
| RS-9 | Site Kit activo en producción carga GA4 sin consentimiento | `[Especulando]` · Alto | Inventario HU-01.1; comprobación en Salud del sitio |
| RS-10 | Transferencia internacional de datos sin tratamiento legal | `[Probable]` · Medio | Cubierta en el texto de privacidad de HU-04.1 |

## 6. Interfaz
**Sí. Requiere UX** para el banner (móvil y escritorio, foco, alto contraste) y su reapertura desde el pie. La carga de GA4 y los eventos no tienen interfaz.

## 7. Métrica de éxito
- CA-12 y CA-13 en verde: 2 de 2.
- 0 eventos tras "Rechazar" en 5 páginas; 0 cookies `_ga*` tras revocar.
- 100 % de los eventos P0 de la Matriz emitidos en el recorrido F1 en staging.
- QA de datos en GA4 en las primeras 48 h tras HU-T9 (V12).

## 8. Preguntas abiertas
1. ¿Quién es titular de la propiedad GA4: TIC o Comunicaciones?
2. K17 (tasa de consentimiento): ¿se redefine o se retira, dado que el modo básico no envía nada antes de la decisión?
3. ¿Se desactiva Site Kit si está activo en producción?

Spec lista para aprobación del dueño.
