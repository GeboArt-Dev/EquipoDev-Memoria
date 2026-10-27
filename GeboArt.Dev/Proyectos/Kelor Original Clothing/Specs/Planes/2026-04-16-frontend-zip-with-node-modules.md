---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Zip frontend autocontenido (sin terminal en servidor)

Fecha: 2026-04-16

## 1. EXPLORE

- El servidor remoto no tiene acceso a terminal.
- El despliegue anterior dependia de instalar `node_modules` en servidor.

## 2. PLAN

1. Preparar carpeta temporal con dependencias de produccion (`npm ci --omit=dev`).
2. Copiar artefactos runtime del frontend.
3. Comprimir en un zip autocontenido listo para subir.

## 3. IMPLEMENT

Zip generado:
- `D:\GeboArt.Dev\kelororiginalclothing.com\.workplans\artifacts\frontend-deploy-with-node_modules-20260416-231550.zip`

Tamano:
- `97,635,247` bytes (~93.1 MB)

Incluye:
- `.next` (sin `dev/cache/diagnostics/types`)
- `public/`
- `node_modules/` (solo produccion)
- `server.js`
- `web.config`
- `package.json`
- `package-lock.json`
- `next.config.ts`
- `.env.production`
