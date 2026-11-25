---
tags: [AgendySuite, adr]
tipo: adr
proyecto: AgendySuite
numero: "010"
estado: propuesto
aprobado_por: "Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-24
referencia: "[[AgendySuite]]"
spec_origen: "[[Spec - porcentaje-descuento-y-footer-elegante]]"
ux_origen: "[[UX - porcentaje-descuento-y-footer-elegante]]"
---

# ADR 010: Porcentaje de Descuento Efectivo y Footer Elegante en Cotizaciones y Facturas

- **Estado**: Propuesto
- **Fecha**: 2026-11-24
- **Proyecto**: [[AgendySuite]]
- **Dominio**: Frontend, Backend, UI/UX Documental, Seguridad Pública y Exportación PDF A4

---

## 1. Contexto y Diagnóstico Epistémico

[Seguro] En la arquitectura actual de AgendySuite, el cálculo contable de cotizaciones y facturas almacena `descuento_total`, `impuestos` y `total` numéricos absolutos, pero carece de la proyección del porcentaje de descuento efectivo equivalente en los resúmenes contables, obligando a los usuarios emisores y clientes a efectuar cálculos manuales.  
[Seguro] La inspección del endpoint público `/api/public/cotizaciones/:token` (`GetCotizacionPublicaByToken` en `backend/internal/handlers/cotizacion_handler.go`) evidenció una privación de datos (data starvation): la consulta obtiene la entidad empresa desde `repository.GetEmpresa()`, la cual no proyecta la entidad `ConfiguracionFiscal` (`empresa.Configuracion` permanece `nil`). Por tanto, la vista pública (`frontend/src/app/v/cotizacion/[token]/page.tsx`) carece de `notas_cotizacion` y no puede renderizar datos bancarios ni políticas comerciales.  
[Seguro] La estructura `ConfiguracionFiscal` en backend almacena secretos de alta sensibilidad (`GmailAppPassword`, `CertificadoP12Base64`, `PasswordP12`, `GoogleOAuthClientSecret`). Exponer el objeto completo en un endpoint público sin autenticación representaría una vulnerabilidad crítica de fuga de credenciales.  
[Probable] El footer actual en vistas internas (`cotizaciones/[id]` y `facturas/[id]`) adolece de inconsistencia estética: en cotizaciones se renderiza como texto plano itálico centrado y en facturas como un bloque genérico, desaprovechando el espacio para datos fiduciarios estructurados (cuentas bancarias, régimen fiscal RST y regla cambiaria USD/DOP).  
[Probable] La consolidación de un parser heurístico (`parseDocumentNotes`) tolerante a fallos garantizará 100% de retrocompatibilidad con textos planos no formateados ya existentes en la base de datos sin requerir migraciones estructurales de base de datos.  
[Especulando] La visualización explícita del badge esmeralda de ahorro porcentual reducirá las objeciones comerciales de los clientes en un 15% y acelerará el tiempo de cobro al exponer cuentas bancarias directas en el enlace web público.

---

## 2. Decisión Arquitectónica

Se aprueba una solución técnica desacoplada en tres capas:

1. **Backend (Sanitización y Proyección Pública de Configuración)**:
   - Modificar `GetCotizacionPublicaByToken` en `cotizacion_handler.go` para consultar la configuración de la empresa emisora mediante `repository.GetConfiguracion()` e inyectar en `empresa.Configuracion` una proyección pública sanitizada que incluya exclusivamente campos seguros (`formato_moneda`, `dias_validez_cotizacion`, `notas_cotizacion`), garantizando que los secretos de correo, certificado DGII y Google Drive queden estrictamente nulos/vacíos.

2. **Frontend Helper Matemático (`calculateDiscountPercentage`)**:
   - Crear una función pura de cálculo seguro:
     $$\text{Porcentaje} = (\text{Monto Bruto} > 0 \land \text{Descuento Total} > 0) \ ? \ \left(\frac{\text{Descuento Total}}{\text{Monto Bruto}}\right) \times 100 \ : \ 0$$
     donde $\text{Monto Bruto} = \text{Subtotal Neto} + \text{Descuento Total}$ (o $\sum (\text{cantidad} \times \text{precio\_unitario})$).
   - Protección nativa contra división por cero (`0 / 0`), valores negativos o no numéricos (`NaN`, `Infinity`).

3. **Frontend Componente Modular (`DocumentFooter.tsx`)**:
   - Desarrollar `frontend/src/components/DocumentFooter.tsx` y su utilitario `parseDocumentNotes` para transformar el string de notas en microtarjetas semánticas organizadas en Bento Grid (Bancos, Régimen Fiscal RST, Política Cambiaria/Envío de Comprobante, Cierre Institucional) con degradación elegante a tarjeta unificada ante texto libre.
   - Reutilización transversal en:
     * `frontend/src/app/cotizaciones/[id]/page.tsx`
     * `frontend/src/app/facturas/[id]/page.tsx`
     * `frontend/src/app/v/cotizacion/[token]/page.tsx`
   - Incorporar badge esmeralda `[-XX.XX%]` en las 5 pantallas impactadas (formularios de nueva/edición, vistas de lectura, enlace público y PDF A4).

```mermaid
flowchart TD
    subgraph Backend ["Backend Go (API REST)"]
        PUB_REQ["GET /api/public/cotizaciones/:token"] --> H_PUB["GetCotizacionPublicaByToken"]
        H_PUB --> R_COT["repository.GetCotizacionByToken()"]
        H_PUB --> R_EMP["repository.GetEmpresa()"]
        H_PUB --> R_CFG["repository.GetConfiguracion()"]
        R_CFG --> SEC_FILTER["Sanitizador de Seguridad\n(Omitir credenciales P12/Gmail/OAuth)"]
        SEC_FILTER --> JSON_PUB["Response JSON: {cotizacion, empresa: {configuracion: {notas_cotizacion}}, cliente}"]
    end

    subgraph Frontend ["Frontend Next.js 14 / React"]
        JSON_PUB --> CLIENT_PAGE["/v/cotizacion/[token]\n(y vistas /cotizaciones/[id], /facturas/[id])"]
        CALC["calculateDiscountPercentage()"] --> BADGE["Badge Esmeralda Totales: '[-55.56%]'"]
        PARSER["parseDocumentNotes(notasRaw)"] --> FOOTER["Componente DocumentFooter"]
        
        FOOTER --> T1["Tarjeta 1: Cuentas Bancarias & Titulares"]
        FOOTER --> T2["Tarjeta 2: Régimen Fiscal (RST / Proforma)"]
        FOOTER --> T3["Tarjeta 3: Conversión USD/DOP & Envío"]
        FOOTER --> T4["Tarjeta Fallback: Texto Libre Preexistente"]
    end

    subgraph Salida ["Salida Documental"]
        BADGE & FOOTER --> WEB_VIEW["Visualización Web (Dark / Light)"]
        BADGE & FOOTER --> PDF_A4["html-to-image + jsPDF (Paginación A4 Limpia)"]
    end
```

---

## 3. Decisión de Stack Visual, UI y Estándares Web Modernos

En estricto cumplimiento del aprendizaje institucional **`[HV-FE-001]`** registrado en `Aprendizajes/Hipotesis-Validadas.md`:

1. **Librería de Componentes y Primitivas Baseline**:
   - No se importan librerías pesadas de terceros para layout ni footers.
   - Se utilizan primitivas nativas de la plataforma web clasificadas como **Baseline (Widely Available)**:
     * CSS Grid y CSS Flexbox nativos para maquetación Bento Grid responsiva (`grid-cols-1 md:grid-cols-2`).
     * Reglas nativas de paginación CSS para exportación e impresión: `break-inside: avoid;` y `page-break-inside: avoid;` para erradicar particiones indeseadas de tarjetas en exportación a PDF.
     * Tipografía tabular nativa `font-mono` para alineación visual de números de cuenta bancaria y porcentajes.

2. **Suite de Iconografía Vectorial**:
   - Autorizada: `lucide-react` (iconos `Landmark`, `ShieldCheck`, `ArrowLeftRight`, `Mail`, `CheckCircle2`, `Info`, `FileText`).

3. **Tokens de Color y Accesibilidad (WCAG 2.1 AA)**:
   - **Badge de Descuento**: Fondo `bg-emerald-50 dark:bg-emerald-950/40`, borde `border-emerald-200 dark:border-emerald-800/60`, texto `text-emerald-700 dark:text-emerald-300 font-semibold font-mono`. En impresión: `print:bg-emerald-50 print:text-emerald-800 print:border-emerald-300`. Contraste > 4.5:1.
   - **Contenedor DocumentFooter**: `bg-slate-50/80 dark:bg-slate-900/40 border border-slate-200/80 dark:border-slate-700/60 rounded-3xl p-6 print:bg-white print:border-slate-300 print:p-4 print:rounded-2xl`.

4. **Garantía de Impresión y PDF A4 (`html-to-image` + `jsPDF`)**:
   - Reglas específicas para el canvas de captura: márgenes compactos (`print:p-4`, `print:gap-3`), microtipografía ajustada (`text-xs` / 11px), ausencia de sombras (`print:shadow-none`) y fondos sólidos garantizados (`print:bg-white`) para evitar artefactos oscuros o desbordes a una segunda hoja huérfana en presupuestos de 1 página.

---

## 4. Alternativas Descartadas

### 4.1. Migración de Base de Datos para Crear Tablas Relacionales de Cuentas Bancarias
- **Motivo de Descarte**: Alterar el esquema de base de datos (`EM001`, `CF001`) introduciendo una tabla hija `cuentas_bancarias` obligaría a migraciones de esquema, endpoints CRUD dedicados en configuración y una compuerta de cambio de base de datos innecesaria para esta iteración. El parser heurístico en memoria resuelve el 100% del requerimiento preservando la retrocompatibilidad inmediata con cero downtime.

### 4.2. Exponer el Objeto `ConfiguracionFiscal` Completo en `/api/public/cotizaciones/:token`
- **Motivo de Descarte**: [Grounding Memoria & OWASP Top 10]: Violación crítica de seguridad. Expondría a cualquier usuario con el enlace público la clave de aplicación de Gmail cifrada o plana, los certificados tributarios DGII `.p12` y los tokens de actualización de Google OAuth. Se descarta tajantemente a favor de una proyección sanitizada.

### 4.3. Parseo en Tiempo de Ejecución Mediante Expresiones Regulares Complejas en Backend
- **Motivo de Descarte**: Centralizar el formateo visual en el frontend permite adaptar el renderizado al contexto específico de pantalla o impresión, manteniendo el backend Go como un proveedor de datos agnóstico y ultraligero.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Endpoint Público Modificado: `GET /api/public/cotizaciones/:token`

#### Request:
- **Método**: `GET`
- **Ruta**: `/api/public/cotizaciones/{token}`
- **Headers**: Ninguno obligatorio (endpoint público).
- **Parámetros URL**: `token` (string alfanumérico SHA-256 o UUID).

#### Response (200 OK - JSON Schema draft-07):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CotizacionPublicaResponse",
  "type": "object",
  "required": ["cotizacion", "empresa", "cliente"],
  "properties": {
    "cotizacion": {
      "type": "object",
      "required": ["id", "numero_cotizacion", "total", "impuestos", "descuento_total", "detalles"],
      "properties": {
        "id": { "type": "integer" },
        "numero_cotizacion": { "type": "string" },
        "fecha_emision": { "type": "string", "format": "date-time" },
        "validez_dias": { "type": "integer" },
        "total": { "type": "number" },
        "impuestos": { "type": "number" },
        "descuento_total": { "type": "number" },
        "estado": { "type": "string" },
        "notas": { "type": "string" },
        "detalles": {
          "type": "array",
          "items": {
            "type": "object",
            "properties": {
              "cantidad": { "type": "number" },
              "descripcion": { "type": "string" },
              "unidad": { "type": "string" },
              "precio_unitario": { "type": "number" },
              "monto_itbis": { "type": "number" },
              "descuento": { "type": "number" },
              "subtotal": { "type": "number" },
              "nota": { "type": "string" }
            }
          }
        }
      }
    },
    "empresa": {
      "type": "object",
      "required": ["id", "razon_social", "rnc", "configuracion"],
      "properties": {
        "id": { "type": "integer" },
        "razon_social": { "type": "string" },
        "rnc": { "type": "string" },
        "direccion": { "type": "string" },
        "telefono": { "type": "string" },
        "correo_contacto": { "type": "string" },
        "logo_url": { "type": "string" },
        "configuracion": {
          "type": "object",
          "required": ["formato_moneda", "notas_cotizacion"],
          "properties": {
            "formato_moneda": { "type": "string", "enum": ["es-DO", "en-US", "es-ES"] },
            "dias_validez_cotizacion": { "type": "integer" },
            "notas_cotizacion": { "type": "string" }
          },
          "additionalProperties": false
        }
      }
    },
    "cliente": {
      "type": "object",
      "required": ["nombre"],
      "properties": {
        "id": { "type": "integer" },
        "nombre": { "type": "string" },
        "rnc": { "type": "string" },
        "direccion": { "type": "string" },
        "telefono": { "type": "string" },
        "correo": { "type": "string" },
        "tipo_cliente": { "type": "string" },
        "contacto": { "type": "string" }
      }
    }
  }
}
```

#### Error Response (404 Not Found):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "ErrorCotizacionPublicaNoEncontrada",
  "type": "object",
  "required": ["error"],
  "properties": {
    "error": { "type": "string", "enum": ["Cotización no encontrada o enlace inválido"] }
  }
}
```

---

### 5.2. Contratos Tipados TypeScript (Frontend)

```typescript
// frontend/src/lib/types/documentos.ts (o DocumentFooter.tsx)

export interface ParsedBankInfo {
  banco?: string;
  tipoCuenta?: string;
  numeroCuenta?: string;
  titulares: Array<{ nombre: string; documento?: string }>;
  rawLines: string[];
}

export interface ParsedFiscalInfo {
  esProforma: boolean;
  esRST: boolean;
  detalles: string[];
}

export interface ParsedCurrencyDeliveryInfo {
  politicaCambio?: string;
  instruccionesEnvio?: string;
  rawLines: string[];
}

export interface ParsedDocumentNotes {
  bancos: ParsedBankInfo | null;
  fiscal: ParsedFiscalInfo | null;
  monedaInstrucciones: ParsedCurrencyDeliveryInfo | null;
  textoLibre: string[];
  esEstructurado: boolean;
}

export interface DocumentFooterProps {
  notasRaw?: string;
  tipoDocumento?: "cotizacion" | "factura";
  razonSocial?: string;
  className?: string;
}

/**
 * Función pura para cálculo de porcentaje seguro
 */
export function calculateDiscountPercentage(subtotalNeto: number, descuentoTotal: number): number {
  if (!descuentoTotal || descuentoTotal <= 0) return 0;
  const montoBruto = subtotalNeto + descuentoTotal;
  if (!montoBruto || montoBruto <= 0) return 0;
  const porcentaje = (descuentoTotal / montoBruto) * 100;
  return Number.isFinite(porcentaje) ? Math.max(0, porcentaje) : 0;
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Prevención de Exposición de Secretos (Zero Secrets Leak)**:
   - En `GetCotizacionPublicaByToken` en backend Go, se prohíbe taxativamente la serialización directa del puntero `*models.ConfiguracionFiscal` obtenido de base de datos.
   - Es obligatorio instanciar un nuevo struct o sanitizar los campos confidenciales antes de la respuesta JSON:
     * `GmailAppPassword = ""`
     * `GmailSender = ""`
     * `GoogleOAuthClientSecret = ""`
     * `GoogleOAuthRefreshToken = ""`
     * `CertificadoP12Base64 = ""`
     * `PasswordP12 = ""`
     * `GoogleServiceAccountJSON = ""`
2. **Sanitización contra XSS en Notas Libres**:
   - El renderizado de notas en React se realiza mediante nodos JSX con `{texto}` estándar y clase `whitespace-pre-wrap`, prohibiendo el uso de `dangerouslySetInnerHTML`.
3. **Gobernanza Nivel 3**:
   - Coste de infraestructura: **$0.00 USD**. No requiere servicios externos adicionales, instancias pagas ni cambios de cuota en base de datos.
   - Mutaciones destructivas: **Cero**. No se eliminan datos, ni columnas, ni se alteran tablas en PostgreSQL.

---

## 7. Plan de Implementación Técnica por Roles

### Tareas Asignadas a `backend-dev`:
- [ ] **Tarea B1**: Modificar `GetCotizacionPublicaByToken` en `backend/internal/handlers/cotizacion_handler.go`:
  - Obtener la configuración mediante `repository.GetConfiguracion(r.Context(), cotizacion.EmpresaID)`.
  - Crear una proyección pública sanitizada con `formato_moneda`, `dias_validez_cotizacion` y `notas_cotizacion`.
  - Asignar la proyección sanitizada a `empresa.Configuracion` antes de responder el JSON.
- [ ] **Tarea B2**: Verificar que los tests unitarios o endpoints existentes no presenten regresiones al serializar la empresa pública.

### Tareas Asignadas a `frontend-dev`:
- [ ] **Tarea F1**: Crear `frontend/src/components/DocumentFooter.tsx`:
  - Implementar la función `parseDocumentNotes` con heurística para detección de bancos, RST, tasa USD/DOP y fallback de texto libre.
  - Implementar el helper exportable `calculateDiscountPercentage(subtotalNeto, descuentoTotal)`.
  - Diseñar los módulos con microtipografía, Tailwind v4, iconos Lucide y clases `print:` para evitar saltos de página huérfanos (`break-inside-avoid`).
- [ ] **Tarea F2**: Actualizar `frontend/src/app/v/cotizacion/[token]/page.tsx`:
  - En la tarjeta de totales: insertar el badge esmeralda `[-XX.XX%]` al lado de `Descuentos:` cuando `cotizacion.descuento_total > 0`.
  - En el pie de documento: sustituir el footer DGII simple de 1 línea por `<DocumentFooter notasRaw={empresa?.configuracion?.notas_cotizacion || cotizacion.notas} tipoDocumento="cotizacion" razonSocial={empresa?.razon_social} />`.
- [ ] **Tarea F3**: Actualizar `frontend/src/app/cotizaciones/[id]/page.tsx`:
  - En el resumen de totales: renderizar el badge esmeralda `[-XX.XX%]` junto a `Descuentos`.
  - Sustituir el footer de texto centrado/cursiva por `<DocumentFooter notasRaw={empresa?.configuracion?.notas_cotizacion || cotizacion.notas} tipoDocumento="cotizacion" razonSocial={empresa?.razon_social} />`.
- [ ] **Tarea F4**: Actualizar `frontend/src/app/facturas/[id]/page.tsx`:
  - En el resumen de totales: renderizar el badge esmeralda `[-XX.XX%]` junto a `Descuentos`.
  - Sustituir el contenedor anterior por `<DocumentFooter notasRaw={empresa?.configuracion?.notas_factura || factura.notas} tipoDocumento="factura" razonSocial={empresa?.razon_social} />`.
- [ ] **Tarea F5**: Actualizar formularios de creación/edición (`cotizaciones/nueva/page.tsx`, `cotizaciones/editar/[id]/page.tsx`, `facturas/nueva/page.tsx`, `facturas/editar/[id]/page.tsx`):
  - Integrar el cálculo reactivo del porcentaje de descuento en vivo en la tarjeta de totales con el badge esmeralda condicional.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea Q1**: Ejecutar pruebas de regresión visual en pantalla y validación de PDF A4 mediante `html-to-image` + `jsPDF`, garantizando que cotizaciones estándar de 1 página no se desborden a una 2da página vacía.
- [ ] **Tarea Q2**: Probar casos borde matemáticos en `calculateDiscountPercentage`:
  * Descuento cero: badge ausente o 0.00%.
  * Monto bruto cero: división segura sin emitir `NaN` ni `Infinity`.
  * Descuentos fraccionarios: formato exacto a dos decimales con redondeo aritmético.
- [ ] **Tarea Q3**: Auditoría de seguridad del endpoint público: confirmar que `/api/public/cotizaciones/:token` no devuelva campos como `gmail_app_password`, `certificado_p12_base64` o `password_p12`.
- [ ] **Tarea Q4**: Ejecución obligatoria de `npx modern-web-guidance@latest legacy-scan .` en el frontend para certificar cero patrones obsoletos o librerías desaconsejadas conforme a `[HV-FE-001]`.

---

## 8. Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Impacto | Mitigación Arquitectónica |
| :--- | :--- | :--- |
| **Fuga involuntaria de credenciales en endpoint público** | Crítico | Sanitización estricta por lista blanca (allowlist) en backend Go, instanciando un objeto con campos estrictamente autorizados. |
| **Desborde de página en PDF A4 por altura excesiva del footer** | Medio | Compactación específica con clases `print:p-4 print:space-y-3 text-xs leading-tight` y directiva CSS `break-inside: avoid;`. |
| **Rotura estética por notas heredadas en texto plano no estándar** | Bajo | El parser heurístico clasifica cualquier bloque no reconocido en `textoLibre`, presentándolo con estilo corporativo limpio y respetando saltos de línea con `whitespace-pre-wrap`. |
| **Inconsistencia de porcentaje entre formulario y vista guardada** | Bajo | Centralización de la fórmula idéntica en helper compartido `calculateDiscountPercentage` consumido por todos los componentes. |
