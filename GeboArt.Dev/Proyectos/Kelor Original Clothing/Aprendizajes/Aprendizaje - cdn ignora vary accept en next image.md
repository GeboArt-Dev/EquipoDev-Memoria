---
tags: [kelor-original-clothing, aprendizaje]
---

# Aprendizaje - CDN que ignora Vary Accept en next image

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cache-formato-imagen-lcp-movil|Fix - cache-formato-imagen-lcp-movil]]

- **Patrón**: `/_next/image` negocia el formato por `Accept` y responde con `Vary: Accept`. Cloudflare cachea por URL e ignora `Vary`, así que la primera petición fija el formato para todos. Una prueba con curl sin `Accept` basta para dejar una URL cacheada en JPEG.
- **Solución**: fijar el `Accept` en el origen desde `proxy.ts` (`NextResponse.next({request:{headers}})`) para `/_next/image`; Next aplica esas cabeceras antes del optimizador. La caché por URL guarda siempre un solo formato.
- **Trampa**: en el despliegue standalone el `server.js` de la raíz del repo no se despliega; la lógica de cabeceras debe ir en el proxy o en el CDN.
- **Al probar contra el CDN**: enviar siempre `Accept: image/webp` en pruebas manuales y en el script de calentamiento.
- **Lighthouse móvil**: distinguir el LCP simulado (Lantern) del observado antes de tocar código; aquí 5,0 s simulados frente a 1,1 s reales.
