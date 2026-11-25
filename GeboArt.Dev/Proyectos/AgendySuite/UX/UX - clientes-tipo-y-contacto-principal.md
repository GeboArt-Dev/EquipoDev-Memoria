---
tags: [AgendySuite, ux, design-system]
fecha: 2026-11-24
autor: UX/UI Designer
estado: Aprobado para Arquitectura
feature: Clientes - Diferenciación de Tipo y Persistencia de Contacto Principal
---

# UX Design - Diferenciación de Tipo de Cliente y Contacto Principal

**Proyecto:** [[AgendySuite]]  
**Especificación de Referencia:** [[Spec - clientes-tipo-y-contacto-principal]]  
**Pila UI/UX:** Next.js 14, Tailwind CSS, Lucide Icons, WCAG 2.1 AA  
**Diseñador:** UX/UI Designer (Equipo-Dev)

---

## 1. Resumen Ejecutivo y Metas de Diseño

Este documento establece la arquitectura visual, patrones de interacción, estados de componentes y especificaciones de diseño para la gestión de clientes en AgendySuite, resolviendo la ambigüedad histórica entre **Persona Física** y **Empresa / Jurídica**.

### Decisiones Clave del Dueño Integradas:
1. **Selector Explícito de Tipo de Cliente:** Conmutador segmentado en la cabecera del formulario (no inferencias por longitud de dígitos, ya que una persona física puede tributar con cédula como RNC o tener RNC numérico de longitud variada).
2. **Un Solo Campo de Teléfono:** Simplicidad operativa; un solo número telefónico principal adaptado al contexto (teléfono personal o corporativo).
3. **Visibilidad Ejecutiva en Impresión:** El Contacto Principal DEBE figurar visible y formalmente rotulado en cotizaciones, comprobantes fiscales y facturas corporativas bajo el formato estándar: `Atención: [Nombre de la Persona]`.
4. **Protección de Datos en Consulta DGII:** El autocompletado desde el padrón DGII actualiza exclusivamente los datos fiscales oficiales devueltos, sin sobrescribir ni vaciar el Contacto Principal previamente escrito por el usuario.

---

## 2. Arquitectura de Interacción y Flujos de Usuario

### 2.1. Flujo de Selección de Tipo y Renderizado Dinámico

```mermaid
flowchart TD
    Start([Abrir Formulario: Nuevo/Editar Cliente]) --> Selector[Selector Segmentado: Tipo de Cliente]
    Selector -->|Opción: Persona Física| FlowFisica[Formulario Modo Persona Física]
    Selector -->|Opción: Empresa / Jurídica| FlowEmpresa[Formulario Modo Empresa]

    subgraph Modo Persona Física
        FlowFisica --> F_Doc[Documento: Cédula / Pasaporte]
        F_Doc --> F_Nom[Nombre Completo: Nombres y Apellidos]
        F_Nom --> F_ContHidden[Contacto Principal: Oculto / Sincronizado internamente]
        F_Nom --> F_Tel[Teléfono Personal]
        F_Tel --> F_Mail[Correo Personal]
        F_Mail --> F_Dir[Dirección Residencial / Comercial]
    end

    subgraph Modo Empresa
        FlowEmpresa --> E_RNC[RNC Corporativo + Botón Buscar DGII]
        E_RNC -->|Consulta DGII| E_DGII[Autocompletar Razón Social y Régimen Fiscal]
        E_DGII --> E_Contacto[Contacto Principal Destacado: Representante / Enlace]
        E_Contacto --> E_Tel[Teléfono Corporativo]
        E_Tel --> E_Mail[Correo Corporativo / Facturación]
        E_Mail --> E_Dir[Dirección Fiscal]
    end

    F_Dir --> Save[Guardar Cliente]
    E_Dir --> Save
    Save --> Verify[Persistencia 100% en DB sin sobreescrituras]
    Verify --> Finish([Directorio / Factura con renderizado contextual])
```

---

## 3. Especificación de Componentes UI

### 3.1. Selector Segmentado de Tipo de Cliente (Segmented Control)

Se ubica inmediatamente después del título en el formulario modal o página completa (`ClienteForm.tsx`).

#### Representación Visual (Wireframe):
```
+-----------------------------------------------------------------------------------+
|  NUEVO CLIENTE                                                                    |
|                                                                                   |
|  Tipo de Cliente *                                                                |
|  +---------------------------------------+-------------------------------------+  |
|  |  (•) [User] Persona Física            |  ( ) [Building2] Empresa / Jurídica |  |
|  +---------------------------------------+-------------------------------------+  |
|  Selecciona "Persona Física" para individuos o profesionales independientes.      |
+-----------------------------------------------------------------------------------+
```

#### Especificación Tailwind CSS & Tokens:
- **Contenedor del Segmented Control:**
  `grid grid-cols-2 p-1.5 bg-slate-100 dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-700/80 max-w-lg mb-6`
- **Píldora Activa:**
  `flex items-center justify-center gap-2.5 py-3 px-4 rounded-xl text-sm font-semibold transition-all shadow-sm bg-white dark:bg-slate-800 text-slate-900 dark:text-white border border-slate-200/60 dark:border-slate-700`
- **Píldora Inactiva:**
  `flex items-center justify-center gap-2.5 py-3 px-4 rounded-xl text-sm font-medium transition-all text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 hover:bg-white/50 dark:hover:bg-slate-800/50`
- **Accesibilidad (a11y):**
  - Contenedor con `role="radiogroup"` y `aria-label="Tipo de cliente"`.
  - Botones con `role="radio"`, `aria-checked={tipo === "PERSONA_FISICA"}`, `tabIndex={tipo === "PERSONA_FISICA" ? 0 : -1}`.
  - Navegación con teclas de flecha `Left`/`Right` para alternar la selección sin ratón.

---

### 3.2. Formulario de Datos: Matriz Comparativa de Campos

| Campo | Modo Persona Física (`PERSONA_FISICA`) | Modo Empresa (`EMPRESA`) | Justificación UX |
| :--- | :--- | :--- | :--- |
| **Identificador Fiscal** | Label: `Cédula / Documento`<br>Placeholder: `Ej. 001-1234567-8 o Pasaporte`<br>Icono: `Search` / `Hash` | Label: `RNC Corporativo`<br>Placeholder: `Ej. 130123456`<br>Icono: `Building2` / `Hash` | Claridad terminológica. Elimina la ambigüedad para usuarios no contables. |
| **Consulta DGII** | Botón secundario opcional ("Consultar Cédula en DGII") | Botón principal de búsqueda ("Buscar RNC en DGII") | Muchos individuos no están en DGII; las empresas dominicanas siempre cuentan con RNC activo. |
| **Nombre de Entidad** | Label: `Nombre Completo (Nombres y Apellidos)`<br>Placeholder: `Ej. María Fernández Polanco`<br>Icono: `User` | Label: `Razón Social / Nombre Comercial`<br>Placeholder: `Ej. Distribuidora del Norte SRL`<br>Icono: `Building` | Diferencia al ser humano de la personería jurídica mercantil. |
| **Contacto Principal** | **Oculto / Colapsado**<br>*(En el payload se sincroniza automáticamente con el Nombre Completo para mantener consistencia de datos).* | **Visible y Destacado**<br>Label: `Contacto Principal (Atención a)`<br>Placeholder: `Ej. Lic. Marcos Santana (Gerente de Compras)`<br>Icono: `UserCheck`<br>Helper text: *"Nombre de la persona con quien se coordina la entrega o facturación."* | Evita redundancia en personas físicas (la persona es su propio contacto) y garantiza capturar el enlace en empresas. |
| **Régimen Fiscal** | Badge sutil ("NORMAL", "RST", "Sin dato") | Badge destacado con status DG002 | Valida estatus tributario para comprobantes e-CF. |
| **Teléfono** | Label: `Teléfono Personal`<br>Placeholder: `(809) 000-0000`<br>Icono: `Phone` | Label: `Teléfono Corporativo / Central`<br>Placeholder: `(809) 000-0000`<br>Icono: `Phone` | Único campo telefónico, contextualizado según el tipo. |
| **Correo Electrónico** | Label: `Correo Electrónico Personal`<br>Placeholder: `maria@gmail.com`<br>Icono: `Mail` | Label: `Correo Electrónico de Facturación`<br>Placeholder: `facturacion@distribuidora.com`<br>Icono: `Mail` | Claridad del destinatario para envío de facturas y cotizaciones. |
| **Dirección** | Label: `Dirección`<br>Placeholder: `Calle, Número, Sector, Ciudad`<br>Icono: `MapPin` | Label: `Dirección Fiscal / Oficina Principal`<br>Placeholder: `Av. Winston Churchill, Torre Corporativa, Piso 4`<br>Icono: `MapPin` | Coherencia formal. |

---

### 3.3. Comportamiento y Microinteracciones de Búsqueda DGII

1. **Estado Reposo (Idle):**
   - El botón de búsqueda permanece deshabilitado si el input RNC/Cédula está vacío.
   - Si el usuario escribe ≥ 9 dígitos, el botón se habilita automáticamente con estilo visual primario.
2. **Estado Buscando (Loading):**
   - Input se bloquea temporalmente (`readOnly`).
   - Botón muestra `Loader2` animado en rotación con texto: *"Consultando DGII..."*.
   - Se anuncia mediante `aria-live="polite"` a lectores de pantalla.
3. **Estado Encontrado con Éxito (Success):**
   - Banner de éxito con animación suave (`animate-in fade-in slide-in-from-top-2 duration-300`).
   - Icono `CheckCircle2` en color esmeralda (`text-emerald-600 dark:text-emerald-400`).
   - **Regla Inviolable de Preservación:**
     * `razonSocial` / `nombre`: Se autocompleta con `data.razon_social`.
     * `regimen`: Se actualiza con `data.regimen`.
     * `contacto`: **SE PRESERVA INTACTO**. Si el usuario ya había escrito *"Lic. Marcos Santana"*, la consulta DGII **NO** lo borra ni lo reemplaza por la razón social.
4. **Estado No Encontrado o Error (Error):**
   - Toast descriptivo (`toast.error("RNC no encontrado en DGII...")`).
   - El formulario mantiene todos los valores ingresados y permite continuar con el registro manual sin bloqueos de interfaz.

---

## 4. Visualización en el Directorio de Clientes (`/clientes`)

### 4.1. Badge de Tipo y Visualización en Fila de Tabla

Para que el usuario identifique de un vistazo la naturaleza de cada cliente registrado, la tabla de `/clientes` incorpora un pill de tipo y la visualización jerárquica del contacto:

```
+------------------------------------------------------------------------------------------------------+
| Código / Nombre / RNC                    | Tipo           | Contacto Principal | Estado   | Acciones |
+------------------------------------------------------------------------------------------------------+
| CLI-00042                                | [Bldg] EMPRESA | Lic. Marcos Santana| Activo   | [Edit]   |
| Distribuidora del Norte SRL              |                | (Gerente Compras)  |          | [Trash]  |
| RNC: 130-12345-6                         |                |                    |          |          |
+------------------------------------------------------------------------------------------------------+
| CLI-00043                                | [User] FÍSICA  | —                  | Activo   | [Edit]   |
| Carlos Manuel Gómez Santana              |                | (Mismo titular)    |          | [Trash]  |
| Cédula: 001-1234567-8                    |                |                    |          |          |
+------------------------------------------------------------------------------------------------------+
```

#### Estilos Tailwind para los Badges de Tipo:
- **Badge Empresa:**
  `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-500/20`
  *Icono:* `Building2 className="w-3.5 h-3.5"`
- **Badge Persona Física:**
  `inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300 border border-sky-200/60 dark:border-sky-500/20`
  *Icono:* `User className="w-3.5 h-3.5"`

---

## 5. Diseño de Impresión y Vista Previa: Facturas y Cotizaciones

### 5.1. Regla de Oro de Rotulado Ejecutivo ("Atención: [Contacto]")

En la tarjeta `"Preparado para"` o `"Facturar a"` (presente en `/facturas/[id]`, `/cotizaciones/[id]`, `/v/cotizacion/[token]` y en la generación de PDF):

#### Caso A: Cliente Empresa con Contacto Principal
```html
<div class="bg-slate-50 dark:bg-slate-800/50 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-700">
  <div class="flex items-center justify-between mb-3">
    <span class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-2">
      <Building2 class="w-4 h-4"/> Facturar a (Empresa)
    </span>
  </div>
  
  <!-- Razón Social Corporativa -->
  <h4 class="text-xl font-extrabold text-slate-900 dark:text-white leading-tight mb-2">
    Distribuidora del Norte SRL
  </h4>

  <div class="space-y-1.5 text-sm text-slate-600 dark:text-slate-300">
    <p class="flex items-center gap-2 font-medium">
      <Hash class="w-4 h-4 text-slate-400 shrink-0"/> RNC: 130-12345-6
    </p>

    <!-- CONTACTO PRINCIPAL DESTACADO -->
    <div class="mt-2.5 pt-2.5 border-t border-slate-200/60 dark:border-slate-700/60 flex items-start gap-2">
      <UserCheck class="w-4 h-4 text-primary shrink-0 mt-0.5"/>
      <div>
        <span class="text-xs uppercase font-bold tracking-wide text-slate-400 dark:text-slate-500 block">Atención:</span>
        <span class="text-slate-900 dark:text-white font-semibold text-sm">Lic. Marcos Santana</span>
      </div>
    </div>

    <p class="flex items-center gap-2 pt-1">
      <MapPin class="w-4 h-4 text-slate-400 shrink-0"/> Av. Winston Churchill, Torre Corporativa, Piso 4
    </p>
    <p class="flex items-center gap-2">
      <Phone class="w-4 h-4 text-slate-400 shrink-0"/> (809) 555-9876
    </p>
    <p class="flex items-center gap-2">
      <Mail class="w-4 h-4 text-slate-400 shrink-0"/> facturacion@distribuidora.com
    </p>
  </div>
</div>
```

#### Caso B: Cliente Persona Física
```html
<div class="bg-slate-50 dark:bg-slate-800/50 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-700">
  <div class="flex items-center justify-between mb-3">
    <span class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-2">
      <User class="w-4 h-4"/> Facturar a (Cliente)
    </span>
  </div>

  <!-- Nombre Personal -->
  <h4 class="text-xl font-extrabold text-slate-900 dark:text-white leading-tight mb-2">
    Carlos Manuel Gómez Santana
  </h4>

  <div class="space-y-1.5 text-sm text-slate-600 dark:text-slate-300">
    <p class="flex items-center gap-2 font-medium">
      <Hash class="w-4 h-4 text-slate-400 shrink-0"/> Cédula: 001-1234567-8
    </p>
    <p class="flex items-center gap-2">
      <MapPin class="w-4 h-4 text-slate-400 shrink-0"/> Calle Central #12, Santo Domingo
    </p>
    <p class="flex items-center gap-2">
      <Phone class="w-4 h-4 text-slate-400 shrink-0"/> (809) 555-1234
    </p>
    <p class="flex items-center gap-2">
      <Mail class="w-4 h-4 text-slate-400 shrink-0"/> carlos.gomez@gmail.com
    </p>
  </div>
</div>
```

#### Renderizado en Documentos Impresos / PDF:
En la plantilla de impresión (hoja A4 o carta):
- Si el cliente es Empresa y tiene `contacto` diligenciado (o `contacto !== nombre`):
  - Inmediatamente debajo de la línea del RNC, se imprime con sangría y estilo formal:  
    `Atención: Lic. Marcos Santana` (fuente Helvética/Inter 10pt, semi-negrita, color `#1E293B`).
- Si es Persona Física:
  - No se imprime la línea de "Atención:" para no generar redundancia innecesaria con el nombre del cliente.

---

## 6. Accesibilidad (WCAG 2.1 AA) y Estados de Interacción

### 6.1. Requisitos de Contraste y Foco
1. **Ratio de Contraste:** Todos los textos de etiquetas, placeholders y valores cumplen ratio mínimo de 4.5:1 sobre fondo claro (`#FFFFFF` / `#F8FAFC`) y oscuro (`#0F172A` / `#1E293B`).
2. **Anillos de Foco Visibles:**
   `focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2 outline-none` en todos los controles interactivos.
3. **Áreas Táctiles Mínimas:** Todos los botones, toggles y selectores respetan mínimo de `44px` de altura y anchura (`min-h-[44px]`).

### 6.2. Semántica y Lectores de Pantalla
- Labels formalmente vinculados con `htmlFor` y `id` correspondientes.
- Textos de ayuda vinculados mediante `aria-describedby="contacto-help-text"`.
- Estado de carga DGII anunciado mediante contenedor dinámico con `aria-live="polite"` y `role="status"`.

---

## 7. Wireframes Textuales Completos para Handoff Técnico

### 7.1. Modal / Formulario `ClienteForm.tsx` (Estado: Empresa Seleccionada)

```text
+-----------------------------------------------------------------------------------+
|  NUEVO CLIENTE                                                             [X]    |
+-----------------------------------------------------------------------------------+
|  Tipo de Cliente *                                                                |
|  [ [User] Persona Física ]  [ (•) [Building2] Empresa / Jurídica (Activo) ]       |
+-----------------------------------------------------------------------------------+
|  [?] CONSULTA DGII                                                                |
|  Ingresa el RNC corporativo para consultar la razón social oficial.               |
|  +---------------------------------------------------+ +-----------------------+  |
|  | [Search] 130123456                                | | [Search] Buscar RNC   |  |
|  +---------------------------------------------------+ +-----------------------+  |
|  [✓] Contribuyente verificado en DGII (Régimen: NORMAL)                           |
+-----------------------------------------------------------------------------------+
|  DATOS CORPORATIVOS                                                               |
|                                                                                   |
|  Razón Social / Nombre Comercial *                   RNC Corporativo              |
|  +-------------------------------------------------+ +-------------------------+  |
|  | Distribuidora del Norte SRL                     | | 130123456               |  |
|  +-------------------------------------------------+ +-------------------------+  |
|                                                                                   |
|  Contacto Principal (Atención a) *                   Régimen Fiscal DGII          |
|  +-------------------------------------------------+ +-------------------------+  |
|  | [UserCheck] Lic. Marcos Santana                 | | NORMAL [Badge Verde]    |  |
|  +-------------------------------------------------+ +-------------------------+  |
|  ℹ Esta persona se imprimirá en facturas y cotizaciones como receptor de atención. |
|                                                                                   |
|  Dirección Fiscal                                                                 |
|  +-----------------------------------------------------------------------------+  |
|  | [MapPin] Av. Winston Churchill, Torre Corporativa, Piso 4                   |  |
|  +-----------------------------------------------------------------------------+  |
|                                                                                   |
|  Correo Electrónico Corporativo                      Teléfono Corporativo         |
|  +-------------------------------------------------+ +-------------------------+  |
|  | [Mail] facturacion@distribuidora.com            | | [Phone] (809) 555-9876  |  |
|  +-------------------------------------------------+ +-------------------------+  |
+-----------------------------------------------------------------------------------+
|                                                  [ Cancelar ]  [ Guardar Cliente ]|
+-----------------------------------------------------------------------------------+
```

### 7.2. Modal / Formulario `ClienteForm.tsx` (Estado: Persona Física Seleccionada)

```text
+-----------------------------------------------------------------------------------+
|  NUEVO CLIENTE                                                             [X]    |
+-----------------------------------------------------------------------------------+
|  Tipo de Cliente *                                                                |
|  [ (•) [User] Persona Física (Activo) ]  [ [Building2] Empresa / Jurídica ]       |
+-----------------------------------------------------------------------------------+
|  DATOS DEL CLIENTE                                                                |
|                                                                                   |
|  Nombre y Apellidos *                                Cédula / Documento           |
|  +-------------------------------------------------+ +-------------------------+  |
|  | [User] Carlos Manuel Gómez Santana              | | 001-1234567-8           |  |
|  +-------------------------------------------------+ +-------------------------+  |
|                                                                                   |
|  Dirección                                           Régimen Fiscal (Opcional)    |
|  +-------------------------------------------------+ +-------------------------+  |
|  | [MapPin] Calle Central #12, Santo Domingo       | | Sin validar             |  |
|  +-------------------------------------------------+ +-------------------------+  |
|                                                                                   |
|  Correo Electrónico Personal                         Teléfono Personal            |
|  +-------------------------------------------------+ +-------------------------+  |
|  | [Mail] carlos.gomez@gmail.com                   | | [Phone] (809) 555-1234  |  |
|  +-------------------------------------------------+ +-------------------------+  |
+-----------------------------------------------------------------------------------+
|                                                  [ Cancelar ]  [ Guardar Cliente ]|
+-----------------------------------------------------------------------------------+
```

---

## 8. Handoff para el Arquitecto de Software

Para la implementación en frontend y backend, el Arquitecto de Software debe considerar:
1. **Modelo de Datos en Frontend (`ClienteFormData`):**
   ```typescript
   export type TipoCliente = "PERSONA_FISICA" | "EMPRESA";

   export interface ClienteFormData {
     id?: number;
     empresa_id?: number;
     codigo?: string;
     tipo_cliente: TipoCliente;
     nombre: string;         // En EMPRESA: Razón Social. En PERSONA_FISICA: Nombre y Apellidos.
     contacto?: string;       // En EMPRESA: Nombre del Contacto Principal. En PERSONA_FISICA: Opcional o sincronizado con nombre.
     rnc: string;            // RNC o Cédula
     regimen?: string;
     direccion?: string;
     correo?: string;
     telefono?: string;
   }
   ```
2. **Payload hacia la API (`POST /clientes`, `PUT /clientes/:id`):**
   - Asegurar que `contacto` viaje explícitamente en el body del JSON con su valor dedicado.
   - En `PERSONA_FISICA`, si `contacto` está vacío, el frontend o el backend debe asignar `contacto = nombre` para preservar la retrocompatibilidad con esquemas preexistentes sin romper nada.
3. **Impresión / Renderizado de Factura (`VerFacturaPage` & `CotizacionPage`):**
   - Incorporar bloque condicional:
     ```tsx
     {cliente.tipo_cliente === "EMPRESA" && cliente.contacto && (
       <div className="text-sm font-semibold text-slate-800 dark:text-slate-200 mt-1">
         <span className="text-xs uppercase tracking-wider text-slate-400 font-bold mr-1">Atención:</span>
         {cliente.contacto}
       </div>
     )}
     ```
   - Si `tipo_cliente` aún no está persistido en la base de datos (clientes legados), aplicar fallback:
     `const esEmpresa = cliente.tipo_cliente === "EMPRESA" || (cliente.contacto && cliente.contacto !== cliente.nombre);`
     `const mostrarAtencion = cliente.contacto && cliente.contacto !== cliente.nombre;`

---
*Fin de especificación UX/UI. Documento listo para arquitectura e implementación técnica.*
