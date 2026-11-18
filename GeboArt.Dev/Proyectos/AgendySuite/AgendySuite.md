# AgendySuite — Ficha del Proyecto y Memoria Operativa

- **Cliente / Proyecto**: AgendySuite
- **Tipo**: Software SaaS / API Backend en Go + Frontend Next.js
- **Infraestructura**: cPanel (CloudLinux / Apache Reverse Proxy + PostgreSQL)
- **Metodología Activa**: RESPIRA® (Etapa R — Revelación en curso)
- **Fecha de Actualización**: 2026-11-18

---

## 📂 Índice de Documentación y Artefactos

### Etapa R — Revelación (Auditorías de Infraestructura y Backend)
- [[Revelacion/Auditoria-Arquitectura-cPanel.md|Auditoría de Arquitectura para cPanel]]: Dictamen técnico de despliegue, modo Daemon Go + Apache Reverse Proxy, límites LVE y semáforos 4x4.
- [[Revelacion/Auditoria-Backend-cPanel.md|Auditoría Backend: Estabilidad, Rendimiento y Seguridad]]: Causa raíz de fallo de DB en puerto 5433, optimización de `pgxpool`, timeouts HTTP, Graceful Shutdown y mitigación de sesiones JWT efímeras.

---

## 🚦 Semáforo de Estado General
| Dimensión | Estado | Observación |
| :--- | :---: | :--- |
| **Conectividad DB** | 🔴 ROJO | Incompatibilidad de puerto 5433 y superusuario en cPanel. Solución: `STARTUP_ENVIRONMENT=REMOTO` y puerto 5432. |
| **Estabilidad de Sesiones** | 🔴 ROJO | `JwtSecret` generado con `crypto/rand` en cada arranque expulsa a los usuarios al reiniciarse el proceso. |
| **Rendimiento Servidor HTTP** | 🟡 AMARILLO | Ausencia de timeouts en `http.Server` expone a Slowloris y agotamiento de procesos LVE. |
| **Concurrencia DB** | 🟡 AMARILLO | `pgxpool` sin límites configurados satura conexiones de PostgreSQL en cPanel. |
| **Arquitectura de Despliegue** | 🟢 VERDE | Binario estático Linux (`CGO_ENABLED=0`, `-ldflags="-s -w"`, 24.5 MB) y proxy reverso en Apache. |
