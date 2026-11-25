---
tipo: perfil-cliente
proyecto: "Municipalidad En Tus Manos"
etapa_respira: "Revelacion"
estado: "completado"
fecha: "2026-11-18"
plan_recomendado: "Hibrido-360"
madurez_comercial:
  propuesta_valor: "Amarillo"
  canales_performance: "Verde"
  embudos_conversion: "Rojo"
  crm_retencion: "Amarillo"
madurez_tecnica:
  stack_arquitectura: "Amarillo"
  ux_usabilidad: "Amarillo"
  calidad_seguridad: "Amarillo"
  rendimiento_escalabilidad: "Verde"
tags: ["Municipalidad-En-Tus-Manos", "METM", "LMD", "revelacion", "perfil", "uso-de-recursos", "infraestructura-peatonal"]
---

# Diagnóstico de Revelación: Municipalidad En Tus Manos (METM) — Mejora Visual de Modales de USO DE RECURSOS y Vista de Impresión de Infraestructura Peatonal

> **Nota Madre**: [[Municipalidad En Tus Manos]] | **Cliente**: [[LMD]]

---

## 1. Resumen Ejecutivo y Línea Base Empírica

- **`[Seguro]` Línea Base de Repositorio y Versión**: Checkout local en `d:/LMD/Sitios Web/METM/app/public/wp-content/themes/municipalidad` sobre rama `Development`, commit HEAD `2ba39a9` (`v4.3.41`, 17/17 suites de pruebas unitarias 100% PASS, 0 vulnerabilidades en `npm audit`).
- **`[Seguro]` Alcance de la Iniciativa (Etapa R — Revelación)**: Rediseño estructural y visual de los **7 bloques modales legacy** de la sección **USO DE RECURSOS** (*Aceras y Contenes*, *Inversión en Servicios*, *Obras de Infraestructura (MMF)*, *Programa de Asfalto*, *Capacitación ICAM*, *Asistencias y Asesorías* y *Reconocimientos o Incentivos*, más su plantilla gemela *PPM*), elevándolos al estándar ejecutivo del bloque **Infraestructura Peatonal**, y perfeccionamiento exclusivo del **motor y ficha oficial de impresión** de *Infraestructura Peatonal*.
- **`[Seguro]` Regla Inviolable de Gobernanza (CA-02)**: **A Infraestructura Peatonal NO se le toca su interfaz en pantalla (UI/DOM desktop ni mobile)**; únicamente se perfecciona su motor y vista de impresión (`@media print` + `ip_print_content`).
- **`[Seguro]` Estado Global del Diagnóstico**: **Amarillo con Alerta Crítica (Rojo) en Embudos de Consulta y Auditoría Ciudadana**, producto de la pérdida del 75% de los datos al imprimir en *Infraestructura Peatonal* (paneles `.ip-pc` colapsados con `height: 0px`) y la ocultación de evidencias tras `hide('fast')`, popovers flotantes intrusivos y carruseles de 1 ítem sin totalizadores en los 7 bloques restantes.

---

## 2. Auditoría Comercial e Institucional (4 Ejes)

| Eje Comercial / Institucional | Semáforo | Diagnóstico Ejecutivo Consolidado |
| :--- | :---: | :--- |
| **1. Propuesta de Valor Ciudadana** | **Amarillo** | `[Seguro]` Mientras *Infraestructura Peatonal* proyecta una rendición de cuentas moderna, jerárquica y auditable, los otros 7 bloques legacy de **USO DE RECURSOS** presentan datos fragmentados que diluyen la percepción de inversión pública, obra física, equipamiento y mérito municipal. |
| **2. Canales de Transparencia (Coherencia de Marca METM)** | **Verde** | `[Seguro]` Identidad cromática institucional altamente consolidada: Azul Marino LMD (`#17315c` / `#002d5d`), Azul Primario (`#0d6efd`), Naranja de Acento (`#f58221`), Verde de Ejecución (`#55b423`) y tipografía `Montserrat`. |
| **3. Embudos de Consulta y Auditoría Ciudadana** | **Rojo** | `[Seguro]` Fricción severa en el recorrido del ciudadano y auditor: evidencias fotográficas y documentales ocultas por defecto (`hide('fast')`), popovers absolutos intrusivos (`position: absolute; z-index: 10`), carruseles OwlCarousel de 1 ítem (`items: 1`) que impiden comparar compras o años sin totalizadores, y **pérdida del 75% de la información al imprimir en Infraestructura Peatonal** porque solo el panel activo (`height: auto`) es visible y los otros 3 paneles permanecen con `height: 0px; overflow: hidden`. |
| **4. Retención y Confianza Pública** | **Amarillo** | `[Seguro]` Ausencia de una ficha oficial imprimible/exportable a PDF con membrete del Ayuntamiento o Distrito Municipal, fecha de corte y desglose completo de etapas, transferencias y obras en una sola vista de respaldo ciudadano. |

---

## 3. Auditoría Técnica e Infraestructura (4 Ejes)

| Eje Técnico | Semáforo | Diagnóstico Técnico y Hallazgos en Código |
| :--- | :---: | :--- |
| **1. Stack y Arquitectura** | **Amarillo** | `[Seguro]` Coexistencia asimétrica en `template-parts/single/klk-blocks/`: mientras `block_infraestructura_peatonal.php` implementa un sistema de diseño limpio basado en CSS Grid/Flexbox y variables `--ip-*`, los otros 8 archivos PHP utilizan tablas/columnas Bootstrap acopladas con estilos inline repetitivos, selectores ID duplicables y márgenes negativos rígidos (`margin-bottom: -175px` en `block_aceras_contenes.php#L63`, `margin-top: -125px` en `block_obras_infraestructura.php#L56` y `block_programa_asfalto.php#L46`). |
| **2. UX y Usabilidad** | **Amarillo** | `[Seguro]` Popups absolutos para «Concepto de los Fondos» y «Tabla de Transferencias» que se desbordan en móviles; carruseles de 1 tarjeta para datos tabulares/patrimoniales; y fallo funcional en `ip_print_content` (`block_infraestructura_peatonal.php#L1014-L1063`) y `@media print` (`#L446-L460`), donde no se expanden los paneles `.ip-pc` inactivos ni se espera la carga de imágenes (`onload`) antes de invocar `window.print()`. |
| **3. Calidad y Seguridad** | **Amarillo** | `[Seguro]` Se detectaron **6 defectos de integridad de datos y marcado** en los bloques actuales:<br>1. **Hardcode de cursos ICAM**: `block_capacitacion.php#L59` imprime literal `<span>2</span>` en lugar de `count($cursos_impartidos)`.<br>2. **Condición lógica muerta**: `block_programa_asfalto.php#L74` evalúa `if ('dejarVerLasTransferencias' === 'si')` (comparación de dos strings literales siempre `false`), ocultando permanentemente el enlace de transferencias.<br>3. **Typo en clave ACF de galería**: `block_obras_infraestructura.php#L204` y `block_programa_asfalto.php#L160` usan `$image['cation']` en vez de `$image['caption']`.<br>4. **Etiqueta HTML inválida**: `block_aceras_contenes.php#L279` contiene el tag roto `</>`.<br>5. **Error de sintaxis CSS**: `block_infraestructura_peatonal.php#L127` omite el punto y coma en `--ip-orange: #f58221 --ip-bg: #f2f2f2;`, invalidando ambas variables.<br>6. **Colisión de galerías Fancybox**: `block_inversion_servicios.php#L67-L84` agrupa todas las filas bajo `data-fancybox="gallery"`, mezclando fotos de distintos camiones/equipos. |
| **4. Rendimiento y Escalabilidad** | **Verde** | `[Seguro]` Scripts frontend modularizados (`single-ayuntamiento-charts.js`, `single-ayuntamiento-ui.js`), carga condicional de activos verificada, 0 vulnerabilidades de dependencias y 17 suites de pruebas unitarias pasando al 100%. |

---

## 4. Diagnóstico por Semáforo, Cuellos de Botella y Arquitectura de Solución

### 4.1 Resumen de Semáforos (4x4)
- **Comercial / Institucional**: Propuesta de Valor (`Amarillo`) | Canales de Transparencia (`Verde`) | Embudos de Consulta y Auditoría (`Rojo`) | Retención y Confianza (`Amarillo`).
- **Técnico**: Stack y Arquitectura (`Amarillo`) | UX y Usabilidad (`Amarillo`) | Calidad y Seguridad (`Amarillo`) | Rendimiento y Escalabilidad (`Verde`).

### 4.2 Arquitectura de Solución Propuesta: 4 Arquetipos de Transparencia + Ficha Oficial de Impresión Peatonal

#### A. Regla Inviolable CA-02 — Perfeccionamiento Exclusivo de Vista de Impresión en Infraestructura Peatonal
- **`[Seguro]` Cero cambios en pantalla**: Se mantiene 100% intacta la vista en pantalla (desktop y mobile) de `block_infraestructura_peatonal.php`.
- **`[Seguro]` Ficha Oficial de Impresión Completa (`@media print` + `ip_print_content`)**:
  1. **Membrete Institucional Visible Solo en Impresión (`.ip-print-header`)**: Logo y título de METM / LMD, nombre del Ayuntamiento o Distrito Municipal (`get_the_title()`), provincia, etapa del programa y fecha/hora de generación del reporte.
  2. **Despliegue Integral de las 4 Etapas**: En `@media print` y en la ventana de `ip_print_content()`, todos los contenedores `.ip-pc` fuerzan `height: auto !important; opacity: 1 !important; overflow: visible !important; display: block !important; page-break-inside: avoid; break-inside: avoid;`, mostrando simultáneamente *Plan de Acción*, *Capacitación Técnica*, *Transferencia de Fondos* y *Ejecución Física (1ra y 2da Etapa)*.
  3. **Limpieza de Controles Interactivos**: Ocultamiento en impresión de botones «Imprimir», «PARTICIPA», pestañas de navegación interactivas y placeholders vacíos, esperando `onload` de imágenes antes de disparar `print()`.

#### B. Sistema de Diseño Unificado `.udr-*` para los 4 Arquetipos de USO DE RECURSOS
1. **Arquetipo A — Ejecución Financiera y Obra Física** (*Aceras y Contenes*, *Obras de Infraestructura MMF*, *Programa de Asfalto* y *PPM*):
   - **Bento Grid Financiero** con tarjetas de monto transferido, metraje/cantidad de obras y estado de ejecución.
   - **Gráfico Radial ApexCharts** con contenedor de altura controlada (eliminando márgenes negativos `-175px` / `-125px`).
   - **Paneles Acordeón / Collapsible Integrados** para «Concepto de los Fondos» y «Tabla de Transferencias» (reemplazando popups absolutos flotantes y reparando el acceso a transferencias en *Programa de Asfalto*).
   - **Timeline / Tarjetas de Etapas y Evidencias** visibles y estructuradas (Documentación, Proceso, Finalizada, Inaugurada) sin `hide('fast')` huérfano, corrigiendo `</> ` y `$image['caption']`.
2. **Arquetipo B — Dotación de Activos y Equipamiento** (*Inversión en Servicios*):
   - **Banner Totalizador Superior** con inversión total acumulada (`RD$`) y total de unidades entregadas calculados dinámicamente desde `$tabla_de_inversion`.
   - **Grilla de Tarjetas Patrimoniales** (reemplazando el carrusel de 1 ítem) con año, tipo de vehículo/equipo, cantidad, monto formateado y galería Fancybox aislada por fila (`data-fancybox="gallery-inv-<?php echo $i; ?>"`).
3. **Arquetipo C — Fortalecimiento Institucional y Capital Humano** (*Capacitación ICAM* y *Asistencias y Asesorías*):
   - **Tarjetas KPI** en *Capacitación ICAM* con conteo dinámico real `count($cursos_impartidos)` (corrigiendo el `2` hardcodeado), total de participantes e inversión, seguidas de tarjetas de cursos con desglose de participantes y fechas.
   - **Listado Estructurado con Badges de Trimestre/Año** y barras de progreso etiquetadas en *Asistencias y Asesorías* (sustituyendo el carrusel de 1 ítem).
4. **Arquetipo D — Mérito y Gobernanza** (*Reconocimientos o Incentivos*):
   - **Banner Totalizador de Incentivos (`RD$`)** y cantidad de galardones obtenidos.
   - **Grilla de Tarjetas de Galardón** (reemplazando el carrusel de 1 ítem) destacando año, entidad otorgante, posición/mérito, beneficio recibido y enlace directo a documento/evidencia.

---

## 5. Recomendación Formal de Plan y Próximos Pasos

- **`[Seguro]` Plan Recomendado**: **`Hibrido-360`** — La iniciativa articula simultáneamente **Comunicación Institucional y UX de Transparencia Ciudadana** (arquitectura de información por arquetipos, jerarquía visual ejecutiva y ficha oficial imprimible) con **Ingeniería de Software Frontend/Backend en WordPress** (sistema CSS `.udr-*`, refactorización de 8 plantillas PHP, remediación de 6 bugs de datos/marcado y motor de impresión `@media print` / `ip_print_content`).
- **`[Seguro]` Próximo Paso en la Metodología RESPIRA®**: Handoff directo a la **Etapa E — Estructura** (`/estructura Municipalidad En Tus Manos`) para formalizar la narrativa visual, el contrato UX mobile-first de los 4 Arquetipos `.udr-*` y la maqueta de la Ficha Oficial de Impresión de *Infraestructura Peatonal* en `Estructura/Narrativa-y-UX.md`.

---

## 6. Historial Consolidado de Diagnósticos Previos

- **2026-11-04 — API Directorio Municipal y Rendimiento Frontend (`v4.3.30`)**: Diagnóstico inicial de `metm-api-directorio`, remediación de duplicación de `style.css` y Bootstrap, y carga contextual de Google Charts (ver [[Municipalidad En Tus Manos 1#Rendimiento de recursos - 2026-11-04]], [[Fixes/Fix - login-502-504]] y [[Propuesta]]).
