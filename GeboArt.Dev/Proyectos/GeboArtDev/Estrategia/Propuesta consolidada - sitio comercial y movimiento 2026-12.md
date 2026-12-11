---
tags: [GeboArtDev, estrategia, propuesta]
fecha: 2026-12-11
estado: PENDIENTE DE APROBACIÓN DEL DUEÑO
---
# Propuesta consolidada: sitio comercial, con movimiento y menos texto

Proyecto: [[GeboArtDev]]
Fuentes: [[Diagnostico comercial sitio 2026-12]] · [[Direccion de arte - comercial y movimiento 2026-12]] · [[Copy - sitio v4 escaneable]]

## Diagnóstico unificado
1. **Mensaje:** el hero (21 palabras) habla de "software hecho con IA a producción" y no nombra web, WordPress, pymes ni agencias; buena parte del público viene a comprar web/mantenimiento.
2. **Nada que mirar antes de leer:** terminal casi vacía en el hero; las capturas reales (mejor activo) salen tarde (posición 7; en móvil ~pantalla 8); el mismo molde título + línea gris + rejilla se repite ~11 veces; cero movimiento.
3. **Demasiado texto:** Inicio 1.114 palabras visibles, Servicios 551; Presencia digital duplicada; aviso de emergencias repetido 5 veces.
4. **CTA:** primario = "Solicitar Auditoría" (máximo compromiso); WhatsApp solo al final; sin agenda en portada; >25 enlaces compitiendo; naranja disperso (emergencias compite con el CTA).
5. **Prueba rota:** la portada lista 11 sitios y 6 fallan o no verifican (KOMFORK, Llanesarias, ContactAmerica caídos; PwnedDRSecurity y TeteCreativa "próximamente"; RogalConstruction rota). Maquetas bajo "Proyectos que puedo mostrar".

## Propuesta
- **Dirección visual recomendada:** A "producto sobrio" (Linear, Vercel, Resend, Raycast) + galería de casos de B (basement.studio, thoughtbot, 10up, Human Made). Alternativa C "ingeniero de autor" (Evil Martians, Brittany Chiang, rauno.me, Plausible).
- **Portada (8 secciones, ≤550–650 palabras):** hero concreto + collage de capturas reales en marcos de navegador → franja de tecnologías en movimiento (con pausa) → "¿Qué necesitas?" 3 tarjetas (pyme / agencia / producción e IA) → paquetes con precio "desde" → 6 proyectos reales → 3 pasos → 5 preguntas → cierre con agenda + WhatsApp.
- **Movimiento:** ~16 animaciones casi solo CSS (scroll reveal, hover de tarjetas, captura que se recorre al pasar el cursor, líneas que se dibujan, cabecera compacta, transiciones entre páginas y entre modos); ~0,8 KB de JS; todo estático con prefers-reduced-motion. Sin contadores de cifras externas.
- **Copy v4:** Inicio −42 % (≈648 palabras), Servicios −43 %; titulares ≤8, tarjetas con etiqueta, lo largo en acordeones.

## Decisiones del dueño
- D1 Dirección visual (A+B recomendada / C).
- D2 Hero: incluir pymes y web (enmienda decisión 2026-11-28) o mantener "IA a producción" (variante B del copy).
- D3 Precios "desde" y plazos por paquete (los da el dueño; no se inventan).
- D4 Volver a la franja de tecnologías (enmienda MASTER §8).
- D5 Portafolio en portada solo con los 6 sitios vivos; retirar los caídos del copy.
- Abiertas menores: foto del dueño, formulario corto, "Agencias" en el menú, aviso de emergencias corto.

## Siguiente paso tras aprobación
/dev: product-owner (spec) → ux-designer → architect (ADR movimiento: scroll-driven animations, view transitions) → frontend-dev → QA → review. Versión 1.3.0.

## Decisiones (2026-12-11)
- D1 Estilo: A "producto sobrio" + galería de casos de B (decidido por el orquestador por delegación del dueño).
- D2 Mensaje: el dueño NO quiere centrarse en WordPress ("solo una herramienta, beneficiosa o no según el proyecto"). El hero habla a pymes, agencias y empresas en términos agnósticos de tecnología (web, apps, software a medida, llevar a producción lo hecho con IA); WordPress pasa a ser una herramienta más de la lista. Enmienda la decisión 2026-11-28 en lo que corresponda.
- D3 Precios "desde" y plazos: el dueño pide propuesta basada en el mercado LATAM → strategy-consultant; requiere aprobación del dueño antes de publicarse.
- D4 Franja de tecnologías en movimiento: SÍ (con pausa y prefers-reduced-motion); enmienda MASTER §8 (orquestador por delegación).
- D5 Portada solo con los 6 sitios vivos; retirar del copy los caídos o "próximamente" (orquestador por delegación).
