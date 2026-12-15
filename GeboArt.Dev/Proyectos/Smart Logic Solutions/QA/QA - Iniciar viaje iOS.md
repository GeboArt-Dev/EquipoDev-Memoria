---
tags: [smart-logic-solutions, qa]
---
# QA - Iniciar viaje iOS (#191, v2.18.2)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Resultado de ejecución
- `node --test Tests`: 829/829 en verde (825 del dev + 4 añadidos por QA).
- Build: MSBuild Restore (RestorePackagesConfig) + Debug: exit 0, solo warnings previos (CS0168). No se tocó C#.

## Verificación
| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| 1. iOS ofrece Google Maps, Waze, Apple Maps (`comgooglemaps://`, `waze://`, `maps://`) | J12, J9, K1 | OK |
| 2. Respaldo web si la app no abre; no se dispara si abrió | J15, J16, K1, K2 | OK |
| 3. Recuerda última elección (localStorage) y se puede cambiar | J13, J14, K1, K2 | OK |
| 4. Android/escritorio sin cambios (diff: solo se retiró la rama ios de `enlaceViaje`) | J2, J9 | OK |
| 5. «Sin localización» y validación de coordenadas antes de URLs | J1, J9, J17, K3, K4 | OK |
| 6. Accesibilidad hoja (role dialog, aria-modal, foco, Escape, Cancelar, fondo) y no rompe otros botones | K1, K3 (delegación acotada a `#MENSAJERO .mj-btn-viaje[data-lat]`) | OK |
| 7. Novedades coherentes (Delivery/Interno, «Dónde:»), clave Tutor cambiada, README, sin fijar versión | notas-version.test.js (regex `v\d+`) | OK |

## Tests añadidos
`Tests/Mensajero/mensajero-hoja-mapas.test.js` (K1-K4, DOM falso): clic → hoja → elección → esquema → respaldo; app abierta sin respaldo; orden por última elección; Escape/Cancelar/fondo con retorno de foco; coordenadas inválidas sin hoja; `data-mapa` manipulado sin navegación; almacenamiento nulo.

## Bugs / observaciones (ninguno bloqueante)
1. Baja: la hoja no atrapa el foco (Tab puede salir al fondo) pese a `aria-modal`. Esperado: foco contenido. Obtenido: Tab sale de la hoja.
2. Baja: los listeners `pagehide`/`visibilitychange` con `once` quedan colgados si no se disparan (inocuo).
3. Riesgo no verificable sin dispositivo: iOS puede mostrar un aviso de confirmación al abrir el esquema; el respaldo a 1,5 s podría navegar a la web mientras el usuario decide. Y si la app no está instalada, iOS puede mostrar un aviso de URL inválida antes del respaldo. Requiere prueba manual en iPhone (Google Maps instalado/no instalado).
4. Limitación: el Google Maps en iOS por esquema requiere, para detección, `LSApplicationQueriesSchemes` solo en apps nativas; en web no aplica. Sin impacto.

## Veredicto: **APROBADO**
(Condicionado a prueba manual en iPhone real tras desplegar a development.)
