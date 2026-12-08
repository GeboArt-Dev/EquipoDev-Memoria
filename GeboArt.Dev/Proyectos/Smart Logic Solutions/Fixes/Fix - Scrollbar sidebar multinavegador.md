---
tipo: fix
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-12-05
estado: QA APROBADO (vuelta 1), reviewer LISTO PARA MERGE (vuelta 2); sin commit, pendiente verificación visual del dueño
tags: [sls, fix, ui, sidebar]
---
# Fix - Scrollbar del menú lateral fina en todos los navegadores

Proyecto: [[SLS]] (índice del proyecto: `SLS.md`). QA: [[QA - Scrollbar sidebar multinavegador|QA - Scrollbar sidebar multinavegador]].

## Síntoma
El menú lateral oscuro del layout admin (`_Layout.cshtml` / `_Menu.cshtml`) mostraba la barra de desplazamiento nativa de Windows, gris clara y con flechas, a todo lo alto del menú. Se veía en v2.2.0, con el pie "SLS v2.2.0" y el botón (i) de notas de versión.

## Causa raíz
- En git no hay ningún arreglo anterior del scrollbar del sidebar. `git log --all -S"webkit-scrollbar"` no devuelve nada, y el único `scrollbar-width` es el de `.ruta-lista` en `SLS_Modulos_Comunes.css`. El arreglo que el dueño recuerda no quedó versionado (pudo hacerse fuera del repo, en otra rama o en un bundle).
- Los commits `ad58981` y `7d0d60c` (pie con el botón de notas) no tocan el contenedor que hace scroll, así que no son la causa.
- El elemento que hace scroll es `#sidenavAccordion .sb-sidenav-menu`: `Content/Site.css` le da `overflow-y: auto` y no tenía ningún estilo de scrollbar.

## Solución
Bloque nuevo al final de `CapaPresentacionAdmin/CSS/Entrenamiento.css`, que se carga después de `site-styles.min.css` con cache-busting `?v=` por hash:
- `::-webkit-scrollbar` de 6px con track transparente y thumb `rgba(255,255,255,.22)` (`.4` en hover). `::-webkit-scrollbar-button { display:none; width:0; height:0 }` quita las flechas. Lo usan Chrome, Edge, Opera y Safari.
- `@supports not selector(::-webkit-scrollbar) { scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.28) transparent }` solo aplica en Firefox. Motivo: en Chromium 121 o superior, `scrollbar-width` y `scrollbar-color` anulan las reglas `::-webkit-scrollbar*`, y la barra `thin` de Windows puede volver a mostrar flechas (hallazgo Mayor del reviewer en la vuelta 1).
- `overscroll-behavior: contain` y `min-height: 0` en el contenedor. El pie `.sb-sidenav-footer` (flex-shrink 0, fuera del scroll), el botón (i), el punto rojo y el tooltip no cambian.

## Test
`Test_Notas002_Sidebar_ScrollbarFina_MultiNavegador` en `Tests/WhatsAppUnitTests.cs` comprueba:
- el `overflow-y:auto` del menú;
- las reglas webkit, incluidos los botones ocultos;
- el `@supports not selector(...)` con `scrollbar-width` y `scrollbar-color`;
- la carga de `Entrenamiento.css?v=` en `_Layout.cshtml`;
- `id="sidenavAccordion"` y `sb-sidenav-menu` en `_Menu.cshtml`.

## Resultados
- MSBuild de `SLS_MVC.sln` en Debug: 0 errores.
- `WhatsAppUnitTests.exe`: 61 aprobados y 0 fallidos.
- `node --test Tests/Notas/*.test.js`: 10 de 10.
- No se ha comprobado a ojo en el navegador. El dueño debe hacer Ctrl+F5 en Edge o Chrome y en Firefox.

## Archivos
- `CapaPresentacionAdmin/CSS/Entrenamiento.css`
- `Tests/WhatsAppUnitTests.cs`
