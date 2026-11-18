# AgendySuite — Ficha del Proyecto y Memoria Operativa

- **Cliente / Proyecto**: AgendySuite
- **Tipo**: Software SaaS / API Backend en Go + Frontend Next.js
- **Infraestructura**: cPanel (CloudLinux / Apache Reverse Proxy + PostgreSQL)
- **Metodología Activa**: RESPIRA® (Etapa I — Implementación Completada)
- **Fecha de Actualización**: 2026-11-18

---

## 📂 Índice de Documentación y Artefactos

### Etapa R — Revelación (Auditorías de Infraestructura y Backend)
- [[Revelacion/Auditoria-Arquitectura-cPanel.md|Auditoría de Arquitectura para cPanel]]: Dictamen técnico de despliegue, modo Daemon Go + Apache Reverse Proxy, límites LVE y semáforos 4x4.
- [[Revelacion/Auditoria-Backend-cPanel.md|Auditoría Backend: Estabilidad, Rendimiento y Seguridad]]: Causa raíz de fallo de DB en puerto 5433, optimización de `pgxpool`, timeouts HTTP, Graceful Shutdown y mitigación de sesiones JWT efímeras.

### Etapa I — Implementación
- [[Implementacion/Reporte-Implementacion-cPanel.md|Reporte de Implementación y Hardening cPanel]]: Detalle de cambios de código en `db.go`, `jwt.go`, `main.go`, `deploy-cpanel.ps1` y suite de pruebas unitarias 100% aprobadas.

---

## 🚦 Semáforo de Estado General
| Dimensión | Estado | Observación |
| :--- | :---: | :--- |
| **Conectividad DB** | 🟢 VERDE | Bypass de superusuario en modo REMOTO, pool configurado con límites (`MaxConns: 15`, `HealthCheck: 1m`). |
| **Estabilidad de Sesiones** | 🟢 VERDE | `JwtSecret` persistente con fallback determinista; fin a la expulsión masiva de usuarios en reinicios. |
| **Rendimiento Servidor HTTP** | 🟢 VERDE | `&http.Server{}` con timeouts estrictos contra Slowloris y mitigación de agotamiento de procesos LVE. |
| **Apagado Limpio (Shutdown)** | 🟢 VERDE | Captura de `SIGINT`/`SIGTERM` con ventana de 15s y cierre de pool SQL; `pkill -15` en script cPanel. |
| **Trazabilidad IP** | 🟢 VERDE | `middleware.RealIP` activo en router Chi para captura fiel detrás de Apache Reverse Proxy. |
| **Compilación y Empaquetado** | 🟢 VERDE | Binario estático Linux (`CGO_ENABLED=0`, `-ldflags="-s -w"`, 24.5 MB). |
