---
tags: [kelor-original-clothing, aprendizaje]
---

# Aprendizaje - pool IIS compartido se duerme

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · Pendientes: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]]

- **Hecho (dueño, 2026-10-30)**: el pool `development-test` del hosting compartido se apaga por inactividad. La primera visita lo arranca y tarda ~12 s (medido: `/es` 12,2 s la primera vez y 0,36-0,44 s después; TTFB 0,37 s, el resto espera los datos del backend).
- **Restricción**: soporte del hosting confirma que, al ser servidor compartido, no se puede activar `Start Mode = AlwaysRunning`.
- **Pool compartido**: `development-test` (ASP.NET 4.x, Integrated, límite 3072 MB) aloja 4 sitios: `adminbackendtest`, `slsbackendtest`, `tiendabackendtest` y `TiendaFrontendTest` (Node vía httpPlatformHandler). Comparten proceso y memoria: un reciclaje o caída afecta a los cuatro.
- **Cambio a 64 bits (dueño, 2026-10-30)**: revisado el backend, ningún `.csproj` fuerza `PlatformTarget` x86 ni `Prefer32Bit`, y no hay DLL fuera de NuGet. Paquetes con parte nativa solo en `CapaPresentacionAdmin`: IronPdf (`IronSoftware.Native.PdfModel`, soporta x64) y `Pkcs11Interop` (gestionado; solo carga nativo si se usa un token PKCS#11). Riesgo bajo; falta probar la generación de PDF del admin.
- **Mitigación sin AlwaysRunning (decidida)**: ping interno desde el propio Node cada ~2 min a la URL pública `/api/keepalive`, que también llama a `tiendabackendtest`. Tiene que ser la URL pública, porque llamar a localhost o al puerto de Node no pasa por IIS y no reinicia el idle timeout. El dueño descartó servicios externos. Ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - keepalive-pool-iis|Fix - keepalive-pool-iis]]. La configuración va en las variables de entorno del pool IIS, que Node hereda vía httpPlatformHandler.
- **Alternativas a pedir a soporte**: `idleTimeoutAction = Suspend` (el pool se suspende en memoria y despierta en menos de un segundo) y `preloadEnabled = true` (calienta el proceso tras cada reciclaje). No evita el arranque en frío tras un reciclaje periódico o un despliegue; para eso, el calentamiento de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Despliegue|Wiki frontend - Despliegue §7]].

## Actualización 2026-11-01: el ping funciona; la espera viene de las llamadas al backend
- **El ping llega:** los logs de IIS de `tiendabackendtest` (`u_ex261029`…`u_ex261101`) muestran `GET /api/public/config` con agente `node` y estado 200 cada ~2 min. Node no se reinició entre el 30/10 21:28 y el 01/11 09:31 (un solo `node.log`), así que el pool no se durmió.
- **Aun así, la primera visita tarda ~11 s** (primer byte ~1 s). En la visita del 31/10 02:41:41 UTC, todo el bloque inicial terminó en 3 s y después `PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`, `TIENDA_PRODUCTOS_DESTACADOS_TIPO_DETALLE_PRODUCTO_WEB` y 4 × `TIENDA_PRODUCTO_BUSCAR_WEB` terminaron 7 s más tarde. En todas las primeras visitas del log se repite: inicio → `/api/public/home` en 3-8 s, y `home` → última búsqueda en 5-8 s (hasta 28-30 s cuando hay más llamadas). La segunda visita es rápida porque Next cachea los datos (`HOME_PUBLIC_REVALIDATE_SECONDS = 20` en `src/services/home.ts`).
- **Conclusión**: el problema ya no es el pool sino la cadena de llamadas de la portada: consultas por categoría lentas, encadenadas tras el primer bloque y sin caché útil entre visitas. El IIS de este hosting no registra `time-taken`, así que no se sabe si cada búsqueda tarda 6-7 s o si arrancan tarde.
- **Ruido detectado**: cada render llama a `/api/public/menu` y `/api/public/i18n/es`, que dan 404 en el backend.
- **Nombres reales de `node.log`**: IIS no rellena con ceros la fecha (`node.log_33004_2026103112819.log`, `node.log_68116_202611193156.log`), así que el paso "Revisar node.log" de `deploy.yml` (regex de 14 dígitos, PR #237) no encontrará ninguno.
