---
tipo: memoria-aprendizajes
dominio: "frontend, arquitectura, performance, web-standards"
fecha_actualizacion: 2026-11-18
tags: [memoria, aprendizajes, hipotesis-validadas, baseline, modern-web-guidance]
---

# Aprendizajes y Registro de Hipótesis Técnicas Validadas

Este documento actúa como el registro institucional de lecciones aprendidas, patrones tecnológicos evaluados y decisiones empíricas validadas para evitar reincidir en arquitecturas ineficientes y consolidar las mejores prácticas del ecosistema Tête Creative Agency & Equipo-Dev.

---

## [HV-FE-001] Integración Modular de Google Chrome Modern Web Guidance (Baseline nativo sobre dependencias JS)

- **ID de Hipótesis**: `HV-FE-001`
- **Fecha de Validación**: 2026-11-18
- **Estado**: Validada y Aprobada formalmente por CEO / Dueño
- **Dominio**: Frontend, Arquitectura de UI, Performance Web y Doble QA
- **Herramientas**: `modern-web-guidance` (`search`, `retrieve`, `legacy-scan`)

### 1. Formulación de la Hipótesis
La sustitución de componentes JavaScript sobredimensionados (modales, popovers, tooltips, listeners de scroll, polyfills de posicionamiento) por especificaciones nativas de la plataforma web clasificadas como **Baseline (Widely Available)** reduce el bloqueo del Main Thread (INP < 150ms), optimiza la velocidad de pintado (LCP < 2.5s) y previene la degradación por deuda técnica en bundles de cliente.

### 2. Evidencia Empírica y Diagnóstico Técnico
- **Inconveniente de LLMs convencionales**: Los modelos fundacionales tienden a alucinar implementaciones basadas en librerías JS legadas o utilidades complejas para resolver comportamientos que hoy disponen de primitivas estándar nativas en el navegador (`<dialog>`, Popover API, CSS Anchor Positioning, Subgrid, View Transitions API).
- **Pruebas de arquitectura**: Inyectar las más de 200 guías de Modern Web Guidance indiscriminadamente en todos los agentes generaba saturación atencional y de contexto. La integración modular bajo demanda (CLI selectivo para `frontend-dev` y escaneo estricto con `legacy-scan` en el Doble QA de `qa-engineer`) resolvió el problema sin penalizar el context window de agentes de backend o marketing.

### 3. Reglas Técnicas Institucionalizadas
1. **Frontend Dev**: Antes de maquetar componentes complejos o importar paquetes de terceros para interactividad básica, `frontend-dev` debe consultar estándares modernos mediante `npx modern-web-guidance@latest search "<componente>"`.
2. **QA Engineer**: Durante la Etapa I (Implementación), la certificación de Doble QA (`Implementacion/Certificado-Doble-QA.md`) exige la ejecución limpia de `npx modern-web-guidance@latest legacy-scan .` sin patrones obsoletos no justificados.
3. **Architect**: Todo ADR con componente de interfaz debe respaldar en su Sección 3 la adopción de primitivas Baseline nativas frente a alternativas JS de terceros.
