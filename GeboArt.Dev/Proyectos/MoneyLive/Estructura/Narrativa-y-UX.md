---
tipo: estructura
proyecto: "MoneyLive"
etapa_respira: "Estructura"
estado: "completado"
fecha: "2026-12-19"
referencia_revelacion: "[[Perfil-Cliente]]"
tags: ["MoneyLive", "estructura", "branding", "ux"]
---

# Estructura Estratégica y UX: MoneyLive

> **Consolidación y Armonización Operativa (`operations-director`)** — `[Seguro]` Este artefacto integra y armoniza las salidas literales de `copywriter`, `creative-director` y `ux-designer` sobre la base de `[[Perfil-Cliente]]` y la hipótesis institucional `HV-FE-001` (`<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md`).
> - **Armonización única de Design Tokens `--ml-*`**: Se adopta una **única tabla canónica claro/oscuro** basada en los tokens calculados por `ux-designer` (`#0F766E` / `#2DD4BF`, tipografía `tabular-nums lining-nums`, contraste `>= 4.5:1` en texto normal y `>= 3:1` en bordes interactivos/foco) bajo la dirección estética **"Arquitectura de Calma Contable"** (`creative-director`).
> - **Modo Discreto (CLS 0)**: Se integra como primitiva transversal el botón `aria-pressed` que enmascara saldos con `•••••` de ancho estable (`CLS = 0`), sin exponer importes en `title` ni logs.
> - **Prohibición de claims absolutos (`copywriter`)**: Se elimina *"privacidad total"* de la UVP y de toda pieza de interfaz, sustituyéndolo por mecanismos verificables del producto.
> - **Alcance financiero Fase 1**: `[Seguro]` Presupuesto **$0.00 USD** en infraestructura y pauta (`NO-GO`). No se producen anuncios pagados ni se modifica `<workspace>`.

---

## 1. Posicionamiento Estratégico y Propuesta de Valor Única (UVP)

### 1.1 UVP Oficial Refinada (sin claim absoluto *"privacidad total"*)

- **UVP base heredada de Etapa R (`[[Perfil-Cliente]]`)**: `[Seguro]` *"MoneyLive es la plataforma financiera personal que te da control real y consistente sobre tu dinero en minutos, con privacidad total y sin entregar tus credenciales bancarias."*
- **UVP consolidada oficial de Etapa E (`copywriter`)**: `[Seguro]` **"MoneyLive te ayuda a ordenar tus ingresos, gastos y presupuestos con claridad matemática, sin jerga contable y sin pedir nunca tus contraseñas bancarias. Tú decides qué registras, revisas cada dato antes de guardarlo y eliges qué cuentas compartes con tu familia."**
- **Trazabilidad del ajuste**: `[Seguro]` En cumplimiento de la prohibición de claims absolutos, se descarta *"privacidad total"* y se expresa mediante conductas observables y auditables:
  1. Nunca se solicitan contraseñas ni credenciales bancarias en MVP.
  2. Cero rastreadores publicitarios dentro de la app autenticada (`CSP connect-src 'self'`).
  3. El usuario revisa cada dato antes de guardarlo (`0.00%` OCR auto-confirmado en Fase 3).
  4. Aislamiento por `user_id` en backend Go + RLS en PostgreSQL y elección explícita de cuentas privadas vs. compartidas (Fase 5).
- **Buyer persona inicial**: `[Probable]` Persona adulta digitalmente activa que gestiona efectivo/cuentas bancarias locales, rechaza entregar claves bancarias a terceros y abandona apps saturadas o gamificadas en los primeros 7 días.
- **Restricción de enfoque**: `[Seguro]` El MVP muestra exclusivamente el recorte aprobado en `[[Perfil-Cliente]]` (Sección 2.5); exponer las 13 metas del roadmap a la vez contradice la promesa de *"menos complejidad visible"*.

### 1.2 Matriz A/B de Bienvenida / Onboarding

Hipótesis de experimentación inicial (sin *early stopping bias*; requiere `n >= 30` registros/observaciones durante `>= 7 días` continuos post-MVP):

| Elemento | Variante A — Privacidad y Control | Variante B — Claridad Sin Fricción |
| :--- | :--- | :--- |
| **H1** | `"Ordena tu dinero sin entregar tus claves bancarias."` | `"Sabe cuánto tienes, en qué se va y qué puedes gastar."` |
| **CTA principal** | `"Empezar sin conectar mi banco"` | `"Configurar mi primera cuenta"` |
| **Cierre onboarding (A/B)** | `"Ir a mi Inicio"` | `"Empezar a usar MoneyLive"` |
| **Confirmación OCR — Fase 3 (A/B)** | `"Confirmar y guardar gasto"` | `"Revisé los datos · Guardar movimiento"` |
| **Hipótesis evaluada** | `[Probable]` Mayor tasa de inicio en usuarios desconfiados de apps bancarias | `[Probable]` Mayor tasa de finalización de la 1.ª cuenta + 1.er movimiento en `<= 3 min` |

### 1.3 Territorio Visual: "Arquitectura de Calma Contable" (Editorial Funcional / Calm Fintech)

| Dimensión | Banca Tradicional Rígida | Fintech Gamificada | **MoneyLive — Arquitectura de Calma Contable** |
| :--- | :--- | :--- | :--- |
| **Estética** | Densa, burocrática, tablas frías, rojos/azules agresivos | Neón, confeti, rachas, banners promocionales y urgencia artificial | Editorial Funcional / Calm Fintech: canvas sereno `#F8FAFC`/`#0B1120`, acento teal contenido (`#0F766E` / `#2DD4BF`) |
| **Claridad numérica** | Dígitos desalineados; mezcla disponible y deuda | Gráficos vistosos pero semántica imprecisa | `tabular-nums lining-nums`, moneda ISO 4217 explícita, separación estricta **Saldo disponible** vs **Patrimonio neto** |
| **Interacción** | Formularios recargados con recargas completas | Micro-dopamina y ventas cruzadas constantes | Primitivas web nativas Baseline (`<dialog>`, Popover API), divulgación progresiva y **Modo Discreto** de 1 toque |
| **Sensación buscada** | *"Cumple un trámite"* | *"Gasta y celebra"* | *"Tu dinero, en silencio visual"* |

---

## 2. Narrativa de Marca, Tono de Voz y Pilares de Contenido

### 2.1 Tono de Voz: Qué ES / Qué NO ES

- **Tono oficial**: **Claro, Sereno, Honesto, Pedagógico**.

| MoneyLive **ES** | MoneyLive **NO ES** |
| :--- | :--- |
| **Claro**: explica finanzas cotidianas con palabras directas y números alineados. | **Técnico-contable opaco**: evita jerga académica sin traducir. |
| **Sereno**: acompaña alertas y errores sin sobresaltos ni juicios. | **Alarmista**: no usa signos de exclamación agresivos ni urgencia artificial. |
| **Honesto**: diferencia dato real, supuesto y estimado; avisa límites técnicos. | **Vendedor de crédito**: no empuja productos, préstamos ni claims absolutos. |
| **Pedagógico**: enseña en el punto de uso con popovers breves de 2 líneas. | **Condescendiente**: nunca sermonea ni trata al usuario como incapaz. |

### 2.2 Ejemplos Antes / Después (Higiene de Claims y Claridad)

| Contexto | ❌ Antes (no conforme) | ✅ Después (voz MoneyLive) | Criterio aplicado |
| :--- | :--- | :--- | :--- |
| **Privacidad** | *"Privacidad absoluta, blindado 100% y garantizado."* | *"Sin pedir nunca tus contraseñas bancarias; tú eliges qué cuentas compartes con tu familia."* | Cero claims absolutos; mecanismos verificables. |
| **Liquidez vs Patrimonio** | *"Flujo de caja neto y pasivo circulante."* | *"Saldo disponible: dinero que puedes usar hoy en tus cuentas activas. Patrimonio neto: todo lo que tienes menos todo lo que debes."* | Sin jerga contable opaca. |
| **Transferencia interna** | *"Asiento contable de traspaso registrado."* | *"Esto solo mueve tu dinero de una cuenta a otra. No se suma como ingreso ni como gasto del período."* | Claridad contable sin tecnicismos (`TRANSFER_INTERNAL`). |
| **OCR (Fase 3)** | *"¡Mágico! Registro infalible automático."* | *"Revisa antes de guardar: nada se agrega a tus movimientos hasta que confirmes estos datos."* | Cero auto-registro (`0.00%`). |
| **Presupuesto 100% (Fase 3)** | *"¡Alerta! Gastaste demasiado otra vez."* | *"Límite superado"* + monto exacto + botón calmado `"Ajustar presupuesto"`. | Sereno, sin culpa. |
| **Proyección (Fase 4)** | *"Proyección garantizada del próximo año."* | *"Las cifras futuras son un estimado, no una garantía."* + chips `Histórico real`, `Supuestos`, `Estimado`. | Verdad visible. |

### 2.3 Vocabulario Preferido vs. Excluido

| ✅ Vocabulario Preferido | ❌ Vocabulario Excluido (lista vinculante) |
| :--- | :--- |
| Saldo disponible · Patrimonio neto | `pasivo circulante` · `devengado` · `flujo de caja neto` |
| Movimiento · Transferencia entre cuentas | `conciliación` · `asiento contable` |
| Sin contraseñas bancarias · Cuenta privada / compartida | `blindado 100%` · `privacidad absoluta` · `garantizado` |
| Claro · Sereno · Consistente · Verificable | `revolucionario` · `mágico` · `infalible` · `el mejor` |
| Ajustar presupuesto · Ordenar tus gastos | `crédito rápido` |

### 2.4 Cuatro Pilares de Contenido *In-Product* (sin pantallas extra)

Embebidos dentro del flujo real de la aplicación, sin blogs obligatorios ni academias adicionales:

1. **Educación**: Popovers `?` nativos (`popover="auto"`) de **2 líneas** junto a términos clave (*Saldo disponible*, *Patrimonio neto*, *Transferencia*, *Estimado*).
2. **Transparencia**: Etiqueta visible de origen del dato (`manual`, `regla`, `OCR confirmado`), código de moneda **ISO 4217** y **regla aplicada** en cada movimiento.
3. **Control**: Acciones **reversibles y serenas** (`Deshacer`/editar, override manual siempre prioritario sobre reglas, exportación CSV directa).
4. **Privacidad**: Sello sobrio **sin conexión bancaria** + toggle persistente de **Modo Discreto** (`aria-pressed`).

### 2.5 Biblioteca Completa de Microcopy UX Crítico

#### A. Onboarding (`<= 3` pasos, meta `<= 3 min`)
- **Bienvenida A**: H1 `"Ordena tu dinero sin entregar tus claves bancarias."` | CTA `"Empezar sin conectar mi banco"`.
- **Bienvenida B**: H1 `"Sabe cuánto tienes, en qué se va y qué puedes gastar."` | CTA `"Configurar mi primera cuenta"`.
- **Paso 1 (Cuenta)**: Crear primera cuenta (nombre, activo/pasivo, moneda ISO 4217, saldo inicial). Sin pedir datos repetidos posteriormente (`WCAG SC 3.3.7 Redundant Entry`).
- **Paso 2 (Movimiento opcional)**: Registrar 1 ingreso o gasto real u opción `"Omitir por ahora"`.
- **Paso 3 (Cierre A/B)**: `"Ir a mi Inicio"` / `"Empezar a usar MoneyLive"`.

#### B. Patrimonio Neto vs. Saldo Disponible
- **Saldo disponible**: `"Dinero que puedes usar hoy en tus cuentas activas."`
- **Patrimonio neto**: `"Todo lo que tienes menos todo lo que debes."`
- **Indicador de mes en curso (`RA-02`)**: `"Mes parcial en curso — excluido de promedios de meses cerrados."`

#### C. Confirmación OCR (Fase 3 — cero auto-registro)
- **Banner obligatorio**: `"Revisa antes de guardar: nada se agrega a tus movimientos hasta que confirmes estos datos."`
- **Campo incierto (baja confianza)**: `"Revisar dato"` (estilo `--ml-ocr-uncertain`, borde punteado `2px dashed`).
- **Posible duplicado**: `"Posible factura duplicada"` + acciones `"Ver movimiento existente"` / `"Guardar de todos modos (es otra compra)"` / `"Descartar escaneo"`.
- **CTA de confirmación (A/B)**: `"Confirmar y guardar gasto"` / `"Revisé los datos · Guardar movimiento"`.

#### D. Transferencia Interna Neutra (`TRANSFER_INTERNAL`)
- **Ayuda en línea**: `"Esto solo mueve tu dinero de una cuenta a otra. No se suma como ingreso ni como gasto del período."`
- **Preview previo**: Muestra efecto en origen, destino y `Impacto en patrimonio neto: $0.00` (o nota explícita de conversión manual si involucra dos monedas).

#### E. Proyecciones (Fase 4 — `/analitica`)
- **Chips semánticos obligatorios**: `Histórico real` · `Supuestos` · `Estimado`.
- **Aviso al pie del gráfico**: `"Las cifras futuras son un estimado, no una garantía."`

#### F. Alertas de Presupuesto `80%` / `100%` (Fase 3)
- **Umbral `80%`**: `"Cerca del límite"` — tono informativo, muestra **cuánto queda** disponible y **días restantes** del período.
- **Umbral `100%`**: `"Límite superado"` — tono calmado, sin culpa, con acción `"Ajustar presupuesto"`.

#### G. Privacidad, Familia (Fase 5) y Exportación CSV
- **Familia — Etiquetas de cuenta**: `"Cuenta privada"` vs `"Compartida con tu familia"`.
- **Consentimiento al compartir**: Consentimiento explícito **sin premarcar** antes de hacer visible una cuenta en el espacio familiar.
- **Roles familiares (Fase 5)**: `Administrador familiar` (gestiona invitaciones, límites compartidos y ajustes del espacio) y `Miembro` (consulta y registra en cuentas compartidas).
- **Exportación CSV**: Incluye aviso explícito de que genera una **copia sin cifrado en el dispositivo** (además de sanitización contra *formula/CSV injection*).

#### H. Empty States y Errores *Cold Start*
- **0 cuentas**: Estado vacío guiado con explicación de 1 línea + CTA `"Configurar mi primera cuenta"`.
- **0 movimientos**: Estado vacío guiado con CTA `"Registrar ingreso"` / `"Registrar gasto"`.
- **`< 3` meses para proyectar**: Mensaje transparente explicando que se requieren al menos 3 meses cerrados para habilitar proyecciones referenciales en `/analitica`.
- **Error *cold start* (free tier)**: `"Estamos iniciando el servicio... Esto suele tardar entre 15 y 45 segundos... Reintentar de forma segura — no crearemos registros duplicados."`

---

## 3. Big Idea y Concepto de Campaña

### 3.1 Big Idea Oficial

- **Big Idea (`creative-director`)**: **"Tu dinero, en silencio visual."**
- **Bajajada estratégica**: **"Menos complejidad visible, más control financiero real."**
- **Promesa racional**: `[Seguro]` Exactitud decimal (`NUMERIC(19,4)` / `BIGINT`, cero `float`/`parseFloat`/`Number` en dinero), separación clara entre saldo disponible y patrimonio neto, transferencias internas neutras y revisión humana obligatoria en OCR (Fase 3), sin entregar contraseñas bancarias.
- **Promesa emocional**: `[Probable]` Tranquilidad al revisar tus finanzas en segundos, sin ruido visual, culpa ni exposición de tus datos en espacios públicos.

### 3.2 Tres Principios Rectores de Experiencia (`creative-director`)

1. **Calma Estructural (divulgación progresiva)**: Mostrar solo lo esencial para decidir ahora; detalles, filtros y capacidades de Fases 3–5 aparecen bajo demanda.
2. **Verdad Visible (integridad semántica)**: Distinguir siempre `Histórico Real` / `Supuestos Explícitos` / `Estimado Derivado`, transferencia neutra, mes parcial (`RA-02`) y moneda ISO 4217.
3. **Soberanía Privada por Defecto**: Sin conexión bancaria en MVP, sin rastreadores publicitarios en la app autenticada, **Modo Discreto** de un toque y consentimiento explícito sin premarcar al compartir cuentas.

### 3.3 Lenguaje de Movimiento Discreto (`creative-director` + `HV-FE-001`)

- **Curva única**: `cubic-bezier(0.2, 0, 0, 1)`.
- **Duraciones canónicas**:
  - Microinteracciones (hover, toggle, focus): **`120–160ms`**.
  - Entrada (`<dialog>`, popover, drawer, View Transition): **`180–240ms`**.
  - Salida: **`140–180ms`**.
- **Propiedades permitidas**: Únicamente **`transform`** y **`opacity`** (compositor-friendly para preservar `INP < 150ms`).
- **Accesibilidad de movimiento**: Bajo **`prefers-reduced-motion: reduce`**, anular desplazamientos y escalados, manteniendo como máximo desvanecimiento sutil o cambio inmediato.

### 3.4 Modo Discreto (CLS 0)

- **Interacción**: Botón en cabecera con **`aria-pressed="true|false"`** (operable por puntero y teclado).
- **Comportamiento visual**: Enmascara saldos e importes monetarios con **`•••••`** en **ancho estable** (`tabular-nums lining-nums`, `min-inline-size` reservado) para garantizar **`CLS = 0`** al alternar.
- **Higiene de privacidad**: Nunca expone el saldo real en atributos **`title`**, `data-*` públicos, `aria-label` estáticos ni en **logs / APM**.

### 3.5 Brand Safety y Alcance de Campaña Fase 1

- **Anti-dark patterns**: Cero culpa, cero urgencia artificial, cero confeti por gastar/endeudarse, cero casillas premarcadas de consentimiento familiar, cero ad trackers en la app autenticada y cero claims absolutos.
- **Nota explícita de Fase 1**: `[Seguro]` El presupuesto de pauta en Fase 1 es **`$0.00 USD` (`NO-GO`)**. **No se producen anuncios pagados ni creatividades de pauta**. La validación inicial será orgánica/piloto (`n >= 30` durante `>= 7 días`).

---

## 4. Arquitectura de Experiencia de Usuario (Flujos Mobile-First)

### 4.1 Navegación: 7 Secciones Exactas y Divulgación Progresiva

Las **7 secciones canónicas** definidas por `ux-designer`:

| # | Sección | Fase | Móvil (`<= 768px` Bottom Bar 5 pos.) | Desktop (`>= 1024px` Sidebar `248px` / `72px`) |
| :---: | :--- | :---: | :--- | :--- |
| **1** | **Inicio** | MVP (F1) | Posición 1 (`Inicio`) | Sidebar principal |
| **2** | **Movimientos** | MVP (F1) | Posición 2 (`Mov.`) | Sidebar principal |
| **3** | **Cuentas** | MVP (F1) | Posición 4 (`Cuentas`) | Sidebar principal |
| **4** | **Presupuestos** | Fase 3 | Dentro de Posición 5 (`Más`) | Sidebar grupo *Planificación* |
| **5** | **Analítica** | Fase 4 | Dentro de Posición 5 (`Más`) | Sidebar grupo *Planificación* |
| **6** | **Familia** | Fase 5 | Dentro de Posición 5 (`Más`) | Sidebar grupo *Espacio* |
| **7** | **Configuración** | MVP (F1) | Dentro de Posición 5 (`Más`) | Sidebar pie |

- **Bottom bar móvil (exactamente 5 posiciones)**: **`[Inicio] [Mov.] [+] [Cuentas] [Más]`** (`>= 44×44px` de área táctil).
- **Sidebar desktop**: **`248px`** expandida (colapsable a **`72px`**) + botón primario **`+ Registrar`**.
- **4 acciones principales en `+` / `+ Registrar` (divulgación progresiva via Popover API / `<dialog>`)**:
  1. **`Registrar ingreso`** (MVP).
  2. **`Registrar gasto`** (MVP).
  3. **`Registrar transferencia`** (MVP).
  4. **`Escanear factura`** (OCR Fase 3).

### 4.2 Flujo A — Onboarding (`<= 3` pasos, SC 3.3.7 Redundant Entry)

```mermaid
flowchart LR
    A["Acceso propio<br/>(SC 3.3.8: paste + gestores)"] --> B["Paso 1: Primera cuenta<br/>(Nombre, Activo/Pasivo, ISO 4217, saldo)"]
    B --> C["Paso 2: Primer movimiento<br/>(Ingreso/Gasto o 'Omitir por ahora')"]
    C --> D["Paso 3: Resumen listo<br/>('Ir a mi Inicio' / 'Empezar a usar MoneyLive')"]
```

- **WCAG SC 3.3.7 (Redundant Entry)**: `[Seguro]` Ningún dato capturado en el paso 1 (moneda, nombre de cuenta) se vuelve a solicitar en el paso 2.
- **WCAG SC 3.3.8 (Accessible Authentication)**: `[Seguro]` Se permite pegado (`paste`), autocompletado y gestores de contraseñas sin CAPTCHAs cognitivos bloqueantes.

### 4.3 Flujo B — Dashboard Dual Hero + Drill-Down `<dialog>`

```mermaid
flowchart TD
    H["Inicio: Hero Dual<br/>Saldo disponible | Patrimonio neto"] --> D1["Tap 'Saldo disponible'"]
    H --> D2["Tap 'Patrimonio neto'"]
    D1 --> M1["Drill-down <dialog>: Cuentas activas líquidas (ISO 4217)"]
    D2 --> M2["Drill-down <dialog>: Activos menos Pasivos"]
    M1 --> L["Movimientos filtrados por cuenta"]
    M2 --> L
```

- **Integridad visual**: Sparklines **SVG nativos** en Inicio (bajo peso, sin librería pesada); mes parcial marcado explícitamente (`RA-02`); `Intl.NumberFormat` + parser decimal **string-to-string** (**cero `parseFloat` / `Number` en dinero**) e `Intl.DateTimeFormat` con zona horaria **IANA** desde timestamps UTC.

### 4.4 Flujo C — OCR en 10 Pasos (Fase 3, `0.00%` Auto-Confirmación)

```mermaid
flowchart TD
    P1["1. Elegir 'Escanear factura' en + Registrar"] --> P2["2. Captura cámara o archivo"]
    P2 --> P3["3. Validación local (formato, tamaño, vista previa)"]
    P3 --> P4["4. Envío asíncrono -> 202 Accepted + job_id"]
    P4 --> P5["5. Estado no bloqueante en UI"]
    P5 --> P6["6. Extracción de fecha, comercio, monto string, ISO 4217"]
    P6 --> P7["7. Detección de posible duplicado"]
    P7 --> P8["8. Revisión humana con banner + campos 'Revisar dato'"]
    P8 --> P9["9. Usuario edita / elige cuenta y categoría / resuelve duplicado"]
    P9 --> P10["10. Confirmación explícita -> movimiento guardado (0% auto-confirmación)"]
```

- **Cero auto-registro**: `[Seguro]` `0.00%` de comprobantes se guardan sin pulsación explícita de `"Confirmar y guardar gasto"` / `"Revisé los datos · Guardar movimiento"`.

### 4.5 Flujo D — Transferencia Interna Neutra (con Preview y Caso Multimoneda)

1. Seleccionar `+ Registrar` → **`Registrar transferencia`**.
2. Elegir cuenta origen y cuenta destino (valida cuentas distintas).
3. Introducir monto decimal en formato `string` (cero `parseFloat`/`Number`) y fecha/hora (IANA).
4. **Caso multimoneda**: Si origen y destino difieren en código ISO 4217, la UI solicita explícitamente el **monto acreditado en destino** (evita inventar tasas FX silenciosas, `RA-01`) o advierte la regla configurada en Etapa S.
5. **Preview obligatorio de impacto**: `Origen (-X)` · `Destino (+Y)` · mensaje literal: *"Esto solo mueve tu dinero de una cuenta a otra. No se suma como ingreso ni como gasto del período."*
6. Confirmar → par atómico `TRANSFER_INTERNAL` excluido de ingresos, gastos y presupuestos.

### 4.6 Flujo E — Familia (Fase 5, Estrictamente 2 Roles)

Alineado con `[[Perfil-Cliente]]`: **únicamente 2 roles** (`Administrador familiar` y `Miembro`).

| Capacidad | `Administrador familiar` | `Miembro` |
| :--- | :---: | :---: |
| Consultar y registrar en cuentas **compartidas** | ✅ | ✅ |
| Marcar una cuenta propia como `"Cuenta privada"` vs `"Compartida con tu familia"` (consentimiento **sin premarcar**) | ✅ | ✅ |
| Invitar / revocar integrantes del grupo familiar | ✅ | ❌ |
| Administrar límites compartidos y ajustes del espacio | ✅ | ❌ |

- Autorización ejecutada siempre en backend Go (RBAC + RLS en PostgreSQL); Cloudflare Zero Trust no reemplaza esta capa.

### 4.7 Evaluación PWA y Purga Segura al Logout

| Aspecto | Decisión Canónica (`ux-designer`) |
| :--- | :--- |
| **Sí incluir en PWA** | `manifest.webmanifest` + iconos + *shortcuts* + **App Shell estático** (`Cache-First` para assets con hash, `Network-First` para navegación HTML). |
| **NO cachear jamás** | `/api/*`, saldos, movimientos, imágenes ni borradores OCR en Cache Storage ni `IndexedDB` (**`Network-Only`**, `Cache-Control: no-store`). |
| **Notificaciones Push** | **NO** en MVP (diferidas a Fases posteriores si la retención lo justifica). |
| **Purga obligatoria** | Al ejecutar `logout` o recibir **HTTP `401`**, emitir **`PURGE_PRIVATE_CACHES`** al Service Worker, abortar requests en vuelo y limpiar memoria/estado cliente. |

---

## 5. Wireframes de Pantallas Críticas y Design Tokens

### 5.1 Wireframes ASCII

#### A. Inicio — Móvil (`360–430px`)
```text
+--------------------------------------+
| MoneyLive     [Ojo: Modo Discreto]   |
| Dic 2026 (Mes parcial - RA-02)       |
+--------------------------------------+
| +----------------------------------+ |
| | Saldo disponible  [?]       USD  | |
| | $3,240.50                        | |
| | [~~~ sparkline SVG nativo ~~~]   | |
| +----------------------------------+ |
| +----------------------------------+ |
| | Patrimonio neto   [?]       USD  | |
| | $12,450.00                       | |
| | Activos $15,200 - Pasivos $2,750 | |
| +----------------------------------+ |
| Resumen del periodo (no incl. TRF)   |
| + Ingresos   $2,100.00               |
| - Gastos     $1,180.50               |
| <> Transf.     $500.00 (neutra)      |
|                                      |
| Ultimos movimientos      [Ver todos] |
| • Supermercado Local  Deb.  -$84.20  |
| • Nomina              Deb. +$2,100   |
| • Ahorro (Transf.)    Int. <>$500.00 |
+--------------------------------------+
| Inicio  Mov.   [+]   Cuentas   Mas   |
+--------------------------------------+
```

#### B. Inicio — Desktop (`>= 1024px`, sidebar `248px` colapsable `72px`)
```text
+-------------------+-------------------------------------------------------+
| MoneyLive   [<<]  | Inicio               [Dic 2026 (parcial)] [Discreto]  |
| [+ Registrar]     +-------------------------------------------------------+
|                   |  +------------------------+  +----------------------+ |
| > Inicio          |  | Saldo disponible  [?]  |  | Patrimonio neto  [?] | |
|   Movimientos     |  | $3,240.50 USD          |  | $12,450.00 USD       | |
|   Cuentas         |  | [~ sparkline SVG ~]    |  | Act $15.2k - Pas 2.7k| |
| ----------------- |  +------------------------+  +----------------------+ |
|   Presupuestos    |                                                       |
|   Analitica       |  +--------------------------------------------------+ |
|   Familia         |  | Ultimos movimientos               [Ver todos]    | |
| ----------------- |  | Fecha   Concepto          Cuenta   Tipo    Monto | |
|   Configuracion   |  | 19 Dic  Supermercado      Debito   Gasto -$84.20 | |
|                   |  | 15 Dic  Nomina            Debito   Ing. +$2,100  | |
| [Sol/Luna]        |  | 14 Dic  Ahorro Meta       Deb->Aho Trf. <>$500   | |
+-------------------+-------------------------------------------------------+
```

#### C. Movimientos + Quick Add (`<dialog>` nativo)
```text
+--------------------------------------+   +--------------------------------+
| < Movimientos         [CSV] [Filtro] |   | <dialog> + Registrar       [X] |
| [Buscar movimiento...]               |   |--------------------------------|
| [Todos] [Ingreso] [Gasto] [Transf.]  |   | Acciones (Popover/Tabs):       |
|--------------------------------------|   | ( ) Registrar ingreso          |
| 19 Dic                               |   | (•) Registrar gasto            |
| Supermercado Local   Deb.   -$84.20  |   | ( ) Registrar transferencia      |
| Regla: supermercado                  |   | ( ) Escanear factura (Fase 3)  |
|                                      |   |                                |
| 14 Dic                               |   | Monto (USD)  [ 0.00          ] |
| <> Ahorro Meta       Int.  <>$500.00 |   | Cuenta       [ Debito      v ] |
| No suma como ingreso ni gasto        |   | Categoria    [ Comida      v ] |
+--------------------------------------+   | [Cancelar]  [Guardar gasto]    |
| Inicio >Mov.< [+]   Cuentas   Mas    |   +--------------------------------+
+--------------------------------------+
```

#### D. Escanear Factura OCR (Fase 3)
```text
+--------------------------------------+
| < Escanear factura (Fase 3)          |
| Revisa antes de guardar: nada se     |
| agrega a tus movimientos hasta que   |
| confirmes estos datos.               |
+--------------------------------------+
| [ Vista previa comprobante ]  [Zoom] |
|--------------------------------------|
| (!) Posible factura duplicada        |
| [Ver movimiento existente]           |
| [Guardar de todos modos (otra)]      |
| [Descartar escaneo]                  |
|--------------------------------------|
| Comercio  [ Farmacia Central       ] |
| Monto USD [ 42.10                  ] |
| Fecha     [ 2026-12-18 ] (dashed 2px)|
|           ^ Badge: "Revisar dato"    |
| Cuenta    [ Debito principal     v ] |
| Categoria [ Salud                v ] |
+--------------------------------------+
| [Confirmar y guardar gasto]          |
+--------------------------------------+
```

#### E. Transferencia Interna Neutra
```text
+--------------------------------------+
| < Registrar transferencia            |
| Esto solo mueve tu dinero de una     |
| cuenta a otra. No se suma como       |
| ingreso ni como gasto del periodo.   |
+--------------------------------------+
| Origen  [ Debito (USD) - $3,240.50 ] |
| Destino [ Ahorro (USD) - $5,000.00 ] |
| Monto   [ 500.00                   ] |
| (Si otra moneda: pedir monto destino)|
|--------------------------------------|
| Preview de impacto:                  |
| Debito:  $3,240.50 -> $2,740.50      |
| Ahorro:  $5,000.00 -> $5,500.00      |
| Ingresos/Gastos periodo: $0.00       |
| Patrimonio neto:         $0.00       |
+--------------------------------------+
| [Cancelar]  [Registrar transferencia]|
+--------------------------------------+
```

#### F. Familia (Fase 5 — Estrictamente 2 Roles)
```text
+--------------------------------------+
| < Familia (Fase 5)        [+ Invitar]|
| Espacio: Hogar                       |
+--------------------------------------+
| Mis cuentas                          |
| • Debito personal    [Cuenta privada]|
| • Gastos casa    [Compartida familia]|
|   [ ] Acepto compartir esta cuenta   |
|       (sin premarcar)                |
|--------------------------------------|
| Integrantes (2 roles)                |
| • Ana Perez  [Administrador familiar]|
| • Luis Gomez [Miembro]               |
+--------------------------------------+
```

### 5.2 Stack Visual Alineado a `HV-FE-001` (Baseline Nativo)

- **Stack frontend (`ux-designer` + `HV-FE-001`)**: `[Seguro]`
  - **React + TypeScript + Tailwind CSS (CSS-first `@theme`)**.
  - Primitivas nativas **Baseline**: **`<dialog>`**, **Popover API**, **CSS Anchor Positioning**, **CSS Subgrid**, **View Transitions API**.
  - Iconografía: **Lucide React** (*tree-shaken*).
  - Visualización: **sparklines SVG nativos** en Inicio + **`React.lazy`** para **Chart.js vs Recharts** en `/analitica` (decisión en Etapa S según peso de *bundle gzipped*).
  - Formato financiero y temporal: **`Intl.NumberFormat`** + parser decimal **string-to-string** (**cero `parseFloat`/`Number` en dinero**) + **`Intl.DateTimeFormat`** con zona horaria **IANA** desde UTC.
  - Web Vitals objetivo (`HV-FE-001`): **`INP < 150ms`** y **`LCP < 2.5s`**. Verificación obligatoria en Etapa I con `npx modern-web-guidance@latest search "<componente>"` y `npx modern-web-guidance@latest legacy-scan .`.
- **Trazabilidad de tooling**: `[Seguro]` `ui-ux-pro-max` **no instalado en entorno** (**`fallback sin coincidencia`**). Se ejecutó verificación matemática manual de ratios WCAG 2.2 AA sobre la tabla `--ml-*`.

### 5.3 Única Tabla Canónica de Design Tokens `--ml-*` (Claro / Oscuro)

> **Fuente única de verdad**: Armoniza la estética *"Arquitectura de Calma Contable"* (`creative-director`) con la paleta contrastada calculada por `ux-designer`. Prohibido crear paletas paralelas en Etapa S o Etapa I.

| Token CSS | Modo Claro | Modo Oscuro | Uso Semántico |
| :--- | :--- | :--- | :--- |
| `--ml-bg-canvas` | `#F8FAFC` | `#0B1120` | Fondo base de página |
| `--ml-bg-surface` | `#FFFFFF` | `#0F172A` | Tarjetas, tablas, `<dialog>`, sidebar |
| `--ml-bg-subtle` | `#F1F5F9` | `#1E293B` | Chips, hover suave, cabeceras de tabla |
| `--ml-text-primary` | `#0F172A` | `#F8FAFC` | Saldos principales, encabezados, texto core |
| `--ml-text-secondary` | `#334155` | `#CBD5E1` | Texto de apoyo, subtítulos |
| `--ml-text-muted` | `#475569` | `#94A3B8` | Metadatos y placeholders |
| `--ml-border-subtle` | `#E2E8F0` | `#1E293B` | Líneas divisorias decorativas |
| `--ml-border` | `#CBD5E1` | `#334155` | Bordes de tarjeta / tabla decorativos |
| `--ml-border-control` | `#64748B` | `#94A3B8` | Bordes de inputs/selects (`>= 3:1`) |
| `--ml-focus-ring` | `#0F766E` | `#2DD4BF` | Anillo `:focus-visible` (`2px solid`, `offset 2px`) |
| `--ml-brand` | `#0F766E` | `#2DD4BF` | Acento primario / CTA |
| `--ml-brand-fg` | `#FFFFFF` | `#042F2E` | Texto/icono sobre `--ml-brand` |
| `--ml-brand-hover` | `#115E59` | `#5EEAD4` | Hover de acento primario |
| `--ml-brand-soft` | `#F0FDFA` | `#134E4A` | Fondo suave de acento / item activo |
| `--ml-income-fg` | `#047857` | `#34D399` | Ingresos |
| `--ml-income-bg` | `#ECFDF5` | `#022C22` | Badge ingreso |
| `--ml-expense-fg` | `#B91C1C` | `#FCA5A5` | Gastos / alerta `100%` |
| `--ml-expense-bg` | `#FEF2F2` | `#450A0A` | Badge gasto / alerta `100%` |
| `--ml-transfer-fg` | `#334155` | `#CBD5E1` | `TRANSFER_INTERNAL` (neutro) |
| `--ml-transfer-bg` | `#F1F5F9` | `#1E293B` | Badge transferencia |
| `--ml-warning-fg` | `#92400E` | `#FCD34D` | Alerta `80%` / `Supuestos` |
| `--ml-warning-bg` | `#FFFBEB` | `#451A03` | Badge aviso preventivo |
| `--ml-ocr-uncertain-fg` | `#B45309` | `#FBBF24` | Campo OCR incierto (`dashed 2px`) |
| `--ml-ocr-uncertain-bg` | `#FFFBEB` | `#451A03` | Fondo campo `"Revisar dato"` |
| `--ml-estimated-fg` | `#5B21B6` | `#C4B5FD` | Serie/chip `Estimado` (Fase 4) |
| `--ml-estimated-bg` | `#F5F3FF` | `#2E1065` | Fondo chip `Estimado` |
| `--ml-shared-fg` | `#1D4ED8` | `#93C5FD` | Etiqueta `"Compartida con tu familia"` |
| `--ml-shared-bg` | `#EFF6FF` | `#172554` | Fondo etiqueta compartida |
| `--ml-private-fg` | `#334155` | `#CBD5E1` | Etiqueta `"Cuenta privada"` |
| `--ml-private-bg` | `#F1F5F9` | `#1E293B` | Fondo etiqueta privada |

### 5.4 Tipografía, Escala y Elevación

- **Tipografía numérica**: **`tabular-nums lining-nums`**, código de moneda **ISO 4217** explícito junto a importes.
- **Escala**: Hero saldo **`clamp(1.75rem, 3vw, 2.25rem)`** hasta badge **`0.75rem` (`12px` mínimo absoluto)**; **inputs móviles a `16px`** (`1rem`) para evitar auto-zoom en iOS.
- **Elevación contenida**: Superficies planas con borde fino en reposo; sombra ligera solo en overlays (`<dialog>`, Popover).

### 5.5 Estándar de Gráficos Accesibles (`/analitica` e `Inicio`)

1. **Doble representación obligatoria**: Todo gráfico dispone de control **`Ver como tabla`** que renderiza una **`<table>` semántica** con los mismos datos exactos.
2. **Patrones de trazo (no solo color)**: **`sólida`** = `Histórico real`, **`discontinua`** = `Estimado`, **`punteada`** = `Supuestos`.
3. **Teclado y lectores**: Navegación con **`Tab` / flechas** y región **`aria-live="polite"`** que anuncia periodo, serie y valor exacto (o máscara en Modo Discreto).
4. **Higiene temporal**: Mes parcial en curso marcado explícitamente según **`RA-02`**.

### 5.6 Matriz Completa de Contraste WCAG 2.2 AA

Ratios exactos calculados por fórmula de luminancia relativa sRGB (`>= 4.5:1` texto normal; `>= 3.0:1` UI/controles/foco):

| Par (Texto o UI sobre Fondo) | Modo | Ratio | Umbral | Estado |
| :--- | :---: | :---: | :---: | :---: |
| `#0F172A` / `#FFFFFF` (`text-primary` / `surface`) | Claro | **17.86:1** | `4.5:1` | ✅ AAA |
| `#0F172A` / `#F8FAFC` (`text-primary` / `canvas`) | Claro | **17.07:1** | `4.5:1` | ✅ AAA |
| `#334155` / `#FFFFFF` (`text-secondary` / `surface`) | Claro | **10.35:1** | `4.5:1` | ✅ AAA |
| `#475569` / `#F1F5F9` (`text-muted` / `subtle`) | Claro | **6.92:1** | `4.5:1` | ✅ AA |
| `#64748B` / `#FFFFFF` (`border-control` / `surface`) | Claro | **4.76:1** | `3.0:1` | ✅ AA |
| `#0F766E` / `#FFFFFF` (`focus-ring` / `surface`) | Claro | **5.47:1** | `3.0:1` | ✅ AA |
| `#FFFFFF` / `#0F766E` (`brand-fg` / `brand`) | Claro | **5.47:1** | `4.5:1` | ✅ AA |
| `#0F766E` / `#F0FDFA` (`brand` / `brand-soft`) | Claro | **5.30:1** | `4.5:1` | ✅ AA |
| `#047857` / `#ECFDF5` (`income`) | Claro | **5.21:1** | `4.5:1` | ✅ AA |
| `#B91C1C` / `#FEF2F2` (`expense`) | Claro | **5.92:1** | `4.5:1` | ✅ AA |
| `#334155` / `#F1F5F9` (`transfer` / `private`) | Claro | **9.45:1** | `4.5:1` | ✅ AAA |
| `#92400E` / `#FFFBEB` (`warning`) | Claro | **6.84:1** | `4.5:1` | ✅ AA |
| `#B45309` / `#FFFBEB` (`ocr-uncertain`, `dashed 2px`) | Claro | **4.84:1** | `4.5:1` | ✅ AA |
| `#5B21B6` / `#F5F3FF` (`estimated`) | Claro | **8.15:1** | `4.5:1` | ✅ AAA |
| `#1D4ED8` / `#EFF6FF` (`shared`) | Claro | **6.16:1** | `4.5:1` | ✅ AA |
| `#F8FAFC` / `#0B1120` (`text-primary` / `canvas`) | Oscuro | **18.02:1** | `4.5:1` | ✅ AAA |
| `#F8FAFC` / `#0F172A` (`text-primary` / `surface`) | Oscuro | **17.07:1** | `4.5:1` | ✅ AAA |
| `#CBD5E1` / `#0F172A` (`text-secondary` / `surface`) | Oscuro | **12.03:1** | `4.5:1` | ✅ AAA |
| `#94A3B8` / `#1E293B` (`text-muted` / `subtle`) | Oscuro | **5.70:1** | `4.5:1` | ✅ AA |
| `#94A3B8` / `#1E293B` (`border-control` / `subtle`) | Oscuro | **5.70:1** | `3.0:1` | ✅ AA |
| `#2DD4BF` / `#0F172A` (`focus-ring` / `surface`) | Oscuro | **9.59:1** | `3.0:1` | ✅ AAA |
| `#042F2E` / `#2DD4BF` (`brand-fg` / `brand`) | Oscuro | **7.78:1** | `4.5:1` | ✅ AAA |
| `#2DD4BF` / `#134E4A` (`brand` / `brand-soft`) | Oscuro | **5.09:1** | `4.5:1` | ✅ AA |
| `#34D399` / `#022C22` (`income`) | Oscuro | **7.88:1** | `4.5:1` | ✅ AAA |
| `#FCA5A5` / `#450A0A` (`expense`) | Oscuro | **8.51:1** | `4.5:1` | ✅ AAA |
| `#CBD5E1` / `#1E293B` (`transfer` / `private`) | Oscuro | **9.84:1** | `4.5:1` | ✅ AAA |
| `#FCD34D` / `#451A03` (`warning`) | Oscuro | **10.39:1** | `4.5:1` | ✅ AAA |
| `#FBBF24` / `#451A03` (`ocr-uncertain`) | Oscuro | **8.97:1** | `4.5:1` | ✅ AAA |
| `#C4B5FD` / `#2E1065` (`estimated`) | Oscuro | **8.26:1** | `4.5:1` | ✅ AAA |
| `#93C5FD` / `#172554` (`shared`) | Oscuro | **8.14:1** | `4.5:1` | ✅ AAA |

- **Cumplimiento transversal WCAG 2.2 AA**:
  - No-solo-color (`1.4.1`), teclado completo (`2.1.1`), `focus-visible` + **`scroll-padding-*`** (`2.4.11`).
  - Target size **`24px` mínimo / `44px` en móvil** (`2.5.8`), **`2.5.7`** sin *drag* obligatorio.
  - **`aria-live="polite"`** para estados asíncronos/gráficos, **`prefers-reduced-motion: reduce`**.
  - **`3.3.7` Redundant Entry** en onboarding y **`3.3.8` Accessible Authentication** (permite *paste* y gestores de contraseñas).
  - Reflow **`320px` / `200%` zoom** sin scroll horizontal de lectura, y conversión **UTC → TZ IANA**.

### 5.7 Preguntas Abiertas de UX para Etapa S (`ADR-Hibrido`)

1. **Multimoneda en Dashboard**: ¿Agrupación por código ISO 4217 separado o selector de moneda base con FX manual referencial (`RA-01`)?
2. **Chart.js vs Recharts en `/analitica`**: Decidir en Etapa S midiendo *bundle gzipped* bajo carga diferida `React.lazy`.
3. ~~**Visibilidad MVP de OCR y Familia**~~ — **✅ RESUELTA — `D-04` (2026-12-19):** `[Seguro]` En el **MVP (Fase 2)**, los módulos futuros (**`OCR / Escanear factura`**, **`Familia`**, **`Presupuestos avanzados`**, **`Analítica/Proyecciones`** y **`Metas de ahorro`**) permanecen **ocultos** de la navegación principal y del Quick Add mediante *feature flags* server-driven (`false` por defecto), **sin** badges ni enlaces `"Próximamente"`, priorizando la simplicidad visual máxima.
4. **Soporte PDF multipágina en OCR (Fase 3)**: Definir límite de páginas/peso en `ADR-Hibrido` y UX de selección de página previa al `202 Accepted`.

---

## Handoff a Etapa S — Sistema

- **Siguiente artefacto obligatorio**: `[[Sistema/ADR-Hibrido]]`.
- **Mandato para Etapa S**: Resolver las 4 preguntas abiertas de UX, formalizar el contrato API decimal `string` + `ISO 4217` + `TRANSFER_INTERNAL` + `202 Accepted` (OCR futuro), definir RBAC (2 roles) + RLS en Go/PostgreSQL, estrategia `PURGE_PRIVATE_CACHES` + `no-store` para PWA, allowlist privacy-first (`CSP connect-src 'self'`), proveedor `$0.00 USD` y respaldo de primitivas Baseline (`HV-FE-001`).
