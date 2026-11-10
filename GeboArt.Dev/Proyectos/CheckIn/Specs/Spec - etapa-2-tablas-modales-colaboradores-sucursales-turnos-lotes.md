---
tipo: spec
proyecto: CheckIn
etapa: 2
estado: aprobado
fecha: 2026-11-10
tags: [checkin, spec, etapa-2, tablas, modales, turnos, colaboradores, sucursales, lotes]
---

# Spec — Etapa 2: Vistas en Tabla, Modales y Procesamiento por Lote en Turnos, Colaboradores y Sucursales (Puntos 1 y 2)

Referencia de Planificación: [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Hoja-de-Ruta-11-Requerimientos-Dueno|Hoja de Ruta — 11 Requerimientos del Dueño]] · Arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019]]

---

## 1. Alcance de la Etapa 2

Esta etapa transforma la experiencia administrativa de los tres módulos nucleares de gestión operativa (`/admin/turnos`, `/admin/colaboradores` y `/admin/sucursales`) hacia vistas iniciales en **Tabla de Alta Densidad**, edición en **Modal** y **procesamiento por lote (Bulk Actions)**:

1. **Punto 1 — Módulo `/admin/turnos` (Tabla inicial de colaboradores, filtros, hover con CTAs en Modal y procesamiento por lote)**:
   - **Primera vista al entrar a `/admin/turnos`**: Debe ser una **tabla con la lista de colaboradores** (con un selector de vista para alternar entre `Tabla de Colaboradores` y `Calendario Semanal`).
   - **Barra de búsqueda con filtros**:
     - Búsqueda por texto en tiempo real (nombre, apellido, código o cédula).
     - Filtros por `Sucursal` (todas o una específica), `Horario / Turno` (con turno asignado, sin turno, o plantilla específica) y `Estado` (`Activo`, `Inactivo`, `Todos`).
   - **Columnas de la tabla**:
     - `[Checkbox de selección]` | **`Colaborador`** (Nombre completo, código y cédula formateada) | **`Horario o Turno`** (Resumen legible de su horario/turno asignado) | **`Sucursal`** | **`Estado`** (Badge Activo / Inactivo / Sin horario) | **`Acciones`**.
   - **Comportamiento en `mouse over` (Hover) y Edición en Modal**:
     - Al hacer `mouse over` sobre cualquier fila, la fila se sombrea sutilmente (`group hover:bg-surface-muted/70 transition-colors`) para mejorar el enfoque y habilita visualmente los botones/CTAs (`Ver / Editar`) para inspeccionar y editar los detalles y el horario/turno de ese colaborador en un **Modal**.
   - **Procesamiento por Lote (Bulk Actions)**:
     - Al seleccionar uno o varios colaboradores mediante los checkboxes (incluyendo checkbox maestro "Seleccionar todos"), se habilita una barra de acciones por lote que permite aplicar simultáneamente a los colaboradores seleccionados:
       1. **Asignar un turno / plantilla de horario** (para días de la semana o fechas seleccionadas).
       2. **Asignar día libre colectivo** (en fechas o días seleccionados).
       3. **Cambiar sucursal o estado en lote** (acción colectiva adicional).

2. **Punto 2 — Módulos de `Colaboradores` (antes Empleados) y `Sucursales` (Vista inicial en tabla y CTAs de agregar, editar y eliminar)**:
   - **Renombrado semántico a `Colaboradores`**:
     - El módulo en menú lateral (`modules.ts`, `sidebar.tsx`, `command-palette.tsx`, encabezados) pasa a llamarse **Colaboradores** con ruta canónica `/admin/colaboradores` (manteniendo compatibilidad/redirección limpia desde `/admin/empleados`).
   - **Vista inicial en Tabla + CTA para Agregar en Modal**:
     - Se eliminan los formularios incrustados arriba de la página tanto en `Colaboradores` como en `Sucursales`.
     - Ambos módulos inician directamente con la **vista en tabla** (con buscador/filtros) y un botón CTA primario (`+ Agregar colaborador` / `+ Agregar sucursal`) en la cabecera que abre el formulario de creación en un **Modal**.
   - **CTAs por registro (`Editar` y `Eliminar`)**:
     - Cada fila de la tabla en `Colaboradores` y `Sucursales` cuenta con CTAs para:
       - **Editar**: abre un **Modal** con el formulario precargado con los datos del registro.
       - **Eliminar**: abre un diálogo de confirmación y ejecuta la eliminación segura (en `Colaboradores`, elimina físicamente si no posee marcajes/turnos/nóminas o aplica baja lógica protegida si ya tiene historial legal; en `Sucursales`, elimina físicamente si no tiene colaboradores/dispositivos/marcajes vinculados o informa/desvincula de forma segura).

---

## 2. Historias de Usuario y Criterios de Aceptación

### HU-2.1: Renombrado a Colaboradores y Vista en Tabla con Modales en `/admin/colaboradores` y `/admin/sucursales` (Punto 2)
- **CA-2.1.1**: El menú de navegación y los títulos muestran **Colaboradores** y la ruta `/admin/colaboradores` funciona como ruta principal (mientras `/admin/empleados` redirige o sirve la misma vista sin romper enlaces).
- **CA-2.1.2**: Tanto `/admin/colaboradores` como `/admin/sucursales` inician con una **tabla** limpia (sin formulario fijo en la parte superior) y un botón CTA `+ Agregar colaborador` / `+ Agregar sucursal` que abre un Modal.
- **CA-2.1.3**: Cada fila en ambas tablas muestra los CTAs **Editar** (en Modal) y **Eliminar** (con confirmación modal y protección de integridad referencial + registro en `AuditLog`).

### HU-2.2: Primera Vista en Tabla de Colaboradores en `/admin/turnos` con Filtros, Hover CTAs en Modal y Procesamiento por Lote (Punto 1)
- **CA-2.2.1**: Al entrar a `/admin/turnos`, la primera vista activa por defecto es la **Tabla de Colaboradores** con las columnas `Colaborador | Horario o Turno | Sucursal | Estado`, acompañada de barra de búsqueda y filtros (`Sucursal`, `Horario/Turno`, `Estado`) y un conmutador para ver el `Calendario Semanal`.
- **CA-2.2.2**: Al pasar el mouse (`hover`) sobre cualquier fila de la tabla de `/admin/turnos`, la fila se sombrea sutilmente y revela visualmente los botones/CTAs para **Ver y Editar detalles** del colaborador y su turno dentro de un **Modal**.
- **CA-2.2.3**: La tabla incluye checkboxes de selección individual y masiva; al seleccionar $\ge 1$ colaboradores, permite ejecutar **procesamiento por lote** (asignar turno/horario, asignar día libre o cambiar sucursal en bloque) mediante un modal de acción colectiva respaldado por transacciones y auditoría.
