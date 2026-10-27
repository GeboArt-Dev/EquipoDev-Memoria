---
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, operaciones]
adaptado: 2026-10-26
---

# Verificacion WebDeploy Frontend (VS)

Fecha: 2026-04-16
Ruta evaluada: `D:\GeboArt.Dev\kelororiginalclothing.com\frontend`

## 1. EXPLORE (sin cambios)

Archivos revisados:
- `frontend/App_Data/PublishProfiles/FrontEnd.pubxml`
- `frontend/website.publishproj`
- `frontend/package.json`
- `frontend/web.config`
- Resultado real de `npm run build`

Hallazgos clave:
- El script de build es `next build` (`package.json`), por tanto el output esperado es `.next`.
- El perfil `FrontEnd.pubxml` ejecuta `npm run build` antes de publicar.
- El publish excluye solo artefactos no requeridos de `.next` (`dev`, `cache`, `diagnostics`, `types`) y no excluye `server/static/BUILD_ID`, que si son requeridos.
- `web.config` inicia `node server.js` en produccion, consistente con despliegue de Next.js SSR usando `.next`.

## 2. PLAN (minimalista)

1. Confirmar correspondencia entre `npm run build` y carpeta publicada.
2. Confirmar que el perfil de VS no excluya archivos necesarios del runtime.
3. Si hay inconsistencia, corregir solo en `FrontEnd.pubxml`.
4. Si no hay inconsistencia, no modificar codigo/config.

## 3. IMPLEMENT

Resultado:
- No se requieren cambios para cumplir el objetivo solicitado de que VS publique contenido generado por `npm run build`.
- Se mantiene configuracion actual para evitar complejidad innecesaria.

Nota de riesgo operativo (no bloqueante para esta verificacion):
- `node_modules` esta excluido del deploy. En servidores nuevos, debe existir instalacion previa de dependencias o el proceso `node server.js` puede fallar.
