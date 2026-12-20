---
tipo: catalogo-datos
proyecto: "MoneyLive"
decision_id: "D-02"
fecha: "2026-12-19"
estado: "borrador_auditado"
tags: ["MoneyLive", "datos", "categorias", "reglas-deterministas"]
---

# Catálogo de Categorías y Reglas Deterministas Piloto — MoneyLive (`D-02`)

**Diagnóstico de datos (`operations-director`):** `[Seguro]` A partir de las 43 filas brutas aportadas por el dueño para el mercado piloto de República Dominicana (`D-01`: `DOP`/`RD$` base, `USD`/`US$` secundaria), este documento separa estrictamente el catálogo en **Capa 1 (`system` — semilla limpia RD sin PII)** y **Capa 2 (`user_custom` — perfil privado importable por cuenta vía UI/CSV, nunca hardcodeado en el repositorio Git)**. `[Seguro]` Se aplicó depuración estricta de PII y ruido de encabezados PDF antes de persistir este borrador auditado; **no se incluye ningún nombre personal real ni dirección física**. `[Probable]` Tras resolver el bloque `Inversion`/`Inversión` + `FACEBK` (2026-12-20), el catálogo mantiene pendientes en §4 y §5 los desempates de `Innovacentro` y `Smartcraft` y las demás confirmaciones abiertas antes de generar las migraciones semilla en la **Fase 2 (MVP)**.

Referencias: [[MoneyLive]] | [[Specs/Spec - mvp-gestion-financiera]] | [[Sistema/ADR-Hibrido]] | [[Planificacion/Backlog-y-Presupuesto]] | [[Pendientes]]

---

## 1. Arquitectura de 2 Capas y Motor de Coincidencia Determinista

### 1.1 Separación Estricta `system` vs. `user_custom`

| Capa | Almacenamiento / Ciclo de Vida | Contenido Permitido | Regla de Privacidad y Repositorio |
| :--- | :--- | :--- | :--- |
| **Capa 1 (`system`)** | Semilla SQL versionada en migraciones (`is_default = true`, plantilla país `DO`). | Categorías genéricas de gasto, ingreso y movimientos neutros (`TRANSFER_INTERNAL`), además de comercios públicos dominicanos/internacionales frecuentes. | `[Seguro]` Cero PII, cero nombres personales, cero direcciones físicas, cero vehículos/entidades de un usuario particular y cero ruido de encabezados PDF. |
| **Capa 2 (`user_custom`)** | Registros privados por `owner_id` (en `categories` y `categorization_rules`, aislados con `FORCE RLS` + `SET LOCAL`), importables vía UI/CSV desde Configuración. | Categorías familiares o de negocio propias del usuario y reglas personalizadas de comercios/bienes específicos. | `[Seguro]` **Nunca** se hardcodean en el repositorio Git ni en semillas globales de `<workspace>`. |

> `[Seguro]` **Relación con `HU-07` (`11 categorías iniciales`):** La Spec base contempla un arranque compacto de `11` categorías iniciales. Este catálogo piloto amplía la referencia de dominio RD a **`28` categorías de gasto (`Inversión` unificada tras resolver duplicado `Inversion`/`Inversión` y mover `FACEBK` a Capa 2 el 2026-12-20) + `4` de ingreso + `4` neutras/contextuales (`system`) + `6` privadas (`user_custom`)**. En §5 el dueño decide si la semilla del MVP carga el set ampliado de Capa 1 o mantiene un subconjunto curado de `11` categorías principales con estas reglas como subcategorías/plantilla RD opcional.

### 1.2 Normalización, Matching y Orden de Precedencia

`[Seguro]` En alineación con `[[Sistema/ADR-Hibrido]]` §2.3 (`internal/categorization`), toda evaluación determinista aplica:

1. **Normalización canónica (`merchant_normalized` y `description`):**
   - Descomposición **Unicode `NFD`** + eliminación de marcas diacríticas (acentos/tildes).
   - Conversión a minúsculas (`lowercase`).
   - Colapso de espacios múltiples y recorte (`trim`), preservando separadores alfanuméricos relevantes para dominios/tokens (ej. `apple.com/bill`, `pay-innerly.com`).
2. **Estrategia de coincidencia segura (`match_mode`):**
   - **Tokens cortos (`<= 4` caracteres) o ambiguos** (ej. `carol`, `gbc`, `bon`, `kfc`, `uber`): coincidencia obligatoria por **límite de palabra (`word-boundary`)** o `exact`, evitando falsos positivos como `Far` dentro de `farmacia`/`safari` o `total` dentro de `TotalEnergies`.
   - **Comercios/frases largas:** `exact` o `contains` sobre cadena normalizada, resolviendo conflictos por **`longest-match`** (el patrón normalizado más largo gana a uno genérico más corto; ej. `TotalEnergies` > `total`, `Pago al Instante TC` > `Pago`).
   - **Trazabilidad obligatoria (`RA-07`):** cada transacción persiste `category_source`, `rule_id` *(extensión recomendada al DDL en Fase 2)* y `rule_version_applied`, impidiendo reclasificación retroactiva silenciosa.
3. **Orden estricto de precedencia:**
   ```text
   1. user_custom     (selección manual explícita del usuario — prioridad absoluta)
   2. rule_merchant   (regla exacta/patrón sobre merchant_normalized)
   3. history         (Fase 3: mismo comercio con n >= 3 y consenso >= 80%)
   4. rule_keyword    (palabra clave en description, con word-boundary y longest-match)
   5. uncategorized   (sin coincidencias; nunca adivinar silenciosamente)
   ```
   > `[Seguro]` **Excepción estructural:** Las operaciones registradas explícitamente como `transfer_internal` (tipo de `ledger_transactions`) conservan `category_source = 'internal'` y se excluyen de ingresos, gastos y presupuestos (`SUM(amount) = 0` por `(tx, currency)`).

---

## 2. Tabla Capa 1 (`system`) — Plantilla RD Limpia (Sin PII)

### 2.1 Gastos (`kind = 'expense'`)

| # | Categoría | Tipo | Keywords / Comercios Normalizables (Depurados) | Notas / Estado de Revisión |
| :---: | :--- | :---: | :--- | :--- |
| 1 | **Ahorros** | `expense` *(en revisión)* | `ahorros`, `ahorro` | `[Probable]` Evaluar si transferencia a cuenta propia de ahorro debe ser `TRANSFER_INTERNAL` (`RA-04`) y no gasto. |
| 2 | **Combustible** | `expense` | `Shell`, `Totalenergies`, `Eco Petroleo`, `Texaco`, `Estacion De Servicios`, `Estacion`, `Nativa` | `[Seguro]` `Totalenergies` precede a cualquier token corto `total` (`longest-match`). |
| 3 | **Couriers y Envios** | `expense` | `BM Cargo`, `Amazon` | `[Seguro]` Evaluar `word-boundary` para `Amazon` si se distinguen compras de bienes vs. courier. |
| 4 | **Cuidado personal y Ropa** | `expense` | `Payless Shoes`, `Tiendas Minaya`, `Grey Comercial`, `Llongueras`, `Rostro Perfecto`, `Desstenee`, `Miniso`, `3d Brows`, `Sursport`, `Tex Movil San Isidro`, `mundo barato`, `Cuidado Personal`, `Objetos personales` | `[Seguro]` `Innovacentro` removida a revisión de colisión con *Hogar y Ferretería* (§4d). |
| 5 | **Deuda/Prestamo** | `expense` | `Deuda` | `[Probable]` Verificar solapamiento conceptual con *Pago Deuda/Prestamo* (#19). |
| 6 | **Dinero Prestado** | `expense` | `Prestado` | `[Probable]` Si representa cuenta por cobrar recuperable, confirmar si el usuario prefiere gasto o movimiento neutro. |
| 7 | **Educación** | `expense` | `Educación` | `[Seguro]` Match normalizado sin tilde (`educacion`). |
| 8 | **Entretenimiento y ocio** | `expense` | `Magia Landia`, `Summit Trampoline Park`, `Boil Cafe`, `Granier European Bakery`, `Bar Metro Plaza`, `Viralata`, `Adrian Tropical`, `Pronto Pasta`, `Tokio Sushi`, `Curcio Pizza`, `Detroit Pizza`, `Ricura Popula`, `Ontime Liquor Store`, `Minas Food`, `Mc Donalds`, `Asadero`, `Mofongo`, `Mocano`, `Helado`, `Helados`, `Krispy`, `Kreme`, `Pizza`, `Liquor`, `Coffee`, `Kfc`, `Cakes`, `Starbucks`, `Domino`, `Burger`, `Burger King`, `La Casa De La Cana`, `Lan Sheng`, `Applebees`, `Aquamundo`, `Heladeria Bon`, `El Rubio Food Truck`, `Kan M Reposteria`, `Wendys`, `Comedor Mixto Vibes`, `mcdonald`, `mixempanadas`, `Comida y bebida` | `[Seguro]` `Viralata` deduplicado. `[Probable]` Evaluar si conviene separar *Restaurantes / Alimentación fuera* de *Entretenimiento*. `kfc` con `word-boundary`. |
| 9 | **Farmacia** | `expense` | `Farm Carol`, `Fcia Medicar`, `Fcia Ctro De Los Trabajad`, `Farmacia Dominicana`, `Gbc`, `Carol`, `Los Hidalgos`, `Farmacia`, `Fcia`, `Farm ` | `[Seguro]` Token corto `Far` reemplazado por `Farmacia`, `Fcia`, `Farm ` (§4d). `Gbc`/`Carol` con `word-boundary`. |
| 10 | **Gas** | `expense` | `Hilgas` | `[Seguro]` Nota: verificar que `factura de gas` en *Servicios básicos* (#23) no colisione si el usuario desea unificar gas doméstico. |
| 11 | **Gastos Bancarios** | `expense` | `Cargo Por Mora`, `Cargo Por Sobregiros`, `Cargo De Seguro De Robo Y Fraude`, `Cargo Por Emision TC Principal`, `Interes Por Financiamiento`, `Interes Mes Corriente`, `Interes Mes Anterior`, `Cargos Por Sobregiros`, `avance efectivo`, `debito credito`, `tasa interes`, `Impuesto`, `Imp. Transf. y Pagos`, `COMISION POR MORA`, `COBRO IMP DGII 0.20%_TRANS TUB`, `IMP DGII`, `Reten.ley 253-12`, `Cargo Mensual Uso VD`, `Comision canal` | `[Seguro]` Excluido ruido de encabezados PDF (§4b). `[Probable]` Verificar tasa vigente DGII `0.15%` vs `0.20%` (§4e) y revisar `avance efectivo` (posible `TRANSFER_INTERNAL` entre TC y efectivo/cuenta). |
| 12 | **Hogar y Ferretería** | `expense` | `Ikea`, `Ferrexperta`, `Ferreteria Fabregas`, `Rotulpak`, `Central Depot`, `Tienda Aliss`, `Benjamin Reparacion`, `Artículos para el hogar` | `[Seguro]` `Innovacentro` / `innova centro` en revisión de colisión con #4 (§4d). |
| 13 | **Internet** | `expense` | `Claro` | `[Seguro]` `Claro Recar` en #20 debe evaluarse antes por `longest-match` para no caer en *Internet*. |
| 14 | **Inversión** | `expense` | `Invertir` | `[Seguro]` **Resuelto (2026-12-20):** unificada en una sola categoría `Inversión` (absorbe el duplicado sin tilde `Inversion`). `FACEBK` fue movido a Capa 2 `user_custom` bajo **Publicidad y Plataformas Digitales** (§3, §4c). |
| 15 | **Luz Eléctrica** | `expense` | `Edeeste` | `[Seguro]` Sin colisiones detectadas. |
| 16 | **Mantenimiento vehículo** | `expense` | `Next Aut`, `Centro Precission 4X4`, `Jrhp Car Wash`, `Lion Wash`, `Centro Autom Jaquez`, `Gpo Cometa`, `Seguros Pepin`, `La Colonial`, `Parking`, `Max Jqn Auto Paint`, `Parqueos` | `[Seguro]` Excluida palabra genérica `total` (§4d). Modelos de vehículo propios movidos a Capa 2 `user_custom` (§3). |
| 17 | **Mascotas** | `expense` | `Pet Supermarket`, `Estiki` | `[Seguro]` Sin colisiones detectadas. |
| 18 | **Otros gastos** | `expense` | `Jc Simo LP`, `Pay-innerly.com`, `Print City`, `suplax`, `innovacion`, `Otros gastos`, `colmado` | `[Seguro]` Excluidos PII redactada y ruido de PDF (`producto`, `nombre`, `direccion`, `pagina`) (§4b). `Smartcraft LP` en revisión de colisión con *Suscripciones* (§4d). |
| 19 | **Pago Deuda/Prestamo** | `expense` | `Pago prestamo`, `prestamo` | `[Probable]` `Pago prestamo` debe evaluarse antes que `prestamo` (`longest-match`). |
| 20 | **Recargas e Internet Movil** | `expense` | `Claro Recar` | `[Seguro]` Gana por `longest-match` sobre `Claro` (*Internet*, #13). |
| 21 | **Regalos y Donaciones** | `expense` | `Propina`, `Regalos`, `Donaciones`, `aporte` | `[Seguro]` Sin colisiones detectadas. |
| 22 | **Salud** | `expense` | `Ctro Medico Hispanico`, `Lab Amadita`, `Lab Ref`, `Ctro Policlínico Nacional`, `chequeos médicos`, `pediatra` | `[Seguro]` Deduplicado `Ctro Policlinico Nacional` (con/sin tilde) tras normalización `NFD`. |
| 23 | **Servicios básicos** | `expense` | `Corp Vista Hermosa`, `Servicios del hogar`, `mantenimiento del hogar`, `factura de gas` | `[Probable]` Revisar `factura de gas` frente a categoría `Gas` (#10). |
| 24 | **Supermercado** | `expense` | `Bravo`, `La Sirena`, `Jumbo`, `Pricesmart`, `Sm Nacional`, `Hiper Ole`, `Hola Plaza Las Americas`, `Supermercado` | `[Seguro]` Sin colisiones detectadas. |
| 25 | **Suscripciones** | `expense` | `Apple.com/bill`, `Google One`, `Name-cheap.com`, `Banahosting`, `Smart Fit`, `Golds Gym`, `Suscripciones`, `Google Storage`, `Adobe`, `Spotify`, `Netflix`, `Shopify` | `[Seguro]` `Smartcraft` en revisión de colisión con `Smartcraft LP` en *Otros gastos* (§4d). |
| 26 | **Transporte** | `expense` | `Uber Rides`, `Uber Trip Help`, `PedidosYa`, `Operadora De Estaciona`, `Uber`, `Transporte` | `[Probable]` `PedidosYa` puede representar delivery de comida (*Entretenimiento/Comida*) o transporte; confirmar preferencia del dueño. |
| 27 | **Vacaciones** | `expense` | `Vacaciones`, `AirBnb` | `[Seguro]` Sin colisiones detectadas. |
| 28 | **Vivienda** | `expense` | `Alquiler`, `Renta` | `[Seguro]` Usar `word-boundary` en `renta` para evitar falsos positivos parciales. |

### 2.2 Ingresos (`kind = 'income'`)

| # | Categoría | Tipo | Keywords / Patrones Normalizables | Notas |
| :---: | :--- | :---: | :--- | :--- |
| 29 | **Cashback** | `income` | `Payment Return`, `Cashback`, `ahorro compra`, `puntos ganados`, `Recompensas`, `ahorro por compra`, `bono` | `[Probable]` Revisar `bono` con `word-boundary` y `Payment Return` para distinguir devolución de compra vs. ingreso. |
| 30 | **Intereses Bancarios** | `income` | `Interés pagado`, `Interes generado`, `Pago Intereses CA` | `[Seguro]` Normalización `NFD` unifica `Interés`/`Interes`. Ver regla fiscal/neteo con `Reten.ley 253-12` (§4e). |
| 31 | **Otros ingresos** | `income` | `Otros ingresos` | `[Seguro]` Categoría genérica de respaldo. |
| 32 | **Salario** | `income` | `Salario`, `Nomina` | `[Seguro]` Match normalizado sin tilde (`nomina`). |

### 2.3 Movimientos Neutros / `TRANSFER_INTERNAL` (`kind = 'internal'`)

`[Seguro]` Reclasificación propuesta para cumplir **`RA-04`** (evitar doble gasto/ingreso en el Dashboard Liquidez vs. Patrimonio Neto y respetar la invariante `SUM(amount) = 0` por `(tx, currency)` del ledger en `[[Sistema/ADR-Hibrido]]`):

| # | Etiqueta / Categoría | Tipo Propuesto | Keywords / Patrones | Regla Contable / Condición |
| :---: | :--- | :---: | :--- | :--- |
| 33 | **Entre cuentas** | `internal` (`TRANSFER_INTERNAL`) | `TRANSFERENCIA PROPIA` | `[Seguro]` Impacto `0.00` en Ingresos, Gastos y Patrimonio Neto. |
| 34 | **Pago tarjeta** | `internal` (`TRANSFER_INTERNAL`) | `Pago A Tarjeta`, `Abono`, `bancanet`, `PAGO RECIBIDO *`, `Pago al Instante TC` | `[Seguro]` Pagar una tarjeta propia desde cuenta bancaria reduce activo líquido y pasivo por igual (no es gasto nuevo; el gasto ocurrió al consumir con la TC). `[Probable]` `bancanet` y `Abono` son ambiguos: exigir contexto adicional (ej. cuenta destino TC o confirmación humana) antes de auto-clasificar. |
| 35 | **Retiro Efectivo** | `internal` (`TRANSFER_INTERNAL`) | `RETIRO ATM` | `[Seguro]` Traspaso de cuenta bancaria (`checking`/`savings`) hacia billetera de efectivo (`cash`); no es gasto hasta que el efectivo se gasta. |
| 36 | **Transferencia** *(contextual)* | **Contextual** (`income` vs. `internal`) | `TRANSFERENCIA DE` | `[Seguro]` **No auto-clasificar de forma ciega.** Requiere regla contextual (si el originante coincide con cuenta propia registrada → `TRANSFER_INTERNAL`; si es tercero externo → `income` o `uncategorized` para revisión humana). |

---

## 3. Tabla Capa 2 (`user_custom`) — Categorías Privadas / Negocio

`[Seguro]` Estas filas **NO** se incluyen en semillas globales del repositorio Git (`<workspace>`). Se cargan únicamente como configuración privada del usuario (`owner_id`) vía UI/importación CSV protegida por `FORCE RLS`. **No contienen nombres de terceros ni direcciones físicas.**

| # | Categoría Privada | Naturaleza Sugerida | Keywords / Alcance Actual | Estado / Acción |
| :---: | :--- | :--- | :--- | :--- |
| 1 | **Ágatha** | Gasto personal / familiar | *(definido por el usuario en su perfil privado)* | `[Seguro]` Privada `user_custom`; cero exposición en repo. |
| 2 | **Colaboradores** | Gasto operativo / negocio | *(por definir en perfil privado)* | `[Seguro]` Privada `user_custom` (considerar separar finanzas personales vs. negocio en Fase 2/3). |
| 3 | **GeboArt.Dev** | Ingreso negocio | *(por definir en perfil privado)* | `[Seguro]` Privada `user_custom`. |
| 4 | **Tete Creativa** | Ingreso negocio | **Sin keywords aún** | `[Seguro]` Pendiente definir patrones de identificación (§4e). |
| 5 | **Pago Proveedores** | Gasto negocio | **Sin keywords aún** | `[Seguro]` Pendiente definir patrones de identificación (§4e). |
| 6 | **Publicidad y Plataformas Digitales** | Gasto negocio / pauta digital | `FACEBK` | `[Seguro]` **Resuelto (2026-12-20):** aclaración del dueño (`FACEBK` = Facebook, gasto publicitario / plataforma digital). Movido fuera de `Inversión` (Capa 1) a Capa 2 `user_custom` (§4c). |
| — | **Regla personalizada vehículos** *(asociada a `Mantenimiento vehículo`)* | Regla `user_custom` / `rule_keyword` | `Ford Explorer`, `Kia Morning` | `[Seguro]` Tokens específicos de vehículo del dueño; movidos fuera de la semilla Capa 1 `system`. |

---

## 4. Auditoría de Integridad Financiera y Colisiones

### (a) Movimientos neutros `TRANSFER_INTERNAL` (`RA-04`)
- `[Seguro]` `Entre cuentas` (`TRANSFERENCIA PROPIA`), `Pago tarjeta` (`Pago A Tarjeta`, `Abono`, `bancanet`, `PAGO RECIBIDO *`, `Pago al Instante TC`) y `Retiro Efectivo` (`RETIRO ATM`) **no deben contabilizarse como gasto ni ingreso**. En el ledger de doble entrada (`[[Sistema/ADR-Hibrido]]` §2.2), deben modelarse como `type = 'transfer_internal'` con `category_source = 'internal'`.
- `[Probable]` `Abono` y `bancanet` son tokens demasiado genéricos para auto-asignar sin validar cuenta contraparte (ej. un abono puede ser pago de tercero o devolución). Se recomienda exigir confirmación manual o regla combinada (`cuenta_destino = credit_card`).
- `[Seguro]` `Transferencia` (`TRANSFERENCIA DE`) queda clasificada como **regla contextual**: no puede decidir por texto plano si se trata de un ingreso externo o un traspaso entre cuentas propias.
- `[Probable]` `Ahorros` (`ahorros`, `ahorro`) debe revisarse: si el movimiento sale de cuenta corriente hacia cuenta propia de ahorro, es **`TRANSFER_INTERNAL`** (mismo efecto en Patrimonio Neto), no gasto.
- `[Probable]` `avance efectivo` (actualmente en *Gastos Bancarios*) suele combinar un movimiento neutro (traspaso de deuda TC → efectivo) más una **comisión/interés** (ese cargo sí es `Gastos Bancarios`).

### (b) Exclusión estricta de PII y ruido de encabezados PDF
- `[Seguro]` En `Otros gastos` del insumo original se detectaron y **excluyeron por completo** referencias PII reales: **`[PII_REDACTED — nombre personal / dirección física excluida]`**. Ningún nombre propio personal ni calle/dirección física fue transcrito a este documento ni debe entrar jamás a semillas del repositorio o logs.
- `[Seguro]` En `Otros gastos` se excluyó ruido estructural de PDF/estados de cuenta: `producto`, `nombre`, `direccion`, `pagina`.
- `[Seguro]` En `Gastos Bancarios` se excluyó ruido estructural de estados de cuenta PDF: `estado cuenta`, `tarjeta`, `divisas`, `cuota`, `disponible`, `interes`, `financiamiento`, `transaccion`, `entrada`, `titular`, `promedio diario`, `utilizados`, `consumos mes`, `capital mes`, `interes anual`. Mantenerlos habría provocado falsos positivos masivos al importar o leer descripciones bancarias.

### (c) Duplicado por tilde: `Inversion` vs. `Inversión` — **RESUELTO (2026-12-20)**
- `[Seguro]` El catálogo bruto traía dos entradas equivalentes tras normalización Unicode `NFD`:
  - `Inversion` (sin tilde) con keyword **`FACEBK`**.
  - `Inversión` (con tilde) con keyword **`Invertir`**.
- `[Seguro]` **Unificación confirmada (2026-12-20):** en Capa 1 (`system`) queda una sola categoría canónica **`Inversión`** (`inversion`) con keyword `Invertir`.
- `[Seguro]` **Reclasificación de `FACEBK` confirmada (2026-12-20):** el dueño aclaró que `FACEBK` corresponde a Facebook (**gasto publicitario / plataforma digital**). Se removió de `Inversión` (Capa 1) y se agregó a **Capa 2 (`user_custom`)** bajo la nueva categoría de gasto **`Publicidad y Plataformas Digitales`** (negocio / pauta digital, keyword `FACEBK`).

### (d) Colisiones de keywords y deduplicaciones detectadas
1. **`Innovacentro` / `innova centro`:** `[Seguro]` Aparece simultáneamente como intención de compra en *Cuidado personal y Ropa* y *Hogar y Ferretería*. Por ser una tienda por departamentos / hogar y ferretería, se recomienda asignarla a una sola categoría canónica (**propuesta: `Hogar y Ferretería`**) y no duplicarla.
2. **`Smartcraft` / `Smartcraft LP`:** `[Seguro]` Colisiona entre *Suscripciones* (`Smartcraft`) y *Otros gastos* (`Smartcraft LP`). Por `longest-match`, `Smartcraft LP` interceptaría patrones antes que `Smartcraft`, produciendo resultados inconsistentes. Se requiere fijar una única categoría destino.
3. **`total` vs. `TotalEnergies`:** `[Seguro]` El token genérico `total` estaba incluido en *Mantenimiento vehículo*, colisionando directamente con la estación de combustible **`TotalEnergies`** (*Combustible*) y con líneas de resumen de comprobantes (`TOTAL A PAGAR`). **Decisión aplicada:** excluir `total` de Capa 1 y mantener `TotalEnergies` con `longest-match`.
4. **`Far` (3 letras) en *Farmacia*:** `[Seguro]` Un `contains` de 3 letras (`far`) genera falsos positivos severos (ej. `safari`, `alfarería`, `farol`). **Decisión aplicada:** sustituido por `Farmacia`, `Fcia` y `Farm ` (con delimitador de palabra/espacio).
5. **Deduplicaciones aplicadas por normalización `NFD`:**
   - `Viralata` (duplicado en *Entretenimiento y ocio*) → 1 entrada.
   - `Ctro Policlínico Nacional` / `Ctro Policlinico Nacional` (duplicado por tilde en *Salud*) → 1 entrada.
   - `Claro` (*Internet*) vs. `Claro Recar` (*Recargas e Internet Movil*) → resuelto por `longest-match` (`Claro Recar` precede a `Claro`).

### (e) Categorías sin keywords y regla fiscal / bancaria (`Intereses` / `Impuesto DGII`)
- `[Seguro]` **`Pago Proveedores`** y **`Tete Creativa`** (Capa 2 `user_custom`) **no tienen keywords definidas todavía**. Si el dueño no aporta patrones, solo podrán asignarse manualmente (`user_custom`) o mediante historial (`n >= 3`, consenso `>= 80%`) en Fase 3.
- `[Probable]` **Impuesto a transferencias / cheques DGII (`0.15%` vs. `0.20%`):** El keyword crudo recibido incluye **`COBRO IMP DGII 0.20%_TRANS TUB`** e **`IMP DGII`**. **Verificar tasa legal vigente en República Dominicana** (históricamente `0.15%` bajo Ley 288-04 / modificaciones posteriores; confirmar si `0.20%` corresponde a recargo/tasa específica bancaria o descriptor legacy antes de parametrizar reglas o validaciones fiscales).
- `[Probable]` **Intereses y retención bancaria (`Reten.ley 253-12`):** Los intereses generados (`Intereses Bancarios`, `income`) y su retención legal (`Reten.ley 253-12`, `Gastos Bancarios`, `expense`) deben conservarse como **dos asientos separados** (bruto + impuesto retenido) y nunca colapsarse en un solo keyword genérico `interes`, ya que `interes` también aparece en cargos de tarjeta (`Interes Por Financiamiento`, `Interes Mes Corriente`).

---

## 5. Checklist de Confirmación del Dueño antes de Sembrar en Fase 2

`[Seguro]` Resolver estos puntos antes de escribir las migraciones semilla (`OP-00` / `HU-07`) en `<workspace>`:

- [ ] **1. Tamaño de semilla MVP (`HU-07`):** ¿Sembrar en Fase 2 las **`36` categorías Capa 1 `system`** (`28` gastos + `4` ingresos + `4` neutras/contextuales) o mantener un set compacto de **`11` categorías principales** en pantalla usando estas como subcategorías / plantilla RD opcional?
- [x] **2. Destino de `FACEBK` y unificación `Inversion`/`Inversión` (RESUELTO 2026-12-20):** confirmado por el dueño. `Inversion`/`Inversión` queda unificada en **`Inversión`** (Capa 1 `system`, keyword `Invertir`). `FACEBK` (Facebook: gasto publicitario / plataforma digital) se mueve a **Capa 2 (`user_custom`)** bajo **`Publicidad y Plataformas Digitales`**.
- [ ] **3. Resolución de colisiones (`Innovacentro` y `Smartcraft`):** confirmar categoría única para `Innovacentro` / `innova centro` (propuesta: `Hogar y Ferretería`) y para `Smartcraft` / `Smartcraft LP` (`Suscripciones` vs. `Otros gastos`). *(Únicos desempates de colisión pendientes tras resolver `Inversion`/`Inversión` + `FACEBK`.)*
- [ ] **4. Confirmación de reglas neutras (`TRANSFER_INTERNAL`):** validar que `Entre cuentas`, `Pago tarjeta` (con contexto para `Abono`/`bancanet`), `Retiro Efectivo` y traspasos a `Ahorros` propios operen como `TRANSFER_INTERNAL` (`RA-04`), y que `TRANSFERENCIA DE` sea regla contextual con confirmación.
- [ ] **5. Tasa vigente DGII y keywords faltantes:** confirmar si se mantiene el patrón literal `COBRO IMP DGII` / `IMP DGII` sin fijar porcentaje hardcodeado (`0.15%` vs `0.20%`), y aportar keywords opcionales para `Pago Proveedores` y `Tete Creativa` (se importarán en Capa 2 privada, no en Git).
- [ ] **6. Ubicación de Exportación CSV (`HU-20`):** confirmar si entra en **Fase 2 (MVP)** o en **Fase 3** (parte remanente de `Q7`).
- [ ] **7. Revisión de `PedidosYa` y `Dinero Prestado`:** confirmar si `PedidosYa` permanece en `Transporte` o se mueve a `Comida / Entretenimiento`, y si `Dinero Prestado` se contabiliza como gasto o movimiento neutro por cobrar.
