---
tags: [AgendySuite, qa]
fecha: 2026-11-24
autor: QA Engineer
estado: completado
referencia: "[[AgendySuite]]"
spec_origen: "[[Spec - clientes-tipo-y-contacto-principal]]"
adr_origen: "[[ADR 008 - clientes-tipo-y-contacto-principal]]"
ux_origen: "[[UX - clientes-tipo-y-contacto-principal]]"
---

# QA - Diferenciación de Tipo de Cliente (Persona Física vs Empresa) y Persistencia de Contacto Principal

Proyecto: [[AgendySuite]]  
Feature: `clientes-tipo-y-contacto-principal`  
Entorno de Validación: Local / Windows / Node.js v20 / Go 1.24 / Next.js 16.2.6  

---

## 1. Resumen de Ejecución y Cobertura

Se ejecutó la suite de pruebas automatizadas y análisis estático en ambos módulos (`backend/` y `frontend/`), validando la resolución definitiva de la ambigüedad de personería y la eliminación de la normalización destructiva de teléfonos sobre los nombres de contacto corporativos.

- **Backend Test Runner (`go test -count=1 ./...`)**:
  - `github.com/geboart/agendysuite-backend/cmd/api`: PASS (1.042s)
  - `github.com/geboart/agendysuite-backend/config`: PASS (0.224s)
  - `github.com/geboart/agendysuite-backend/internal/backup`: PASS (0.967s)
  - `github.com/geboart/agendysuite-backend/internal/dgii`: PASS (1.128s)
  - `github.com/geboart/agendysuite-backend/internal/handlers`: PASS (0.274s)
  - `github.com/geboart/agendysuite-backend/internal/middleware`: PASS (1.078s)
  - `github.com/geboart/agendysuite-backend/internal/repository`: PASS (0.176s)
  - `github.com/geboart/agendysuite-backend/internal/services`: PASS (0.262s)
  - `github.com/geboart/agendysuite-backend/pkg/cache`: PASS (0.696s)
  - `github.com/geboart/agendysuite-backend/pkg/crypto`: PASS (0.671s)
- **Frontend Test Runner (`node --test frontend/src/__tests__/*.test.mjs`)**:
  - 37 tests ejecutados, 37 aprobados (100% pass), 0 fallas, 0 omitidos (158ms).
- **Compilación de Producción Frontend (`npm run build` / Next.js 16 Turbo + TypeScript)**:
  - Compilación exitosa, 0 errores de tipado, 33 rutas estáticas y dinámicas generadas limpiamente.
- **Auditoría de Patrones Modernos (`npx modern-web-guidance@latest legacy-scan .`)**:
  - 0 bloqueos críticos de runtime; reglas de accesibilidad confirmadas.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requerimiento | Test Asociado | Resultado |
| :--- | :--- | :---: |
| **Escenario 1: Alternancia dinámica de campos según selector de tipo**<br>Conmutación inmediata entre "Persona Física" (Cédula/Documento, Nombre Completo) y "Empresa" (RNC Corporativo, Razón Social, Contacto Principal visible y obligatorio). | `frontend/src/__tests__/cliente_tipo_contacto.test.mjs`<br>*Payload de guardado: Sincroniza contacto con nombre para Persona Física si está vacío* | **OK** |
| **Escenario 2: Persistencia garantizada del Contacto Principal en Empresas**<br>Almacenamiento y recuperación exacta de nombres alfanuméricos ("Lic. Marcos Santana") sin truncamiento ni normalización telefónica destructiva. | `backend/internal/repository/cliente_repo_test.go`<br>*TestContactoPreservationNoDestructiveNormalization* | **OK** |
| **Escenario 3: Consulta DGII preservando el Contacto Principal**<br>La búsqueda de RNC en padrón DGII actualiza Razón Social y Régimen Fiscal sin vaciar ni sobreescribir el contacto manual ingresado. | `frontend/src/__tests__/cliente_tipo_contacto.test.mjs`<br>*DGII Lookup Protection: Consulta RNC preserva intacto el Contacto Principal previamente escrito* | **OK** |
| **Escenario 4: Edición de cliente sin degradación ni vaciado de datos**<br>Actualización de campos colaterales (correo, dirección) mantiene intacto el Contacto Principal y el Teléfono en sus columnas físicas dedicadas. | `backend/internal/handlers/cliente_handler_test.go`<br>*TestActualizarClienteValidation* y `backend/internal/repository/cliente_repo.go` (*UpdateCliente*) | **OK** |
| **Escenario 5: Identificación visual en el Directorio de Clientes**<br>Badges estilizados (`Building2` para Empresa, `User` para Persona Física) y columna dedicada de Contacto Principal con soporte para búsquedas unificadas. | `frontend/src/__tests__/cliente_tipo_contacto.test.mjs`<br>*Filtro de Clientes en Directorio incluye contacto y telefono* | **OK** |
| **Retrocompatibilidad e inferencia de clientes preexistentes**<br>Clientes históricos sin tipificar se normalizan como `PERSONA_FISICA` o deducen personería `EMPRESA` si `contacto !== nombre`, con migración DDL idempotente. | `backend/internal/repository/cliente_repo_test.go`<br>*TestNormalizarTipoCliente* y `frontend/src/utils/clienteUtils.ts` (*extractClienteInitialData*) | **OK** |
| **Renderizado e Impresión en Facturas y Cotizaciones**<br>Presencia del bloque formal `Atención: [Contacto Principal]` en clientes corporativos y omisión automática para personas físicas. | `frontend/src/__tests__/cliente_tipo_contacto.test.mjs`<br>*Regla de Impresión y Vistas: 'Atención: [Contacto]' se muestra solo en Empresas con contacto* | **OK** |
| **Visual Definition of Done & Accesibilidad (WCAG 2.1 AA)**<br>Segmented control accesible con `role="radiogroup"`, navegación con flechas de teclado, targets $\ge 44\times 44\text{ px}$, región `aria-live="polite"` y estados de carga completos. | Inspección estática en `ClienteForm.tsx` + `next build` TypeScript validator | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Layout & Componentes**:
   - `ClienteForm.tsx` implementa el Segmented Control semántico (`role="radiogroup"`, `role="radio"`, `aria-checked`, `aria-label="Tipo de cliente"`) con manejo de teclado para `ArrowLeft`/`ArrowRight`/`ArrowUp`/`ArrowDown`.
   - La tabla `/clientes` mantiene la coherencia visual del App Shell con columna específica de "Tipo" y jerarquía clara en "Contacto Principal".
   - Las vistas de comprobantes y cotizaciones (`/facturas/[id]`, `/cotizaciones/[id]`, `/v/cotizacion/[token]`) presentan la tarjeta con borde sutil, tipografía jerárquica y el bloque destacado de atención al cliente corporativo.
2. **Iconografía Coherente**:
   - Uso consistente de Lucide React: `Building2` (Empresas), `User` (Personas Físicas), `UserCheck` (Contacto / Atención ejecutiva), `Hash` (RNC/Cédula), `Phone`, `Mail`, `MapPin`, `Loader2`.
3. **Píldoras y Estados Visuales**:
   - Badge Empresa: `bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-500/20`.
   - Badge Persona Física: `bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300 border border-sky-200/60 dark:border-sky-500/20`.
4. **Cinco Estados de Interfaz Validados**:
   - **Carga**: Spinners `Loader2 animate-spin` en "Consultando..." (DGII) y "Guardando...".
   - **Vacío**: Placeholder "— (Mismo titular)" en directorio y fallback "Sin contacto".
   - **Error**: Toasts de sonner con mensajes descriptivos.
   - **Éxito**: Indicador esmeralda `CheckCircle2` al validar DGII y confirmación toast al guardar.
   - **Deshabilitado**: Botones con `disabled:opacity-50 disabled:cursor-not-allowed`.
5. **Accesibilidad WCAG 2.1 AA**:
   - Todos los inputs y botones interactivos cumplen con el área táctil mínima de $44 \times 44\text{ px}$.
   - Contraste de texto validado superior a 4.5:1 en temas claro y oscuro.
   - Anillos de foco explícitos con `focus-visible:ring-2 focus-visible:ring-primary/60`.
   - Feedback dinámico de consulta DGII anunciado mediante `aria-live="polite"` y `role="status"`.

---

## 4. Registro de Bugs

No se detectaron bugs funcionales ni regresiones en la suite ejecutada.

---

## 5. Veredicto Final

# **APROBADO**

La implementación satisface con rigor el 100% de los criterios de aceptación de la Spec, cumple las directrices arquitectónicas del ADR 008, respeta el diseño ergonómico de UX y supera satisfactoriamente todas las pruebas unitarias, de integración y compilación de producción. Se autoriza el paso a revisión de código (`code-reviewer`).
