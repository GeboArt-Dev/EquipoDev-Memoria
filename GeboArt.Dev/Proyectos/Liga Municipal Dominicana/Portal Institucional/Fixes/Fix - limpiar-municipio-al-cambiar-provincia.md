---
tags: [portal-institucional-lmd, fix]
fecha: 2026-11-19
---

# Fix - limpiar municipio/junta al cambiar provincia

Indice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Cuenta: [[LMD]]

## Bug
En el Directorio (portada), tras elegir un municipio/junta y cambiar la provincia, el combobox conservaba el valor previo.

## RCA
- `liga-municipal-dominicana/assets/js/home-portal.js:974-979` (listener `change` de `provinceSelect`): solo relanzaba `doSearch(searchInput.value, provVal)` con el texto previo; no limpiaba input, X, `currentItems`, listbox ni ARIA.
- La seleccion no usa ID oculto: el estado es `searchInput.value` + `currentItems` (`selectOption`, linea 768).
- El tema hijo no sobrescribe el directorio (solo `functions.php`, plantillas basicas y assets propios).

## Parche
El handler `change` aborta la peticion en vuelo, vacia input, `currentItems`, `currentQuery`, `lastFailedArgs` y el listbox, llama `updateClearButton()` y `hideListbox()` (aria-expanded=false, sin aria-activedescendant). Si hay provincia, ejecuta `doSearch('', provVal)` para listar solo la nueva provincia; si queda vacia, no consulta. Sin cambios de UI ni contratos REST.

## Test
`liga-municipal-dominicana/tests/test-directory-province-reset.js` (Node puro, `vm` + DOM stub; ejecuta el JS real). Sin el fix falla ("input de municipio vacio"); con el fix pasa (4 escenarios). Las suites existentes `test-qa-directory-reactive.js` (23/23) y `test-qa-directory-cache.js` (27/27) siguen en verde.

## No validado
Comportamiento en navegador real/WordPress con REST real, lectores de pantalla, y `php -l` (no se modifico PHP).
