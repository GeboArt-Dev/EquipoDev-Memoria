---
tipo: narrativa-ux
proyecto: Municipalidad En Tus Manos
etapa_respira: Estructura
estado: completado
fecha: 2026-11-18
referencia_revelacion: "[[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]"
tags:
  - Municipalidad-En-Tus-Manos
  - METM
  - LMD
  - estructura
  - narrativa-ux
  - uso-de-recursos
  - infraestructura-peatonal
---

# Estructura Estratégica y UX: Municipalidad En Tus Manos (METM) — Homologación de Modales de USO DE RECURSOS y Ficha Imprimible de Infraestructura Peatonal

> **Nota Madre**: [[Municipalidad En Tus Manos]] | **Cliente**: [[LMD]] | **Diagnóstico Base**: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]

---

## 1. Posicionamiento Estratégico y Propuesta de Valor Única (UVP)

- **`[Seguro]` Propuesta de Valor Única (UVP) Ciudadana**:
  > **«Cada peso transferido = obra, equipo o capacidad auditable por el ciudadano en segundos, tanto en pantalla móvil como en documento oficial impreso.»**
- **`[Seguro]` Diagnóstico de Brecha Resuelta**: En la Etapa R ([[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]) se comprobó que mientras el bloque *Infraestructura Peatonal* ofrecía una experiencia moderna y estructurada, los otros 7 bloques modales de **USO DE RECURSOS** (*Aceras y Contenes*, *Inversión en Servicios*, *Obras de Infraestructura MMF*, *Programa de Asfalto*, *Capacitación ICAM*, *Asistencias y Asesorías* y *Reconocimientos o Incentivos*, más su plantilla gemela *PPM*) operaban con layouts legacy fragmentados (márgenes negativos de `-175px` y `-125px`, popovers absolutos intrusivos, carruseles de 1 ítem sin totalizadores y evidencias ocultas por `hide('fast')`), mientras que *Infraestructura Peatonal* perdía el 75% de su información al imprimir debido a paneles `.ip-pc` colapsados con `height: 0px`.
- **`[Seguro]` Posicionamiento Institucional**: Consolidar el portal **Municipalidad En Tus Manos (METM)** de la **Liga Municipal Dominicana (LMD)** como el estándar nacional de gobierno abierto y rendición de cuentas municipal en República Dominicana, donde cualquier ciudadano, periodista, regidor o auditor puede inspeccionar el uso de los recursos públicos sin fricción técnica.

---

## 2. Narrativa de Marca, Tono de Voz y Pilares de Contenido

### 2.1 Tono de Voz Institucional
- **`[Seguro]` Claridad Ejecutiva y Verificabilidad**: Lenguaje directo, libre de jerga burocrática opaca; cada cifra financiera (`RD$`) se acompaña inmediatamente de su correlato físico (`m²`, `ml`, unidades entregadas, cursos impartidos, estado de ejecución y documentos/fotos de respaldo).
- **`[Seguro]` Jerarquía de Confianza Pública**: Primero el impacto agregado (Total Transferido / Invertido / Ejecutado), segundo la distribución analítica (gráficos radiales, fases o tablas de transferencias) y tercero la evidencia física auditable (galerías fotográficas por obra/equipo y documentos descargables).

### 2.2 Los 4 Pilares de Contenido de Transparencia Municipal (USO DE RECURSOS)
1. **Pilar 1 — Obra Física y Transformación Territorial** (*Aceras y Contenes*, *Obras de Infraestructura MMF*, *Programa de Asfalto*, *PPM*, *Infraestructura Peatonal*): Visualización del ciclo financiero-físico desde la transferencia de fondos hasta la obra inaugurada con fotografías geolocalizadas/etiquetadas.
2. **Pilar 2 — Patrimonio y Equipamiento Municipal** (*Inversión en Servicios*): Inventario transparente de camiones compactadores, equipos pesados y unidades operativas adquiridas para servicios básicos (recolección de residuos sólidos), con monto acumulado y galería individualizada por activo.
3. **Pilar 3 — Capital Humano y Capacidad Técnica** (*Capacitación ICAM*, *Asistencias y Asesorías*): Cuantificación real de servidores municipales formados por el Instituto de Capacitación Municipal (ICAM) y seguimiento porcentual del acompañamiento técnico trimestral/anual a los gobiernos locales.
4. **Pilar 4 — Mérito, Gobernanza e Incentivos** (*Reconocimientos o Incentivos*): Visibilización de premios, certificaciones (SISMUN, transparencia, gestión) y recursos financieros adicionales obtenidos por desempeño institucional, con acceso directo a las constancias documentales.

---

## 3. Big Idea y Concepto Rector de Experiencia

- **`[Seguro]` Big Idea**: **«Transparencia Sin Capas Ocultas: De la Transferencia al Territorio»**.
- **`[Seguro]` Racional Creativo y Funcional**:
  - Eliminar toda barrera artificial entre el ciudadano y el dato público: erradicar los contenedores ocultos por defecto (`hide('fast')`), sustituir los popovers flotantes que se salen de pantalla en móviles por paneles colapsables integrados en el flujo, y reemplazar los carruseles de 1 sola tarjeta (que obligaban a deslizar a ciegas para contar camiones o cursos) por grillas de tarjetas escaneables precedidas de un **Banner KPI Totalizador**.
  - Garantizar que el botón **«Imprimir»** de *Infraestructura Peatonal* genere una **Ficha Oficial de Auditoría Ciudadana** lista para archivo físico o exportación a PDF con el 100% de las etapas y fases desplegadas.

---

## 4. Arquitectura de Experiencia de Usuario (Flujos Mobile-First y 4 Arquetipos `.metm-tm-*`)

### 4.1 Flujo Mobile-First de Consulta en Modales de USO DE RECURSOS

```mermaid
flowchart TD
    A["Ficha de Ayuntamiento / Distrito Municipal\n(Sección USO DE RECURSOS)"] --> B["Clic en Ícono de Bloque\n(Apertura de Modal Bootstrap 5)"]
    B --> C["Cabecera Institucional Homologada (.metm-tm-header)\nÍcono + Título del Programa + Subtítulo / Entidad"]
    C --> D["Bento Grid de KPIs Totalizadores (.metm-tm-kpis)\nMonto Total RD$ | Unidades / Obras / Cursos | % Avance"]
    D --> E{"Arquetipo del Bloque"}
    E -->|Arquetipo 1: Obra y Finanzas| F["Gráfico Radial ApexCharts (shown.bs.modal)\n+ Acordeones de Concepto y Transferencias\n+ Tarjetas de Obras y Galería Fancybox"]
    E -->|Arquetipo 2: Equipamiento| G["Grilla de Tarjetas Patrimoniales (.metm-tm-grid)\nAño | Tipo de Unidad | Cantidad | Monto RD$\n+ Galería Fancybox Aislada por Fila"]
    E -->|Arquetipo 3: Capacidad Técnica| H["Tarjetas de Cursos ICAM (Conteo Real Dinámico)\no Tarjetas de Asistencias con Barra de Progreso %"]
    E -->|Arquetipo 4: Mérito Municipal| I["Grilla de Galardones y Reconocimientos\nAño | Entidad | Posición | Beneficio RD$ + Evidencia"]
```

### 4.2 Especificación de los 4 Arquetipos de Modales (`.metm-tm-*`)

#### Arquetipo 1 — Ejecución Financiera y Obra Física
- **Bloques Cubiertos**: `block_aceras_contenes.php`, `block_obras_infraestructura.php` (MMF), `block_programa_asfalto.php`, `block_ppm.php`.
- **Arquitectura de Interfaz**:
  1. **Header Ejecutivo (`.metm-tm-header`)**: Identificación visual del programa con ícono oficial y banda institucional azul marino (`#17315c`).
  2. **Resumen Financiero y Físico en Bento Grid (`.metm-tm-kpis` + `.metm-tm-chart-card`)**:
     - Tarjetas KPI para *Total de Fondos Recibidos (`RD$`)*, *Metraje Lineal/Cuadrado o Cantidad de Obras* y *Estado General*.
     - Contenedor de gráfico radial ApexCharts con altura intrínseca limpia (`min-height: 220px`), eliminando los márgenes negativos legacy (`margin-bottom: -175px` y `margin-top: -125px`) que superponían textos en pantallas pequeñas.
  3. **Paneles Desplegables Nativos Integrados (`.metm-tm-collapse`)**:
     - Sustitución de los popovers absolutos (`position: absolute; z-index: 10`) de *«Concepto de los Fondos»* y *«Detalle de Transferencias»* por paneles colapsables en flujo (`<details class="metm-tm-details">` / collapse), accesibles por teclado y 100% responsivos en viewports de `360px`.
     - En *Programa de Asfalto*, restitución funcional de la tabla de transferencias corrigiendo la condición lógica previa.
  4. **Tarjetas de Obras y Evidencias Fotográficas Visibles (`.metm-tm-work-card`)**:
     - Cada obra muestra desde el primer momento sus 4 hitos de ciclo de vida (*Documentación Entregada*, *Obra en Proceso*, *Obra Finalizada*, *Obra Inaugurada*) con indicadores visuales claros y su grilla de miniaturas Fancybox con `caption` corregido, sin requerir clics ocultos tras `hide('fast')`.

#### Arquetipo 2 — Dotación de Activos y Equipamiento Municipal
- **Bloque Cubierto**: `block_inversion_servicios.php`.
- **Arquitectura de Interfaz**:
  1. **Banner KPI Totalizador Superior (`.metm-tm-kpis`)**:
     - **Inversión Total Acumulada (`RD$`)**: Suma automática de los montos de todas las filas de `$tabla_de_inversion`.
     - **Total de Unidades / Equipos Adquiridos**: Suma dinámica de la columna `cantidad`.
     - **Registros de Dotación**: Conteo de entregas/años registrados.
  2. **Grilla Responsiva de Tarjetas Patrimoniales (`.metm-tm-grid`)**:
     - Sustituye el carrusel OwlCarousel de 1 ítem por una grilla CSS (`grid-template-columns: repeat(auto-fill, minmax(280px, 1fr))`).
     - Cada tarjeta presenta badge de **Año**, título del **Tipo de Unidad/Equipo**, **Cantidad**, **Monto Invertido (`RD$`)** y botón/miniaturas de **Evidencia Fotográfica** con namespace Fancybox único por fila (`data-fancybox="gallery-inversion-<?php echo esc_attr($row_idx); ?>"`), impidiendo que se mezclen fotos de distintos camiones.

#### Arquetipo 3 — Fortalecimiento Institucional y Capital Humano
- **Bloques Cubiertos**: `block_capacitacion.php` (ICAM) y `block_asistencias_asesorias.php`.
- **Arquitectura de Interfaz**:
  1. **Capacitación ICAM (`block_capacitacion.php`)**:
     - **KPIs Reales**: Tarjeta de *Cursos Impartidos* calculada dinámicamente con `count($cursos_impartidos)` (eliminando el literal `<span>2</span>` hardcodeado), *Total de Participantes* y *Monto Invertido (`RD$`)*.
     - **Grilla de Cursos (`.metm-tm-grid`)**: Tarjetas individuales por acción formativa mostrando nombre del curso, fecha de impartición y desglose de participantes por género o cargo cuando esté disponible.
  2. **Asistencias y Asesorías (`block_asistencias_asesorias.php`)**:
     - **KPIs de Acompañamiento**: Total de asistencias registradas y promedio general de cumplimiento (`%`).
     - **Listado Estructurado de Tarjetas de Asistencia**: Reemplaza el carrusel de 1 ítem por tarjetas con badge de **Año / Trimestre**, nombre de la asistencia técnica y **barra de progreso visual (`0% - 100%`)** con etiqueta semántica de avance.

#### Arquetipo 4 — Mérito, Gobernanza e Incentivos
- **Bloque Cubierto**: `block_reconocimientos_incentivos.php`.
- **Arquitectura de Interfaz**:
  1. **Banner KPI de Mérito Municipal**: Total de reconocimientos recibidos y sumatoria monetaria de incentivos financieros (`RD$`) cuando aplique.
  2. **Grilla de Tarjetas de Galardón (`.metm-tm-grid`)**:
     - Reemplaza el carrusel de 1 ítem por tarjetas de mérito con ícono de trofeo/medalla, badge de **Año**, **Entidad Otorgante**, **Reconocimiento / Posición Alcanzada**, **Beneficio o Incentivo (`RD$`)** y botón de acceso directo al certificado o evidencia documental/fotográfica.

---

## 5. Experiencia de la Ficha Oficial Imprimible de Infraestructura Peatonal (Cumplimiento Estricto CA-02)

### 5.1 Regla Inviolable de Gobernanza (CA-02)
- **`[Seguro]` Inmutabilidad de la Vista en Pantalla**: El bloque `parts/shared/block_infraestructura_peatonal.php` **NO sufre ninguna alteración visual ni estructural en su vista interactiva en pantalla (desktop, tablet ni mobile)**. Sus paneles animados con `noUiSlider`, su barra lateral sticky y sus tarjetas actuales permanecen 100% idénticos en pantalla.
- **`[Seguro]` Alcance Exclusivo en Impresión**: Todas las mejoras se circunscriben a un bloque de cabecera con `display: none` en pantalla (`.ip-print-header`, visible únicamente en `@media print`), a las reglas `@media print` y a la función `ip_print_content(uid)`.

### 5.2 Arquitectura de la Ficha Oficial Imprimible (A4 / Carta)

```mermaid
flowchart TD
    P1["Usuario pulsa botón «Imprimir»\nen Modal de Infraestructura Peatonal"] --> P2["Ejecución de ip_print_content(uid)"]
    P2 --> P3["Clonación del nodo #ip-UID\nen Documento de Impresión Aislado"]
    P3 --> P4["Activación de .ip-print-header (Membrete Oficial LMD / METM)\nEntidad Municipal + Fecha de Corte + Estado General"]
    P4 --> P5["Expansión Forzada de las 4 Etapas (.ip-panel y .ip-pc)\nheight: auto !important | opacity: 1 !important | overflow: visible !important"]
    P5 --> P6["Ocultamiento de Controles Interactivos\nBotón Imprimir, Card PARTICIPA, Chevrons, Controles de Filtro"]
    P6 --> P7["Espera Determinista de Imágenes (Promise / img.complete)\n+ Disparo de printWindow.print()"]
```

### 5.3 Especificación de Capas yWireframe de la Ficha Imprimible
1. **Membrete Oficial de Impresión (`.ip-print-header`)**:
   - Oculto en pantalla (`display: none`), visible en `@media print` (`display: flex !important`).
   - Incluye: Identidad institucional **Liga Municipal Dominicana (LMD) — Portal Municipalidad En Tus Manos**, título del reporte **«Ficha Oficial de Seguimiento: Programa de Infraestructura Peatonal»**, nombre del **Ayuntamiento o Distrito Municipal (`get_the_title($POST_ID)`)**, fecha de última actualización y fecha/hora de emisión del documento.
2. **Resumen Ejecutivo de Indicadores (KPIs Superiores y Avance Físico Comparativo)**:
   - Reorganización automática del layout de 2 columnas (`grid-template-columns: 7fr 5fr`) a flujo vertical o grilla compacta de impresión sin recortes laterales (`overflow: visible`), mostrando *Fondos Asignados*, *Fondos Transferidos*, *Avance Financiero (%)*, *Avance de Obras (%)* y barras comparativas de *Aceras (`m²`)* y *Contenes (`ml`)*.
3. **Despliegue Simultáneo de las 4 Etapas del Ciclo del Proyecto**:
   - **Etapa 1 — Plan de Acción**: Modalidad de ejecución, medio de convocatoria y tabla completa de documentos de rendición de cuentas.
   - **Etapa 2 — Capacitación Técnica**: Estado de asistencia y detalles formativos.
   - **Etapa 3 — Transferencia de Fondos**: Tablas financieras completas de **1ra Fase** y **2da Fase** (asignación equitativa, asignación por población, total asignado, total transferido y comprobantes).
   - **Etapa 4 — Ejecución Física (1ra y 2da Etapa)**: Listado íntegro de lotes/obras, contratistas, metrajes y grilla de fotografías de evidencia con `break-inside: avoid` / `page-break-inside: avoid` para evitar cortes a mitad de tarjeta o imagen.
4. **Exclusión de Ruido Interactivo en Papel**:
   - Regla `display: none !important` en `@media print` para `.ip-btn` (botones Imprimir / Datos abiertos interactivos), `.ip-participa-card` (bloque de formularios PARTICIPA), `.ip-chevron` y botones de filtro de documentos.

---

## 6. Design Tokens y Sistema Visual (`.metm-tm-*` & `--ip-*`)

| Token CSS / Variable | Valor Canónico | Uso Arquitectónico |
| :--- | :--- | :--- |
| `--metm-tm-navy` / `--ip-blue` | `#17315c` / `#002d5d` | Cabeceras institucionales de modales, títulos de sección y membrete de impresión. |
| `--metm-tm-primary` | `#0d6efd` | Acciones primarias, enlaces de documentos, badges de año/etapa y bordes activos. |
| `--metm-tm-orange` / `--ip-orange` | `#f58221` | Acentos de progreso, indicadores de fase e íconos destacados (con `;` corregido en `:root`). |
| `--metm-tm-green` / `--ip-green` | `#55b423` | Indicadores de obra finalizada/inaugurada, montos transferidos al 100% y barras completadas. |
| `--metm-tm-bg` / `--ip-bg` | `#f4f6f9` / `#f2f2f2` | Fondo de superficie secundaria para Bento Grid de KPIs y contenedores de tarjetas. |
| `--metm-tm-surface` | `#ffffff` | Superficie principal de tarjetas (`.metm-tm-card`, `.metm-tm-work-card`). |
| `--metm-tm-border` | `#e2e8f0` | Bordes sutiles de `1px solid` en tarjetas, acordeones y tablas financieras. |
| `--metm-tm-radius` | `14px` | Radio de borde homologado con el estilo moderno de *Infraestructura Peatonal*. |
| `--metm-tm-font` | `'Montserrat', sans-serif` | Familia tipográfica institucional en pantalla e impresión. |

---

## 7. Handoff a Etapa S (Sistema)

- **`[Seguro]` Prerrequisito Completado**: La narrativa de transparencia institucional, la arquitectura UX Mobile-First de los 4 Arquetipos `.metm-tm-*` y el diseño de la Ficha Oficial Imprimible de *Infraestructura Peatonal* quedan formalizados y listos para su especificación técnica de ingeniería en `Sistema/ADR-Hibrido.md` y `ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal.md`.
