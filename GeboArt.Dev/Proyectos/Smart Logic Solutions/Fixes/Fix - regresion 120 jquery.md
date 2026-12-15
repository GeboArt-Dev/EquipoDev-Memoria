---
tags: [Smart Logic Solutions, fix]
---
# Fix - regresion 120 jquery (v2.23.1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Sintoma
En 2.23.0 la consola mostraba `Uncaught ReferenceError: $ is not defined` en `Home_A_F_D_Consulta.js:217`, `Home_A_F_E_Consulta.js:193` y `Delivery.js:9`. El boton Devolver de la fila no se enlazaba y Gestion de Mensajeros no cargaba la tabla.

## Causa
`_Layout.cshtml` carga jQuery (main-bundle) al final; los scripts de vista van en linea antes y se ejecutan sin `$`. Los dos de Home_A (#120, PR #236) enlazaban `$(document).on(...)` a nivel superior. `Delivery.js` hacia `$.fn.dataTable.ext.search.push` a nivel superior: lo introdujo 284b7c7 (#101, filtro de estado de mensajeros), no el #120. Barrido con `vm` sin jQuery sobre Home_A, Home_E y Delivery: solo esos tres fallaban.

## Correccion
Funcion autoinvocada que espera `DOMContentLoaded` si `$` no existe (patron de `Recogida_Config.js`); off/on con espacio `.homeAD`/`.homeAE`, sin duplicar. Home_A conserva la guarda `typeof document` para las pruebas existentes.

## Pruebas
`Tests/Seguridad/jquery-orden-carga.test.js` (21): evalua cada JS de Home_A, Home_E y Delivery sin jQuery y comprueba el enlace al cargar el DOM. 2852 C# y 1149 JS en verde.

## Entrega
Novedad 2.23.1 en `Notas_Version.js`, clave `2026-12-v2231` (Interno) en `Tutor.js`, README. Sin commit.
