---
proyecto: juegocontrol.com
etapa: R - Revelación
tipo: Auditoria-Tecnica
fecha: 2026-11-04
madurez_tecnica:
  stack_arquitectura: AMBAR
  ux_usabilidad: VERDE
  calidad_seguridad: AMBAR
  rendimiento_escalabilidad: AMBAR
tags:
  - juegocontrol.com
  - respira
  - revelacion
  - auditoria-tecnica
---

# Auditoría Técnica e Infraestructura: juegocontrol.com

Referencia de proyecto: [[juegocontrol.com]]

## 1. Diagnóstico Ejecutivo de Arquitectura

El sistema `juegocontrol.com` presenta una arquitectura desacoplada SPA + REST API madura funcionalmente para operación local o single-node, pero con acoplamientos severos a un único juego (Power Lotto 6/38 + 2/12) en su DDL y motor analítico, sumado a limitaciones críticas de persistencia monoproceso (SQLite) que bloquean la visión estratégica de escalar a una plataforma multijuego (>15 tipologías de lotería y consorcios).

### Semáforos de Madurez Técnica (Etapa R)

| Eje de Evaluación | Nivel | Calificación | Justificación Principal |
|---|---|---|---|
| **1. Stack y Arquitectura** | 🟡 **ÁMBAR** | Acoplamiento crítico | FastAPI + React 19 modernos; DDL y modelos relacionales rígidamente fijados a Power Lotto (6 columnas fijas n1..n6 + p1..p2); persistencia monoproceso SQLite sin Alembic. |
| **2. UX y Usabilidad** | 🟢 **VERDE** | Óptimo / SaaS Ready | Bento Grid Obsidian Luxe, WCAG 2.1 AA, modo dual Claro/Oscuro, < 16ms en simulación interactiva cliente. Requiere parametrización UI multijuego. |
| **3. Calidad y Seguridad** | 🟡 **ÁMBAR** | Preventivo | JWT HS256 y hashing PBKDF2 robustos, pero clave secreta por defecto en código y CORS restringido a localhost. |
| **4. Rendimiento y Escalabilidad** | 🟡 **ÁMBAR** | Cuello de botella inminente | SQLite WAL soporta lecturas rápidas pero bloquea en escrituras concurrentes; ingesta acoplada a un único scraper AJAX de WordPress Loteka. |

---

## 2. Radiografía del Stack Tecnológico

### Backend y Capa de API
- **Framework**: FastAPI (>=0.110.0) sobre Uvicorn (standard >=0.28.0) `[Seguro]`.
- **Motor Asíncrono / ORM**: SQLAlchemy 2.0 Asyncio (`sqlite+aiosqlite`) con Greenlet `[Seguro]`.
- **Validación y Configuración**: Pydantic v2 (>=2.6.4) y Pydantic Settings (`BaseSettings`) `[Seguro]`.
- **Cálculo Numérico y Estadística**: NumPy (>=1.26.0) para modelado normal de Gauss, combinatoria y matrices de paridad `[Seguro]`.
- **Seguridad y Criptografía**: PyJWT (>=2.8.0) con tokens simétricos HS256 (7 días expiración) y PBKDF2-HMAC-SHA256 para credenciales de usuario `[Seguro]`.
- **Testing Backend**: Pytest (>=8.1.1) y Pytest-Asyncio (>=0.23.6) con testing sobre base en memoria `[Seguro]`.

### Frontend y Experiencia de Usuario
- **Framework & Tooling**: React 19.0.0, TypeScript 5.7.2, Vite 6.0.7 `[Seguro]`.
- **Estilos y UI**: Tailwind CSS 3.4.17 con variables CSS fintech en `:root` y `.dark`, `clsx`, `tailwind-merge` `[Seguro]`.
- **Visualización de Datos**: Apache ECharts 5.5.1 mediante `echarts-for-react` 3.0.2 para series temporales y curvas de Gauss `[Seguro]`.
- **Iconografía**: `lucide-react` (0.475.0) `[Seguro]`.
- **Testing Frontend**: Suite de tests `SmartPlatform.test.tsx` ejecutada vía script de bundling esbuild en Node.js `[Seguro]`.

### Base de Datos y Persistencia
- **Motor Actual**: SQLite 3 vía `aiosqlite` (`backend/lotto.db`, tamaño actual: ~295 KB) `[Seguro]`.
- **Configuración Pragma**:
  - `PRAGMA journal_mode=WAL;`
  - `PRAGMA synchronous=NORMAL;`
  - `PRAGMA foreign_keys=ON;`
  - `PRAGMA temp_store=MEMORY;` `[Seguro]`.
- **Modelos Relacionales Implementados**:
  1. `Draw`: Sorteos oficiales con restricciones `CHECK` fijas de orden y rango para Power Lotto (n1..n6 entre 1..38, p1..p2 entre 1..12).
  2. `SyncConfig` y `SyncLog`: Control de nonce dinámico y auditoría de sincronizaciones contra Loteka.
  3. `User`: Cuentas de usuarios y apostadores.
  4. `UserTicket`: Boletos registrados con validación de tambores acoplada a Power Lotto.
  5. `UserBudget`: Reglas de juego responsable (límites semanales/mensuales, umbrales 80%/100%, Pausa Consciente).
  6. `UserNotificationPreference` y `NotificationLog`: Gestión de canales Push y digest reflexivo por correo.
  7. `Plan`: Catálogo de 5 planes (Free, Pro Mensual/Anual, Premium Mensual/Anual) con cuotas numéricas y características booleanas.
  8. `Subscription` y `PaymentTransaction`: Suscripciones con estados y libro contable auditado compatible con PayPal REST API v2 y modo Mock.

---

## 3. Cuellos de Botella Técnicos e Infraestructura

### 1. Acoplamiento Estructural a Monojuego (Power Lotto 6/38 + 2/12) y Rigidez de DDL
- `[Seguro]`: La tabla `draws` define columnas rígidas `n1..n6` y `p1..p2` con `CheckConstraint("n1 BETWEEN 1 AND 38")` y `CheckConstraint("p1 BETWEEN 1 AND 12")` fijados a nivel de DDL en `backend/app/models.py`.
- `[Seguro]`: Incorporar juegos adicionales (Quiniela/Palé/Tripleta 3/100, Loto Clásico Leidsa 6/38 sin Power, Loto Mayor 6/40, Powerball 5/69 + 1/26, Mega Millions 5/70 + 1/25, etc.) es inviable en el esquema actual sin alterar el esquema relacional central.
- `[Probable]`: Intentar mapear juegos con formatos dispares (ej. 3 bolos con reposición, 5 bolos de 69, multiplicadores Power Play/Megaplier) romperá las validaciones SQLAlchemy y los endpoints REST `/api/draws`.
- **Mitigación obligatoria**: Desacoplar el modelo relacional hacia un patrón abstracto polimórfico (`Game`, `GameConfig`, `Draw`, `GameRule`).

### 2. Motor Algorítmico y Estadístico Codificado a Fuego
- `[Seguro]`: Los cálculos matemáticos de esperanza matemática, varianza gaussiana ($\mu$ y $\sigma$), sumas teóricas y ruedas combinatorias están hardcodeados para combinaciones $C(38, 6) = 2,760,681$ combinaciones regulares.
- `[Probable]`: Ningún cálculo analítico actual es reutilizable para un juego como Quiniela ($1/100$), Palé ($2/100$) o Lotería Nacional sin refactorizar los servicios analíticos.
- **Mitigación obligatoria**: Parametrizar el motor combinatorio y estadístico en función de variables dinámicas $(K, N, K_{add}, N_{add}, allow\_replacement, ordered)$.

### 3. Concurrencia de Escritura en SQLite (`lotto.db`)
- `[Seguro]`: SQLite en modo WAL permite múltiples lectores simultáneos sin bloqueo mutuo.
- `[Seguro]`: SQLite bloquea la base de datos completa a nivel de archivo ante cualquier operación de escritura (`BEGIN EXCLUSIVE` o `RESERVED`).
- `[Probable]`: Cuando múltiples usuarios guarden boletos simultáneamente (`UserTicket`), se sincronicen sorteos en background (`SyncService`) o se registren webhooks de pago (`PaymentTransaction`), se manifestarán excepciones `sqlite3.OperationalError: database is locked`.
- **Mitigación recomendada**: Migrar el backend a PostgreSQL administrado (Cloud SQL o RDS) previo al escalamiento en producción.

### 4. Ausencia de Framework Formal de Migraciones (Alembic)
- `[Seguro]`: La función `_migrate_sqlite_schema_if_needed(connection)` en `backend/app/database.py` ejecuta `DROP TABLE IF EXISTS` destructivos cuando detecta diferencias en el DDL.
- `[Seguro]`: En un entorno productivo con usuarios reales, esta lógica provocaría pérdida catastrófica de transacciones, suscripciones o tickets.
- **Mitigación recomendada**: Inicializar Alembic (`alembic init -t async migrations`) e inmovilizar las mutaciones destructivas en caliente.

### 5. Ingesta Monolítica Acoplada a un Solo Proveedor (WordPress AJAX Loteka)
- `[Seguro]`: El servicio `SyncService` está rígidamente ligado a `https://lottoloteka.do/wp-admin/admin-ajax.php` con nonce hardcodeado.
- `[Seguro]`: Soportar más de 15 juegos implica ingerir datos de consorcios heterogéneos: Loteka, Leidsa, Lotería Nacional, Lotería Real, La Primera, Lotedom, New York / Florida Lottery.
- **Mitigación obligatoria**: Implementar una arquitectura de ingesta basada en **Strategy Pattern** con pipeline desacoplado por consorcio y juego.

### 6. Gestión de Secretos y Configuración de Red
- `[Seguro]`: `jwt_secret_key` posee un valor por defecto conocido en `backend/app/config.py` ("lotto-analyzer-secret-key-super-secure-hs256-default-2026").
- `[Seguro]`: Las políticas CORS en `main.py` solo autorizan `localhost` y `127.0.0.1`.
- **Mitigación recomendada**: Externalizar credenciales vía variables de entorno estrictas (`.env` no versionado) y parametrizar los orígenes CORS para soportar el dominio productivo `juegocontrol.com`.

### 7. Falta de Capa de Caché en Memoria (Redis)
- `[Probable]`: Con más de 15 juegos computando distribuciones de Gauss y backtesting Walk-Forward de 200 sorteos, la saturación de CPU será inmediata sin caché.
- **Mitigación recomendada**: Incorporar Redis para almacenar en caché las respuestas deterministas de sorteos ya cerrados y resúmenes públicos particionados por `game_slug`.

---

## 4. Arquitectura Objetivo Multijuego (>15 Loterías)

Para satisfacer el requerimiento de escala multijuego de la plataforma, la transición a la Etapa S (ADR Híbrido) debe implementar formalmente tres pilares de desacoplamiento:

```mermaid
graph TD
    subgraph Ingesta Modular [Strategy Pattern Ingesta]
        A1[LotekaStrategy] --> Worker[Ingestion Dispatcher]
        A2[LeidsaStrategy] --> Worker
        A3[LoteriaNacionalStrategy] --> Worker
        A4[ForeignLotteryStrategy] --> Worker
    end

    subgraph Persistencia Polimorfica [PostgreSQL Multijuego]
        Worker --> DB[(PostgreSQL)]
        G[Game: id, slug, operator] --> GC[GameConfig: K/N rules]
        GC --> D[Draw: regular_numbers, additional, multiplier]
        D --> UT[UserTicket: game_id, selections]
    end

    subgraph Motor Algoritmico Agnostico [Combinatoria & Estadistica]
        DB --> Engine[Universal Analytics Engine]
        GC --> Engine
        Engine --> Gauss[Dynamic Gauss Curve E(S), Var(S)]
        Engine --> Wheels[Agnostic Covering Designs]
        Engine --> Freq[Hot/Cold & Parity Matrix]
    end

    subgraph Capa API y Presentacion
        Engine --> Cache[(Redis Cache por GameSlug)]
        Cache --> API[FastAPI Multi-Game Endpoints]
        API --> UI[React 19 Multi-Game Selector]
    end
```

### 4.1. Esquema Relacional Abstracto y Polimórfico
1. **Entidad `Game`**:
   - `id`: PK UUID / Serial.
   - `slug`: String único (ej. `power-lotto`, `loto-leidsa`, `quiniela-nacional`, `pale-loteka`).
   - `name`: Nombre descriptivo.
   - `operator`: Consorcio o entidad emisora (`Loteka`, `Leidsa`, `Loteria Nacional`, etc.).
   - `country_code`: Código ISO-3166 (`DO`, `US`, etc.).
   - `draw_schedule_cron`: Expresión CRON o especificación de días/horarios de sorteo.
   - `is_active`: Booleano para activación selectiva.

2. **Entidad `GameConfig` / `GameRule`**:
   - `game_id`: FK `games.id`.
   - `version`: Entero incremental para versionado histórico de reglas.
   - **Tambor Regular**:
     - `regular_balls_to_draw` ($K$): Cantidad de números extraídos (ej. 6 en Power Lotto, 3 en Quiniela/Palé, 5 en Mega Millions).
     - `regular_pool_min`: Límite inferior (ej. 1 o 0).
     - `regular_pool_max` ($N$): Límite superior (ej. 38, 100, 69).
     - `regular_allow_duplicates`: Booleano (false para sorteos sin reposición, true para Quinielas/Pick-3).
     - `regular_is_ordered`: Booleano (relevante para premios por posición exacta).
   - **Tambor Adicional / Power Balls**:
     - `additional_balls_to_draw`: Entero (0 si no aplica, 2 en Power Lotto, 1 en Powerball).
     - `additional_pool_min` / `additional_pool_max`: Rango de tambor secundario (ej. 1 a 12).
     - `additional_allow_duplicates`: Booleano.
   - **Multiplicadores / Reglas Especiales**:
     - `has_multiplier`: Booleano.
     - `multiplier_options`: JSONB con lista de multiplicadores posibles (ej. `[2, 3, 4, 5, 10]`).

3. **Entidad `Draw` (Polimórfico)**:
   - `id`: PK.
   - `game_id`: FK `games.id` (Indexado compuesto con `draw_date` y `draw_number`).
   - `draw_number`: Número oficial del sorteo dentro de ese juego.
   - `draw_date`: Fecha ISO (`YYYY-MM-DD`).
   - `draw_time`: Hora local del sorteo.
   - `regular_numbers`: Array de enteros (`INTEGER[]` en PostgreSQL o JSONB) normalizado y validado según `GameConfig`.
   - `additional_numbers`: Array de enteros (`INTEGER[]` o JSONB).
   - `multiplier`: Entero/Float opcional.
   - `computed_metrics`: JSONB con sumas, paridad, altos/bajos y métricas precalculadas.

### 4.2. Motor Algorítmico Agnóstico y Parametrizado
El motor analítico (`GaussService`, `WheelService`, `CombinatoricsService`) deja de depender de constantes $38$ y $6$:
- **Distribución Normal de Sumas**:
  Para un juego con tambor regular sin reposición de parámetros $(N, K)$:
  $$E[S] = K \cdot \frac{N + 1}{2}$$
  $$\sigma^2 = K \cdot \frac{(N - K)(N + 1)}{12}$$
  $$\text{Rango Óptimo } \pm 1\sigma = [E[S] - \sigma, E[S] + \sigma]$$
  Para juegos con reposición (Pick 3, Quiniela $3/100$):
  $$E[S] = K \cdot \frac{N + \text{min}}{2}, \quad \sigma^2 = K \cdot \frac{(N - \text{min} + 1)^2 - 1}{12}$$
- **Sistemas Reducidos (Wheels / Covering Designs)**:
  - Generador combinatorio parametrizado por $(v, k, t, m)$ donde $v = N_{\text{seleccionados}}$, $k = K_{\text{boleto}}$, $t = \text{garantía deseada}$, $m = \text{aciertos condicionales}$.
  - Soporte de plantillas de ruedas reducidas cargadas dinámicamente según la familia de juego.

### 4.3. Ingesta Modular: Strategy Pattern
- Interfaz base abstracta: `BaseIngestionStrategy` con contrato `async def fetch_draws(from_date, to_date) -> list[RawDrawPayload]` y `async def parse_and_validate(raw) -> NormalizedDrawDTO`.
- Implementaciones concretas desacopladas:
  - `LotekaScraperStrategy` (WordPress AJAX con nonce).
  - `LeidsaScraperStrategy` (Portal oficial Leidsa / APIs públicas).
  - `LoteriaNacionalStrategy` (Boletines Lotería Nacional Dominicana).
  - `UniversalLotteryApiStrategy` (APIs de sindicatos y loterías internacionales).
- Gestor `IngestionOrchestrator`: Lee la configuración activa de `games`, instancia la estrategia correspondiente vía registry/factory y procesa sin acoplar el núcleo del sistema a las caídas de una web específica.

---

## 5. Hoja de Ruta de Remediación Técnica (Hacia Etapa S - Sistema)

1. **Persistencia y Modelado Multijuego**:
   - Transicionar de SQLite a PostgreSQL con pooling asíncrono (`asyncpg`).
   - Crear el árbol de migraciones versionadas con Alembic.
   - Desplegar el modelo polimórfico `Game`, `GameConfig`, `Draw`, `GameRule`.
2. **Refactorización del Motor Analítico**:
   - Convertir funciones estadísticas fijas (Gauss, ruedas, paridad) en métodos parametrizados por `GameConfig`.
   - Implementar tests unitarios paramétricos que certifiquen el cálculo correcto para: Power Lotto (6/38), Loto Clásico (6/38), Quiniela (3/100), Powerball (5/69 + 1/26).
3. **Infraestructura de Ingesta Modular**:
   - Implementar el patrón `Strategy` para conectores de consorcios de loterías.
   - Aislar cada conector con Circuit Breaker, reintentos con backoff exponencial y logs auditables por juego.
4. **Seguridad y Caching**:
   - Rotar y requerir `JWT_SECRET_KEY` vía variable de entorno obligatoria sin fallback por defecto inseguro.
   - Configurar CORS dinámico admitiendo el dominio `juegocontrol.com`.
   - Implementar caché Redis en endpoints analíticos de alta intensidad particionados por `game_slug`.