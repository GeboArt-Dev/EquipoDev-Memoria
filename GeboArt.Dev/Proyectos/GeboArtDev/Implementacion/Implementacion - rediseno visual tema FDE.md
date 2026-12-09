---
tags: [GeboArtDev, implementacion]
estado: PARCIAL (en curso)
version: 1.1.0
---
Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]]

# Implementación ADR 003: rediseño visual tema FDE (parcial)

## Entregado (sin commit)
- Versión 1.1.0 y Requires 6.9 (style.css, readme.txt, functions.php, package.json). Pendiente README del proyecto.
- theme.json: presets statement/lead/cifra, espaciados seccion-aire/modular/detalle, tokens reticula/brillo/layout/motion.entrada; modes.css con variables de banda.
- Iconos: bloque geboartdev/icono, build-icons.mjs, sprite 17.0 KB bruto / 3.2 KB gzip, 13 máscaras; lucide-static 1.89.0 y simple-icons 16.40.0 exactos. Marcas del stack: todas solo-texto (sin verificación de guía oficial).
- inc/setup.php (registro de estilos), inc/render.php (filtro de render), CPT con extracto y gad_url, seed actualizado, bindings nuevos (precio_*_monto, sem_pauta_texto).
- CSS nuevo por bloque, JS (iniciarIndice, carruseles), topologia.js y red-*.svg eliminados.
- Portada en 10 bandas (patrones portada-hero, problema, fde, pilares, oferta, proceso, prueba, encaje, faq-portada, banda-cta), partes aviso-emergencias, banda-cta, secundarios; receta 168 actualizada. El generador está en el scratchpad de la sesión, no en el repo.
- playground.mjs acepta GAD_WP; altura.spec.mjs creado.

## Altura medida (px, Playground WP latest, PHP 8.2): NO CUMPLE
Escritorio total 9335 (límite 7000): inicio 621 (680 ok), problema 913 (700), fde 906 (620), pilares 600 (480), oferta 1635 (980), proceso 391 (360), prueba 1428 (1050), encaje 1106 (720), preguntas 678 (460), cierre 439 (400), pie 536 (300).
Móvil total 12285 (límite 12000): inicio 999 ok, problema 1220 ok, fde 930 ok, pilares 621 ok, oferta 1788 ok, proceso 724 (650), prueba 1757 (1500), encaje 2131 (1350), preguntas 669 ok, cierre 475 ok, pie 907 (620).
Palancas L1-L2 aplicadas parcialmente; L3-L4 pendientes.

## Pendiente
- Cumplir techos por banda (L3, L4 y recorte de pie); la medición se hizo solo en un modo.
- Rediseño de patrones de Servicios, Cómo trabajo, FDE, Sobre mí, Contratar, Agencias, Portafolio, header/footer, blog, 404; borrar patrones antiguos huérfanos.
- Presupuesto CSS (26 KB gzip) sin medir; alias CSS de estilos retirados.
- Tests: actualizar theme-json, tokens-master/extract-master (MASTER v1.1), contrast, budget, patterns, recipes; nuevos iconos, estilos-bloque, render-filter, copy-v3; specs de contraste, movimiento, no-JS, peticiones; axe cerrado/abierto; matriz WP 6.9 y 7.1.
- drafts.mjs --actualizar/--restaurar y migrate/borradores.json.
- Capturas, zip, test:all, README, errata MASTER v1.1.1.
