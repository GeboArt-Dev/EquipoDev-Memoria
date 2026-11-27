---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-27
p1_backlog: 13
modulo: "Visualización Gráfica Interactiva con Recharts (/admin/reportes y Dashboard Ejecutivo)"
---

# Spec - Visualización Gráfica Interactiva con Recharts (/admin/reportes y Dashboard Ejecutivo)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro]]

## 1. Objetivo
Dotar al Dashboard Principal (`/admin`) y al Centro de Reportes (`/admin/reportes`) de capacidades avanzadas de Business Intelligence y Analítica Visual interactiva en tiempo real mediante `recharts` `[Seguro]`. Resuelve la fricción cognitiva de la gerencia y RRHH, quienes actualmente deben inspeccionar tablas tabulares densas y cifras numéricas estáticas sin capacidad de contrastar tendencias temporales, anomalías de puntualidad o distribución de sobretiempo de forma ágil `[Seguro]`. Beneficia a Directores Ejecutivos, Gerentes de Operaciones y Encargados de Recursos Humanos al reducir el tiempo de interpretación de datos operativos y nómina `[Seguro]`.

## 2. Historias de Usuario

- **HU-01 (Curvas de Tendencia Temporal de Asistencia y Puntualidad)**: Como Gerente de Operaciones o Encargado de RRHH, quiero visualizar en el Dashboard (`/admin`) y en el reporte de asistencia (`/admin/reportes?category=attendance`) una curva interactiva con selector de rango (7 días, 14 días, 30 días y mes actual) que contraste asistencias puntuales, tardanzas e inasistencias en el tiempo, para detectar patrones de absentismo o degradación de la puntualidad antes del cierre de nómina `[Seguro]`.
- **HU-02 (Comparativa de Cumplimiento y Puntualidad por Sucursal)**: Como Director Ejecutivo o Gerente Regional, quiero un gráfico de barras comparativas multidimensionales por sucursal que exponga la tasa de asistencia efectiva y el porcentaje de puntualidad relativa, para identificar rápidamente las sucursales con mejor desempeño operativo y aquellas que requieren intervención disciplinaria o ajuste de turnos `[Seguro]`.
- **HU-03 (Distribución y Curvas de Horas Extras bajo Normativa Dominicana)**: Como Encargado de Recursos Humanos y Contralor de Nómina, quiero visualizar en `/admin/reportes?category=hours` un gráfico de barras compuestas o áreas apiladas que clasifique cronológicamente las horas ordinarias frente a las horas suplementarias al 35% (Arts. 147 y 203 CT) y extraordinarias/feriados al 100% (Arts. 158 y 203 CT), para controlar la masa de sobretiempo y evitar desviaciones presupuestarias previas a la generación del DGT-2 y la planilla de nómina `[Seguro]`.
- **HU-04 (Micro-Gráficos Sparklines en Bento Grid de KPIs)**: Como Administrador, quiero que las tarjetas KPI del Dashboard y Reportes integren micro-gráficos vectoriales (sparklines) de 7 o 14 días que indiquen la dirección de la métrica (tendencia ascendente o descendente) junto al valor absoluto, para obtener contexto de evolución inmediata sin saturar la pantalla `[Probable]`.
- **HU-05 (Resiliencia UX, Modo Claro/Oscuro y Accesibilidad Visual)**: Como Usuario del sistema, quiero que todos los componentes gráficos rendericen con tokens de diseño adaptables al tema claro y oscuro, con leyendas accesibles, etiquetas con contraste WCAG 2.1 AA ($\ge 4.5:1$) y estados de carga no bloqueantes (skeletons reactivos) que eviten saltos de diseño (CLS), para operar fluidamente en computadoras de escritorio y dispositivos móviles `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Curvas de Tendencia Temporal de Asistencia y Puntualidad

```gherkin
Escenario: Visualización y alternancia de rango temporal en curva de asistencia
  Dado que el usuario autenticado con rol "ADMIN" o "MANAGER" accede a "/admin" o "/admin/reportes?category=attendance"
  Cuando el gráfico de tendencias se carga en pantalla
  Entonces muestra una serie temporal interactiva con 3 líneas o áreas diferenciadas: "Puntuales", "Tardanzas" y "Ausencias"
  Y dispone de controles de segmentación para: "Últimos 7 días", "Últimos 14 días" y "Mes Actual"
  Y el cambio de filtro actualiza la escala del eje X y los datos sin provocar recarga completa de la página (SPA).

Escenario: Interacción con Tooltip flotante en punto de fecha
  Dado que la serie temporal muestra datos históricos de asistencia
  Cuando el usuario sitúa el puntero del ratón o realiza un toque táctil sobre el día "15 Nov"
  Entonces se despliega un tooltip accesible con fondo adaptado al tema actual mostrando:
    | Campo                | Formato       |
    | Fecha                | "Viernes, 15 de Noviembre" |
    | Colaboradores Activos| Número entero |
    | Marcajes Puntuales   | Número entero y porcentaje |
    | Tardanzas            | Número entero y porcentaje |
    | Ausencias            | Número entero y porcentaje |
  Y el foco visual se mantiene dentro del contenedor sin desbordar el viewport de la pantalla.
```

### HU-02: Comparativa de Cumplimiento y Puntualidad por Sucursal

```gherkin
Escenario: Rendimiento comparativo de sucursales con ordenamiento automático
  Dado que la empresa cuenta con 2 o más sucursales registradas con turnos y asistencias activas
  Cuando el usuario visualiza el bloque "Cumplimiento por Sucursal"
  Entonces se renderiza un gráfico de barras horizontales o verticales donde cada sucursal presenta:
    - Barra o segmento verde para "Asistencia Puntual (%)"
    - Segmento ámbar para "Tardanzas (%)"
    - Segmento carmesí/rojo para "Inasistencias (%)"
  Y las sucursales se listan ordenadas descendentemente por tasa de puntualidad.

Escenario: Comportamiento ante una única sucursal
  Dado que la empresa cuenta con una única sucursal operativa
  Cuando se renderiza la sección comparativa
  Entonces el componente muestra la barra de cumplimiento de la sucursal activa y un indicador informativo: "Datos consolidados para única sucursal activa".
```

### HU-03: Distribución y Curvas de Horas Extras bajo Normativa Dominicana (Arts. 147, 158 y 203 CT)

```gherkin
Escenario: Desglose gráfico de recargos de horas extras por día/semana
  Dado que existen colaboradores con horas acumuladas que superan la jornada ordinaria legal
  Cuando el usuario consulta el reporte de horas en "/admin/reportes?category=hours"
  Entonces el gráfico de volumen de horas presenta barras apiladas compuestas por:
    - "Horas Ordinarias" (hasta 44 horas semanales) en tono primario
    - "Horas Extras 35%" (horas 45 a 68 diurnas) en tono ámbar/aviso
    - "Horas Extraordinarias 100%" (exceso de 68h, descansos o feriados) en tono carmesí/violeta
  Y el tooltip desglosa el costo monetario estimado (DOP) y la cantidad de horas exactas por categoría para el período seleccionado.
```

### HU-04: Sparklines y Micro-Gráficos en Bento Grid de KPIs

```gherkin
Escenario: Renderizado de Sparkline en KPI Card
  Dado que se muestran las tarjetas métricas (KPIs) de "Tasa de Asistencia Hoy" o "Horas Extras del Período"
  Cuando la tarjeta se renderiza en la interfaz
  Entonces incluye en su esquina inferior un micro-gráfico vectorial (sparkline) de línea suavizada de 7 puntos de datos
  Y el color de la línea del sparkline refleja el estado de la tendencia:
    - Verde esmeralda si la métrica de asistencia subió respecto al ciclo previo
    - Rojo/ámbar si el absentismo o tardanza aumentó
  Y el micro-gráfico oculta ejes X/Y y cuadrículas para maximizar la limpieza visual.
```

### HU-05: Resiliencia UX, Modo Claro/Oscuro y Accesibilidad Visual

```gherkin
Escenario: Adaptabilidad cromática ante cambio de tema (Dark / Light)
  Dado que el usuario cambia la preferencia de tema de "Oscuro" a "Claro" o viceversa
  Cuando la clase raíz de CSS o el esquema de color cambia
  Entonces las líneas de cuadrícula (`CartesianGrid`), los ejes de texto (`XAxis`, `YAxis`), los tooltips y los colores de las series se recalculan automáticamente sin errores de hydration
  Y el contraste del texto de los ejes sobre el fondo cumple con la relación mínima de 4.5:1 (WCAG AA).

Escenario: Estado de carga sin salto de diseño (CLS)
  Dado que el cliente está solicitando los datos del dashboard o reporte desde la base de datos
  Cuando la petición está en curso (`isPending` o `Suspense`)
  Entonces el área de cada gráfico exhibe un Skeleton pulsante con las mismas dimensiones proporcionales (altura mínima fija de 280px a 360px)
  Y al completarse la carga, el gráfico sustituye al skeleton sin desplazamiento abrupto del contenido circundante (CLS < 0.05).

Escenario: Estado vacío (Empty State) elegante
  Dado que la empresa acaba de ser creada o no existen marcajes en el rango de fechas seleccionado
  Cuando el motor de analítica no recibe puntos de datos (`length === 0`)
  Entonces no se dibuja un gráfico vacío con ejes flotantes
  Y en su lugar se presenta el componente `EmptyState` con icono de analítica, título explicativo "Sin datos para graficar" y sugerencia de ajustar el rango de fechas o registrar turnos.
```

## 4. Prioridad MoSCoW

- **Must Have (Obligatorio para la Iteración)**:
  - Curva de tendencia temporal interactiva con `recharts` en Dashboard y Asistencia (`/admin` y `/admin/reportes?category=attendance`) con selector de rango (7 días, 14 días, mes) `[Seguro]`.
  - Gráfico comparativo de cumplimiento y puntualidad por sucursal en barras agrupadas `[Seguro]`.
  - Tooltips interactivos accesibles con soporte táctil en móviles y escritorio `[Seguro]`.
  - Soporte integral de temas Claro y Oscuro con variables CSS del Design System `[Seguro]`.
  - Skeletons de carga proporcionales y estados vacíos semánticos `[Seguro]`.

- **Should Have (Altamente Recomendado)**:
  - Gráfico de distribución de horas extras al 35% y 100% en la pestaña de horas (`/admin/reportes?category=hours`) alineado con los cálculos del Código de Trabajo RD `[Seguro]`.
  - Micro-gráficos vectoriales (sparklines) incrustados en las tarjetas de indicadores KPI principales `[Probable]`.

- **Could Have (Deseable si el esfuerzo lo permite)**:
  - Selector para descargar el gráfico individual en formato PNG/SVG vectorial para presentaciones ejecutivas `[Especulando]`.
  - Animación inicial suave con opción de deshabilitación ante `prefers-reduced-motion` `[Probable]`.

- **Won't Have (Excluido explícitamente de esta iteración)**:
  - Editor interactivo de dashboards donde el usuario mueva o redimensione tarjetas gráficas con drag-and-drop `[Seguro]`.
  - Modelos predictivos de machine learning para proyectar ausencias del próximo mes `[Seguro]`.
  - Envío automático programado de resúmenes gráficos semanales por correo electrónico (cubierto en fase posterior de notificaciones) `[Seguro]`.

## 5. Fuera de Alcance
- Modificación de la lógica de cálculo de nómina, retenciones de TSS o fórmulas impositivas de la DGII (solo se consumen datos ya calculados por el motor de dominio) `[Seguro]`.
- Creación de librerías gráficas alternativas a `recharts` (`recharts` ya está instalado en el proyecto y es la única dependencia autorizada para visualización) `[Seguro]`.
- Integración de vistas gráficas en el quiosco de sucursal o el portal del colaborador (el alcance se limita estrictamente al rol administrativo en `/admin` y `/admin/reportes`) `[Seguro]`.

## 6. Métrica de Éxito
- **Tiempo de Carga y Renderizado**: El tiempo de montaje del gráfico en cliente (`hydration`) debe ser inferior a **250 ms** tras la llegada del payload de datos `[Probable]`.
- **Estabilidad Visual (CLS)**: Cumulative Layout Shift de las vistas de Dashboard y Reportes igual a **0.00** durante la transición de Skeleton a gráfico cargado `[Seguro]`.
- **Fidelidad Responsiva**: Cero desbordamiento horizontal (`overflow-x: hidden`) en viewports de 360px a 1440px `[Seguro]`.
- **Adopción y Consulta**: 100% de los administradores y gerentes pueden contrastar la puntualidad semanal sin tener que exportar hojas de cálculo CSV externas `[Probable]`.

## 7. Preguntas Abiertas
1. **¿Desea el dueño que las tarjetas de KPIs en el Dashboard muestren la comparación porcentual respecto a la semana inmediatamente anterior (ej. "+3.4% vs semana pasada") junto al Sparkline?** `[Especulando]`
2. **En la vista de Reportes de Horas, ¿prefiere el dueño que el desglose de horas extras (35% vs 100%) se exprese exclusivamente en cantidad de horas acumuladas, o que se incluya un selector para visualizar el costo financiero proyectado en pesos dominicanos (DOP)?** `[Especulando]`
3. **Para empresas con más de 10 sucursales, ¿se debe limitar el gráfico comparativo a las "Top 5 mejores y Top 5 con más incidencias" o mantener scroll vertical con contenedor adaptable?** `[Especulando]`

---
Spec lista para aprobación del dueño.
