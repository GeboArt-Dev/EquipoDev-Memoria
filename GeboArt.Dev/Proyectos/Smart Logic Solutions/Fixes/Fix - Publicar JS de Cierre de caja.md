---
tags: [Smart Logic Solutions, fix]
---
# Fix - Publicar JS de Cierre de caja (v2.17.1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Síntoma
En development (v2.17.0) Cierre de caja no cargaba: 404 en `/Js/Cierre_Caja/Cierre_Caja_Contador.js` y `Cierre_Caja_Transferencias.js`, luego `TypeError ... reading 'crear'` en `Cierre_Caja.js:98`.

## RCA
Los dos JS nuevos de la entrega 1 del rediseño (#136) existían en disco y en la vista, pero no figuraban como `<Content Include>` en `CapaPresentacionAdmin.csproj`. El proyecto es de estilo antiguo: MSBuild publica solo lo listado, por lo que el paquete salió sin ellos. Los tests JS leían los archivos del repo y no detectaron la omisión.

## Corrección
Dos `<Content Include>` añadidos junto a los demás `Js\Cierre_Caja\...`. No faltaban otros archivos nuevos de la entrega (sin CSS ni vistas nuevas).

## Prevención
`Tests/Notas/publicacion-js-csproj.test.js` (corre en el CI en `Tests/Notas`) recorre los `.cshtml`, extrae cada `~/Js/...js` existente y exige su `<Content Include>`. Verificado: falla sin el arreglo y pasa con él. Regla: todo archivo nuevo servido por el sitio se registra en el `.csproj`.
