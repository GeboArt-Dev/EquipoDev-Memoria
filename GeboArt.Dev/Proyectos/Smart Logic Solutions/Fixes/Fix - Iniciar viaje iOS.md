---
tags: [smart-logic-solutions, fix]
---
# Fix - Iniciar viaje iOS (#191, v2.18.2)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## RCA
En `/Delivery/Home` (mensajero), `MJ_Enlaces.enlaceViaje` devolvía en iOS un enlace `https://maps.apple.com/?daddr=...&dirflg=d`. Ese universal link lo resuelve siempre Apple Maps, sin selector. En Android el `intent:` con esquema `geo:` abre el selector nativo, por eso allí sí se elige app. Origen: issue #89.

## Cambio
- iOS: el botón ya no es un enlace sino un `button` (`data-lat`, `data-lng`) que abre una hoja inferior (`MJ_Enlaces.abrirHojaMapas`) con Google Maps, Waze y Apple Maps.
- Esquemas: `comgooglemaps://?daddr=lat,lng&directionsmode=driving`, `waze://?ll=lat,lng&navigate=yes`, `maps://?daddr=lat,lng&dirflg=d`. Si a 1,5 s la página sigue visible (sin `pagehide` ni `visibilitychange`) se muestra un aviso con enlace «¿No se abrió? Abrir X en la web» (`target=_blank`); nunca se navega sola, porque Safari puede estar mostrando «¿Abrir en app?» y se sacaría al mensajero de Mis entregas. Webs: Google `maps/dir/?api=1`, `waze.com/ul`, `maps.apple.com`. El temporizador se cancela al relanzar, los listeners se retiran al correr y Tab queda atrapado en las hojas.
- La última app elegida se guarda en `localStorage` (`sls_mj_mapa_v1`) y se muestra primero.
- Android y escritorio sin cambios; sin coordenadas sigue «Sin localización».
- Funciones puras testeables: `opcionesViaje`, `leerMapa`, `guardarMapa`, `lanzarMapa`, `htmlOpcionesViaje`.
- Archivos: `Mensajero_Enlaces.js`, `Mensajero.js` (delegación del clic), `Mensajero.css` (`.mj-mapa-*`), `Notas_Version.js` (2.18.2), `Tutor.js` (`2026-12-v2182`), `README.md`, pruebas `mensajero-enlaces.test.js` (J12-J17) y `notas-version.test.js`.
- Pruebas: 832 de JS en verde (J12-J17, J16b, K1-K6 en `mensajero-hoja-mapas.test.js`). El build C# no se pudo verificar en el worktree (falta la carpeta `packages`).
