---
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, operaciones]
adaptado: 2026-10-26
---

# Configurar WebDeploy VS para publicar runtime exacto

Fecha: 2026-04-16
Proyecto: `D:\GeboArt.Dev\kelororiginalclothing.com\frontend`

## 1. EXPLORE

- El despliegue que funciono en servidor fue un zip con:
  - `.next` (sin `dev/cache/diagnostics/types`)
  - `public/`
  - `node_modules` de produccion
  - `server.js`, `web.config`, `package*.json`, `next.config.ts`, `.env.production`
- El perfil VS actual excluye `node_modules`, por eso no replica ese paquete.
- El perfil VS actual ejecuta `npm run build` pero no fuerza `BACKEND_TARGET=remote`.

## 2. PLAN

1. Ajustar `FrontEnd.pubxml` para:
   - dejar de excluir `node_modules`,
   - ejecutar build con `BACKEND_TARGET=remote`,
   - podar dependencias de desarrollo (`npm prune --omit=dev`) antes de publicar.
2. Ajustar `website.publishproj` para excluir tambien `.next\diagnostics` y `.next\types`.
3. Verificar build local y consistencia de los cambios.

## 3. IMPLEMENT

- `FrontEnd.pubxml` actualizado:
  - `node_modules` se quito de `ExcludeFoldersFromDeployment`.
  - Nuevo target `PrepareFrontendRuntimeBeforePublish`:
    - `npm ci`
    - `BACKEND_TARGET=remote npm run build`
    - `npm prune --omit=dev`
- `website.publishproj` actualizado:
  - Exclusion adicional de `.next\diagnostics\**\*.*`.
  - Exclusion adicional de `.next\types\**\*.*`.
- Validacion:
  - `npm run build` OK.
