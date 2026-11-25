---
tags: [METM, spec]
fecha: 2026-11-23
tipo: spec
estado: pendiente-aprobacion
---

# Spec - Remediación Funcional Integral

Proyecto: [[METM]]

## 1. Objetivo
El portal "Municipalidad En Tus Manos" (METM) presenta distorsiones críticas de información pública por datos estáticos simulados (dummy data), desfases normativos respecto a la Ley 345-22, obsolescencia temporal en presupuestos y fricciones severas de usabilidad táctil e inconsistencia de componentes. Esta especificación establece los requerimientos funcionales para restaurar la fidelidad de los datos institucionales, asegurar el cumplimiento legal y garantizar la accesibilidad y trazabilidad geoespacial para la ciudadanía y las administraciones locales.

---

## 2. Taxonomía de Calibración Epistémica
- `[Seguro]`: Presencia de valores literales quemados en `page-el-home.php` (500M habitantes, 4MM presupuesto, texto hardcoded de Jarabacoa bajo la región El Valle), asignación estricta de Azua a Región Valdesia y El Valle limitada a San Juan y Elías Piña conforme a la Ley 345-22, y acoplamiento a hover en mapa SVG verificado en código fuente.
- `[Probable]`: Los usuarios que acceden desde dispositivos móviles (estimados en >65% del tráfico web público institucional) experimentan rebotes prematuros o fallas de navegación por ausencia de deep linking y conflictos de eventos táctiles en el mapa interactivo.
- `[Especulando]`: La duplicación entre bloques de aceras/contenes e infraestructura peatonal responde a requerimientos de contratistas independientes no sincronizados en la fase previa de desarrollo.

---

## 3. Backlog de Remediación Funcional por Fases

### FASE 1: P0 Errores Críticos y Datos Normativos

#### METM-001: Erradicación de Dummy Data y Enlace a Métricas Reales en Home
- **Prioridad MoSCoW**: Must Have
- **Certeza**: `[Seguro]`
- **Historia de Usuario**:
  - **Como** ciudadano o fiscalizador público,
  - **quiero** visualizar cifras de población, presupuesto acumulado y descripciones regionales calculadas dinámicamente desde la base de datos municipal,
  - **para** obtener información demográfica y fiscal veraz que respalde la rendición de cuentas del Estado sin distorsiones engañosas.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1: Cálculo dinámico de población y presupuesto en portada**
    - **Dado** que existen 158 municipios y distritos municipales registrados en el sistema con datos poblacionales y presupuestarios vigentes,
    - **Cuando** un usuario carga la página principal (`/`),
    - **Entonces** el sistema debe mostrar la suma agregada real de la población (sustituyendo el valor quemado de 500M) y el monto consolidado de transferencias (sustituyendo el valor quemado de 4MM),
    - **Y** ningún campo visible contendrá valores numéricos estáticos no provenientes de la base de datos o API oficial.
  - **Escenario 2: Corrección contextual de descripciones regionales**
    - **Dado** que el usuario selecciona o visualiza la región "El Valle",
    - **Cuando** se despliega el resumen informativo de dicha región,
    - **Entonces** el texto descriptivo debe corresponder exclusivamente a los municipios de San Juan y Elías Piña,
    - **Y** se eliminará cualquier mención o referencia al municipio de Jarabacoa (perteneciente a la región Cibao Sur).
- **Definition of Done (DoD)**:
  - Cero cadenas o valores numéricos agregados en duro en `page-el-home.php`.
  - Pruebas unitarias de agregación matemática validadas con margen de error 0.
  - Verificación visual en staging de la concordancia territorial entre datos y región.

---

#### METM-002: Adecuación Normativa Territorial según Ley 345-22
- **Prioridad MoSCoW**: Must Have
- **Certeza**: `[Seguro]`
- **Historia de Usuario**:
  - **Como** analista de planificación territorial o funcionario municipal,
  - **quiero** que la estructura jerárquica de regiones y provincias del sistema cumpla estrictamente con la Ley de Regiones Únicas de Planificación No. 345-22,
  - **para** garantizar la validez legal y estadística de los informes y comparativas intermunicipales.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1: Reasignación formal de Azua a Región Valdesia**
    - **Dado** el catálogo normativo de regiones según la Ley 345-22,
    - **Cuando** se consulte la conformación de la Región Valdesia (Región V),
    - **Entonces** la provincia de Azua debe figurar como integrante de Valdesia junto a Peravia, San Cristóbal y San José de Ocoa,
    - **Y** sus estadísticas presupuestarias y de obras se consolidarán en el total de Valdesia.
  - **Escenario 2: Desvinculación de Azua de la Región El Valle**
    - **Dado** el catálogo normativo de regiones según la Ley 345-22,
    - **Cuando** se consulte la conformación de la Región El Valle (Región VI),
    - **Entonces** la región estará integrada única y exclusivamente por las provincias de San Juan y Elías Piña,
    - **Y** ninguna consulta de datos de El Valle incluirá registros de la provincia de Azua.
- **Definition of Done (DoD)**:
  - Migración y actualización de taxonomías/metadatos territoriales en WordPress ejecutada sin pérdida de integridad referencial.
  - El selector regional y el mapa SVG reflejan la agrupación legal vigente.
  - Validación de coincidencia al 100% con la matriz oficial del Ministerio de Economía, Planificación y Desarrollo (MEPyD).

---

#### METM-003: Dinamización Temporal y Manejo de Ejercicios Fiscales en Bloques Financieros
- **Prioridad MoSCoW**: Must Have
- **Certeza**: `[Seguro]`
- **Historia de Usuario**:
  - **Como** usuario de la plataforma,
  - **quiero** consultar los datos de presupuesto participativo municipal (PPM) con indicación explícita del ejercicio fiscal al que corresponden,
  - **para** no interpretar erróneamente presupuestos históricos (ej. 2023) como vigentes ni perder visibilidad si cambia el periodo contable.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1: Detección dinámica del ejercicio fiscal**
    - **Dado** un municipio con registros presupuestarios distribuidos en múltiples años,
    - **Cuando** se visualiza el componente de PPM (`block_ppm.php`),
    - **Entonces** el título del bloque debe mostrar dinámicamente "Presupuesto [AÑO_CORRESPONDIENTE]" basado en el metadato del registro cargado,
    - **Y** queda prohibida la renderización de la cadena estática "Presupuesto 2023".
  - **Escenario 2: Resiliencia ante ordenamiento y ausencia de índice cero forzado**
    - **Dado** que un municipio cuenta con múltiples registros o un historial desordenado,
    - **Cuando** el sistema procesa la colección de datos financieros,
    - **Entonces** debe resolver el registro correspondiente al año vigente más reciente mediante orden cronológico explícito (por campo `ejercicio_fiscal` descendente),
    - **Y** no asumirá ciegamente el elemento `[0]` del arreglo sin validación previa de existencia y estado.
- **Definition of Done (DoD)**:
  - Supresión de índices ciegos y cadenas fijas de años en plantillas PHP.
  - Comprobación con dataset que contenga ejercicios 2024, 2025 y años anteriores.
  - Manejo de estado vacío ("No hay presupuestos registrados para este periodo") verificado sin warnings de PHP.

---

### FASE 2: P1 UX Móvil y Consolidación de Interfaz

#### METM-004: Navegación Táctil Resiliente en Mapa SVG Territorial
- **Prioridad MoSCoW**: Should Have
- **Certeza**: `[Seguro]`
- **Historia de Usuario**:
  - **Como** ciudadano que navega desde un teléfono inteligente o tablet,
  - **quiero** interactuar con las regiones del mapa vectorial mediante toques de selección e inspección previa antes de confirmar una navegación,
  - **para** explorar indicadores territoriales sin ser expulsado destructivamente a otra página por un roce involuntario.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1: Interacción táctil en dos pasos (Tap-to-Preview / Tap-to-Navigate)**
    - **Dado** un usuario que accede desde una pantalla táctil con resolución `<= 1024px`,
    - **Cuando** toca por primera vez una provincia o región en el mapa SVG,
    - **Entonces** el sistema destaca visualmente la región y despliega una tarjeta de vista previa flotante con datos resumen,
    - **Y** no ejecuta navegación inmediata de URL.
  - **Escenario 2: Confirmación deliberada de navegación en móviles**
    - **Dado** que una región ya se encuentra seleccionada y destacada en vista móvil,
    - **Cuando** el usuario pulsa el botón "Explorar Región" en la tarjeta o vuelve a tocar la misma región activa,
    - **Entonces** el sistema navega a la ficha correspondiente sin bloquear el scroll general del documento.
  - **Escenario 3: Preservación de hover en dispositivos con puntero (Mouse/Desktop)**
    - **Dado** un usuario en navegador de escritorio con cursor (`pointer: fine`),
    - **Cuando** sitúa el puntero sobre una región,
    - **Entonces** se activa el estado hover visual y el tooltip de previsualización sin alterar el comportamiento de click directo.
- **Definition of Done (DoD)**:
  - Detección precisa de capacidades táctiles mediante Media Queries (`pointer: coarse`).
  - Pruebas manuales exitosas en iOS Safari, Android Chrome y emuladores de tabletas.
  - 0% de saltos de página involuntarios por desplazamiento vertical (scroll touch) sobre el SVG.

---

#### METM-005: Enlaces Profundos y Sincronización de Estado (Deep Linking)
- **Prioridad MoSCoW**: Should Have
- **Certeza**: `[Probable]`
- **Historia de Usuario**:
  - **Como** comunicador social, investigador o usuario institucional,
  - **quiero** que al filtrar por una pestaña específica (ej. "Presupuesto", "Obras", "Autoridades") o seleccionar una región, la URL del navegador se actualice sin recargar la página,
  - **para** poder compartir, guardar en marcadores o retroceder en el historial con acceso directo al estado exacto de la información.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1: Actualización de URL en cambio de pestaña**
    - **Dado** que un usuario se encuentra en la vista de un municipio (`/municipio/san-juan/`),
    - **Cuando** hace clic en la pestaña "Obras",
    - **Entonces** la barra de direcciones del navegador se actualiza a `/municipio/san-juan/?tab=obras` (o ruta equivalente) mediante `history.pushState`,
    - **Y** la página no realiza una recarga completa (F5).
  - **Escenario 2: Carga directa desde URL compartida**
    - **Dado** que un usuario recibe el enlace directo `https://dominio/municipio/san-juan/?tab=obras`,
    - **Cuando** abre el enlace en una nueva ventana de navegador,
    - **Entonces** la página inicializa con la pestaña "Obras" preseleccionada y su contenido renderizado de forma visible.
  - **Escenario 3: Navegación con botones del navegador (Atrás / Adelante)**
    - **Dado** que el usuario alternó entre las pestañas "Resumen", "Presupuesto" y "Obras",
    - **Cuando** pulsa el botón "Atrás" del navegador,
    - **Entonces** la vista cambia a la pestaña anterior ("Presupuesto") sincronizando el estado de la UI vía evento `popstate`.
- **Definition of Done (DoD)**:
  - URLs canónicas y legibles para cada tab y filtro regional.
  - Compatibilidad total con navegación por historial sin pérdidas de estado.
  - Cumplimiento de WCAG 2.1 AA en foco accesible al conmutar pestañas.

---

#### METM-006: Consolidación de Bloques de Infraestructura y Remoción de Ruido Visual
- **Prioridad MoSCoW**: Should Have
- **Certeza**: `[Seguro]`
- **Historia de Usuario**:
  - **Como** auditor o ciudadano que fiscaliza el gasto físico,
  - **quiero** consultar un único bloque unificado de "Infraestructura Peatonal" (que agrupe metros lineales de aceras y contenes construidos) y una interfaz limpia sin distracciones ajenas al propósito institucional,
  - **para** evaluar el avance físico sin confusión de conceptos duplicados ni saturación visual innecesaria.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1: Unificación de bloques redundantes**
    - **Dado** que existían los componentes independientes `aceras_contenes` e `infraestructura_peatonal`,
    - **Cuando** se visualiza la sección de ejecución de infraestructura,
    - **Entonces** se presentará únicamente el componente consolidado "Infraestructura Peatonal",
    - **Y** desglosará internamente los metros lineales de aceras y metros lineales de contenes sin bifurcar la navegación en dos bloques paralelos.
  - **Escenario 2: Supresión de scripts invasivos y efectos no institucionales**
    - **Dado** el sistema de alertas de cumpleaños de alcaldes en portada,
    - **Cuando** coincide la fecha de nacimiento de una autoridad municipal,
    - **Entonces** el sistema mostrará un distintivo institucional discreto y accesible dentro de la ficha de autoridades,
    - **Y** quedará completamente removida la librería externa de confeti flotante en pantalla completa y sus dependencias JS/CSS bloqueantes.
- **Definition of Done (DoD)**:
  - Reducción del bundle JavaScript de portada eliminando librerías accesorias de confeti.
  - Archivos de plantillas redundantes fusionados o deprecados limpiamente.
  - Tiempo de bloqueo total (TBT) en móvil reducido y validado en Lighthouse.

---

### FASE 3: P2 Trazabilidad Geoespacial y Datos Abiertos

#### METM-007: Georreferenciación Precisa de Obras Físicas Individuales
- **Prioridad MoSCoW**: Could Have
- **Certeza**: `[Seguro]`
- **Historia de Usuario**:
  - **Como** veedor ciudadano, contratista o planificador urbano,
  - **quiero** que cada obra física registrada en el sistema cuente con coordenadas geográficas explícitas (latitud y longitud),
  - **para** ubicar en el mapa satelital el punto exacto de la construcción y verificar en terreno la veracidad de la inversión declarada.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1: Captura estructurada de coordenadas en administración**
    - **Dado** que un editor municipal da de alta o actualiza un registro del Post Type `obra`,
    - **Cuando** completa el formulario de gestión de datos,
    - **Entonces** debe contar con campos numéricos estandarizados para `latitud` (rango -90.000000 a +90.000000) y `longitud` (rango -180.000000 a +180.000000) correspondientes al territorio dominicano,
    - **Y** el sistema validará que las coordenadas se ubiquen dentro del polígono geográfico de la República Dominicana.
  - **Escenario 2: Renderizado puntual en mapa y exportación**
    - **Dado** un listado de obras aprobadas o en ejecución de un municipio,
    - **Cuando** el usuario consulta el visor geográfico de obras,
    - **Entonces** cada obra con coordenadas válidas se renderizará como un marcador individual con su nombre, monto invertido y contratista,
    - **Y** se proporcionará una descarga del conjunto de obras en formato GeoJSON estandarizado.
- **Definition of Done (DoD)**:
  - Campos ACF / Post Meta `latitud` y `longitud` creados con validación de expresiones regulares y límites geográficos de RD.
  - Endpoint o salida serializada GeoJSON con cabeceras `Content-Type: application/geo+json`.
  - Guía de captura documentada para los operadores de los 158 ayuntamientos.

---

## 4. Matriz de Prioridad MoSCoW Consolidada

| ID | Feature / Ítem | Fase | MoSCoW | Justificación de Negocio |
|---|---|---|---|---|
| **METM-001** | Erradicación Dummy Data (Home) | Fase 1 | **Must** | La credibilidad y transparencia pública están comprometidas con datos falsos de población y finanzas. |
| **METM-002** | Adecuación Normativa Ley 345-22 | Fase 1 | **Must** | Violación de normativa estatal de ordenamiento territorial vigente en la República Dominicana. |
| **METM-003** | Dinamización Temporal PPM | Fase 1 | **Must** | Confusión temporal que induce a los ciudadanos a leer datos viejos (2023) como vigentes. |
| **METM-004** | Navegación Táctil Resiliente en Mapa | Fase 2 | **Should** | Más del 60% de visitas provienen de dispositivos móviles que sufren bloqueos o saltos de pantalla. |
| **METM-005** | Deep Linking y PushState | Fase 2 | **Should** | Habilita fiscalización compartible y auditoría mediante enlaces unívocos a datos específicos. |
| **METM-006** | Consolidación Bloques & Remoción Confeti | Fase 2 | **Should** | Elimina redundancia conceptual en obras peatonales y optimiza rendimiento/seriedad institucional. |
| **METM-007** | Georreferenciación de Obras (Lat/Lng) | Fase 3 | **Could** | Eleva la transparencia a nivel de fiscalización in situ pero requiere ciclo de recolección de campo. |

---

## 5. Fuera de Alcance (Exclusiones de la Iteración)
- Implementación de pasarelas de pago o cobro de arbitrios municipales.
- Rediseño de marca, isotipo o identidad visual institucional del proyecto.
- Carga masiva de coordenadas GPS históricas anteriores al año fiscal 2024 (quedará bajo responsabilidad de auditoría de campo de los ayuntamientos).
- Reemplazo completo del CMS WordPress por un framework headless en esta iteración.
- Soporte a navegadores obsoletos sin estándar ES6 o CSS Grid (ej. Internet Explorer 11).

---

## 6. Métricas de Éxito
- **0% de datos quemados (dummy data)** detectados mediante escaneo estático de código en el directorio del tema activo.
- **100% de concordancia geográfica** de municipios y provincias contra el catálogo oficial MEPyD bajo Ley 345-22.
- **Reducción a 0 fallos de navegación** reportados por eventos táctiles en pantallas táctiles (`<= 1024px`).
- **100% de URLs con estado compartible** para pestañas y regiones con persistencia al recargar o compartir.
- **Mejora mínima de 15 puntos** en la puntuación de rendimiento de Google Lighthouse en dispositivos móviles tras la remoción de librerías accesorias.

---

## 7. Preguntas Abiertas
1. *¿Cuál es la fuente de verdad oficial de la cual se sincronizarán las cifras de población de cada municipio: el Censo Nacional X del ONE o las proyecciones anuales oficiales de MEPyD?*
2. *Para municipios que aún no reportan ejecución presupuestaria del año en curso, ¿debe mostrarse el último año disponible con una etiqueta explícita de "Último ejercicio reportado: [AÑO]" o un estado de "Pendiente de publicación oficial"?*
3. *¿Existe actualmente una base de datos externa de obras públicas municipales (ej. Sistema SISDOM) que ya posea las coordenadas GPS para una ingesta automatizada, o la captura será 100% manual por cada ayuntamiento?*

---
Spec lista para aprobación del dueño.
