# UX: Módulo de Configuración de Empresa (/admin/configuracion)

Fecha: 2026-10-19 · Autor: Diseñador UI/UX · Spec: `docs/specs/configuracion.md` (Aprobada formalmente, modo continuo `--auto-approve`)  
Design System: `design-system/checkin/MASTER.md` + Override `design-system/checkin/pages/configuracion.md`  
Stack: Next.js 16 (App Router) + React 19 + Tailwind CSS v4 (`@theme inline`) + `lucide-react`. Sin librerías externas de UI ni animaciones pesadas.  
Estilo: Minimalism & Swiss Style / Modern Corporate Utility. Diales: variance 3 (sobrio), motion 2 (sutil), density 8 en panel administrativo y densidad táctil 4 en controles táctiles móviles.  
Tipografía: Hanken Grotesk (`--font-sans`). Cifras, RNC, teléfonos, fechas y tolerancias en `tabular-nums` obligatorio.

---

## 1. Historias Cubiertas

| Historia | Prioridad | Dónde se resuelve en la UI |
|---|---|---|
| **H1** Datos Generales y Fiscales (RNC, Razón Social, Contacto) | **Must** | Pestaña "General y Fiscal" (`#general`): Formulario con máscara de RNC, validador visual en vivo de Módulo 11 (9 dígitos) y Módulo 10 (11 dígitos), teléfono dominicano y correo. |
| **H2** Políticas de Asistencia, Tolerancia y Redondeo | **Must** | Pestaña "Asistencia y Tolerancia" (`#attendance`): Slider e input numérico sincronizado (0-60 min), selector segmentado de redondeo (0, 1, 5, 10, 15 min) y switch accesible de geocerca obligatoria. |
| **H3** Parámetros de Pre-Nómina y Retención Fiscal DGII | **Must** | Pestaña "Pre-Nómina e ISR" (`#payroll`): Selector de periodicidad (Semanal, Quincenal, Mensual), tarjetas comparativas de esquema ISR DGII (Opción A vs Opción B) y datos bancarios pagadores. |
| **H4** Privacidad y Protección de Datos Ley 172-13 | **Must** | Pestaña "Privacidad y Datos" (`#privacy`): Selector de caducidad de fotos biométricas (30, 60, 90, 180 días) y editor de consentimiento informado con contador de caracteres (mínimo 20 caracteres). |
| **H5** Gestión de Usuarios Administrativos y Accesos | **Must** | Pestaña "Usuarios y Accesos" (`#users`): Tabla densa de administradores y supervisores con badges semánticos, diálogo D1 (alta/edición), diálogo D2 (restablecer contraseña) y diálogo D3 (desactivación segura con salvaguarda Zero-Admin). |
| **H6** Trazabilidad Inmutable de Auditoría en Configuración | **Must** | En todas las pestañas: Feedback visual inline de última modificación y registro automático en segundo plano en `AuditLog` con diff sanitizado. |
| **H7** Identidad Visual y Marca Corporativa | **Should** | Pestaña "Identidad Visual" (`#branding`): Campo de URL de logotipo corporativo con previsualización en vivo y selector de color institucional `#HEX`. |
| **H8** Calendario de Días Feriados Nacionales | **Should** | Pestaña "Feriados" (`#holidays`): Lista de feriados oficiales dominicanos y feriados empresariales con acceso directo a administración para cómputo de recargos del Art. 205. |
| **H9** Correo para Alertas Operativas | **Could** | Pestaña "General y Fiscal": Campo complementario para notificaciones de seguridad operativa (desviaciones de geocerca o suplantación facial). |
| **H10** Exclusiones (DGII API telemática, SSO SAML, 2FA, hard-delete) | **Won't** | Fuera de alcance de esta fase según especificación aprobada. |

---

## 2. Flujos de Usuario Mobile-First

### Convenciones de Actores
- **`[SUPER_ADMIN]` / `[ADMIN]`**: Dueño o administrador con control total societario, fiscal, de políticas y de gestión de usuarios.
- **`[HR]`**: Gestor de talento humano y nómina. Acceso de edición exclusivo a Asistencia, Tolerancia, Nómina e ISR; acceso en **solo lectura** a Datos Generales y Privacidad; **sin acceso** a la pestaña de Usuarios Administrativos.
- **`[SUPERVISOR]` / `[EMPLOYEE]`**: Sin acceso a `/admin/configuracion`. Son interceptados en middleware / `requireManager()` y redirigidos inmediatamente con rechazo HTTP 403.

```
Arquitectura de Pestañas en /admin/configuracion:
┌────────────────────────────────────────────────────────────────────────────────────────┐
│  /admin/configuracion                                                                  │
│  PageHeader: Configuración de Empresa                                                  │
├────────────────────────────────────────────────────────────────────────────────────────┤
│  Tabs: [General y Fiscal] [Asistencia] [Pre-Nómina/ISR] [Privacidad] [Usuarios*] [...] │
│  *(Pestaña Usuarios oculta para rol HR)                                                │
└────────────────────────────────────────┬───────────────────────────────────────────────┘
                                         │
     ┌───────────────────┬───────────────┼───────────────┬───────────────────┐
     ▼                   ▼               ▼               ▼                   ▼
 [General/Fiscal]  [Asistencia]    [Pre-Nómina/ISR]  [Privacidad]     [Usuarios/Accesos]
   • Razón Social    • Tolerancia     • Frecuencia     • Retención      • Tabla de Users
   • RNC (Mod 11/10) • Redondeo       • Esquema ISR      Selfies        • D1: Alta/Edición
   • Teléfono / Correo• Geocerca      • Cuenta Banco   • Consentimiento • D2: Reset Pass
   • Dirección                                           (Ley 172-13)   • D3: Desactivar
```

---

### F1: Edición de Datos Generales y Fiscales con Validación de RNC en Vivo (H1)
**Actor:** `[ADMIN]` / `[SUPER_ADMIN]`  
**Viewport base:** Móvil 360 px / Adaptable a escritorio ≥ 1024 px.

1. **Acceso:** El usuario pulsa "Configuración" en el menú de navegación. La pestaña activa predeterminada es `General y Fiscal`.
2. **Visualización:** Visualiza los campos agrupados en tarjeta `Card`:
   - Razón Social (`Input text`)
   - RNC (`Input text` con máscara y tipografía `tabular-nums`)
   - Teléfono dominicano (`Input tel` con máscara `809-000-0000`)
   - Correo corporativo de contacto (`Input email`)
   - Dirección física (`Input text` o `textarea`)
3. **Validación en vivo de RNC:**
   - A medida que el usuario escribe, el sistema normaliza eliminando guiones y espacios.
   - Si tiene 9 dígitos: ejecuta el algoritmo de Módulo 11 con pesos `[7, 9, 8, 6, 5, 4, 3, 2]`. Al verificar coincidencia, despliega bajo el campo un badge sutil `success`: `"RNC válido · Persona Jurídica (DGII)"`.
   - Si tiene 11 dígitos: ejecuta el algoritmo dominicano de Cédula (Luhn Módulo 10). Al coincidir, muestra badge `success`: `"RNC válido · Persona Física (Cédula)"`.
   - Si el dígito verificador no coincide: muestra mensaje de error inline `border-error text-error` con `role="alert"`: `"El dígito verificador del RNC no es válido según el algoritmo de la DGII"`.
4. **Guardado:** Pulsa el botón "Guardar cambios societarios" (`Button primary`, min-h-11).
5. **Feedback:** El botón pasa a estado `loading` con spinner accesible. Al resolverse la Server Action, se muestra notificación de éxito `role="status"` en la parte superior del formulario: `"Datos generales de la empresa actualizados exitosamente"`, y la fecha/hora de última modificación se refresca.
6. **Camino de error:**
   - Si el RNC es inválido al intentar guardar, el botón impide el envío, el campo recibe foco automático y se anuncia el error por lector de pantalla.
   - Si el teléfono no coincide con prefijos dominicanos (809, 829, 849) o tiene menos de 10 dígitos, se muestra: `"Ingrese un número de teléfono válido de República Dominicana (ej. 809-555-0100)"`.

---

### F2: Configuración de Políticas de Asistencia, Tolerancia y Redondeo (H2)
**Actor:** `[ADMIN]` o `[HR]`  
**Pestaña:** `Asistencia y Tolerancia` (`#attendance`)

1. **Acceso:** El usuario selecciona la pestaña "Asistencia y Tolerancia".
2. **Parámetros configurables:**
   - **Tolerancia de tardanza (minutos):** Control dual táctil compuesto por un `input type="range"` accesible sincronizado con un `Input type="number"` numérico (rango 0 a 60 min, incremento de 1 min). Debajo se muestra una micro-copia: *"Margen de gracia posterior al inicio del turno antes de registrar tardanza"*.
   - **Regla de redondeo de marcajes:** Selector segmentado de botones horizontales (`0 min`, `1 min`, `5 min`, `10 min`, `15 min`). Cada opción cuenta con `role="radio"` y `aria-checked`.
   - **Geocerca obligatoria en marcajes móviles:** Switch accesible (`role="switch"`, `aria-checked="true|false"`) con etiqueta visible: *"Exigir geocerca válida en marcaje móvil"*.
   - **Explicación contextual:** Debajo del switch se incluye micro-copia explicativa: *"Si se activa, cualquier marcaje móvil capturado fuera del radio de la sucursal quedará clasificado como PENDIENTE de aprobación por el supervisor"*.
3. **Guardado:** Pulsa "Guardar políticas de asistencia" (`Button primary`).
4. **Feedback:** Notificación inline con `role="status"`: `"Políticas de asistencia actualizadas"`.
5. **Camino de error:**
   - Si se ingresa manualmente en el campo numérico un valor inferior a 0 o superior a 60, el sistema muestra: `"La tolerancia debe estar comprendida entre 0 y 60 minutos"` y restringe el botón de guardado.

---

### F3: Parametrización de Pre-Nómina y Retención Fiscal DGII (H3)
**Actor:** `[ADMIN]` o `[HR]`  
**Pestaña:** `Pre-Nómina e ISR` (`#payroll`)

1. **Acceso:** Selecciona la pestaña "Pre-Nómina e ISR".
2. **Parámetros configurables:**
   - **Frecuencia de pago por defecto:** Selector de opciones (`Select`) con valores: `Quincenal (predeterminado)`, `Semanal`, `Mensual`.
   - **Esquema de Retención de ISR DGII:** Tarjetas interactivas de selección tipo Radio Card (`role="radiogroup"`):
     - **Opción A (Dividido Quincenal 50/50 - Recomendado):**
       - Título: *"Retención Proporcional Quincenal"*
       - Explicación: *"Aplica el 50% de la retención proyectada mensual del ISR en la primera quincena y el 50% restante ajustado en la segunda quincena. Evita deducciones desproporcionadas al cierre de mes."*
     - **Opción B (Cierre de Mes):**
       - Título: *"Retención Concentrada en Fin de Mes"*
       - Explicación: *"Exonera la retención de ISR en la primera quincena y descuenta el 100% del impuesto mensual acumulado en la segunda quincena."*
   - **Datos de Cuenta Bancaria Corporativa:**
     - Banco de la empresa (`Select`: Banreservas, Banco BHD, Banco Popular Dominicano, Banco Santa Cruz, Banco BDI, Otro).
     - Número de cuenta corriente/ahorros (`Input text` con `tabular-nums`).
3. **Confirmación preventiva:** Si el usuario conmuta de Opción A a Opción B, aparece un banner informativo `Alert tone="info"`: *"El cambio de esquema de retención surtirá efecto en los nuevos periodos de nómina generados a partir de este momento. No alterará los periodos cerrados."*
4. **Guardado:** Pulsa "Guardar parámetros de nómina" (`Button primary`).
5. **Feedback:** Confirmación visual inmediata `"Parámetros de nómina e ISR guardados exitosamente"`.

---

### F4: Privacidad y Protección de Datos Ley 172-13 (H4)
**Actor:** `[ADMIN]` (El rol `[HR]` ve esta pantalla con controles bloqueados y badge informativo `"Solo lectura para RRHH"`).  
**Pestaña:** `Privacidad y Datos` (`#privacy`)

1. **Acceso:** El usuario administrador pulsa "Privacidad y Datos".
2. **Parámetros configurables:**
   - **Plazo de retención y purga de fotos biométricas:** Selector desplegable accesible:
     - `30 días`
     - `60 días`
     - `90 días (recomendado para auditorías laborales)`
     - `180 días (máximo legal aconsejado)`
   - Micro-copia legal: *"Conforme al principio de caducidad temporal de la Ley 172-13, las imágenes de marcaje facial que superen este plazo serán purgadas de manera automática e irreversible."*
   - **Texto de Consentimiento Informado para Colaboradores:**
     - Campo `textarea` multilínea editable con redacción jurídica estándar precargada.
     - Contador interactivo de caracteres en la esquina inferior derecha con formato: `342 / 20 mín. caracteres` en `tabular-nums text-xs text-muted`.
3. **Guardado:** Pulsa "Guardar texto de consentimiento" (`Button primary`).
4. **Validación:** Si el texto posee menos de 20 caracteres o fue borrado por completo:
   - El borde del campo se torna `border-error`, se muestra el error `"El texto de consentimiento biométrico debe contener al menos 20 caracteres para cumplir con la Ley 172-13"`, y se bloquea el guardado.
5. **Feedback:** Tras superar la validación, se notifica: `"Política de privacidad y consentimiento actualizados"`.

---

### F5: Gestión de Usuarios Administrativos: Alta y Edición (H5, Diálogo D1)
**Actor:** `[ADMIN]` / `[SUPER_ADMIN]` (Rol `[HR]` **no tiene acceso** a esta pestaña ni aparece en su menú de pestañas).  
**Pestaña:** `Usuarios y Accesos` (`#users`)

1. **Acceso y Listado:** El administrador ingresa a "Usuarios y Accesos". Visualiza:
   - Encabezado con título `"Usuarios Administrativos"`, descripción de gobierno del tenant, y botón principal `+ Nuevo Usuario` (`Button primary`).
   - Tabla densa (en escritorio) o lista de tarjetas `DataList` (en móvil) con los usuarios registrados:
     - **Nombre y Correo:** Avatar con iniciales, nombre y email en `tabular-nums`.
     - **Rol:** Badge semántico (`SUPER_ADMIN` = púrpura brand, `ADMIN` = azul info, `HR` = verde success, `SUPERVISOR` = naranja warning).
     - **Sucursal:** Nombre de la sucursal asignada (obligatoria para `SUPERVISOR`) o badge `"Todas"` para Admin/HR.
     - **Estado:** Badge semántico (`Activo` en verde, `Inactivo` en gris neutral).
     - **Acciones:** Botones compactos accesibles: `Editar`, `Restablecer Contraseña` (abre D2) y `Desactivar` (abre D3).
2. **Apertura de Diálogo D1 (Alta de Usuario):** Pulsa `+ Nuevo Usuario`. Se abre el diálogo modal D1 (`<dialog>` con `showModal()`).
3. **Campos de D1:**
   - Correo electrónico institucional (`Input email`, `required`).
   - Rol del usuario (`Select`: `ADMIN`, `HR`, `SUPERVISOR`).
   - Asignación de sucursal (`Select`: solo visible o habilitado cuando el rol seleccionado es `SUPERVISOR`).
   - Contraseña provisional (`Input password` con botón para alternar visibilidad de contraseña, mínimo 8 caracteres con al menos 1 número y 1 mayúscula).
4. **Validación contextual:**
   - Si el rol es `SUPERVISOR` y el campo de sucursal queda vacío, se muestra: `"Debe asignar una sucursal obligatoriamente a los usuarios con rol Supervisor"`.
5. **Guardado:** Pulsa "Crear Usuario" (`Button primary`).
6. **Feedback:** Cierre de modal D1, la tabla se actualiza inmediatamente mostrando al nuevo usuario con estado `Activo`, y se emite notificación accesible `"Usuario creado exitosamente"`.

---

### F6: Restablecimiento de Contraseña Administrativa (H5, Diálogo D2)
**Actor:** `[ADMIN]` / `[SUPER_ADMIN]`  
**Pestaña:** `Usuarios y Accesos` (`#users`)

1. **Invocación:** En la fila del usuario objetivo, el administrador pulsa "Restablecer Contraseña" (ícono `KeyRound`).
2. **Diálogo Modal D2:**
   - Título: *"Restablecer Contraseña de [correo@empresa.com.do]"*.
   - Mensaje preventivo: *"El usuario perderá el acceso con su contraseña anterior y deberá utilizar la nueva clave inmediatamente."*
   - **Opción de Generación Rápida:** Botón secundario `"Generar contraseña temporal segura"` que genera una clave aleatoria de 12 caracteres (alfanumérico + símbolo) y la copia al portapapeles.
   - **Ingreso Manual de Contraseña:** Campo `Input password` con medidor de fortaleza visual de 4 segmentos (Débil, Regular, Buena, Segura) y checklist interactivo:
     - `[✓] Mínimo 8 caracteres`
     - `[✓] Al menos una letra mayúscula`
     - `[✓] Al menos un número`
3. **Confirmación:** Pulsa "Confirmar Nueva Contraseña" (`Button primary`).
4. **Feedback:** Modal D2 se cierra, notificación accesible `"Contraseña actualizada exitosamente para [correo]"`. En `AuditLog` se registra el evento `ADMIN_PASSWORD_RESET` sin guardar el texto plano ni el hash en auditoría.

---

### F7: Desactivación de Usuario y Salvaguarda de Cero Administradores (H5, Diálogo D3)
**Actor:** `[ADMIN]` / `[SUPER_ADMIN]`  
**Pestaña:** `Usuarios y Accesos` (`#users`)

1. **Invocación:** El administrador pulsa el botón "Desactivar" en la fila del usuario.
2. **Evaluación de la Regla Zero-Admin (Verificación Preventiva):**
   - El sistema comprueba cuántos administradores activos existen en la empresa:
   - **Caso A (Bloqueo Estricto - Último Administrador):**
     - Si el usuario objetivo es el **único** `ADMIN` o `SUPER_ADMIN` activo del tenant:
     - El diálogo D3 se abre en **modo de advertencia no procesable**:
       - Ícono `AlertOctagon` en tono `error`.
       - Título: *"Operación Bloqueada: Último Administrador"*
       - Mensaje legal: *"No es posible desactivar ni cambiar el rol de este usuario. La empresa debe contar con al menos un Administrador activo en todo momento para garantizar el gobierno del sistema."*
       - El botón de confirmación de desactivación aparece completamente deshabilitado o sustituido por un único botón `"Entendido"`.
   - **Caso B (Desactivación Permitida):**
     - Existen al menos 2 administradores activos o el usuario a desactivar tiene rol `HR` o `SUPERVISOR`:
     - Título: *"¿Desactivar acceso de [correo]?"*
     - Mensaje: *"El usuario perderá acceso inmediato a la plataforma y todas sus sesiones activas serán revocadas. Sus registros históricos en marcajes, revisiones y nómina se conservarán intactos."*
     - Botón de confirmación destructivo: `"Desactivar Usuario"` (`Button variant="danger"`, min-h-11).
3. **Ejecución:** Al confirmar, el usuario pasa a estado `Inactivo` (badge neutral gris) y el botón de su fila cambia a "Reactivar".

---

### F8: Personalización de Identidad Visual y Logotipo (H7)
**Actor:** `[ADMIN]` / `[SUPER_ADMIN]`  
**Pestaña:** `Identidad Visual` (`#branding`)

1. **Acceso:** Pulsa "Identidad Visual".
2. **Campos:**
   - **URL del Logotipo:** `Input url` con validación de protocolo `https://`.
   - **Previsualización interactiva:** Caja de 120 × 48 px con fondo `--surface-muted` que renderiza la imagen proporcionada o un placeholder con el texto `"Sin logotipo cargado"`. Si la imagen falla en cargar, muestra error accesible `"No se pudo cargar la imagen desde la URL especificada"`.
   - **Color Institucional:** Selector de color hexadecimal `#HEX` con paleta preconfigurada sobria y entrada manual de código de color.
3. **Guardado:** Pulsa "Guardar identidad visual" (`Button primary`).

---

### F9: Visualización de Calendario de Días Feriados Nacionales (H8)
**Actor:** `[ADMIN]` o `[HR]`  
**Pestaña:** `Feriados` (`#holidays`)

1. **Acceso:** Pulsa la pestaña "Feriados".
2. **Contenido:** Visualiza el listado oficial dominicano del año en curso conforme a la circular anual del Ministerio de Trabajo:
   - Fecha (`tabular-nums`, ej. `06/11/2026`).
   - Denominación oficial (ej. `"Día de la Constitución"`).
   - Tipo de día: Inamovible o Movible (con fecha de traslado según Ley 139-97).
   - Impacto legal: Badge `info` explicativo `"Recargo 100% sobre jornada ordinaria (Art. 205)"`.
3. **Acción:** Enlace directo de navegación para agregar feriados empresariales o patronales extraordinarios.

---

## 3. Pantallas y Componentes

### 3.1. Estructura Jerárquica Mobile-First

```
/admin/configuracion
└── PageHeader (h1 "Configuración de Empresa", descripción institucional)
    └── TabNav (role="tablist", aria-label="Secciones de configuración")
        ├── Tab 1: General y Fiscal (#general)
        ├── Tab 2: Asistencia y Tolerancia (#attendance)
        ├── Tab 3: Pre-Nómina e ISR (#payroll)
        ├── Tab 4: Privacidad Ley 172-13 (#privacy)
        ├── Tab 5: Usuarios Administrativos (#users - oculto para HR)
        ├── Tab 6: Identidad Visual (#branding)
        └── Tab 7: Calendario de Feriados (#holidays)
    └── TabPanels (role="tabpanel")
        ├── Panel General: Card con formulario societario + botón guardar + live-region
        ├── Panel Asistencia: Card con slider tolerancia + selector redondeo + switch geocerca
        ├── Panel Pre-Nómina: Card con periodicidad + RadioCards ISR + cuenta bancaria
        ├── Panel Privacidad: Card con selector caducidad + textarea consentimiento + contador
        ├── Panel Usuarios: Header con botón D1 + DataTable/DataList de usuarios + diálogos D2 y D3
        ├── Panel Identidad: Card con URL logo + preview + selector color
        └── Panel Feriados: Lista de feriados oficiales dominicanos
```

### 3.2. Responsive Breakpoints

| Breakpoint | Ancho Viewport | Comportamiento del Tablist y Contenido |
|---|---|---|
| **Móvil (`base`)** | `< 640 px` | - `TabNav` se despliega como barra de pestañas deslizable horizontal con `overflow-x-auto no-scrollbar` y botones táctiles de 44 px de altura mínima.<br>- Cada pestaña ocupa el ancho de su contenido sin comprimir textos.<br>- Formularios en columna única al 100% de ancho.<br>- Tabla de usuarios se convierte fluidamente en tarjetas verticales `DataList` con botones de acción a ancho completo.<br>- Modales D1, D2 y D3 se abren como hojas inferiores (`bottom-sheet`) ancladas al pie de pantalla (`rounded-t-xl`, `max-h-[85dvh]`). |
| **Tablet (`sm` a `md`)** | `640 px - 1023 px` | - `TabNav` en fila con scroll sutil si es necesario.<br>- Formularios con disposición a 2 columnas para pares breves (ej. RNC + Teléfono, Tolerancia + Redondeo).<br>- Tabla de usuarios en vista tabular clásica con contenedor deslizable horizontal interno (`overflow-x-auto`).<br>- Modales centrados con ancho máximo de 480 px. |
| **Escritorio (`lg`+)** | `≥ 1024 px` | - Integración en el shell de administración con sidebar fija de 240 px y área de contenido de ~976 px (`px-8 py-6`).<br>- Tarjetas de configuración `Card` ordenadas con `gap-6`.<br>- Pestañas con diseño sobrio Minimalist Swiss Style: borde inferior activo de 2 px en color `--brand` y texto semibold.<br>- Tabla densa de usuarios (densidad 8) con filas de 52 px de altura y botones de fila compactos (36 px en escritorio, cumpliendo accesibilidad de puntero). |

---

### 3.3. Diálogos Modales del Sistema

#### Diálogo D1: Alta / Edición de Usuario Administrativo
- **Elemento semántico:** `<dialog>` nativo con invocación por `showModal()`.
- **Ancho:** `max-w-lg w-full` (escritorio) / Hoja inferior a pantalla completa en móvil.
- **Campos:**
  1. `Field`: Correo Electrónico (`Input type="email"`, `required`).
  2. `Field`: Rol del Usuario (`Select` nativo con opciones: `ADMIN`, `HR`, `SUPERVISOR`).
  3. `Field`: Sucursal Asignada (`Select` dinámico con sucursales del tenant. Habilitado únicamente cuando Rol = `SUPERVISOR`).
  4. `Field`: Contraseña Inicial Provisoria (`Input type="password"` con toggle de visibilidad `Eye`/`EyeOff`, mínimo 8 caracteres).
- **Acciones:**
  - Botón secundario `"Cancelar"` (cierra modal sin cambios).
  - Botón primario `"Crear Usuario"` (`Button primary`, maneja estado `loading`).

#### Diálogo D2: Restablecer Contraseña Administrativa
- **Elemento semántico:** `<dialog>` nativo.
- **Cabecera:** Título h2 `"Restablecer Contraseña"`, subtítulo con el correo del usuario seleccionado.
- **Controles:**
  1. Botón de utilidad `"Generar contraseña temporal segura"` (`Button secondary` con ícono `Sparkles` o `RefreshCw`). Genera string criptográficamente aleatorio y lo copia al portapapeles con confirmación visual.
  2. Campo `"Nueva Contraseña"` (`Input type="password"` con revelado visual).
  3. **Medidor de fortaleza de contraseña (Password Strength Meter):**
     - Barra de 4 segmentos horizontales con colores semánticos:
       - 1 segmento: Débil (`bg-error`)
       - 2 segmentos: Regular (`bg-warning`)
       - 3 segmentos: Buena (`bg-info`)
       - 4 segmentos: Muy Segura (`bg-success`)
     - Lista de requisitos con checklist dinámico en `text-xs`:
       - `[✓]` Mínimo 8 caracteres
       - `[✓]` Al menos 1 número
       - `[✓]` Al menos 1 letra mayúscula
- **Acciones:**
  - Botón secundario `"Cancelar"`.
  - Botón primario `"Actualizar Contraseña"` (deshabilitado si no cumple los requisitos mínimos de seguridad).

#### Diálogo D3: Confirmación de Desactivación de Usuario (Con Salvaguarda Zero-Admin)
- **Elemento semántico:** `<dialog>` nativo.
- **Evaluación previa del estado del tenant:**
  - **Estado Normal (Permitido):**
    - Alert `warning`: *"¿Está seguro de que desea desactivar a [nombre/correo]? El usuario no podrá iniciar sesión y sus tokens activos serán invalidados de inmediato."*
    - Botón primario destructivo `"Desactivar Usuario"` (`Button variant="danger"`).
    - Botón secundario `"Cancelar"`.
  - **Estado de Bloqueo Zero-Admin (Último Administrador Activo):**
    - Alert `error`: *"Operación Denegada: Este usuario es el único Administrador activo de la empresa. Para desactivar esta cuenta, primero debe promover a otro usuario al rol Administrador."*
    - Botón destructivo **deshabilitado permanentemente**.
    - Único botón habilitado: `"Entendido, mantener usuario"` (`Button secondary`).

---

## 4. Estados de UI

| Estado | Comportamiento Visual y Accesible en `/admin/configuracion` |
|---|---|
| **Carga (`loading`)** | - En la carga inicial de página: Skeleton screens en tarjetas y campos (`bg-surface-muted animate-pulse rounded-md h-11`).<br>- Durante el guardado de formularios: El botón pulsado muestra `Spinner` + texto oculto `sr-only` `"Guardando cambios societarios…"` + atributo `aria-busy="true"`. Los demás controles del formulario permanecen interactivos o bloqueados según corresponda sin parpadeo de layout. |
| **Vacío (`empty`)** | - En la pestaña de usuarios: Si tras aplicar un filtro de búsqueda no hay resultados, se muestra `EmptyState` con ícono `Users`, título `"No se encontraron usuarios"`, descripción `"Prueba con otro término de búsqueda o agrega un nuevo colaborador administrativo"` y botón `"Limpiar filtros"`. |
| **Error (`error`)** | - **Error de validación inline:** Campo con borde `border-error`, ícono de advertencia y mensaje de error con `role="alert"` y vínculo `aria-describedby` (ej. *"El RNC ingresado no es válido según el algoritmo de la DGII"*).<br>- **Error de servidor:** Al fallar una Server Action, se presenta un `Alert tone="error"` en la parte superior del formulario indicando la causa exacta y permitiendo reintentar. |
| **Éxito (`success`)** | - Notificación persistente inline junto a las acciones del formulario con `aria-live="polite"` y `role="status"`: Ícono `CheckCircle2` en verde success + texto `"Cambios guardados exitosamente a las 15:42"`. Desaparece progresivamente tras 6 segundos o ante una nueva edición. |
| **Deshabilitado (`disabled`)** | - **Modo Solo Lectura para RRHH (`HR`):** En las pestañas societarias y de privacidad, todos los inputs se renderizan con atributo `disabled`, fondo `bg-surface-muted`, texto `text-muted` y sin bordes interactivos. Se muestra un banner permanente `Alert tone="neutral"`: *"Modo de solo lectura: Solo los usuarios con rol Administrador pueden modificar datos societarios y políticas de privacidad."* Los botones de guardado quedan completamente ocultos. |

---

## 5. Design System Aplicado

- **Ruta de especificación maestra:** `design-system/checkin/MASTER.md`
- **Ruta de override específico:** `design-system/checkin/pages/configuracion.md`

### 5.1. Tokens Semánticos Utilizados (Estricto MASTER)
- **Superficies y Fondos:**
  - Fondo de página: `bg-bg` (`#F7F7FA` claro / `#101218` oscuro).
  - Tarjetas de configuración y formularios: `bg-surface` (`#FFFFFF` claro / `#1A1D26` oscuro).
  - Encabezados de tabla, controles deshabilitados y estados neutrales: `bg-surface-muted` (`#EEF0F4` claro / `#232733` oscuro).
  - Pestaña activa y resaltes suaves: `bg-brand-soft` (`#EDEBFB` claro / `#262145` oscuro).
- **Textos:**
  - Texto principal: `text-fg` (`#16181D` claro / `#ECEDF2` oscuro).
  - Texto secundario y micro-copia legal: `text-muted` (`#5B6070` claro / `#A3A8B8` oscuro).
  - Acción principal y enlaces: `text-brand` (`#4C3BCF` claro / `#9D8FFF` oscuro).
  - Texto sobre botón principal: `text-brand-contrast` (`#FFFFFF` claro / `#101218` oscuro).
- **Bordes e Indicadores de Foco:**
  - Separadores de tarjetas y tablas: `border-border` (`#E3E5EB` claro / `#2C3040` oscuro).
  - Bordes de inputs, selects y botones secundarios: `border-input` (`#7D8294` claro / `#6B7085` oscuro, garantizando contraste $\ge 3:1$).
  - Anillo de foco accesible: `outline-ring` (`#4C3BCF` claro / `#9D8FFF` oscuro).
- **Tonos Semánticos de Estado (Texto / Fondo):**
  - `success`: `#146C3A` / `#E6F4EA` (claro), `#6EDB95` / `#10301D` (oscuro).
  - `warning`: `#8A4B00` / `#FDF1DC` (claro), `#F5B84A` / `#3A2A0C` (oscuro).
  - `error`: `#B42318` / `#FDECEA` (claro), `#FF8A80` / `#3D1715` (oscuro).
  - `info`: `#1F5FA8` / `#E8F1FB` (claro), `#7CB8FF` / `#0F2740` (oscuro).

---

## 6. Checklist de Accesibilidad WCAG 2.1 AA

| Criterio WCAG | Requisito de la Norma | Verificación en el Módulo de Configuración |
|---|---|---|
| **1.4.3 Contraste Mínimo** | Texto normal $\ge 4.5:1$, texto grande $\ge 3.0:1$. | - Todo texto `text-fg` sobre `bg-surface` supera 15:1.<br>- Micro-copias y labels secundarios `text-muted` superan 5.5:1.<br>- Badges semánticos (Admin, HR, Supervisor, Activo/Inactivo) cumplen $>5:1$ en ambos modos. |
| **1.4.11 Contraste No Textual** | Elementos de interfaz activos $\ge 3.0:1$. | - Bordes de campos (`border-input`) cumplen $\ge 3.0:1$ contra el fondo `bg-surface`.<br>- Switch de geocerca activo cuenta con contraste $\ge 3.0:1$. |
| **2.1.1 Navegación por Teclado** | Operabilidad total sin puntero del ratón. | - **Pestañas (`Tablist`):** Flechas `←` y `→` navegan entre pestañas, teclas `Home` y `End` van al primer y último tab; `Tab` salta directamente al contenido del panel activo (`TabPanel`).<br>- **Switches y Sliders:** Tecla `Espacio` conmuta el switch; flechas `←` / `→` ajustan el slider de tolerancia minuto a minuto.<br>- **Diálogos:** Foco atrapado automáticamente en el modal, tecla `Escape` cierra de forma nativa. |
| **2.4.7 Foco Visible** | Indicador de foco claramente identificable. | - Todos los botones, inputs, tabs y enlaces interactivos utilizan el contorno global `:focus-visible` de 2 px con separación de 2 px (`ring-2 ring-offset-2 ring-ring`). Prohibido cualquier `outline-none` sin alternativa. |
| **2.5.5 Tamaño del Objetivo Táctil** | Mínimo 44 × 44 px en dispositivos táctiles. | - Pestañas móviles con altura mínima de 44 px.<br>- Botones de guardado, botones de diálogo y disparadores de menú de fila con altura $\ge 44\text{ px}$ en móvil.<br>- Interruptor switch con contenedor táctil mínimo de 48 × 48 px. |
| **3.3.1 Identificación de Errores** | Detección y anuncio accesible de errores. | - Validaciones de RNC, teléfono, tolerancia y contraseña vinculadas semánticamente con `aria-invalid="true"` y `aria-describedby="[id-error]"`. Mensajes de error provistos de `role="alert"`. |
| **4.1.3 Mensajes de Estado** | Información de guardado anunciada a lectores. | - Live regions con `role="status"` y `aria-live="polite"` para confirmar guardado de cambios o advertir modificaciones en el esquema ISR sin interrumpir al usuario. |

---

## 7. Responsive: Adaptación Progresiva

### 7.1. Vista Móvil (< 640 px)
- **Navegación por Pestañas:** La lista de pestañas se transforma en una barra de scroll horizontal suave (`flex flex-nowrap overflow-x-auto gap-2 pb-2`). Los elementos activos se resaltan con pastilla `bg-brand-soft text-brand font-semibold`.
- **Formularios:** Todos los campos se organizan en columna única (`space-y-4`). Los botones de acción se ubican al pie de cada tarjeta ocupando el 100% del ancho (`w-full min-h-11`).
- **Lista de Usuarios:** La tabla se oculta para dar paso al patrón `DataList` de tarjetas compactas:
  - Tarjeta con iniciales del usuario, correo electrónico en `font-semibold`, badge de rol y badge de estado en la parte superior.
  - Sucursal indicada claramente en texto secundario.
  - Botón desplegable o fila de botones táctiles secundarios (`Editar`, `Clave`, `Desactivar`) con tamaño mínimo de 44 px.

### 7.2. Vista Escritorio (≥ 1024 px)
- **Navegación por Pestañas:** Lista horizontal compacta con borde inferior continuo `border-border`. La pestaña activa tiene un borde inferior resaltado de 2 px en color `--brand`.
- **Formularios Densos (Densidad 8):** Los campos breves se agrupan en retículas de 2 columnas (`grid grid-cols-2 gap-4`). Los botones de guardado se alinean a la derecha en la barra inferior de cada tarjeta `Card`.
- **Tabla de Usuarios:** Componente `DataTable` con columnas bien espaciadas:
  - `Usuario`: Avatar de iniciales + correo electrónico principal.
  - `Rol`: Badge con píldora redondeada completa.
  - `Sucursal`: Texto con sucursal o badge neutral `"Todas"`.
  - `Estado`: Badge semántico con punto de color (verde o gris).
  - `Acciones`: Menú de acciones contextuales con foco accesible o botones iconográficos secundarios con etiqueta accesible `aria-label`.

---

## 8. Decisiones Visuales para README

1. **Navegación segmentada por tabs accesibles:** Se diseñó una barra de pestañas con rol ARIA `tablist` y navegación completa por teclado para segmentar la parametrización societaria, laboral, fiscal y de seguridad sin sobrecargar una sola página vertical.
2. **Validación algorítmica de RNC en vivo:** El campo RNC ejecuta en tiempo real el algoritmo oficial de la DGII (Módulo 11 para sociedades de 9 dígitos y Módulo 10 para cédulas de 11 dígitos), ofreciendo feedback visual inmediato antes de persistir los cambios.
3. **Control dual de tolerancia y redondeo:** La tolerancia de tardanza se ajusta mediante un slider táctil sincronizado con un campo numérico preciso, mientras que el redondeo se selecciona mediante un control segmentado rígido que solo admite los intervalos legales permitidos (0, 1, 5, 10, 15 min).
4. **Tarjetas explicativas para el esquema de ISR DGII:** La elección entre el cálculo proporcional quincenal (Opción A) y la retención al cierre de mes (Opción B) se presenta mediante tarjetas comparativas con micro-copia explicativa para evitar errores contables en la liquidación de pre-nómina.
5. **Salvaguarda de interfaz contra orfandad administrativa (Zero-Admin):** El diálogo de desactivación comprueba preventivamente el número de administradores activos y bloquea automáticamente la desactivación o degradación si el usuario es el último administrador del tenant.
6. **Contador y advertencia legal para la Ley 172-13:** El texto de consentimiento biométrico integra un contador de caracteres dinámico con umbral mínimo obligatorio de 20 caracteres y selector de caducidad de fotos para asegurar el cumplimiento legal dominicano.

---

## 9. Necesidades de Datos para el Arquitecto

La interfaz de usuario de `/admin/configuracion` requiere del backend y la capa de contratos los siguientes elementos estructurados:

### 9.1. Lectura Inicial de Configuración (`getCompanySettings`)
Información necesaria para alimentar los formularios al montar la página:
- **Datos Societarios:** `id`, `name` (Razón Social), `slug`, `rnc`, `phone` (teléfono de contacto), `contactEmail` (correo de la empresa), `address` (dirección física).
- **Políticas de Asistencia:** `lateToleranceMin` (entero 0 a 60), `roundingMin` (0, 1, 5, 10, 15), `requireGeofenceMobile` (booleano).
- **Pre-Nómina e ISR:** `payFrequency` (`WEEKLY`, `BIWEEKLY`, `MONTHLY`), `isrScheme` (`OPCION_A_DIVIDIDO`, `OPCION_B_CIERRE_MES`), `companyBank` (banco), `companyBankAccount` (cuenta corriente/ahorros).
- **Privacidad y Protección:** `selfieRetentionDays` (30, 60, 90, 180), `biometricConsentText` (texto multilínea).
- **Identidad Visual:** `logoUrl` (string URL), `brandColor` (código hexadecimal).
- **Metadatos:** Marca de tiempo de última actualización (`updatedAt`) y nombre del último usuario que modificó los parámetros para la micro-copia de auditoría.

### 9.2. Gestión de Usuarios Administrativos (`getAdminUsers`)
Colección de usuarios con roles administrativos para la tabla/lista:
- Lista de usuarios vinculados a `companyId` con roles `SUPER_ADMIN`, `ADMIN`, `HR`, `SUPERVISOR`.
- Campos por usuario: `id`, `email`, `role`, `branchId`, `branchName` (nombre de sucursal asociada si aplica), `active` (booleano), `createdAt`.
- **Métrica crítica:** Conteo total de usuarios activos con rol `ADMIN` o `SUPER_ADMIN` en el tenant (`activeAdminCount`) para alimentar la regla visual de bloqueo en el diálogo D3.
- Catálogo de sucursales disponibles de la empresa (`id`, `name`) para poblar el selector de sucursal en D1.

### 9.3. Mutaciones y Server Actions Requeridas
1. `updateGeneralSettings(formData)`: Valida RNC con Módulo 11/10 y actualiza datos de contacto. Exige rol `ADMIN` o `SUPER_ADMIN`.
2. `updateAttendanceSettings(formData)`: Actualiza tolerancia (0-60), redondeo (catálogo) y geocerca. Permite roles `ADMIN` y `HR`.
3. `updatePayrollSettings(formData)`: Actualiza frecuencia, esquema ISR y datos bancarios. Permite roles `ADMIN` y `HR`.
4. `updatePrivacySettings(formData)`: Actualiza días de retención y texto de consentimiento (mínimo 20 caracteres). Exige rol `ADMIN`.
5. `updateBrandingSettings(formData)`: Actualiza logo y color de marca. Exige rol `ADMIN`.
6. `createAdminUser(data)`: Crea nuevo usuario administrativo con hash seguro (scrypt). Si rol es `SUPERVISOR`, valida presencia obligatoria de `branchId`.
7. `updateAdminUserRole(userId, newRole, branchId)`: Actualiza rol y sucursal. Ejecuta salvaguarda transaccional si el usuario objetivo es el último admin.
8. `resetAdminPassword(userId, newPassword)`: Actualiza contraseña hash.
9. `toggleAdminUserActive(userId, active)`: Activa o desactiva acceso. Bloquea si `activeAdminCount < 2` y el usuario es el último administrador activo.
10. **Registro inmutable de auditoría:** Todas las mutaciones deben registrar evento en `AuditLog` sanitizando previamente cualquier campo de contraseña o hash.

---

## 10. Trazabilidad de Búsquedas (`ui-ux-pro-max`)

| Consulta Ejecutada | Dominio / Stack | Hallazgo Principal de la Herramienta | Aplicación en el Diseño de Configuración |
|---|---|---|---|
| `settings tabs navigation` | `ux` | 1. Sticky Navigation: padding compensation para evitar solapamientos.<br>2. Keyboard Navigation: orden secuencial de foco con visible indicator.<br>3. Breadcrumbs: jerarquía clara. | Tablist accesible con foco secuencial, soporte completo de teclas de flechas (`←`/`→`) y compensación de scroll con `scroll-padding`. |
| `form validation feedback` | `ux` | 1. Submit Feedback: loading state seguido de confirmación explícita de éxito.<br>2. Form Labels: etiquetas visibles asociadas con atributo for.<br>3. Inline Validation: validación en blur/cambio para campos críticos. | Validación algorítmica de RNC en tiempo real (en blur y tipeo estabilizado), feedback de guardado persistente con `role="status"` y estados `loading` en botones de guardado. |
| `tabs` | `stack react` | Compound Components Pattern: Tab + TabPanel compartiendo contexto sin prop drilling (`<Tabs><Tab/><TabPanel/></Tabs>`). | Estructura jerárquica de pestañas dividida en componentes reutilizables con contexto de pestaña activa y atributos ARIA sincronizados. |
| `dialog modal` | `ux` | Focus States: indicador de foco visible en todos los controles interactivos dentro de un modal sin eliminar el outline. | Modales nativos `<dialog>` con foco visible `:focus-visible` de 2 px (`--ring`) y retorno automático de foco al elemento disparador. |
| `destructive action confirm` | `ux` | Confirmation Dialogs: confirmación obligatoria para acciones destructivas o irreversibles; mensajes de éxito breves. | Diálogo D3 para confirmación de desactivación de usuarios con salvaguarda preventiva visual de Cero Administradores (Zero-Admin). |
| `settings security user` | `icons` | Fallback sin coincidencia en la base de datos de íconos de la herramienta. | Aplicación de la biblioteca estándar del proyecto (`lucide-react`) según `MASTER.md`: `Building2`, `Clock`, `Banknote`, `ShieldCheck`, `Users`, `KeyRound`, `Lock`, `AlertTriangle`. |

---

## 11. Conclusión y Entrega

El diseño de experiencia de usuario y arquitectura de interfaz para `/admin/configuracion` queda completamente articulado, garantizando cumplimiento estricto con las normas dominicanas (DGII, Código de Trabajo, Ley 172-13), el sistema visual Minimalism & Swiss Style de CheckIn, y los estándares de accesibilidad WCAG 2.1 AA.

Diseño UX listo para el arquitecto.
