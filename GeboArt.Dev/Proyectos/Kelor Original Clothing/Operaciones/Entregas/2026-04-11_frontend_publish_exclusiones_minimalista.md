---
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, operaciones]
adaptado: 2026-10-26
---

# Plan de ejecucion - Exclusion de archivos en publish frontend

Fecha: 2026-04-11
Ruta objetivo: frontend/App_Data/PublishProfiles/kelor2023-001-subsite4 - Web Deploy.pubxml
Enfoque: Minimalista (eliminar lo no esencial antes de optimizar)

## 1) CUESTIONAR REQUISITO
- Objetivo real: reducir peso/tiempo/riesgo de publish evitando subir archivos y carpetas de desarrollo que no forman parte del runtime en servidor.
- Restriccion: no excluir artefactos de ejecucion requeridos por Next.js + server.js en IIS (web.config, .next util, public, codigo runtime necesario).

## 2) ELIMINAR PARTES O PROCESOS
Excluir del despliegue (no esenciales para runtime):
- Archivos de entorno/local y metadatos: .env.example, .env.local, .env.production, .gitattributes, .gitignore, .tmp-dev.log.
- Archivos de documentacion: README.md, README.TECNICO.md, README.USO.md.
- Archivos de toolchain de desarrollo: eslint.config.mjs, next-env.d.ts, tsconfig.json, tsconfig.tsbuildinfo.
- Carpetas de desarrollo/local: .git, .vs, .local-testing, docs, OLD_FrontEnd, node_modules.
- Cache y trazas no runtime de build: .next\cache, .next\diagnostics, .next\types.
- Perfiles de publish locales: App_Data (solo contiene PublishProfiles en este proyecto).

## 3) OPTIMIZAR SOLO LO QUE QUEDO
- Mantener solo runtime util para host: server.js, web.config, .next (excepto cache/diagnostics/types), public y codigo necesario para atencion de requests.
- No introducir cambios funcionales en app ni pipeline.

## 4) ACELERAR RITMO DE PRODUCCION
- Menos transferencia en MSDeploy.
- Menos drift entre local y server por archivos no productivos.

## 5) AUTOMATIZAR (al final)
- Dejar exclusiones en pubxml para que Visual Studio las aplique en cada publish sin intervencion manual.

## 6) VERIFICACION
- Validar estructura XML del pubxml.
- Revisar diff para confirmar que solo se tocó el perfil solicitado.

## 7) COMMIT + PR
- Si el usuario confirma, crear commit con mensaje: chore(frontend): excluir archivos no esenciales del publish profile Web Deploy.
- Abrir PR con resumen de exclusiones y beneficios (peso, costo, fallas, complejidad).
