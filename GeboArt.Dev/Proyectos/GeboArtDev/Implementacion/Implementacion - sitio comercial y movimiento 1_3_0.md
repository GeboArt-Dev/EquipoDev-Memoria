---
tipo: implementacion
proyecto: GeboArtDev
fecha: 2026-12-11
autor: frontend-dev
adr: ADR 006
tags: [GeboArtDev, implementacion]
---

# Implementación - sitio comercial y movimiento (tema 1.3.0, plugin 1.1.0)

Proyecto: [[GeboArtDev]] · Insumo: [[ADR 006 - sitio comercial y movimiento 1_3_0]]. Sin commit ni push; nada escrito en producción.

## Cambios
- Plugin `geboartdev-core` 1.1.0: ajustes.v2 (19 claves nuevas, precios `^\d{1,6}$`), metas `gad_estado` (vivo|en_desarrollo|retirado) y `gad_sector` (≤40).
- Tema 1.3.0: portada de 8 bandas (inicio, que-necesitas, tecnologias, paquetes, proyectos, como-empezamos, preguntas, contacto-final) generada solo con `tools/theme/gen`; Servicios con 4 tablas comparativas y 9 fichas; Portafolio en dos bloques; parte `aviso-emergencias-corto`.
- Paquete mensual = WebSafe con `precio_websafe` (defecto 890/mes) y `plazo_websafe`; "IA en producción" sustituye a Despliegue Embebido; leyenda "Precios en USD, sin impuestos"; "Agencias" en el menú Main (lo añade el dueño en G2; el seed de Playground lo añade para pruebas).
- Movimiento: M1 aparición por tiempo, M3 recorrido de captura, M4 franja de tecnologías con pausa, M5 cabecera compacta, M9/M10 transiciones de vista; selector de modo compacto con Popover API; eventos `gad-ev-*` delegados.
- Operaciones: `seed-projects --sincronizar` (dry-run por defecto), `verificar-enlaces`, drift-check v3, fixture de precios aprobados.

## Cifras
- Unitarias: 416 de 416; `lint:php` 45 archivos, 0 errores (PHP 8.2.36).
- CSS ≈17,5 KB gzip (tope 22); `theme.js` ≈4 KB gzip (tope 6); zip tema 2505 KB (tope 3 MB); zip plugin 9 KB.
- Capturas de proyectos 800 px, 112-159 KB cada una.

## Sectores verificados (GET 2026-12-11, HTTP 200, sin "Coming soon")
| Proyecto | URL | Sector |
|---|---|---|
| Oftalmología RD | https://oftalmologiard.com | Salud |
| Andamios Dominicanos | https://andamiosdominicanos.com | Equipos industriales |
| Construcciones FF | https://construccionesff.com | Construcción |
| GILC | https://gilc.do | Cobranza de cartera |
| Payport | https://payportinc.com | Pagos para telecom |
| Iván de León Sax | https://ivandeleonsax.com | Educación en línea |

## Desviaciones
- La tabla de Servicios no tiene columna "Resultado" para cumplir el tope de 331 palabras.
- `stack` y LICENSE-simple-icons del sprite no se eliminaron.
- `drafts.mjs` no se modificó.
- En las specs de integración, las alturas por banda del ADR §5.8 son orientativas y el total es vinculante; las aserciones de altura anteriores de `qa-rediseno.spec` se retiraron a favor de `altura.spec`.
- Specs nuevas consolidadas en `sitio-comercial.spec.mjs`.

## Integración
`npm run test:all` en verde: 416 unitarias y 304 de integración/QA (Playground, axe en 3 modos con y sin reduced motion). Zips: tema 2505 KB, plugin 9 KB.

## Hallazgos corregidos durante la integración
- El plugin no registraba las metas gad_estado y gad_sector (solo estaban los saneadores): registradas en proyectos.php.
- El filtro de estado del Query Loop no recibía la clase de la consulta: la clase se repite en el post-template.
- WordPress guarda el doble guion de los atributos de bloque como u002d: drafts.mjs normaliza al comparar.
- Cabecera sticky no actuaba por el contenedor del template-part: display contents. CTA sin salto de línea. Compromisos en 1 columna bajo 640 px.
- Mensaje de verificación de drafts ahora indica la primera diferencia.
