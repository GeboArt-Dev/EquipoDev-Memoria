---
tags: [CheckIn, devfix, revision-codigo, seguridad]
tipo: fix
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-08
---

# Fix - Remediación y Auditoría: Pantalla "Emparejar Dispositivo" (/pair)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Referencia de Especificación: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - gestion-dispositivos-y-onboarding-qr|Spec - Gestión de Dispositivos y Onboarding QR de Fricción Cero]]  
Decisión de Arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica|ADR 013 - Gestión de Dispositivos, Onboarding por QR e Invitación Mágica]]  
Certificación de Calidad: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-emparejar-dispositivo|QA - Validación No-Regresión /devfix (/pair)]]  
Fecha de Auditoría: 2026-11-08  
Responsable: Code Reviewer  
Veredicto Final: **LISTO PARA MERGE (APROBADO)**

---

## 1. Resumen Ejecutivo del Fix y Causa Raíz (RCA)

Se ejecutó la auditoría de código, seguridad y estándares de ingeniería sobre la solución técnica del flujo `/devfix` para la pantalla `/pair`:

1. **RCA 1 (Bloqueo de Scripts en Dispositivos LAN por Next.js 16)**:
   - Next.js 16 restringe la entrega de chunks estáticos de React y HMR cuando la petición proviene de un host distinto a `localhost` en desarrollo.
   - **Solución implementada**: `getLocalDevOrigins()` en `next.config.ts` inspecciona `os.networkInterfaces()` e incluye de forma determinista únicamente las IPs IPv4 no internas activas del servidor (ej. `10.0.9.3`), permitiendo que terminales físicas descarguen los bundles cliente sin exponer dominios externos ni usar comodines inseguros.
2. **RCA 2 (Reactividad de Token y Cumplimiento Estricto de Hooks en React 19)**:
   - Se corrigió la sincronización del estado en `src/app/pair/pair-client.tsx`. Cuando el token viene pre-resuelto por el Server Component en `resolvedInitial`, no se vuelve a invocar `setToken` sincrónicamente dentro de `useEffect`, erradicando la violación `react-hooks/set-state-in-effect`. Si el componente se carga sin token inicial, la recuperación diferida desde `URLSearchParams` o `sessionStorage` se procesa de forma segura mediante `queueMicrotask`.
3. **RCA 3 (Accesibilidad y Soporte de Teclado con Enter)**:
   - Se añadieron manejadores `onKeyDown` con captura de `Enter` y `e.preventDefault()` en los campos `kiosk-name`, `manual-token-input`, `employee-code`, `employee-pin` y `device-name`, permitiendo el envío ágil desde teclados físicos y la acción "Ir/Go" de teclados táctiles móviles.

---

## 2. Archivos Auditados y Análisis de Seguridad

| Archivo | Tipo de Cambio | Auditoría de Seguridad y Estándares | Estado |
|---|---|---|:---:|
| `next.config.ts` | Configuración | Inspección segura de interfaces del sistema operativo sin evaluación dinámica arbitraria. Headers de seguridad (`HSTS`, `X-Content-Type-Options`, `X-Frame-Options`, `Permissions-Policy` restrictivo) preservados intactos. | **APROBADO** |
| `src/app/pair/pair-client.tsx` | Componente Cliente | Sanitización y `trim()` en todos los campos antes de invocaciones a `/api/devices/pair`. Protección contra hidratación inconsistente, cero envíos GET nativos accidentales (`type="button"` explícito) y cumplimiento estricto de React 19 / ESLint 9. | **APROBADO** |
| `src/app/pair/pair-page.test.tsx` | Pruebas de Regresión | Cobertura explícita de `allowedDevOrigins`, accesibilidad de etiquetas semánticas (`<label htmlFor>`), roles `tablist`/`tab` y soporte de interacción con Enter. | **APROBADO** |
| `README.md` | Documentación | Actualización técnica concisa reflejando el soporte LAN y la interacción por teclado. | **APROBADO** |

---

## 3. Matriz de Cumplimiento Técnico

- **Seguridad OWASP Top 10**: Cero secretos expuestos, sin inyección ni cross-site scripting (XSS), validación de orígenes sin comodines y blindaje contra CSRF/manipulación mediante tokens de un solo uso con TTL de 120s (ADR 013).
- **Accesibilidad WCAG 2.1 AA**: Todos los inputs cuentan con su `<label>` asociado mediante atributo `for`/`id`. Indicadores de foco visibles (`focus-visible:outline-ring`) y roles accesibles.
- **Tipado TypeScript**: `npx tsc --noEmit` ejecutado con 0 errores.
- **Análisis Estático (Linter)**: `npm run lint` ejecutado con código de salida 0 (0 errores).
- **Suite de Pruebas**: 88/88 suites pasando (1,507 tests aprobados).
- **Compilación de Producción**: `npm run build` ejecutado exitosamente con Turbopack (35 rutas optimizadas).

---

## 4. Veredicto Final

# **LISTO PARA MERGE**

El parche satisface con rigor los contratos del ADR 013, los estándares de seguridad y las directrices de estabilidad de plataforma sin observaciones bloqueantes pendientes.
