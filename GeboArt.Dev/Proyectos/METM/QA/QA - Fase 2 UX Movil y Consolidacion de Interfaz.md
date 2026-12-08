---
tags: [METM, qa]
---

# QA - Fase 2 UX Móvil y Consolidación de Interfaz

Proyecto: [[METM]]
Fecha de certificación: 2026-11-24
Versión: 4.3.49
Entorno: Local / PHP 8.2+ / WordPress Theme municipalidad
Tester / Rol: QA Engineer (Tête Creative Agency / Equipo-Dev)

---

## 1. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
| :--- | :--- | :--- |
| **GHERKIN-METM-004-1 (Happy Path - Touch Preview)**:<br>Dado un usuario en dispositivo móvil táctil (`pointer: coarse`), cuando realiza un primer tap sobre cualquier polígono de región en el mapa SVG, el mapa previsualiza la región y abre la tarjeta de detalles sin redirección inmediata de URL. | `Test_METM_FASE2_Frontend::test_metm_004_js_pointer_and_touch_resilience`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_004_touch_and_pointer_state_machine` | **OK** |
| **GHERKIN-METM-004-2 (Happy Path - Touch Navigation)**:<br>Dado un usuario móvil con una región ya activa, cuando realiza un segundo tap sobre el mismo polígono o hace clic en `#btnExploreRegion`, la interfaz redirige a la URL `/mapa/?region_id={id}`. | `Test_METM_FASE2_Frontend::test_metm_004_js_pointer_and_touch_resilience`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_004_touch_and_pointer_state_machine` | **OK** |
| **GHERKIN-METM-004-3 (Edge Case - Desktop Pointer)**:<br>Dado un usuario en entorno escritorio con ratón (`pointerenter`/`pointerleave`), cuando pasa el cursor sobre las regiones, se activan los estilos hover sin aplicar el bloqueo de dos pasos exclusivo para touch. | `Test_METM_FASE2_Frontend::test_metm_004_js_pointer_and_touch_resilience`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_004_touch_and_pointer_state_machine` | **OK** |
| **GHERKIN-METM-004-4 (Edge Case - WAI-ARIA & Keyboard)**:<br>Dado un usuario navegando por teclado en los 10 polígonos del SVG (`role="button"`, `tabindex="0"`), presionar `Enter` navega inmediatamente a la región y `Space` activa la previsualización de la tarjeta. | `Test_METM_FASE2_Frontend::test_metm_004_svg_map_wai_aria_attributes`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_004_keyboard_navigation_semantics` | **OK** |
| **GHERKIN-METM-004-5 (Edge Case - Backdrop Dismiss)**:<br>Dado un usuario móvil con una región seleccionada, cuando hace tap en el backdrop fuera del mapa y de la tarjeta de detalles, la región se deselecciona y la tarjeta vuelve al estado inactivo. | `Test_METM_FASE2_QA_Edge_Cases::test_metm_004_touch_and_pointer_state_machine` | **OK** |
| **GHERKIN-METM-005-1 (Happy Path - Tab URL Sync)**:<br>Dado un usuario en la vista single de ayuntamiento o junta municipal, cuando selecciona una pestaña (`shown.bs.tab`), la URL se actualiza inmediatamente vía `replaceState` con `?tab={slug}` sin recargar ni alterar el historial innecesariamente. | `Test_METM_FASE2_Frontend::test_metm_005_deep_linking_router`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_005_deep_linking_slug_coverage` | **OK** |
| **GHERKIN-METM-005-2 (Happy Path - Modal Deep Linking & Back)**:<br>Dado un modal abierto registrado (`shown.bs.modal`), cuando la URL sincroniza `&modal={slug}` vía `pushState` y el usuario presiona el botón "Atrás" del navegador (`popstate`), el modal se cierra fluidamente permaneciendo en la vista. | `Test_METM_FASE2_Frontend::test_metm_005_deep_linking_router`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_005_router_history_and_loop_guards` | **OK** |
| **GHERKIN-METM-005-3 (Edge Case - URL Hydration on Load)**:<br>Dado un enlace compartido con parámetros `?tab=gestion&modal=ppm`, al cargar la página el router hidrata y activa simultáneamente la pestaña de Gestión y abre el modal de Presupuesto Participativo Municipal sin ciclos infinitos. | `Test_METM_FASE2_Frontend::test_metm_005_deep_linking_router`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_005_router_history_and_loop_guards` | **OK** |
| **GHERKIN-METM-006-1 (Happy Path - Shim Retrocompatibilidad)**:<br>Dado cualquier código o integración externa que requiera `parts/shared/block_aceras_contenes.php`, el archivo actúa como shim invocando `_deprecated_file()` y delegando la ejecución en `block_infraestructura_peatonal.php`. | `Test_METM_FASE2_Frontend::test_metm_006_aceras_deprecation_and_shim`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_006_shim_contract_and_clean_separation` | **OK** |
| **GHERKIN-METM-006-2 (Edge Case - Zero Inclusiones Redundantes)**:<br>Dado el renderizado de `single-ayuntamiento.php` y `single-junta-municipal.php`, ambos incluyen únicamente una sola vez `shared/block_infraestructura_peatonal.php` sin duplicaciones de HTML/JS ni llamadas redundantes a aceras. | `Test_METM_FASE2_Frontend::test_metm_006_aceras_deprecation_and_shim`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_006_shim_contract_and_clean_separation` | **OK** |
| **GHERKIN-METM-006-3 (Happy Path - Home Birthday Query Cleanup)**:<br>Dado el acceso a `page-el-home.php`, las primeras líneas se encuentran completamente libres de la consulta de usuarios y cumpleaños `birthday_mayors` reduciendo el TTFB. | `Test_METM_FASE2_Frontend::test_metm_006_home_birthday_query_cleanup` | **OK** |
| **GHERKIN-METM-006-4 (Edge Case - Local Security & Zero CDN)**:<br>Dada la animación de confeti en conmemoraciones de autoridades, `canvas-confetti.min.js` se sirve 100% de manera local desde `assets/libs/js/` con cero peticiones externas a `cdn.skypack.dev`. | `Test_METM_FASE2_Frontend::test_metm_006_canvas_confetti_local_security`<br>`Test_METM_FASE2_QA_Edge_Cases::test_metm_006_zero_skypack_network_audit` | **OK** |

---

## 2. Verificación de Calidad Visual (Visual Definition of Done) y WCAG 2.1 AA

1. **Arquitectura de Layout y App Shell**:
   - Cumplimiento estricto del layout de portada: mapa regional interactivo con proporciones adaptativas, contenedor de tarjeta de detalles alineada e iconografía vectorial coherente (`fas fa-map-marked-alt`).
2. **Visualizaciones Gráficas Reales**:
   - Métricas presupuestarias de portada y fichas territoriales renderizadas mediante ApexCharts (gráficos radiales de porcentaje de ejecución y transferencias) y Google Charts, sin degradación a texto plano crudo.
3. **Cinco Estados de Interfaz**:
   - Estados de polígonos: normal, hover (`.hover`), seleccionado (`.selected`), deshabilitado/atenuado (`.disable`) y tarjeta activa (`.enabled` / `.disabled`).
   - Modales: apertura fluida sin doble backdrop, scroll contenido en `.modal-dialog-scrollable`, foco visible accesible.
4. **Accesibilidad WCAG 2.1 AA**:
   - Todos los 10 polígonos del mapa SVG poseen `role="button"`, `tabindex="0"` y `aria-label="Región {nombre}"`.
   - Soporte dual de teclado: `Enter` para navegación directa y `Space` para apertura de previsualización sin saltos de foco abruptos.
   - Botón `#btnExploreRegion` con ratio de contraste superior a 4.5:1 sobre fondo oscuro institucional y etiqueta accesible.

---

## 3. Resumen de Ejecución de Pruebas Unitarias

- **Comando**: `php tests/run-tests.php`
- **Total de Suites Ejecutadas**: 24 suites de pruebas
- **Suites de Fase 2**:
  1. `Test_METM_FASE2_Frontend`: 6 aserciones de integración frontend (100% PASS).
  2. `Test_METM_FASE2_QA_Edge_Cases`: 7 baterías de casos borde, máquina de estados táctil, contratos de accesibilidad y auditoría de red (100% PASS).
- **Tiempo de Ejecución**: 0.0713 segundos
- **Tasa de Aprobación**: 100% (0 errores, 0 warnings, 0 regresiones).

---

## 4. Bugs Encontrados

| ID | Descripción / Pasos para Reproducir | Esperado vs Obtenido | Severidad | Estado |
| :---: | :--- | :--- | :---: | :---: |
| - | Ningún defecto crítico o regresión detectada tras la ejecución exhaustiva. | Todas las condiciones esperadas coincidieron con el comportamiento obtenido. | Ninguna | Resuelto |

---

## 5. Veredicto Final

# **APROBADO**

La implementación de la FASE 2 (METM-004, METM-005, METM-006) cumple con la totalidad de los criterios de aceptación, pruebas unitarias y de regresión al 100%, estándares visuales y de accesibilidad WCAG 2.1 AA, y segregación limpia de dependencias. Se certifica el paso a fase de Code Review.
