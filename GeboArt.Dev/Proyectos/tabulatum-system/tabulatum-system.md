---
tags: [tabulatum-system, indice, arquitectura, documentacion]
tipo: indice
proyecto: tabulatum-system
estado: vigente
version: 1.0.0
fecha: 2026-11-28
actualizado: 2026-11-28
referencia: "[[GeboArt.Dev/Proyectos|GeboArt.Dev — Proyectos]]"
---

# Tabulatum System — Núcleo Centralizado de Autenticación, Membresías y Telemetría

`[Seguro]`: Tabulatum System es la plataforma troncal de microservicios desarrollada en **Rust (Axum 0.7 + Tokio 1.36 + SQLx 0.8 / PostgreSQL)** responsable de proporcionar identidad unificada, control de acceso basado en roles (RBAC), verificación de planes/membresías multi-aplicación e ingesta asíncrona de telemetría de alto rendimiento para el ecosistema de productos y agentes de GeboArt.Dev.

---

## 1. Visión Ejecutiva y Rol en el Ecosistema

Tabulatum System resuelve la fragmentación de accesos y la dispersión operativa de las aplicaciones del portafolio GeboArt.Dev (tales como AgendyDB, Kelor Original Clothing, SLS y el ecosistema TÊTE 360). Actúa como:

1. **Proveedor de Identidad Centralizado (IdP)**: Gestiona usuarios, contraseñas securizadas mediante `Argon2id` con salt criptográfico por usuario y emisión de tokens de sesión dual (Access Token de 15 minutos + Refresh Token criptográfico rotativo de 7 días).
2. **Motor de Licenciamiento y Planes Multi-Tenant**: Valida en tiempo real o mediante claims JWT embebidos si un usuario posee una suscripción activa y vigente a un plan específico dentro de una aplicación cliente (`app_slug`).
3. **Plataforma de Ingesta Asíncrona de Telemetría**: Canaliza logs operativos (`system_logs`) y métricas de salud periódicas (`heartbeats`) mediante buffers concurrentes MPSC en Tokio, persistiendo lotes de hasta 500 registros sin bloquear las rutas HTTP del cliente.
4. **Vigía Automatizado de Estado (Health Monitor)**: Monitorea activamente la flota de aplicaciones conectadas, marcando automáticamente como `offline` a aquellas que no reporten latidos en 2 minutos y expirando membresías cumplidas.

---

## 2. Ficha Técnica del Stack Tecnológico

| Componente | Tecnología / Versión | Propósito Arquitectónico |
| :--- | :--- | :--- |
| **Lenguaje** | Rust (Edición 2021) | Máximo rendimiento, seguridad de memoria sin recolector de basura (GC) y concurrencia determinista. |
| **Framework HTTP** | Axum `0.7` (Tower / Hyper) | Enrutamiento declarativo, middleware modular, bajo overhead y compatibilidad nativa con Tokio. |
| **Runtime Asíncrono** | Tokio `1.36` (features = ["full"]) | Motor asíncrono multi-hilo para gestión de sockets, temporizadores y canales MPSC. |
| **Capa de Persistencia** | SQLx `0.8` (PostgreSQL / tokio-rustls) | Consultas SQL tipadas en compilación, pool de conexiones dinámico (`PgPool`) y migraciones automáticas. |
| **Hash de Credenciales** | Argon2 `0.5` (Argon2id) | Resistencia criptográfica de última generación contra ataques por GPU/ASIC. |
| **Gestión de Identidad** | jsonwebtoken `9.2` + sha2 `0.10` | Firmas HMAC-SHA256 para Access Tokens y almacenamiento de hashes SHA-256 para Refresh Tokens. |
| **Generación Aleatoria** | rand `0.8` (OsRng) + hex `0.4` | Entropía criptográfica del sistema operativo para tokens de refresco opacos de 256 bits. |
| **Concurrencia y Sincronización** | tokio-util `0.7` + tokio::sync::mpsc | Canales MPSC con buffer de 10,000 elementos y `CancellationToken` para graceful shutdown. |
| **Observabilidad y Trazas** | tracing `0.1` + tracing-subscriber `0.3` | Registro estructurado de eventos en consola con filtrado dinámico. |
| **Control de Tráfico** | Tower `0.5` + Middleware Propietario | Rate limiting in-process por IP y por API-Key con algoritmo Token Bucket y auto-purgado. |

---

## 3. Mapa de Navegación del Sistema (Memoria Empresarial Dual)

Toda la documentación técnica, arquitectónica y de aseguramiento de calidad de Tabulatum System se encuentra interconectada en la bóveda de Obsidian:

```mermaid
graph TD
    classDef index fill:#1e1e2e,stroke:#cba6f7,stroke-width:2px,color:#cdd6f4;
    classDef doc fill:#181825,stroke:#89b4fa,stroke-width:2px,color:#cdd6f4;
    classDef spec fill:#181825,stroke:#a6e3a1,stroke-width:2px,color:#cdd6f4;
    classDef adr fill:#181825,stroke:#fab387,stroke-width:2px,color:#cdd6f4;

    INDEX["[[tabulatum-system|Índice Central: Tabulatum System]]"]:::index
    ARQ["[[GeboArt.Dev/Proyectos/tabulatum-system/Arquitectura/Arquitectura-del-Sistema|Documento Maestro de Arquitectura]]"]:::doc
    API["[[GeboArt.Dev/Proyectos/tabulatum-system/Documentacion/Manual-de-Referencia-API|Manual de Referencia de API]]"]:::doc
    SPEC["[[GeboArt.Dev/Proyectos/tabulatum-system/Specs/Spec - Mejoras-del-Sistema|Spec - Mejoras del Sistema]]"]:::spec
    ADR001["[[GeboArt.Dev/Proyectos/tabulatum-system/ADR/ADR 001 - Blindaje-Seguridad-y-Sesiones|ADR 001 - Blindaje de Seguridad, RBAC y Sesiones]]"]:::adr

    INDEX --> ARQ
    INDEX --> API
    INDEX --> SPEC
    INDEX --> ADR001
    ARQ --> API
    ARQ --> ADR001
    API --> ADR001
```

### 3.1. Núcleo Arquitectónico y Especificaciones
- **Arquitectura del Sistema**: [[GeboArt.Dev/Proyectos/tabulatum-system/Arquitectura/Arquitectura-del-Sistema|Arquitectura Integral del Sistema, Concurrencia y Datos]].
- **Catálogo y Contratos de Endpoints**: [[GeboArt.Dev/Proyectos/tabulatum-system/Documentacion/Manual-de-Referencia-API|Manual Técnico de Referencia de API y Endpoints]].
- **Especificaciones de Requisitos (Specs)**:
  - [[GeboArt.Dev/Proyectos/tabulatum-system/Specs/Spec - Mejoras-del-Sistema|Spec - Mejoras del Sistema]] (Historias de Usuario Gherkin, RBAC y Telemetría).
- **Decisiones Arquitectónicas Registradas (ADRs)**:
  - [[GeboArt.Dev/Proyectos/tabulatum-system/ADR/ADR 001 - Blindaje-Seguridad-y-Sesiones|ADR 001 - Blindaje de Seguridad, Control de Acceso RBAC, Sesiones Seguras y Resiliencia de Telemetría]].
- **Nota Histórica de Inicio**: [[GeboArt.Dev/Proyectos/tabulatum-system/Inicio|Tabulatum System — Inicio Histórico]].

---

## 4. Estructura de Directorios del Repositorio

El código fuente local reside en `d:\GeboArt.Dev\tabulatum-system\tabulatum-system`:

```
tabulatum-system/
├── Cargo.toml                          # Dependencias, perfiles y metadatos de Rust
├── .env                                # Variables de entorno locales de configuración
├── migrations/                         # Migraciones SQLx versionadas
│   ├── 20260101000000_init.sql         # Esquema fundacional (apps, users, plans, subs, logs, heartbeats)
│   └── 20261127000001_security_hardening.sql # Soporte RBAC en users y tabla refresh_tokens
├── src/
│   ├── lib.rs                          # Constructor de enrutadores create_app y enlace de red
│   ├── main.rs                         # Punto de entrada binario, pool de BD, workers y graceful shutdown
│   ├── config.rs                       # Carga de variables de entorno (Config::from_env)
│   ├── models.rs                       # Entidades relacionales FromRow y DTOs serde
│   ├── workers.rs                      # Log batch worker (MPSC a BD) y health monitor worker
│   ├── middleware/
│   │   ├── mod.rs                      # Exportación de middlewares
│   │   ├── admin_auth.rs               # Middleware de autorización RBAC (superadmin / X-Admin-Key)
│   │   └── rate_limit.rs               # Limitador de tasa multicapa in-process (IP / API-Key)
│   └── handlers/
│       ├── mod.rs                      # Exportación de manejadores
│       ├── auth.rs                     # Endpoints /login, /refresh, /logout, /verify
│       ├── admin.rs                    # Endpoints /applications, /users, /plans, /subscriptions
│       └── telemetry.rs                # Endpoints /logs, /heartbeat
└── tests/                              # Suite de pruebas de integración con Axum y SQLx
    ├── common/
    │   └── mod.rs                      # Fixtures de base de datos e inicialización estática
    ├── admin_auth_test.rs              # Validación de rechazo 401/403 y aceptación 201 en /admin/*
    ├── token_lifecycle_test.rs         # Ciclo de vida de tokens, rotación, reuso y revocación
    └── rate_limiting_test.rs           # Bloqueo 429 al exceder tasa de intentos en /auth/login
```

---

## 5. Garantías Operativas y Calidad de Código

1. **Doble Factor de Autorización Administrativa**:
   - Acceso interactivo por token Bearer validado contra base de datos asegurando rol `superadmin` y estado `is_active = true`.
   - Acceso automatizado de bootstrapping / DevOps mediante cabecera segura `X-Admin-Key`.
2. **Protección contra Fuga de Sesiones (Family Invalidation)**:
   - Toda rotación de token invalida el token previo. La detección de reutilización anula en cascada toda la familia de tokens asociada a la sesión.
3. **Resiliencia ante Apagado (Zero-Data-Loss)**:
   - El canal Tokio MPSC y el buffer de memoria son drenados exhaustivamente hacia PostgreSQL antes de completar el ciclo de apagado tras una señal `SIGINT` o `SIGTERM`.
4. **Pruebas de Integración Automatizadas**:
   - Cobertura exhaustiva en `tests/` validando autorización RBAC, rotación criptográfica, detección de ataques y limitación de tasa.

---

## 6. Enlaces y Referencias Cruzadas
- [[GeboArt.Dev/Proyectos|Índice General de Proyectos GeboArt.Dev]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/Arquitectura/Arquitectura-del-Sistema|Documento Maestro de Arquitectura]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/Documentacion/Manual-de-Referencia-API|Manual Técnico de Referencia de API]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/ADR/ADR 001 - Blindaje-Seguridad-y-Sesiones|ADR 001 — Blindaje de Seguridad, RBAC y Sesiones]]
- [[GeboArt.Dev/Proyectos/tabulatum-system/Specs/Spec - Mejoras-del-Sistema|Spec — Mejoras del Sistema]]
