---
tipo: evidencia
proyecto: EquipoDev-Memoria
estado: preservado con atribución limitada
fecha: 2026-10-27
tags: [equipodev-memoria, concurrencia]
---

# Concurrencia - renombre KOC 20261027

Al retomar se encontró que el índice `Kelor Original Clothing/Inicio.md` había sido renombrado a `KOC.md` y que referencias entrantes usaban `[[KOC]]`. El proceso autor no se identifica; los cambios son ajenos al implementador de esta migración. La carpeta del proyecto conserva su nombre.

Se identificaron 95 diferencias frente a la última salida registrada: el renombre, enlaces al índice, finales de línea y una entrada nueva a la especificación `externalizar-secretos-backend`. Los documentos actuales se conservaron sin escribir sobre ellos. La nueva especificación es contenido externo posterior al inventario, no una entrega de este fix.

`mapa-antes-concurrencia-20261027.json` y `resultado-antes-concurrencia-20261027.json` conservan el estado y fallo estricto previos a la reconciliación. `ediciones-concurrentes-20261027.json` registra rutas antes/después, hashes, diff y parches reversibles. El mapa actual agrega estos parches con tipo `edicion_concurrente_20261027` y conserva el destino anterior del índice. No se alteraron la línea base ni los ZIP de originales y preparados; no se volvió a ejecutar plan o apply.

La comprobación reconstruye el hash esperado anterior desde los originales y las transformaciones ya registradas antes de aceptar cada delta. Las pruebas sólo certifican conservación documental y resolución de enlaces, no la exactitud funcional de nuevas decisiones o especificaciones externas. El conteo de movimientos actual incluye el renombre externo del índice, separado de los 323 traslados de esta tarea.

En paralelo, se corrigieron exclusivamente los signos `?` introducidos por la codificación de la tabla técnica del README. Esa corrección propia aparece como `correccion_utf8`, separada de la concurrencia.
