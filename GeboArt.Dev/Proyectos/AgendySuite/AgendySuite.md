# AgendySuite — Ficha del Proyecto y Memoria Operativa

- **Cliente / Proyecto**: AgendySuite
- **Tipo**: Software SaaS / API Backend en Go + Frontend Next.js
- **Infraestructura**: cPanel (CloudLinux / Apache Reverse Proxy + PostgreSQL)
- **Metodología Activa**: RESPIRA® (Etapa I — Remediación y Hardening Completados)
- **Fecha de Actualización**: 2026-11-24

---

## 📂 Índice de Documentación y Artefactos

### Especificaciones Funcionales (Specs)
- [[Specs/Spec - clientes-tipo-y-contacto-principal.md|Spec - Diferenciación de Tipo de Cliente (Persona Física vs Empresa) y Persistencia de Contacto Principal]]
- [[Specs/Spec - notas-observaciones-por-item.md|Spec - Notas y Observaciones por Ítem en Cotizaciones y Facturas]]
- [[Specs/Spec - porcentaje-descuento-y-footer-elegante.md|Spec - Porcentaje de Descuento Efectivo y Footer Elegante en Cotizaciones y Facturas]]

### Etapa R — Revelación (Auditorías de Infraestructura y Backend)
- [[Revelacion/Auditoria-Arquitectura-cPanel.md|Auditoría de Arquitectura para cPanel]]: Dictamen técnico de despliegue, modo Daemon Go + Apache Reverse Proxy, límites LVE y semáforos 4x4.
- [[Revelacion/Auditoria-Backend-cPanel.md|Auditoría Backend: Estabilidad, Rendimiento y Seguridad]]: Causa raíz de fallo de DB en puerto 5433, optimización de `pgxpool`, timeouts HTTP, Graceful Shutdown y mitigación de sesiones JWT efímeras.

### Etapa I — Implementación y Correcciones Críticas
- [[Implementacion/Reporte-Implementacion-cPanel.md|Reporte de Implementación y Hardening cPanel]]: Detalle de cambios de código en `db.go`, `jwt.go`, `main.go`, `deploy-cpanel.ps1` y suite de pruebas unitarias 100% aprobadas.
- **Remediación de Flujo de Autenticación (Doble Login en Producción)**:
  - Eliminación de condición de carrera en `LoginPage`: Consumo directo del payload de usuario e hidratación síncrona en `AuthContext`.
  - Sustitución de recargas forzadas de documento (`window.location.replace`) por navegación SPA cliente (`router.replace("/")`).
  - Blindaje en backend `auth.go`: `Secure=true`, `SameSite=Lax` en cPanel y encabezados `Cache-Control: no-store` en endpoint `/auth/me`.

---

## 🚦 Semáforo de Estado General
| Dimensión | Estado | Observación |
| :--- | :---: | :--- |
| **Autenticación y Sesiones** | 🟢 VERDE | Resuelto el problema del doble login; hidratación de sesión inmediata en el primer intento. |
| **Conectividad DB** | 🟢 VERDE | Bypass de superusuario en modo REMOTO, pool configurado con límites (`MaxConns: 15`, `HealthCheck: 1m`). |
| **Estabilidad de Sesiones** | 🟢 VERDE | `JwtSecret` persistente con fallback determinista; fin a la expulsión masiva de usuarios en reinicios. |
| **Rendimiento Servidor HTTP** | 🟢 VERDE | `&http.Server{}` con timeouts estrictos contra Slowloris y mitigación de agotamiento de procesos LVE. |
| **Apagado Limpio (Shutdown)** | 🟢 VERDE | Captura de `SIGINT`/`SIGTERM` con ventana de 15s y cierre de pool SQL; `pkill -15` en script cPanel. |
| **Compilación y Build cPanel** | 🟢 VERDE | Standalone Next.js y binario Go estático de 24.5 MB compilando sin advertencias ni errores. |

- [[Revelacion/Revelacion - Auditoria tecnica cPanel y portabilidad]] - auditoria backend/infra y portabilidad (2026-11-21)
- [[Revelacion/Revelacion - Hosting gratuito produccion]] - decision de hosting gratuito para produccion y pipeline de promocion aprobada (2026-11-21, architect)
- Indice del proyecto: [[Proyectos/AgendySuite/Inicio]]

- [[Specs/Spec - estructura-totales-documentos|Estructura de totales de documentos (2026-11-25)]]

- [[UX/UX - estructura-totales-documentos|UX de totales de documentos (2026-11-25)]]

- [[ADR/ADR 011 - estructura-totales-documentos|ADR 011 - Estructura de totales]]

- [[QA/QA - estructura-totales-documentos]]

- [[Review/Review - estructura-totales-documentos]]

- [[Specs/Spec - fecha-emision-inmutable-y-clonacion-cotizaciones|Spec - Fecha de Emisión Inmutable y Clonación de Cotizaciones (2026-11-25)]]
