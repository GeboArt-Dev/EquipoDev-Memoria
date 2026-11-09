---
tipo: diagnostico-tecnico
proyecto: CheckIn
estado: preliminar
fecha: 2026-11-07
tags: [checkin, revelacion, arquitectura]
---
# Diagnóstico técnico de CheckIn

## Estatus

Amarillo: base funcional amplia documentada y código presente, con entrega pendiente de validación actual. Versión package.json 0.1.0. Inspección local del 2026-11-07; no certificado de producción.

| Eje | Semáforo | Evidencia y límite |
|---|---|---|
| Stack y arquitectura | Amarillo | Next 16.4.0, React 19.3.0, Prisma 6.19.3 y dominio puro; esquema multiempresa, módulos asistencia/turnos/pre-nómina/reportes/configuración. árbol con cambios previos sin consolidar; no validada la aplicación actual de migraciones. |
| UX y usabilidad | Amarillo | Sistema de diseño y specs/UX completos para módulos; QA histórico contiene capturas referidas fuera del repositorio. Sin navegación real o validación visual actual. |
| Calidad y seguridad | Amarillo | CI define generate — typegen — tipos — lint — tests — build. Sesión con cookie httpOnly, secure en producción, sameSite lax y comprobación de roles servidor. No auditoría exhaustiva de aislamiento ni verificación de revocación. |
| Rendimiento y escalabilidad | Amarillo | Arquitectura de despliegue documentada en Netlify/Supabase; sin medición p95/5xx ni carga contra entorno representativo en esta sesión. |

## Hallazgos sustentados

1. src/app/api/punches/route.ts:38 mantiene TODO para verificación facial y almacenamiento de selfie. El README histórico anuncia selfie en su apertura. Alinear las promesas al alcance real antes de presentar el producto como validado.
2. README histórico presenta política de previews contradictoria: al inicio son manuales, al final cada PR crea preview. Resolver con el workflow vigente al actualizar la documentación, manteniendo separado el historial.
3. CLAUDE histórico explica que el filtro companyId de aplicación es la barrera de aislamiento, porque el rol dueño no está protegido por las políticas RLS. Debe validarse con casos cruzados de tenant, rol y sucursal; inspeccionar requireRole por sí solo no garantiza ese aislamiento.
4. Evidencia histórica QA configuración (2026-10-19) declara 71 archivos/1,409 pruebas y build exitoso; nómina (2026-10-16), 56 archivos/1,142 pruebas. Son afirmaciones documentales preservadas, no resultados reproducidos hoy. No confundir aprobación histórica con aceptación del árbol actual.
5. Referencias de requisitos y capturas fuera del repositorio no recuperadas. Se registraron en evidencia de migración para reconstruir trazabilidad.

## Mejoras recomendadas

P0: reproducir y corregir hallazgos de sincronización offline y agregación temporal identificados por data-analyst, con pruebas de regresión. Validar tenant/rol, cierre concurrente y exportaciones contra base local representativa antes de liberar.
P1: acordar una línea base de entrega del árbol actual; ejecutar CI local completo para una versión candidata y separar tests puros/mocks de pruebas reales de persistencia. Recuperar decisiones y capturas faltantes; unificar promesa de selfie y política de despliegue.
P2: definir observabilidad operativa mínima (fallos de sincronización, rechazos por causa, latencia y errores por módulo) y presupuestos medidos. No exigir herramientas publicitarias para resolver telemetría del producto.

No se cambiaron fuentes ni se probaron cálculos legales/bancarios. La aceptación contable y del formato bancario real requiere validación de sus responsables; este informe no certifica cumplimiento.
