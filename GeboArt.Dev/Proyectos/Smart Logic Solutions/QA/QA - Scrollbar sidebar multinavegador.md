---
tags: [SLS, qa]
---
# QA - Scrollbar sidebar multinavegador
Proyecto: [[Proyectos/SLS/Inicio]]

## Verificación
| Criterio | Test / Evidencia | Resultado |
|---|---|---|
| 1. Barra fina, oscura, sin flechas en Chrome/Edge (<121 y >=121), Firefox, Safari | `Test_Notas002_Sidebar_ScrollbarFina_MultiNavegador` + análisis de cascada | OK |
| 2. Scroll sigue operativo; pie `.sb-sidenav-footer` intacto; `min-height:0` no colapsa | Análisis CSS (Site.css) + suite completa | OK |
| 3. Compila y suite verde | MSBuild Debug OK; WhatsAppUnitTests 61 APROBADOS / 0 FALLIDOS; node --test Tests/Notas: 10 pass / 0 fail | OK |

## Análisis de cascada
- Selector `#sidenavAccordion .sb-sidenav-menu` (1 ID + 1 clase). La regla de Site.css (`.sb-nav-fixed #layoutSidenav #layoutSidenav_nav .sb-sidenav .sb-sidenav-menu`, 2 IDs) tiene mayor especificidad, pero solo declara `overflow-y:auto`: no hay propiedades en común, sin colisión.
- Ni Site.css, ni `Content/bundles/site-styles.min.css`, ni `SLS_Modulos_Comunes.css` declaran `scrollbar-*` sobre el menú (único `scrollbar-width` en SLS_Modulos_Comunes es `.ruta-lista`, ajeno). Grep en el min.css: 0 coincidencias de "scrollbar".
- Orden en `_Layout.cshtml`: site-styles.min.css (l.23) -> sweet-alert -> DataTables -> Entrenamiento.css (l.26, `?v=` por VersionArchivosFilter) -> SLS_Modulos_Comunes.css. Ningún bundle se carga después de Entrenamiento.css.
- Chromium >=121 / Firefox: `scrollbar-width:thin` + `scrollbar-color` (dentro de @supports) aplican y anulan ::-webkit-scrollbar (esperado). Safari y Chromium antiguo: ::-webkit-scrollbar 6px, track transparente, thumb rgba(255,255,255,.22), button oculto 0x0. Colores acordes al fondo #212529.
- Scroll/pie: `.sb-sidenav` es flex column height:100%; `.sb-sidenav-menu` flex-grow:1 con overflow-y:auto; `min-height:0` es justo lo que permite que el flex-item se encoja y scrollee (no colapsa, porque flex-grow lo expande). `.sb-sidenav-footer` tiene `flex-shrink:0`, fuera del contenedor con scroll; el diff no lo toca. overscroll-behavior:contain solo evita encadenar scroll al body.

## Bugs
Ninguno bloqueante. Observación menor: verificación visual real en navegadores no ejecutada (sin entorno de render); conclusión basada en cascada y test de contenido. El test es de contenido (regex sobre CSS), no de render.

## Veredicto: **APROBADO**
