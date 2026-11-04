---
tipo: spec
proyecto: Smart Logic Solutions (SLS)
estado: vigente
fecha: 2026-11-02
tags: [geboart-dev, sls, spec, roadmap, operaciones]
---

# Hoja de Ruta y Plan Operativo de Modernización: SLS

**Cliente:** Smart Logic Solutions (SLS)  
**Objetivo Estratégico:** Optimización del ciclo logístico de 3 horas, automatización conversacional vía Meta WhatsApp API, precisión contable en liquidación de mensajeros y portal autogestionado B2B.

---

## 1. Plan de Fases y Estado

```
┌────────────────────────────────────────────────────────┐
│ [FASE 0] Setup Meta Business Platform & Backend API     │ ──► [90% COMPLETADO] (Falta credenciales prod #11)
└────────────────────────────────────────────────────────┘
                           │
                           ▼
┌────────────────────────────────────────────────────────┐
│ [FASE 1] Estabilización Core, DB & Sincronización      │ ──► [EN CURSO] (#16 Quick-Win, #2 Sync Maya/Kelor)
└────────────────────────────────────────────────────────┘
                           │
                           ▼
┌────────────────────────────────────────────────────────┐
│ [FASE 2] Lógica de Zonas, Asignación Masiva y Tarifas  │ ──► [BLOQUEADO] (#14 Falta Stored Procedure, #1)
└────────────────────────────────────────────────────────┘
                           │
                           ▼
┌────────────────────────────────────────────────────────┐
│ [FASE 3] Árbol Conversacional WhatsApp & Ubicación GPS │ ──► [PLANIFICADO]
└────────────────────────────────────────────────────────┘
                           │
                           ▼
┌────────────────────────────────────────────────────────┐
│ [FASE 4] Portal Web B2B Clientes (Next.js / OTP #15)   │ ──► [PLANIFICADO]
└────────────────────────────────────────────────────────┘
                           │
                           ▼
┌────────────────────────────────────────────────────────┐
│ [FASE 5] Conciliación Financiera & Antiduplicados (#13)│ ──► [PLANIFICADO]
└────────────────────────────────────────────────────────┘
```

---

## 2. Asignación de Roles y Gobernanza

- **Operations Director (COO):** Coordinación general, triage de issues, priorización y control del SLA.
- **Frontend Dev:** Resolución inmediata de Issue #16 en `Home_Empresas.js` (vista previa de etiquetas).
- **Backend Dev:** Remediación de Issue #2 en `CD_Factuacion_Sincronizacion.cs` y soporte a Issue #11.
- **Data / Database Engineer:** Despliegue de `001_Tablas_Procedimientos_WhatsApp.sql` y creación del SP faltante para Issue #14 (`sp_SLS_Liquidacion_Calcular_Zona_Especial`).
- **QA Engineer:** Verificación de no regresión en la compilación de `KelorMVC.sln` y pruebas de integración sobre los módulos ajustados.
- **CEO (Aprobación Nivel 3):** Autorización para inyectar credenciales de Meta y definición de tarifas de zonas especiales.

[[GeboArt.Dev/Proyectos/SLS/SLS|← Volver al Índice de SLS]]
