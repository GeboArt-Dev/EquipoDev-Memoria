---
tags: [portal-institucional-lmd, qa, devfix]
---
# QA - Fix limpiar municipio al cambiar provincia

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] | Fix: [[Fix - limpiar-municipio-al-cambiar-provincia]]

| Criterio | Test asociado | Resultado |
|---|---|---|
| Cambiar provincia limpia input, X, ARIA, listbox | test-directory-province-reset esc. 1-2 | OK |
| Nueva lista filtrada por nueva provincia, sin `q` | esc. 3 | OK |
| Provincia vacía: cierra listbox, sin consulta | esc. 4 | OK |
| Petición en vuelo abortada; respuesta tardía no repinta | esc. 5 | OK |
| Error previo: reintento no usa args de provincia anterior | esc. 6 | OK |
| Regresión caché LRU / búsqueda reactiva | test-qa-directory-cache (27/27), test-qa-directory-reactive (23/23) | OK |

## Evidencia
- `node --check home-portal.js`: OK. Las 3 suites node: exit 0.
- Contra HEAD (sin fix) el test falla en esc. 2 (`input de municipio vacío`: 'Ayuntamiento de Cevicos' vs '').
- Con el fix del handler pero sin el guard `signal.aborted` en doSearch, el esc. 5 falla (`respuesta tardía no repinta resultados anteriores`): el test discrimina el guard.
- El guard solo actúa con señal abortada; las búsquedas válidas y los hits de caché no se ven afectados (suites de caché y reactiva en verde).

## Bugs
Ninguno abierto. (El bug previo, respuesta tardía repintando tras abortar, fue corregido por dev con el guard.)

## No validado
Navegador real (foco, teclado, lector de pantalla, render), WordPress en runtime. El esc. 6 no se probó aislado contra variantes sin `lastFailedArgs = null`.

## Veredicto: **APROBADO**
