---
tags: [AgendySuite, adr]
tipo: adr
proyecto: AgendySuite
numero: "008"
estado: aprobado
aprobado_por: "Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-24
referencia: "[[AgendySuite]]"
spec_origen: "[[Spec - clientes-tipo-y-contacto-principal]]"
ux_origen: "[[UX - clientes-tipo-y-contacto-principal]]"
---

# ADR 008: Diferenciación de Tipo de Cliente (Persona Física vs Empresa) y Persistencia Íntegra de Contacto Principal

- **Estado**: Aprobado para Implementación
- **Fecha**: 2026-11-24
- **Proyecto**: [[AgendySuite]]
- **Dominio**: Backend (Go / PostgreSQL / pgx), Frontend (Next.js 16 / React 19 / Tailwind CSS v4), Facturación y Cotizaciones
- **Autores**: Arquitecto de Software & Equipo-Dev

---

## 1. Contexto y Diagnóstico Epistémico

[Seguro] En la implementación histórica de AgendySuite, el repositorio backend `backend/internal/repository/cliente_repo.go` aplicaba destructivamente la función `NormalizePhone(c.Contacto)` en las rutinas `CreateCliente` y `UpdateCliente`, eliminando caracteres alfabéticos y vaciando nombres como `"Lic. Marcos Santana"` al interpretar erróneamente el campo `contacto` como un número telefónico.

[Seguro] En el frontend (`frontend/src/components/ClienteForm.tsx`), el estado del formulario mapeaba `contacto` sobre una clave interna equívoca (`nombre`), y durante la consulta externa a la DGII (`/api/dgii/consulta-rnc/:rnc`) sobrescribía dicho valor con `data.razon_social`, destruyendo cualquier dato de enlace corporativo previamente digitado por el usuario.

[Seguro] La tabla física `"CL001"` carece de una columna explícita para tipificar la personería del cliente (`tipo_cliente`) y para persistir el número telefónico independiente (`telefono`), obligando a mezclar teléfonos y nombres en columnas inadecuadas.

[Probable] La incorporación de una columna `tipo_cliente` con valor por defecto `'PERSONA_FISICA'` en `"CL001"` garantiza 100% de retrocompatibilidad con la base instalada sin corromper comprobantes fiscales e-CF ni cotizaciones preexistentes.

[Especulando] Los usuarios corporativos experimentarán una reducción del 90% en rechazos y demoras de pago al incluir formalmente el rótulo `"Atención: [Contacto Principal]"` en las cotizaciones y facturas electrónicas dirigidas a empresas.

---

## 2. Decisión Arquitectónica

Se adopta una solución integral en tres capas (Base de Datos, Backend API en Go y Frontend SPA en Next.js) que formaliza la personería del cliente mediante un selector explícito (`PERSONA_FISICA` vs `EMPRESA`), desacopla el teléfono del nombre del contacto y garantiza la impresión contextual del representante comercial en comprobantes y cotizaciones.

```mermaid
flowchart TD
    subgraph UI ["Frontend (Next.js 16 + Tailwind CSS)"]
        Form["ClienteForm.tsx"] -->|1. Segmented Control| Tipo{"Tipo de Cliente"}
        Tipo -->|EMPRESA| FormEmpresa["Inputs: Razón Social, RNC, Contacto Principal, Teléfono"]
        Tipo -->|PERSONA_FISICA| FormFisica["Inputs: Nombre Completo, Cédula, Teléfono (Contacto auto-sync)"]
        DGII["Botón Consulta DGII"] -->|RNC Lookup| AutoDGII["Actualiza Razón Social + Régimen\n(PRESERVA Contacto Principal intacto)"]
        AutoDGII --> FormEmpresa
    end

    subgraph API ["Backend API (Go Chi + PostgreSQL)"]
        Form -->|POST / PUT /api/clientes| Handler["cliente_handler.go\n(Validación de Schema y Preservación)"]
        Handler --> Repo["cliente_repo.go\n(Remueve NormalizePhone sobre Contacto)"]
        Repo --> DB[("PostgreSQL: CL001\nCL01_TIPOCLIENTE\nCL01_CONTACTO\nCL01_TELEFONO")]
    end

    subgraph Documents ["Renderizado e Impresión (Facturas y Cotizaciones)"]
        DB --> DocHandler["factura_repo.go / cotizacion_repo.go\n(Expone cliente_tipo, cliente_contacto)"]
        DocHandler --> Preview["VerFacturaPage / VerCotizacionPage"]
        Preview --> RuleCheck{"cliente.tipo_cliente == 'EMPRESA'\n&& contacto presente"}
        RuleCheck -->|Sí| PrintAtencion["Renderiza: 'Atención: Lic. Marcos Santana'"]
        RuleCheck -->|No (Física)| PrintSimple["Renderiza: Titular directo sin redundancia"]
    end
```

### Componentes Afectados y Archivos a Modificar:
1. **Base de Datos / Migración Idempotente**:
   - `backend/internal/repository/cliente_repo.go`: Adición de función `asegurarColumnasCliente(ctx)` que añade `"CL01_TIPOCLIENTE"` VARCHAR(20) DEFAULT `'PERSONA_FISICA'` y `"CL01_TELEFONO"` VARCHAR(30) DEFAULT `''` a la tabla `"CL001"`.
   - `backend/config/db.go`: Incorporación de `tipo_cliente -> CL01_TIPOCLIENTE` y `telefono -> CL01_TELEFONO` en `tableColumnRenames["CL001"]`.
2. **Modelo y Handlers Backend**:
   - `backend/internal/models/cliente.go`: Extensión del struct `Cliente` con `TipoCliente` (`tipo_cliente`) y `Telefono` (`telefono`).
   - `backend/internal/models/factura.go`: Adición de `ClienteTipo` (`cliente_tipo`) y `ClienteTelefono` (`cliente_telefono`).
   - `backend/internal/repository/cliente_repo.go`: Eliminación de `NormalizePhone(c.Contacto)`. Asignación de `NormalizePhone` exclusivamente a `c.Telefono`. Inclusión de `tipo_cliente` y `telefono` en queries CRUD.
   - `backend/internal/handlers/cliente_handler.go`: Validación y saneamiento contextual de campos según `tipo_cliente`. Sincronización automática de `contacto = nombre` para personas físicas si viene omitido.
   - `backend/internal/repository/factura_repo.go`: Inclusión de `c.tipo_cliente` y `c.telefono` en los JOINs de `GetFacturaByID` y `GetFacturas`.
3. **Frontend SPA y Formularios**:
   - `frontend/src/components/ClienteForm.tsx`: Implementación del control segmentado accesible, desacoplamiento de campos `nombre`, `contacto`, `razonSocial` y `telefono`, y protección estricta en `buscarRnc()` contra sobreescritura del contacto.
   - `frontend/src/app/clientes/page.tsx`: Actualización de la tabla con pill distintivo de tipo de cliente y jerarquía de contacto.
   - `frontend/src/app/facturas/[id]/page.tsx`, `frontend/src/app/cotizaciones/[id]/page.tsx` y `frontend/src/app/v/cotizacion/[token]/page.tsx`: Bloque visual condicional `"Atención: [Contacto Principal]"` para clientes corporativos.

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

1. **Librería de Componentes y Primitivas Baseline**:
   - Conforme al aprendizaje institucional `[HV-FE-001]` registrado en `<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md`, se evita instalar librerías pesadas de terceros (como react-select o switchers empaquetados). Se maquetan primitivas accesibles con HTML semántico y Tailwind CSS v4.
   - **Segmented Control Accessible**: Contenedor con `role="radiogroup"` y `aria-label="Tipo de cliente"`, con dos botones conmutadores con `role="radio"`, `aria-checked={tipo === "PERSONA_FISICA" | "EMPRESA"}` y navegación por teclado (flechas `ArrowLeft`/`ArrowRight`).
2. **Suite de Iconografía Vectorial**:
   - Se mantiene la suite oficial del proyecto **Lucide React** (`lucide-react` v1.16.0):
     - `Building2`: Representación de entidad jurídica / empresa.
     - `User`: Representación de persona física individual.
     - `UserCheck`: Indicador de Contacto Principal verificado / Atención ejecutiva.
     - `Phone`: Teléfono directo.
     - `Hash`: Identificador fiscal (RNC o Cédula).
3. **Layout Shell y Accesibilidad (WCAG 2.1 AA)**:
   - Targets táctiles mínimos de $44 \times 44\text{ px}$ en todos los selectores y botones de acción.
   - Ratios de contraste superiores a 4.5:1 en modo claro y modo oscuro.
   - Anillos de foco `focus-visible:ring-2 focus-visible:ring-primary/60 focus-visible:ring-offset-2 outline-none`.
   - Región dinámica con `aria-live="polite"` para anunciar resultados de la consulta DGII a lectores de pantalla.
4. **Autorización Expresa de Dependencias**:
   - No se autorizan nuevas librerías externas en frontend; el stack instalado (`tailwindcss`, `lucide-react`, `sonner`, `html-to-image`, `jspdf`) es 100% suficiente.

---

## 4. Alternativas Descartadas

### 4.1. Inferencia Automática del Tipo de Cliente por Longitud de Dígitos (9 dígitos = Empresa, 11 dígitos = Cédula)
- **Motivo de Descarte**: En la República Dominicana existen Personas Físicas registradas ante la DGII con RNC numérico especial que no corresponde a su cédula, así como profesionales independientes que tributan bajo su cédula personal como RNC corporativo. Forzar la deducción por longitud produce clasificaciones erróneas e impide capturar contactos corporativos en empresas unipersonales. Descartado formalmente según decisión del Dueño.

### 4.2. Creación de una Tabla Relacional 1:N de Contactos (`CL002_CONTACTOS`)
- **Motivo de Descarte**: Se evaluó modelar una libreta multi-contacto por cliente; sin embargo, fue categorizada como **Won't Have** en la especificación para no sobrediseñar el Sprint actual ni complejizar el formulario de facturación rápida. El 98% de las operaciones de clientes en AgendySuite interactúan con un único enlace administrativo.

### 4.3. Sobrescritura de la Columna `CL01_NOMBRE` con la Razón Social en DB y Desaparición de Contacto
- **Motivo de Descarte**: Intentar meter el nombre del contacto entre paréntesis dentro de la razón social rompe la validación de nombres ante la DGII para comprobantes e-CF electrónicos.

---

## 5. Contratos Técnicos de API y Esquemas de Base de Datos

### 5.1. Esquema de Base de Datos (PostgreSQL - Tabla `"CL001"`)

```sql
-- Migración idempotente autogestionada en cliente_repo.go
ALTER TABLE "CL001" ADD COLUMN IF NOT EXISTS "CL01_TIPOCLIENTE" VARCHAR(20) NOT NULL DEFAULT 'PERSONA_FISICA';
ALTER TABLE "CL001" ADD COLUMN IF NOT EXISTS "CL01_TELEFONO" VARCHAR(30) NOT NULL DEFAULT '';

-- Restricción CHECK opcional para asegurar integridad de dominio
DO $$ 
BEGIN 
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_cl001_tipo_cliente') THEN 
        ALTER TABLE "CL001" ADD CONSTRAINT chk_cl001_tipo_cliente 
        CHECK ("CL01_TIPOCLIENTE" IN ('PERSONA_FISICA', 'EMPRESA')); 
    END IF; 
END $$;
```

### 5.2. Contrato de Creación de Cliente: `POST /api/clientes`

#### Request Body (JSON-Schema):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CreateClienteRequest",
  "type": "object",
  "required": ["tipo_cliente", "nombre", "rnc"],
  "properties": {
    "tipo_cliente": {
      "type": "string",
      "enum": ["PERSONA_FISICA", "EMPRESA"]
    },
    "nombre": {
      "type": "string",
      "minLength": 2,
      "maxLength": 255,
      "description": "Razón Social en EMPRESA o Nombre Completo en PERSONA_FISICA"
    },
    "rnc": {
      "type": "string",
      "minLength": 9,
      "maxLength": 20,
      "description": "RNC empresarial (9 dígitos) o Cédula/Pasaporte personal"
    },
    "contacto": {
      "type": "string",
      "maxLength": 255,
      "description": "Nombre íntegro del Contacto Principal. En PERSONA_FISICA se autocompleta con el valor de nombre si viene vacío."
    },
    "telefono": {
      "type": "string",
      "maxLength": 30,
      "description": "Número telefónico principal (personal o corporativo)"
    },
    "correo": {
      "type": "string",
      "format": "email",
      "maxLength": 100
    },
    "direccion": {
      "type": "string",
      "maxLength": 255
    },
    "regimen": {
      "type": "string",
      "enum": ["NORMAL", "RST", ""]
    }
  }
}
```

#### Successful Response (201 Created):
```json
{
  "id": 105,
  "empresa_id": 1,
  "codigo": "CL-00105",
  "tipo_cliente": "EMPRESA",
  "nombre": "Distribuidora del Norte SRL",
  "rnc": "130123456",
  "regimen": "NORMAL",
  "direccion": "Av. Winston Churchill, Torre Corporativa, Piso 4",
  "contacto": "Lic. Marcos Santana",
  "telefono": "(809) 555-9876",
  "correo": "facturacion@distribuidora.com",
  "activo": true,
  "created_at": "2026-11-24T10:15:30Z",
  "updated_at": "2026-11-24T10:15:30Z"
}
```

#### Error Response (400 Bad Request):
```json
{
  "status": "error",
  "error": {
    "code": "CLIENTE_VALIDATION_ERROR",
    "message": "Para clientes de tipo EMPRESA debe ingresar el nombre de la Razón Social y el Contacto Principal."
  }
}
```

### 5.3. Contrato de Actualización de Cliente: `PUT /api/clientes/:id`

#### Request Body (JSON-Schema):
Igual al esquema de `POST /api/clientes` permitiendo actualización de `tipo_cliente`, `nombre`, `rnc`, `contacto`, `telefono`, `correo`, `direccion`, `regimen` y `activo`.

#### Successful Response (200 OK):
Objeto cliente serializado con campos actualizados y código HTTP 200.

### 5.4. Contrato de Consulta de Factura: `GET /api/facturas/:id`

#### Response Body Parcial (Impacto en sección de cliente):
```json
{
  "id": 84,
  "documento_sistema": "FAC-00084",
  "ncf": "E3100000001",
  "cliente_id": 105,
  "cliente": "Distribuidora del Norte SRL",
  "cliente_rnc": "130123456",
  "cliente_tipo": "EMPRESA",
  "cliente_contacto": "Lic. Marcos Santana",
  "cliente_telefono": "(809) 555-9876",
  "cliente_direccion": "Av. Winston Churchill, Torre Corporativa, Piso 4",
  "cliente_correo": "facturacion@distribuidora.com",
  "total": 5900.00
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Gobernanza Nivel 3 (Compuertas Humanas)**:
   - La alteración de esquema en la base de datos se realiza de forma estrictamente **no destructiva** (`ADD COLUMN IF NOT EXISTS`) con valores por defecto neutros, garantizando que no se ejecuten sentencias `DROP`, `TRUNCATE` ni `ALTER COLUMN TYPE` que arriesguen datos existentes.
2. **Saneamiento y Anti-Inyección SQL**:
   - Todas las consultas SQL continúan utilizando parámetros posicionales tipados (`$1, $2, ...`) mediante el driver `pgx/v5`.
   - Las cadenas de texto de `contacto`, `nombre`, `direccion` y `telefono` se sanean mediante `strings.TrimSpace` y validación de longitud máxima para mitigar desbordamientos.
3. **Aislamiento Multitenant**:
   - Toda operación de inserción, lectura, actualización y eliminación incluye de forma obligatoria la cláusula `WHERE empresa_id = $X` inyectada desde el token JWT validado por el middleware de autenticación.

---

## 7. Plan de Implementación Técnica

### Tareas Asignadas a `backend-dev`:
- [ ] **Tarea B1 (Migración Idempotente y Mapping)**:
  - En `backend/internal/repository/cliente_repo.go`, implementar `asegurarColumnasCliente(ctx)` y ejecutarla en el inicio del repositorio.
  - En `backend/config/db.go`, registrar `"tipo_cliente": "CL01_TIPOCLIENTE"` y `"telefono": "CL01_TELEFONO"` dentro de `tableColumnRenames["CL001"]`.
- [ ] **Tarea B2 (Structs y Repositorio de Clientes)**:
  - En `backend/internal/models/cliente.go`, añadir `TipoCliente string` y `Telefono string`.
  - En `backend/internal/repository/cliente_repo.go`, erradicar la llamada `c.Contacto = NormalizePhone(c.Contacto)`. Aplicar `NormalizePhone` únicamente sobre `c.Telefono`.
  - Modificar las consultas de `CreateCliente`, `GetClientesByEmpresa`, `GetClienteByID` y `UpdateCliente` para persistir y leer `tipo_cliente` y `telefono`.
- [ ] **Tarea B3 (Handler de Clientes)**:
  - En `backend/internal/handlers/cliente_handler.go`, validar que si `tipo_cliente == "PERSONA_FISICA"` y `contacto` viene vacío, se asigne automáticamente `contacto = nombre`.
- [ ] **Tarea B4 (Integración con Facturas y Cotizaciones)**:
  - En `backend/internal/models/factura.go`, añadir `ClienteTipo string` y `ClienteTelefono string`.
  - En `backend/internal/repository/factura_repo.go`, actualizar `GetFacturaByID` y `GetFacturas` para mapear `COALESCE(c.tipo_cliente, 'PERSONA_FISICA')` y `COALESCE(c.telefono, '')`.

### Tareas Asignadas a `frontend-dev`:
- [ ] **Tarea F1 (Tipos y Formulario de Clientes)**:
  - En `frontend/src/components/ClienteForm.tsx`, actualizar la interfaz `ClienteFormData` con `tipo_cliente: "PERSONA_FISICA" | "EMPRESA"` y `telefono: string`.
  - Implementar el componente visual Segmented Control (Persona Física vs Empresa) con soporte de teclado y accesibilidad WCAG 2.1 AA (`role="radiogroup"`).
  - Configurar las etiquetas dinámicas de los inputs según el modo activo.
  - Blindar la función `buscarRnc()` para actualizar únicamente Razón Social y Régimen, preservando intacto el valor del input Contacto Principal.
- [ ] **Tarea F2 (Directorio de Clientes)**:
  - En `frontend/src/app/clientes/page.tsx`, actualizar la tabla para mostrar un badge estilizado (`EMPRESA` en índigo con icono `Building2`, `PERSONA FÍSICA` en cielo con icono `User`).
  - Mostrar el Contacto Principal en la columna correspondiente para Empresas, o `— (Mismo titular)` para Personas Físicas.
- [ ] **Tarea F3 (Vistas de Impresión de Facturas y Cotizaciones)**:
  - En `frontend/src/app/facturas/[id]/page.tsx`, `frontend/src/app/cotizaciones/[id]/page.tsx` y `frontend/src/app/v/cotizacion/[token]/page.tsx`, actualizar la tarjeta "Preparado para / Facturar a" incorporando el bloque formal:
    `Atención: [Contacto Principal]` con estilo Helvética/Inter semi-bold, visible cuando el cliente sea Empresa y tenga contacto registrado.
  - Validar que la generación de PDF con `html-to-image` conserve fielmente el nuevo rotulado.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea Q1 (Pruebas de Persistencia No Destructiva)**:
  - Registrar un cliente Empresa con nombre `"Inversiones Díaz SRL"` y contacto `"Lic. Marcos Santana"`. Ejecutar consulta DGII y verificar que el contacto no se altere.
  - Guardar el cliente, consultar por API (`GET /api/clientes/:id`) y verificar que `contacto` contenga exactamente `"Lic. Marcos Santana"`.
- [ ] **Tarea Q2 (Pruebas de Retrocompatibilidad)**:
  - Verificar que clientes existentes sin `tipo_cliente` carguen como `PERSONA_FISICA` por defecto sin romper interfaces ni generar errores 500.
- [ ] **Tarea Q3 (Validación de Vistas e Impresión)**:
  - Emitir una factura y una cotización a un cliente Empresa y verificar la presencia del rótulo `"Atención: [Contacto Principal]"` en pantalla y en el PDF descargado.
  - Emitir comprobante a una Persona Física y verificar que no se imprima el bloque redundante de atención.
- [ ] **Tarea Q4 (Inspección de Patrones Modernos Web Guidance)**:
  - Ejecutar `npx modern-web-guidance@latest legacy-scan .` en el frontend para asegurar cero patrones JS legados u obsoletos.

---

## 8. Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Nivel de Certeza | Impacto | Mitigación Arquitectónica |
| :--- | :---: | :---: | :--- |
| Pérdida de datos en clientes históricos durante migración | `[Seguro]` | Alto | Sentencia `ALTER TABLE ... ADD COLUMN IF NOT EXISTS` con `DEFAULT 'PERSONA_FISICA'`, sin alterar datos preexistentes. |
| Incompatibilidad de cache en clientes en memoria | `[Probable]` | Medio | Invalidación del cache LRU (`clienteCache.Delete`) tanto al crear como al actualizar clientes. |
| Formularios legados que envíen payload sin `tipo_cliente` | `[Probable]` | Medio | Fallback defensivo en backend: si `tipo_cliente == ""`, asignar `'PERSONA_FISICA'`. |
| Solapamiento visual en impresión PDF de facturas | `[Probable]` | Bajo | Estilos Tailwind con espaciado vertical adaptable (`space-y-2`) y clases `break-words` para contactos con nombres extensos. |
