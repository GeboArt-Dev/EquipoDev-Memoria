---
tags: [portal-institucional-lmd, decision]
fecha: 2026-11-21
---
# Decisión - Ajustes UX P1

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]]

Decididas por el dueño en modo autónomo (2026-11-21).

1. **Banner de cookies:** botones "Aceptar" y "Rechazar" con igual peso visual; contenedor `role="region"` con nombre accesible "Preferencias de privacidad" (no diálogo modal).
2. **Carrusel de noticias:** sin movimiento automático por defecto; si se activa autoplay, el botón Pausa es obligatorio (CA-11 alineado con la Dirección de Arte).
3. **Redes sociales en móvil:** se muestran las 5 (Facebook, Instagram, X, YouTube, Threads); nada se oculta. Logo provisional sobre placa blanca en el pie azul, sin recolorear.
4. **ADR, opciones:** se añade la página de la política de cookies (`paginas.cookies`, implementada como `enlaces_legales.cookies_page_id`); privacidad, términos y accesibilidad ya existían.
5. **Copy del directorio:** se retira "Sus datos no se han perdido". Texto: "No pudimos cargar el directorio en este momento. Intente de nuevo en unos minutos."
6. **Formato de fecha (Q9, fecha):** texto visible "21 de noviembre de 2026" (sin cero inicial) y atributo `datetime` ISO 8601. El formato numérico de cifras sigue abierto.

## Archivos modificados
Specs: medicion-ga4-y-consentimiento, activos-base-y-portada-d4, cabecera-pie-migas-y-herramientas. UX: medicion-ga4-y-consentimiento, activos-base-y-portada-d4, cabecera-pie-migas-y-herramientas, integridad-de-datos-sellos-y-directorio, seo-busqueda-y-mapa-del-sitio. Estructura: Copy - UVP Voz y Pilares, Direccion de Arte - Big Idea, Narrativa-y-UX. Contenido Legal: Politica de Cookies y Banner. Sistema: ADR-Hibrido, Matriz de Eventos de Medicion. Planificacion: Estimacion de Historias.
