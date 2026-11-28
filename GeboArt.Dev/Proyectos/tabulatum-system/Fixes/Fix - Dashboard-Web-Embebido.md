---
tags: [tabulatum-system, fix]
tipo: fix-report
proyecto: tabulatum-system
feature: Dashboard-Web-Embebido
fecha: 2026-11-27
referencia: "[[tabulatum-system]]"
estado: RESUELTO
veredicto: APROBADO
---

# Fix Report - Dashboard Web Embebido y Negociación de Contenido en Axum

- **Proyecto**: [[tabulatum-system]]
- **Tipo de Intervención**: Hotfix / Remediación Rápida (/devfix)
- **Componentes Afectados**: src/handlers/dashboard.rs, src/lib.rs, src/handlers/mod.rs, 	ests/root_endpoint_test.rs
- **Revisores / Evaluadores**: QA Engineer (qa-engineer), Code Reviewer (code-reviewer)
- **Fecha**: 2026-11-27
- **Veredicto**: **LISTO PARA MERGE (APROBADO)**

---

## 1. Causa Raíz (Root Cause Analysis - RCA)

Al acceder desde un navegador web a la dirección raíz (http://localhost:8080/), el sistema únicamente retornaba una respuesta en texto plano JSON ({"documentation":"/docs","health":"/health","name":"Tabulatum System","status":"running","version":"0.1.0"}).

### Factores Críticos Identificados:
1. **Falta de Frontend / Interfaz de Usuario**: El sistema carecía de una interfaz gráfica moderna embebida para inspección operativa visual y documentación rápida desde el navegador.
2. **Ausencia de Negociación de Contenido (Content Negotiation)**: La ruta GET / no evaluaba las cabeceras HTTP Accept, forzando siempre la entrega de JSON sin distinguir entre clientes programáticos de API y usuarios finales navegando en un cliente web interactivo.
3. **Violación de Estándares Visuales Institucionales**: La ausencia de maquetación Bento Grid y componentes visuales contravenía la directriz de experiencia de usuario y visualización estructurada de estado.

---

## 2. Parche Aplicado (Solución Técnica)

### Implementación del Módulo src/handlers/dashboard.rs
Se diseñó un Dashboard web autocontenido con cero dependencias externas de runtime (HV-FE-001), arquitectura CSS Bento Grid de 12 columnas, modo oscuro de alta fidelidad, iconografía SVG vectorial inline y tipografía responsive:
- **Zero-Dependency Runtime**: No requiere assets estáticos externos ni empaquetadores JS pesados.
- **Seguridad Inviolable (XSS Prevention)**: No se interpola input dinámico de usuarios; el único parámetro inyectado es la macro estática de compilación env!("CARGO_PKG_VERSION").
- **Accesibilidad WCAG 2.1 AA**: Ratio de contraste de texto #f8fafc sobre fondo base #090d16 superior a 14:1 (excediendo el estándar 4.5:1). Semántica limpia (header, main, code, ooter).

### Negociación de Contenido HTTP (Content Negotiation)
Se implementaron los manejadores oot_handler y docs_handler con discriminación de cabecera Accept:
- Si Accept incluye 	ext/html (navegadores modernos como Chrome, Firefox, Edge, Safari), sirve la interfaz HTML interactiva con Content-Type: text/html; charset=utf-8.
- Si Accept indica pplication/json o es una petición de API / cURL genérica, mantiene intacto el contrato JSON con metadatos del sistema y la matriz de endpoints en /docs.

`ust
pub async fn root_handler(headers: HeaderMap) -> Response {
    let accepts_html = headers
        .get(ACCEPT)
        .and_then(|val| val.to_str().ok())
        .map(|s| s.contains("text/html"))
        .unwrap_or(false);

    if accepts_html {
        Html(render_dashboard_html()).into_response()
    } else {
        Json(json!({
            "name": "Tabulatum System",
            "version": env!("CARGO_PKG_VERSION"),
            "status": "running",
            "health": "/health",
            "documentation": "/docs"
        }))
        .into_response()
    }
}
`

### Integración en el Router Principal (src/lib.rs)
Se conectaron las rutas a nivel raíz y documentación en create_app:
`ust
Router::new()
    .route("/", get(root_handler))
    .route("/docs", get(docs_handler))
    .route("/health", get(|| async { ... }))
`

---

## 3. Test de Regresión Automatizado

En 	ests/root_endpoint_test.rs se implementaron 7 pruebas unitarias y de integración end-to-end con 	ower::ServiceExt::oneshot:
1. 	est_root_endpoint_returns_200_ok_with_system_metadata: Verifica que peticiones estándar mantengan el payload JSON original.
2. 	est_root_endpoint_with_explicit_accept_json_returns_json: Valida Accept: application/json devolviendo JSON con Content-Type exacto.
3. 	est_root_endpoint_with_accept_html_returns_dashboard_html: Comprueba que Accept: text/html renderice el Dashboard Bento Grid con indicadores críticos (ONLINE, OPERATIONAL, /health, /docs, contratos de API).
4. 	est_root_endpoint_with_browser_navigation_accept_header_returns_html: Evalúa la cabecera real de negociación de navegadores (	ext/html,application/xhtml+xml,...;q=0.9,*/*;q=0.8).
5. 	est_docs_endpoint_with_accept_html_returns_dashboard_html: Verifica el acceso web a /docs.
6. 	est_docs_endpoint_with_accept_json_returns_documentation_matrix: Valida que los clientes de API sigan recibiendo el esquema JSON completo de contratos.
7. 	est_health_endpoint_still_operational: Garantiza la no-regresión del probe /health.

---

## 4. Verificación de No-Regresión y Auditoría de Seguridad

- **Suite de Pruebas Total**: 18 tests automatizados ejecutados (cargo test), 18 superados (100% verde, 0 fallos).
  - 4 tests de Autenticación y Autorización RBAC (	ests/admin_auth_test.rs).
  - 1 test de Graceful Shutdown con drenado asíncrono (	ests/graceful_shutdown_test.rs).
  - 1 test de Detección de Colisión de Puertos (	ests/port_collision_regression_test.rs).
  - 2 tests de Rate Limiting por IP / API Key (	ests/rate_limiting_test.rs).
  - 7 tests de Content Negotiation y Dashboard Web (	ests/root_endpoint_test.rs).
  - 3 tests de Ciclo de Vida de Tokens y Detección de Reuso (	ests/token_lifecycle_test.rs).
- **Seguridad**:
  - Sin dependencias de terceros en tiempo de ejecución para el frontend (cero vulnerabilidades de cadena de suministro).
  - Ninguna inyección dinámica de inputs de usuario en templates HTML.
  - Compatibilidad total y preservación de contratos con endpoints móviles y backend.

---

## 5. Veredicto Final

**APROBADO - LISTO PARA MERGE**
