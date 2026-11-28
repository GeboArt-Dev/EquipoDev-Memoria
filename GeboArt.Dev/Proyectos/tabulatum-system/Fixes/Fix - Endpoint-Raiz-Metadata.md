---
tags: [tabulatum-system, fix]
tipo: fix-report
proyecto: tabulatum-system
feature: Endpoint-Raiz-Metadata
fecha: 2026-11-27
referencia: "[[tabulatum-system]]"
estado: RESUELTO
veredicto: APROBADO
---

# Fix Report - Endpoint Raíz HTTP y Metadatos de Sistema en Axum

- **Proyecto**: [[tabulatum-system]]
- **Tipo de Intervención**: Hotfix / Remediación Rápida (`/devfix`)
- **Componentes Afectados**: `src/lib.rs`, `tests/root_endpoint_test.rs`
- **Revisores / Evaluadores**: QA Engineer (`qa-engineer`), Code Reviewer (`code-reviewer`)
- **Fecha**: 2026-11-27
- **Veredicto**: **LISTO PARA MERGE (APROBADO)**

---

## 1. Causa Raíz (Root Cause Analysis - RCA)

Al realizar peticiones HTTP a la raíz del servicio (`http://localhost:8080/`), Axum respondía con `HTTP 404 Not Found` con cuerpo vacío debido a la inexistencia de un manejador de ruta asignado a `/`.

### Factores Críticos Identificados:
1. **Ausencia de ruta raíz (`GET /`)**: En `src/lib.rs:create_app`, el enrutador de Axum exponía `/health` y los prefijos anidados `/api/v1/auth`, `/api/v1/telemetry` y `/api/v1/admin`, pero carecía de una definición para `/`.
2. **Falta de metadatos del servicio**: Los clientes, orquestadores y desarrolladores no contaban con un punto de entrada informativo para inspeccionar versión de release, estado operativo y enlaces a probes de salud (`/health`) o documentación.

---

## 2. Parche Aplicado (Solución Técnica)

### Registro de Ruta Raíz en `src/lib.rs`
Se incorporó el manejador asíncrono para `GET /` devolviendo `Json` con los metadatos esenciales del servicio resueltos en tiempo de compilación y ejecución:

```rust
Router::new()
    .route(
        "/",
        get(|| async {
            Json(json!({
                "name": "Tabulatum System",
                "version": env!("CARGO_PKG_VERSION"),
                "status": "running",
                "health": "/health",
                "documentation": "/docs"
            }))
        }),
    )
    .route(
        "/health",
        get(|| async {
            Json(json!({ "system": "Tabulatum System", "status": "running" }))
        }),
    )
    // ... rutas anidadas
```

- **Inyección dinámica de versión**: Se utiliza la macro `env!("CARGO_PKG_VERSION")`, garantizando sincronización automática con `Cargo.toml`.
- **Preservación de `/health`**: El probe de salud para monitores de infraestructura se mantuvo intacto.

---

## 3. Test de Regresión Automatizado

Se incorporó la suite de pruebas de integración `tests/root_endpoint_test.rs` con 2 pruebas deterministas:

```rust
#[tokio::test]
async fn test_root_endpoint_returns_200_ok_with_system_metadata() {
    let (cfg, pool) = common::setup_test_db().await;
    let (log_tx, _log_rx) = mpsc::channel(100);
    let app = create_app(&cfg, pool.clone(), log_tx.clone());

    let req = Request::builder()
        .method("GET")
        .uri("/")
        .body(Body::empty())
        .unwrap();

    let res = app.clone().oneshot(req).await.unwrap();

    assert_eq!(res.status(), StatusCode::OK);
    assert_eq!(
        res.headers().get("content-type").unwrap(),
        "application/json"
    );

    let bytes = res.into_body().collect().await.unwrap().to_bytes();
    let body: Value = serde_json::from_slice(&bytes).unwrap();

    assert_eq!(body["name"], "Tabulatum System");
    assert_eq!(body["version"], env!("CARGO_PKG_VERSION"));
    assert_eq!(body["status"], "running");
    assert_eq!(body["health"], "/health");
    assert_eq!(body["documentation"], "/docs");
}

#[tokio::test]
async fn test_health_endpoint_still_operational() {
    let (cfg, pool) = common::setup_test_db().await;
    let (log_tx, _log_rx) = mpsc::channel(100);
    let app = create_app(&cfg, pool.clone(), log_tx.clone());

    let req = Request::builder()
        .method("GET")
        .uri("/health")
        .body(Body::empty())
        .unwrap();

    let res = app.clone().oneshot(req).await.unwrap();

    assert_eq!(res.status(), StatusCode::OK);

    let bytes = res.into_body().collect().await.unwrap().to_bytes();
    let body: Value = serde_json::from_slice(&bytes).unwrap();

    assert_eq!(body["system"], "Tabulatum System");
    assert_eq!(body["status"], "running");
}
```

---

## 4. Verificación de No-Regresión y Cobertura

La ejecución integral de `cargo test` confirmó el correcto funcionamiento de toda la suite de pruebas del proyecto:

| Suite | Tests | Resultado |
| :--- | :---: | :---: |
| `tests/admin_auth_test.rs` | 4/4 | **PASSED** |
| `tests/graceful_shutdown_test.rs` | 1/1 | **PASSED** |
| `tests/port_collision_regression_test.rs` | 1/1 | **PASSED** |
| `tests/rate_limiting_test.rs` | 2/2 | **PASSED** |
| `tests/root_endpoint_test.rs` | 2/2 | **PASSED** |
| `tests/token_lifecycle_test.rs` | 3/3 | **PASSED** |
| **Total General** | **13/13** | **100% ÉXITO** |

---

## 5. Veredicto Final de Code Review

- **Hallazgos Bloqueantes**: 0 hallazgos bloqueantes detectados.
- **Seguridad y Rendimiento**: Handler asíncrono en memoria sin I/O bloqueante, sin dependencias externas ni accesos a base de datos innecesarios, sin exposición de secretos ni vectores de inyección.
- **Veredicto**: **LISTO PARA MERGE**
