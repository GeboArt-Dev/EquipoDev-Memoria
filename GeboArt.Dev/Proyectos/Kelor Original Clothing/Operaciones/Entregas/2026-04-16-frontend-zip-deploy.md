---
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, operaciones]
adaptado: 2026-10-26
---

# Zip de despliegue frontend

Fecha: 2026-04-16

## 1. EXPLORE

- Se confirmo que el frontend usa `next build` + `node server.js`.
- Se genero build con `BACKEND_TARGET=remote` para empaquetado de servidor remoto.

## 2. PLAN

1. Ejecutar build de produccion orientado a remoto.
2. Empaquetar runtime necesario.
3. Excluir artefactos de desarrollo de `.next` (`dev`, `cache`, `diagnostics`, `types`).

## 3. IMPLEMENT

Zip generado:
- `D:\GeboArt.Dev\kelororiginalclothing.com\.workplans\artifacts\frontend-deploy-clean-20260416-230140.zip`

Contenido:
- `.next` (sin `dev/cache/diagnostics/types`)
- `public/`
- `server.js`
- `web.config`
- `package.json`
- `package-lock.json`
- `next.config.ts`
- `.env.production`

Nota operativa:
- `node_modules` no se incluye; instalar dependencias en servidor (`npm ci` o `npm install --omit=dev`) antes de iniciar.
