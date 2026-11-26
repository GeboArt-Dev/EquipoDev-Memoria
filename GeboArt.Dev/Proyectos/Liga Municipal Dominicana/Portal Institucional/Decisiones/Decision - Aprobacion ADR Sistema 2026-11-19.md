---
tags: [portal-institucional-lmd, decision]
fecha: 2026-11-19
---
# Decisión - Aprobación del ADR Híbrido (Sistema)

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido]] · Medición: [[Matriz de Eventos de Medicion]]

**Estado del ADR:** APROBADO por el dueño (2026-11-19).

## Decisiones
- **Q2:** el "estilo" de la portada se refiere al **bloque de noticias**. Opciones intercambiables desde el Customizer: (1) carrusel; (2) noticia destacada con lista (segunda opción de estilo).
- **Analítica:** se usará **Google Analytics (GA4)**. Sustituye la recomendación de Matomo del ADR/Matriz. Como GA4 es un servicio de Google, no hay alojamiento propio que decidir.
- **Banner de cookies:** obligatorio. GA4 solo se carga tras consentimiento (Consent Mode v2, Ley 172-13).
- **Resto de decisiones de medición (criterio del equipo):**
  - La carga de GA4 la hace el tema padre (gtag con consent mode) y no Site Kit, hasta auditar ese plugin.
  - No se miden eventos de tamaño de texto ni contraste (pueden inferir discapacidad). Se miden solo el uso de imprimir/PDF/correo.
  - Sin texto libre ni PII en eventos; IP anonimizada, sin señales de publicidad ni remarketing.
  - La activación en producción (propiedad GA4, ID de medición) es Nivel 3 y requiere confirmación; el ID de medición va como constante de configuración, no en el código.
  - Los eventos de la matriz se ajustan a GA4 (nombres, límites de parámetros y dimensiones personalizadas).

## Siguiente paso
`/planificacion Portal Institucional LMD`.
