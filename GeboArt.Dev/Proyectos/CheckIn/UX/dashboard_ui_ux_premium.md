# Sistema de Interfaz UI/UX Premium - Dashboard de Control de Accesos

Este documento contiene las especificaciones, pilares y recomendaciones de diseño de experiencia e interfaz de usuario para un **Dashboard Administrativo de Registro de Entrada y Salida (Check-in / Check-out)** de nivel Premium.

---

## 1. Arquitectura de Tokens (Design Tokens)
Los *Design Tokens* son la única fuente de verdad para mantener la consistencia visual y la escalabilidad del sistema.

*   **Centralización Absoluta:** Definición estricta de variables globales para colores, tipografías, espaciados (`padding/margin`), radios de curvatura (`border-radius`) y niveles de elevación (sombras).
*   **Soporte Nativo para Temas (Modo Claro / Oscuro):** Los temas no se diseñan de manera independiente; se configuran mediante el mapeo de variables semánticas a los tokens base.
*   **Gestión Cromática Avanzada:** Implementación de modelos perceptuales como **OKLCH** y cumplimiento estricto de los estándares de accesibilidad **WCAG 2.2 / APCA** para garantizar un contraste óptimo sin fatiga visual.

---

## 2. Componentes Modulares y Escalables
El desarrollo se enfoca en componentes atómicos e independientes en lugar de pantallas estáticas individuales.

*   **Diseño Atómico:** Creación de bloques reutilizables (botones, campos de entrada, tarjetas, ventanas modales) que aseguran la consistencia global.
*   **Adaptabilidad y Resiliencia:** El sistema contempla altas densidades de datos, estados vacíos (`empty states`), pantallas de carga (`skeletons`) y flujos de error integrados sin romper la retícula (*grid*).
*   **Sincronización con Código:** Vinculación directa entre las librerías de Figma y los componentes en código (ej. implementaciones con Tailwind CSS y componentes empaquetados).

---

## 3. Métricas Clave en Tiempo Real (Hero Cards)
Ubicadas en la zona superior del dashboard, estas tarjetas procesan datos reactivos de forma inmediata (vía WebSockets o Long Polling).

*   **Aforo Actual / Ocupación:** Muestra de forma analógica y digital el estado actual: `[Usuarios dentro] / [Capacidad Máxima]` acompañado de una barra de progreso circular.
*   **Ratio de Flujo Temporal:** Gráfico de líneas suavizado que contrasta las entradas frente a las salidas por hora para anticipar la saturación de los accesos.
*   **Alertas Críticas:** Indicador numérico destacado en color de alta prioridad (rojo/alerta) para anomalías del sistema (ej. usuarios sin registro de salida del día anterior o intentos de acceso denegados).

---

## 4. Monitor de Flujo Dinámico (Live Feed)
El núcleo operativo sustituye las tablas estáticas tradicionales por un feed interactivo y dinámico con micro-animaciones (transiciones suaves de *fade-in* verde para ingresos y ámbar/azul para egresos).

### Estructura de la Tabla Operativa

| Usuario | Tipo | Hora de Entrada | Hora de Salida | Estado / Ubicación | Acciones Rápidas |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Ana Martínez** | Empleado | 08:14 AM | --:-- | ● Dentro (Piso 3) | [Forzar Salida] [Perfil] |
| **Carlos Ruiz** | Contratista | 09:02 AM | 01:15 PM | ○ Fuera | [Historial] |
| **Sofía Vega** | Visitante | 10:00 AM | --:-- | ⚠ Excedido (Sala A) | [Notificar] [Llamar] |

### Patrones de UX Avanzados
*   **Estados de Usuario Visuales:** Avatares enriquecidos con un indicador de punto verde o gris (`status badge`) para validar el estado de presencia en un solo vistazo.
*   **Filtros Inteligentes Multi-Selección:** Segmentación instantánea por estados (*Dentro*, *Fuera*, *Alertas*) y tipos de usuario (*Empleados*, *Visitantes*, *Contratistas*).
*   **Acciones en Bloque (Bulk Actions):** Selección múltiple de registros para ejecutar comandos masivos, tales como la evacuación del recinto o el cierre forzado de sesión al finalizar turnos.

---

## 5. Microinteracciones y Paneles Laterales Contextuales
*   **Paneles Deslizantes (Slide-out Drawers):** Para mantener al administrador enfocado en el listado principal, se descartan los modales invasivos en el centro de la pantalla. Al hacer clic en un usuario, se despliega un panel lateral derecho que contiene la foto en alta resolución, el historial detallado de accesos por puerta y la opción de revocación de credenciales (RFID/NFC/QR) en tiempo real.
*   **Microinteracciones con Propósito:** Transiciones sutiles que guían el ojo del usuario, respuestas visuales inmediatas en estados `hover` y foco activo para dar una sensación de robustez y fluidez tecnológica.

---

## 6. Accesibilidad y Prevención de Errores
*   **Atajos de Teclado (Shortcuts):** Navegación ágil mediante teclas rápidas para operadores de alta velocidad (ej. presionar `F` para enfocar la barra de búsqueda global o `Esc` para limpiar filtros activos).
*   **Flujos de Mitigación de Errores:** En lugar de bloquear al usuario, si el sistema detecta una inconsistencia (ej. registrar la entrada de alguien que no marcó su salida previa), la interfaz despliega un banner contextual de asistencia: *"El usuario no registró salida el día anterior. ¿Deseas regularizar su historial ahora mismo?"*.
