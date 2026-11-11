---
tags: [CheckIn, spec]
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-09
referencia_diseno: "[[Documentacion/Design-System-FlyonUI-CheckIn]]"
referencia_arquitectura: "[[ADR/ADR 016 - Rediseño Integral de UI y Dashboard Estilo FlyonUI]]"
---

# Spec - Modernización Integral de Interfaz Gráfica, Bento Layouts y Calidad Visual

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Documentacion/Design-System-FlyonUI-CheckIn|Design System FlyonUI]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 016 - Rediseño Integral de UI y Dashboard Estilo FlyonUI|ADR 016]]

## 1. Objetivo
Modernizar de manera holística la interfaz gráfica de CheckIn transformándola en una suite corporativa de Workforce Management premium, atractiva e innovadora `[Seguro]`, homologando la estética FlyonUI en todas las vistas administrativas, extendiendo Bento Grids responsivos, enriqueciendo micro-métricas y garantizando cobertura universal de los 5 estados de interfaz con accesibilidad WCAG 2.1 AA `[Probable]`. Beneficia a directores de RRHH, gerentes operativos, supervisores de sucursal y colaboradores en República Dominicana.

## 2. Historias de Usuario

- **HU-01 (App Shell y Bento Grid Holístico)**: Como Administrador o Supervisor, quiero interactuar con un App Shell unificado y layouts estructurados en Bento Grid responsivo en todas las secciones administrativas (`/admin/*`), para gestionar la asistencia y turnos con jerarquía visual fluida, navegación sin fricción y lectura inmediata de información en cualquier dispositivo.
- **HU-02 (Cobertura de los 5 Estados de Interfaz)**: Como Usuario del panel, quiero experimentar transiciones consistentes mediante esqueletos de carga adaptativos, estados vacíos ilustrados y accionables, manejo de errores contextuales con opción de reintento, confirmaciones de éxito visibles y estados inactivos o deshabilitados autoexplicativos, para eliminar la incertidumbre en operaciones lentas, fallos de red o formularios incompletos.
- **HU-03 (Tablas de Alta Densidad y Gestión Enriquecida)**: Como Administrador de RRHH, quiero visualizar los listados de asistencia, colaboradores, sucursales y dispositivos en tablas modernas de alta densidad con avatares, chips de estado esmeralda/ámbar/coral redondeados, barras de herramientas con búsqueda instantánea y paginación ergonómica, para auditar y operar grandes volúmenes de personal en menos de 500 ms de percepción visual.
- **HU-04 (Planificador Visual de Turnos Interactivo)**: Como Gerente de Operaciones o Supervisor, quiero visualizar la programación semanal de turnos (`/admin/turnos`) en una grilla gráfica tipo calendario con codificación de colores por turno/sucursal, alertas visuales de solapamiento y badges de acumulación horaria vs el tope de 44 horas semanales del Código de Trabajo de RD, para balancear turnos sin errores de digitación.
- **HU-05 (Pre-Nómina Transparente con Tarjetas Bento)**: Como Encargado de Nómina o Contralor, quiero revisar la pre-nómina (`/admin/nomina`) mediante un Bento Grid de métricas financieras (Salarios Brutos, AFP/SFS TSS, Retenciones ISR DGII, Horas Extras 35%/100% y Neto a Dispersar) y un desglose individual por colaborador en drawer/panel expandible, para validar los pagos sin depender de hojas de cálculo externas.
- **HU-06 (Modo Quiosco Táctil de Alta Calidad)**: Como Colaborador en sucursal o Supervisor de turno, quiero registrar mi asistencia en el quiosco compartido (`/quiosco`) con una pantalla táctil moderna a pantalla completa, reloj digital de Santo Domingo, visor de cámara con marco de captura esmeralda y retroalimentación audiovisual inmediata, para marcar en menos de 3 segundos sin contacto engorroso.
- **HU-07 (Accesibilidad Universal y Modo Oscuro/Claro Cohesivo)**: Como Colaborador o Administrador con condiciones visuales variables o trabajo en ambientes de poca luz, quiero que la interfaz cumpla con el estándar WCAG 2.1 AA (contraste mínimo 4.5:1, enfoque por teclado `focus-visible`, soporte de lectores de pantalla) y conmute sin parpadeos entre tema claro cálido (`#F8F7FA`) y modo oscuro inmersivo (`#101218`).

## 3. Criterios de Aceptación (Gherkin)

```gherkin
Escenario: Renderizado del App Shell unificado y Bento Grid en pantallas administrativas
  Dado que un usuario autenticado con rol "ADMIN" o "HR" navega a cualquier submódulo de "/admin" (Asistencia, Empleados, Turnos, Nómina, Reportes, Dispositivos)
  Cuando se renderiza la vista
  Entonces el sistema presenta el Sidebar de 260px con grupos semánticos en mayúsculas ("MONITOREO EN VIVO", "GESTIÓN OPERATIVA", "COLABORADORES Y EQUIPO", "NÓMINA Y REPORTES", "CONFIGURACIÓN")
  Y la Topbar flotante presenta buscador con atajo de teclado ⌘K/Ctrl+K, selector de sucursal, reloj en vivo en huso "America/Santo_Domingo" y perfil con avatar
  Y las métricas principales se distribuyen en un Bento Grid responsivo (1 columna en móvil, 2 columnas en tablet, 4 columnas en desktop) con tarjetas de curvatura "rounded-2xl" y sombras suaves de elevación "card-shadow".

Escenario: Manejo universal de los 5 estados de interfaz
  Dado que un usuario interactúa con un módulo o formulario de la plataforma
  Cuando los datos están en tránsito o cargando por red
  Entonces el sistema muestra un Skeleton Loader con pulso suave cuyas dimensiones corresponden exactamente al tamaño del componente final (evitando salto de layout con CLS <= 0.05)
  Y si la consulta no arroja registros (estado vacío), presenta una tarjeta con icono temático en squircle pastel, título claro, texto de ayuda y un botón de acción primaria destacada
  Y si ocurre un error de red o servidor (estado error), renderiza una alerta no obstructiva con descripción del fallo y botón "Reintentar conexión" preservando los datos ya ingresados
  Y cuando una acción concluye exitosamente (estado éxito), emite un Toast flotante accesible durante 4 segundos con animación sutil de entrada y salida
  Y mientras un formulario es inválido o se procesa una petición (estado deshabilitado), los botones de acción aplican opacidad 50%, cursor "not-allowed", atributo "disabled" y estado ARIA "aria-disabled='true'".

Escenario: Visualización y filtrado en tablas de alta densidad
  Dado que el usuario accede a "/admin/asistencia" o "/admin/empleados"
  Cuando la tabla contiene más de 10 registros
  Entonces cada fila muestra el avatar con iniciales o fotografía del colaborador, nombre en negrita ("font-bold text-[#2F2B3D]"), sucursal y código de empleado
  Y las columnas numéricas (horas, montos, conteos) utilizan tipografía monoespaciada "tabular-nums"
  Y los estados de marcaje o contratación se representan con píldoras ("rounded-full") con fondos pasteles contrastados (Esmeralda para puntual/activo, Ámbar para tardanza/pendiente, Coral para ausencia/inactivo)
  Y al escribir en el campo de filtro o cambiar de pestaña de vista, la tabla filtra en memoria o por URL sin recargar la página completa en menos de 100 ms.

Escenario: Interacción con la grilla de turnos y alertas laborales dominicanas
  Dado que el supervisor accede a "/admin/turnos"
  Cuando visualiza la programación semanal de su equipo
  Entonces cada bloque de turno muestra la franja horaria, sucursal, empleado asignado y color distintivo del turno
  Y si un colaborador acumula más de 44 horas ordinarias en la semana, el sistema exhibe un badge de alerta preventiva ámbar "Horas extras requeridas (Art. 147 CT)"
  Y si existe un solapamiento de horarios para un mismo colaborador, el bloque muestra un borde coral con tooltip explicativo del conflicto.

Escenario: Consulta y desglose de pre-nómina dominicana
  Dado que el administrador accede a "/admin/nomina"
  Cuando selecciona un período quincenal o mensual
  Entonces el Bento Grid muestra 5 tarjetas de resumen: Salarios Brutos, Descuento AFP (2.87%), Descuento SFS (3.04%), Retención ISR (según escala DGII) y Neto a Dispersar
  Y al hacer clic sobre un colaborador, se despliega un panel lateral deslizante (Drawer) con el desglose línea por línea de horas ordinarias, extras al 35%, extras al 100%, feriados y deducciones de ley
  Y el botón "Exportar Resumen" ofrece opciones para Excel (.xlsx), PDF y archivo TXT de dispersión bancaria con barra de progreso durante la generación.

Escenario: Experiencia inmersiva en Modo Quiosco
  Dado que un quiosco autorizado está activo en "/quiosco"
  Cuando un colaborador se posiciona frente a la terminal
  Entonces la interfaz muestra una vista táctil despejada a pantalla completa con reloj de gran visibilidad (formato 12h con AM/PM Santo Domingo)
  Y el contenedor de cámara frontal renderiza un marco circular/squircle con guía esmeralda de alineación facial
  Y al validar el marcaje exitoso, muestra una pantalla de confirmación con nombre del colaborador, hora exacta y avatar durante 3 segundos, emitiendo un tono auditivo de éxito antes de regresar al estado de reposo.

Escenario: Verificación de accesibilidad y contraste WCAG 2.1 AA
  Dado que cualquier página de la suite CheckIn es evaluada por herramientas automáticas de accesibilidad (axe-core / Lighthouse)
  Cuando se analiza la relación de contraste de color y la jerarquía de etiquetas
  Entonces todos los textos normales presentan un contraste mínimo de 4.5:1 contra su fondo (tanto en modo claro "#F8F7FA" como en modo oscuro "#101218")
  Y todos los elementos interactivos reciben el foco mediante teclado con un contorno visible "ring-2 ring-brand ring-offset-2"
  Y ninguna funcionalidad depende exclusivamente de la percepción del color, contando siempre con texto descriptivo o iconos de apoyo.
```

## 4. Prioridad MoSCoW por Historia

| Prioridad | ID | Historia de Usuario | Justificación de Negocio / Calidad Visual |
|:---:|:---:|:---|:---|
| **Must** | **HU-01** | App Shell y Bento Grid Holístico en `/admin/*` | Homogeneiza la experiencia de navegación corporativa iniciada en el dashboard, erradicando vistas desalineadas o planas. |
| **Must** | **HU-02** | Cobertura Universal de los 5 Estados de Interfaz | Previene la desorientación del usuario, asegura fluidez con skeletons y reduce frustración por errores de red. |
| **Must** | **HU-03** | Tablas de Alta Densidad y Gestión Enriquecida | Facilita la auditoría masiva de personal en pymes con presentación pulida de avatares, píldoras y tipografía tabular. |
| **Must** | **HU-07** | Accesibilidad Universal WCAG 2.1 AA y Tema Claro/Oscuro | Cumplimiento normativo, inclusión para usuarios con discapacidad visual y coherencia en entornos laborales diversos. |
| **Should** | **HU-04** | Planificador Visual de Turnos Interactivo (`/admin/turnos`) | Aporta alto valor diferencial frente a checadores tradicionales y evita multas laborales dominicanas por exceso de 44h semanales. |
| **Should** | **HU-05** | Pre-Nómina Transparente con Tarjetas Bento (`/admin/nomina`) | Otorga confianza a la dirección general y RRHH en la liquidación de horas reales y retenciones TSS/DGII. |
| **Should** | **HU-06** | Modo Quiosco Táctil de Alta Calidad (`/quiosco`) | Refuerza la identidad de innovación y alta tecnología en la entrada de las empresas y sucursales físicas. |
| **Could** | **HU-08** | Centro de Notificaciones en Topbar con Drawer | Mejora la atención de incidencias en tiempo real sin saturar el flujo de trabajo principal. |
| **Could** | **HU-09** | Personalización de Acento de Color Corporativo por Tenant | Permite a empresas Enterprise alinear el acento de CheckIn con sus colores corporativos de marca. |
| **Won't** | **HU-10** | Generador de Reportes Arrastrar y Soltar (Drag & Drop) | Se mantiene el catálogo curado de reportes analíticos para evitar sobrecarga de bundle y complejidad técnica innecesaria. |
| **Won't** | **HU-11** | Efectos 3D y Gráficos WebGL Pesados | Descartados para priorizar tiempos de carga ultrarrápidos ($\le 1.2\text{ s}$) y compatibilidad en tablets de bajo costo. |

## 5. Fuera de Alcance

- Modificaciones o migraciones en el esquema relacional de la base de datos (PostgreSQL/Supabase) o alteración de modelos en `schema.prisma`.
- Alteración de los algoritmos matemáticos y fiscales de deducción legal (TSS AFP 2.87%, SFS 3.04%, escalas ISR DGII) o de geocercas Haversine ya certificados en el dominio.
- Desarrollo de aplicaciones nativas compiladas en Swift o Kotlin; CheckIn continuará optimizándose como Progressive Web App (PWA) de alto rendimiento.
- Integración de pasarelas de pago de comercio electrónico dentro del panel administrativo en esta iteración.

## 6. Métricas de Éxito

1. **Cobertura de Estados de Interfaz:** 100% de las pantallas secundarias de `/admin/*` y `/quiosco` implementan los 5 estados (carga, vacío, error, éxito y deshabilitado).
2. **Puntuación de Accesibilidad:** Puntuación Lighthouse de Accesibilidad $\ge 98/100$ en todas las rutas auditadas, con 0 violaciones de contraste cromático reportadas por `axe-core`.
3. **Estabilidad Visual y Rendimiento:** Cumulative Layout Shift (CLS) $\le 0.05$ y Largest Contentful Paint (LCP) $\le 1.2\text{ s}$ en conexiones 4G gracias al uso de Skeleton Loaders de dimensión fija.
4. **Eficiencia Operativa:** Reducción del tiempo promedio requerido para aprobar marcajes o revisar incidencias de nómina a menos de 3 clics o $\le 30\text{ segundos}$ por sesión.
5. **Calidad de Suite de Pruebas:** Mantenimiento del 100% de la suite de pruebas unitarias y de integración de Vitest pasando en verde (cero regresiones funcionales).

## 7. Preguntas Abiertas

1. **Estética del Modo Quiosco (`/quiosco`):** ¿El Dueño prefiere que la pantalla de reposo del quiosco físico adopte una temática oscura de alto contraste (`#101218`, similar a `/marcar`) para optimizar pantallas OLED y visibilidad en recepción, o un tema claro coordinado con el panel administrativo?
2. **Visualización Predeterminada en Turnos (`/admin/turnos`):** Para la vista inicial de programación semanal, ¿se prefiere una vista matricial por filas de colaboradores (estilo cuadrícula de personal Agendrix) o una vista de calendario tradicional distribuida en 7 columnas diarias?
3. **Despliegue del Detalle de Pre-Nómina (`/admin/nomina`):** Al inspeccionar el cálculo detallado de un colaborador, ¿prefiere el Dueño un panel lateral deslizante (Drawer) para mantener visible la lista general, o una vista modal centrada de pantalla completa?
4. **Gobierno de Marca Blanca (`Branding`):** ¿Se habilitará la personalización de logotipos y colores de acento corporativo para cada empresa cliente en la Topbar/Sidebar, o la plataforma mantendrá rígidamente la marca CheckIn y su acento Royal Violet (`#7367F0` / `#4c3bcf`)?
