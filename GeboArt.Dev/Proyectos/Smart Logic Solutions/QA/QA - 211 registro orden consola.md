---
tags: [smart-logic-solutions, qa]
---
# QA - 211 registro orden consola

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Fix #211 (v2.20.10, rama `fix/211-registro-orden-consola`, sin commit). Helper `HE_Cierre.alCerrar` en `Js/Home_E/Home_Empresas_Cierre.js`.

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| Guardar domicilio y nacional sin errores de consola (la etiqueta no destruye el formulario durante el cierre) | `cierre-modal.test.js`: etiqueta NO se abre hasta hidden.bs.modal; ambos guardados usan el helper | OK |
| La etiqueta se abre una sola vez | `cierre-modal.test.js`: respaldo y hidden no repiten; QA: error en acción, reapertura <800 ms, aperturas sucesivas | OK |
| Pantalla usable (sin fondo oscuro ni scroll bloqueado) | Cubierto por diseño: el helper llama `.modal("hide")` y espera `hidden`. Sin test de navegador (modal simulado) | OK (verificar en development) |
| Test de regresión, tests en verde | 6 de dev + 4 de QA; C# 2761/0, JS 1035/0 | OK |
| Novedades y README | Nota 2.20.10 (1 punto, "Dónde:", menos de 120 caracteres), clave `2026-12-v22010` en los 3 tipos, entrada README | OK |
| #214 sigue vigente | `celulares-internacionales.test.js` y `validacion-orden.test.js` en verde (Tests/Ordenes) | OK |
| Script cargado antes de Home_Empresas.js y registrado en csproj | Test de dev + revisión (cshtml:383, csproj:485) | OK |

## Casos límite del helper (QA: `Tests/Ordenes/cierre-modal-bordes.test.js`, 4 pruebas)
- Modal cerrado o inexistente: acción inmediata. OK.
- hidden y respaldo: una sola ejecución, manejador retirado. OK.
- Error en la acción: no se repite ni deja manejadores. OK.
- Reapertura antes de 800 ms: hidden no llega, el respaldo ejecuta una vez (la etiqueta abre sobre el modal reabierto; aceptable). OK.
- Desenganche: usa `off("hidden.bs.modal", fn)` por referencia, no por espacio de nombres; equivalente, sin acumulación en aperturas sucesivas. OK.
- Doble guardado: el helper no deduplica entre llamadas (2ª llamada con modal ya cerrado ejecuta de inmediato), pero el botón Procesar se deshabilita (Home_Empresas.js:570 y :1029) hasta `complete`. Riesgo bajo.

## Revisión de regex (WhatsAppUnitTests.cs:2840)
`\d{4}` pasa a `\d{4,}` porque la clave `2026-12-v22010` tiene 5 dígitos. Justificado; solo afloja la longitud de la clave nueva, y `Tutor.contains` sigue exigiendo el texto de anticipo.

## Bugs
- Menor (documental): README declara "6 pruebas JS nuevas" y 1031 de JS; con las 4 pruebas de QA el total es 1035 (10 nuevas). Actualizar si se conservan.
- Observación: `VERSION` es 2.20.8 mientras existen notas 2.20.9 y 2.20.10 (las sube el CI); sin impacto, los tests de notas pasan.

## Ejecución
- MSBuild Debug (SLS_MVC.sln): 0 errores.
- csc + WhatsAppUnitTests.exe: 2761 aprobados, 0 fallidos.
- node --test (carpetas del CI): 1035 pruebas, 1035 OK, 0 fallos.

## Veredicto: **APROBADO**
