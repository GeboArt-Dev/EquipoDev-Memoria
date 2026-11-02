---
tags: [kelor-original-clothing, aprendizaje]
---

# Aprendizaje - TLS desactivado en env versionado

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - tls-verificacion-produccion|Fix - tls-verificacion-produccion]]

- **Patrón**: un ajuste para salir del paso (`NODE_TLS_REJECT_UNAUTHORIZED=0`) se añadió a `.env.production`, que está versionado y se copia en cada despliegue. Quedó activo meses en el servidor sin que nadie lo viera en el código, porque el código solo lo fija en desarrollo.
- **Cómo se detectó**: Node escribe un aviso en `node.log` al arrancar con esa variable. Revisar los logs de arranque tras cada despliegue descubre configuraciones inseguras que no están en el código.
- **Regla**: nunca desactivar la verificación TLS en un `.env` desplegable. Si un host tiene un certificado propio o interno, añadir su CA con `NODE_EXTRA_CA_CERTS`.
- **Control**: test de regresión `__tests__/config/env-production-tls.test.ts`, que falla si la clave vuelve con un valor distinto de `1`.
- **Antes de quitarla**: verificar con la verificación activa (curl sin `-k` y `fetch` de Node) los certificados de todos los hosts a los que llama el servidor.
