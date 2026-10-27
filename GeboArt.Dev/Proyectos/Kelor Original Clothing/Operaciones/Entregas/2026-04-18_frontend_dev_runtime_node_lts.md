---
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, operaciones]
adaptado: 2026-10-26
---

# Plan de trabajo - habilitar `npm run dev` en frontend

Fecha: 2026-04-18
Ruta: `frontend/`

## EXPLORE
- Se validó `frontend/package.json`: script principal `dev` usa `next dev --webpack`.
- Se reprodujo falla de runtime:
  - `npm --prefix frontend run dev` con Node `v25.6.0` falla.
  - Error observado: `spawn EPERM` en `next-dev.js` (fork/IPC).
- Se validó estado de `nvm`:
  - `nvm` existe e instala `v22.14.0`.
  - En el entorno actual, `PATH` prioriza `C:\Program Files\nodejs` sobre `nvm`, causando que siga ejecutando Node `v25`.

## PLAN
1. Forzar guía operativa simple para LTS soportado.
2. Bloquear ejecución de `npm run dev` cuando Node no está en rango soportado (`20.x` a `22.x`) con mensaje accionable.
3. Añadir pin de versión para `nvm`.
4. Documentar corrección de PATH en Windows para evitar volver a Node `25`.

## IMPLEMENT
- Se agregó `frontend/scripts/ensure-dev-node.js`.
- Se conectó guard en `frontend/package.json` vía `predev`.
- Se añadió `engines` en `frontend/package.json` (`>=20.9.0 <23`).
- Se añadió `frontend/.nvmrc` con `22.14.0`.
- Se actualizó `frontend/README.USO.md` con pasos de `nvm` y nota de PATH.

## Resultado
- `npm run dev` ahora falla rápido y con instrucción clara cuando usa Node no soportado.
- El proyecto queda preparado para levantar en entorno local con Node LTS y `nvm`.
- Limitación del sandbox de este entorno: persiste `spawn EPERM` aun con Node 22 al ejecutar `next dev` (restricción del runner), por lo que la validación final debe hacerse en tu terminal local.
