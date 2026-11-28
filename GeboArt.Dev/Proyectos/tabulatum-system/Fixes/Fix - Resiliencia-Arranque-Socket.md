---
tags: [tabulatum-system, fix]
tipo: fix-report
proyecto: tabulatum-system
feature: Resiliencia-Arranque-Socket
fecha: 2026-11-27
referencia: "[[tabulatum-system]]"
estado: RESUELTO
veredicto: APROBADO
---

# Fix Report - Resiliencia de Arranque y Control de Colisión de Socket TCP

- **Proyecto**: [[tabulatum-system]]
- **Tipo de Intervención**: Hotfix / Remediación Rápida (`/devfix`)
- **Componentes Afectados**: `src/main.rs`, `src/lib.rs`, `tests/port_collision_regression_test.rs`
- **Revisores / Evaluadores**: QA Engineer (`qa-engineer`), Code Reviewer (`code-reviewer`)
- **Fecha**: 2026-11-27
- **Veredicto**: **LISTO PARA MERGE (APROBADO)**

---

## 1. Causa Raíz (Root Cause Analysis - RCA)

Durante la invocación inicial de `cargo run`, el runtime colapsaba con un pánico descontrolado de Tokio:
`called Result::unwrap() on an Err value: Os { code: 10048, kind: AddrInUse, message: "Solo se permite un uso de cada dirección de socket (protocolo/dirección de red/puerto)" }`

### Factores Críticos Identificados:
1. **Llamada no defensiva `unwrap()`**: En `src/main.rs:59` la vinculación `tokio::net::TcpListener::bind(addr).await.unwrap()` no gestionaba `Result::Err`.
2. **Secuencia de arranque invertida**: Los workers asíncronos (`start_log_batch_worker` y `start_health_monitor_worker`) se instanciaban y despegaban en background **antes** de verificar si el socket TCP estaba disponible. Cuando el bind fallaba, el runtime abortaba de forma abrupta dejando pools de PostgreSQL y tareas de background huérfanas sin drenaje ordenado.
3. **Ausencia de abstracción desacoplada**: No existía una función expuesta en la biblioteca para validar de forma determinista y unitaria la lógica de enlace de red y su respuesta ante `AddrInUse`.

---

## 2. Parche Aplicado (Solución Técnica)

### A. Modularización del Enlace de Socket en `src/lib.rs`
Se implementó `tabulatum_system::bind_listener(port: u16) -> Result<tokio::net::TcpListener, std::io::Error>`, centralizando la creación del listener asíncrono sobre `0.0.0.0` y propagando el `std::io::Error` estructurado.

### B. Inversión del Ciclo de Vida y Manejo Defensivo en `src/main.rs`
- Se movió el intento de enlace de red (`bind_listener`) a la etapa inmediata posterior a las migraciones de base de datos.
- Se eliminó el `unwrap()`, reemplazándolo por coincidencia de patrones `match`:
  - **Ok(listener)**: Se registra log informativo `🚀 Tabulatum System escuchando en http://...` y se procede al despegue de la aplicación.
  - **Err(err)**: Se captura el error específico (`AddrInUse` u otro error de red), se registra con `tracing::error!` brindando orientación accionable (revisar instancia existente o cambiar `SERVER_PORT` en `.env`), y se aborta limpiamente mediante `std::process::exit(1)` con código de salida no cero y sin volcado de pánico.
- Los workers asíncronos de fondo se inician únicamente si el puerto se reservó de forma confirmada.

---

## 3. Test de Regresión Automatizado

Se incorporó una prueba de regresión automatizada determinista en `tests/port_collision_regression_test.rs`:

```rust
use tabulatum_system::bind_listener;

#[tokio::test]
async fn test_bind_listener_detects_port_collision_and_returns_addr_in_use() {
    // 1. Vincular un listener a un puerto efímero dinámico en 0.0.0.0
    let primary_listener = tokio::net::TcpListener::bind("0.0.0.0:0")
        .await
        .expect("Debe ser posible vincular un listener de prueba en un puerto efímero");
    let bound_port = primary_listener
        .local_addr()
        .expect("Debe obtenerse la dirección local")
        .port();

    // 2. Intentar enlazar el mismo puerto mediante la función modular bind_listener
    let second_bind_result = bind_listener(bound_port).await;

    // 3. Validar que retorna Err estructurado sin entrar en pánico ni abortar
    assert!(
        second_bind_result.is_err(),
        "Intentar vincular el mismo puerto activo debe retornar un error Result::Err"
    );

    let err = second_bind_result.unwrap_err();
    assert_eq!(
        err.kind(),
        std::io::ErrorKind::AddrInUse,
        "El tipo de error debe ser AddrInUse cuando el puerto está ocupado"
    );
}
```

---

## 4. Verificación de No-Regresión y Cobertura

La ejecución de la suite completa con `cargo test` validó el 100% de los componentes del sistema sin efectos secundarios ni advertencias de compilación:

| Suite | Tests | Resultado |
| :--- | :---: | :---: |
| `tests/admin_auth_test.rs` | 4/4 | **PASSED** |
| `tests/graceful_shutdown_test.rs` | 1/1 | **PASSED** |
| `tests/port_collision_regression_test.rs` | 1/1 | **PASSED** |
| `tests/rate_limiting_test.rs` | 2/2 | **PASSED** |
| `tests/token_lifecycle_test.rs` | 3/3 | **PASSED** |
| **Total General** | **11/11** | **100% ÉXITO** |

---

## 5. Veredicto Final de Code Review

- **Hallazgos Bloqueantes**: 0 hallazgos bloqueantes detectados.
- **Estándar de Código Rust**: Idiomático, seguro, cero pánicos descontrolados (`unwrap` erradicado en el ciclo de red), liberación limpia de recursos.
- **Veredicto**: **LISTO PARA MERGE**
