---
tags: [Smart Logic Solutions, qa]
---
# QA - Resumen y aviso de novedades del cierre (v2.17.2, issue 136)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Nota del dev: Fixes/Fix - Resumen y aviso de novedades del cierre. Worktree D:\GeboArt.Dev\SLS-wt-136fix3, rama fix/136-resumen-novedades.

## Ejecución (como el CI)
- JS: `node --test` con Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja: **793/793 OK**.
- C#: MSBuild Release de la solución OK; csc con la lista de archivos del workflow; `Tests/bin/WhatsAppUnitTests.exe`: **2489 OK, 2 FALLIDOS** (el dev declaró 2491 en verde sin ejecutarlo).

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| Aside fijo solo desde xl; columna principal col-xl-8 | cierre-caja-resumen-ancho RA1, rediseno RD8 | OK |
| Resumen en línea 576-1199 (d-none d-sm-block d-xl-none), sin duplicado visible (aside xl+, línea sm-xl, barra <sm; offcanvas cerrado) | RA2 + revisión del DOM | OK |
| Pintado único alimenta 3 ubicaciones (`$(".cc-resumen-cuerpo").html(Html_Resumen)`, líneas 1098 y 1170 de Cierre_Caja.js) | RD8 + revisión | OK |
| Accesibilidad: regiones/títulos repetidos solo en bloques display:none; sin IDs en el HTML del resumen | revisión estática | OK |
| Usuario que vio 2.17.0 ve solo 2.17.1 y 2.17.2 | notas-version "quien solo vio..." (con 2.17.1 vista); lógica `notasPendientes` equivalente | OK |
| Sin historial ve 2.17.0-2.17.2; usuario nuevo no recibe otras versiones menores; tope 5 | notas-version "recientes" y "sin historial" | OK |
| Filtrado `para` por tipo | notas-version "respeta para por tipo" | OK |
| Fallo de consulta no rompe ni muestra aviso (`recientes.every(vistas !== undefined)`; `$.when` rechazado no entra en done) | revisión de código; sin test directo del flujo Tutor | OK (sin test) |
| Clave Tutor 2026-12-v2172 y nota 2.17.2 Interno | notas-version | OK |
| Contrato C# del aviso (Etiquetas 003) | Test_Etiquetas003_AvisoNovedades_V220 | FALLA |
| Puntos de la nota más reciente <= 120 caracteres | BotEntradaPermitidosTests (línea 158) | FALLA |

## Bugs
1. **Alta (bloquea CI)**: `Test_Etiquetas003_AvisoNovedades_V220` (Tests/WhatsAppUnitTests.cs ~3041) exige el literal `cuerpoNotas(t)` en Tutor.js; ahora es `cuerpoNotas(t, lista)`. Repro: ejecutar WhatsAppUnitTests.exe. Esperado: PASS. Obtenido: FAIL "Tutor.js sin la entrada 2.2.0". Corrección: actualizar el test (o el código) para aceptar la nueva firma.
2. **Alta (bloquea CI)**: segundo punto de la nota 2.17.2 en Notas_Version.js mide 128 caracteres (máx. 120): "El aviso de novedades ahora muestra también lo que no alcanzó a ver de la versión anterior. Dónde: aviso de novedades al entrar." Repro: mismo runner, "Novedades: cada punto de la nota mas reciente mide 120 caracteres o menos". Corrección: acortar el texto.
3. **Media (README)**: la entrada v2.17.2 afirma "2491 de C# en verde", falso hasta corregir 1 y 2. Además las notas finales a usuario deben pasar el validador del skill release-notes si aplica.
4. **Baja (cobertura)**: el flujo `novedades()` de Tutor.js (consultas por clave, marcar todas al cerrar, fallo de consulta) solo tiene pruebas de cadena sobre el código, no de comportamiento.

Los tests JS no fijan versión salvo la clave de Tutor (patrón del repo). Conteo JS del README (793) coincide.

## Veredicto inicial: RECHAZADO (bugs 1-3 corregidos)
Vuelve al dev: corregir bugs 1 y 2, volver a correr el runner C# (esperado 2491/2491) y ajustar el README. El cambio visual del resumen es correcto.

Nota de entorno: para compilar se creó una junction `packages` en el worktree hacia el repo principal (ignorada por git); `Tests/bin` y `bin/obj` son artefactos de build.

## Revalidación tras correcciones
- Diff verificado: regex tolerante en Test_Etiquetas003 y punto 2.17.2 acortado (101 caracteres).
- JS 793/793; recompilación OK; runner C# **2491 aprobados, 0 fallidos**.
- validar-nota.mjs (audiencia usuario, proyecto Smart Logic Solutions, 2.17.2): válida, 0 infracciones.
- README coherente con los conteos (793 JS, 2491 C#). La junction `packages` no aparece en git status (ignorada).
- Bug 4 (cobertura de comportamiento de Tutor.js) queda como deuda baja, no bloqueante.

## Veredicto final: **APROBADO**
