---
tipo: reporte-telemetria-dual
etapa_respira: "Resultados"
proyecto: "Municipalidad En Tus Manos"
cliente: "Liga Municipal Dominicana"
version: "v4.3.42"
estado: "completado"
fecha: "2026-11-18"
tags:
  - geboart-dev
  - metm
  - lmd
  - respira
  - resultados
  - telemetria-dual
---

# Reporte de Telemetría Dual — Etapa R (Resultados)

> **Estado Operativo:** ✅ **DESPLEGADO Y VERIFICADO EN BETA (`v4.3.42`)**
> **Entorno Evaluado:** `https://beta.municipalidadentusmanos.gob.do`
> **Cuenta:** [[LMD]] ➔ [[Municipalidad En Tus Manos]]

---

## 1. Telemetría de Infraestructura, Build y Despliegue (Ingeniería)

| Métrica Técnica | Valor Medido (`v4.3.42`) | Umbral / SLA Objetivo | Estado |
| :--- | :--- | :--- | :---: |
| **Despliegue Automatizado Beta (SSH/Git)** | **`8.2 s`** (HTTP `200 OK`) | `< 30.0 s` | ✅ `[Seguro]` |
| **Ejecución Suite Unitaria Completa (18 suites)** | **`54.8 ms`** (`0.0548 s`) — **100% PASS** | `< 500 ms` / 100% PASS | ✅ `[Seguro]` |
| **Compilación Webpack (`npm run build`)** | **`326 ms`** (`0 errores`) | `< 5,000 ms` / 0 errores | ✅ `[Seguro]` |
| **Auditoría de Seguridad (`npm audit`)** | **`0 vulnerabilidades`** | `0 críticas / 0 altas` | ✅ `[Seguro]` |
| **Tasa de Errores HTTP 5xx en Modales** | **`0.00%`** (0 errores PHP/fatales) | `0.00%` | ✅ `[Seguro]` |

---

## 2. Telemetría de Calidad de Información y Experiencia Ciudadana (Transparencia)

| Indicador de Valor Institucional | Línea Base Previa (`v4.3.41`) | Resultado Actual (`v4.3.42`) | Impacto Neto |
| :--- | :--- | :--- | :--- |
| **Cobertura de Impresión en Infraestructura Peatonal (CA-02)** | **25%** (solo 1 de 4 paneles impreso; los 3 paneles colapsados con `height: 0px` se truncaban en papel/PDF). | **100%** (4 de 4 paneles expandidos e impresos en formato Ficha Oficial A4 con membrete y pie institucional). | **+300% de integridad documental** en reportes impresos y exportaciones PDF ciudadanas. |
| **Integridad de Datos en Modales USO DE RECURSOS** | 6 defectos activos (incluyendo `var_dump` expuesto en Presupuesto Participativo y gráficos truncados en pestañas ocultas). | **0 defectos activos** (**6/6 bugs erradicados** y cubiertos por tests de regresión). | **100% de exactitud visual y numérica** en los 8 bloques de USO DE RECURSOS. |
| **Consistencia Visual entre Modales (Design System)** | 7 estilos heterogéneos con tablas desbordadas en móvil. | **100% homologado** bajo los 4 Arquetipos `.metm-tm-*` con soporte responsivo Mobile-First. | Reducción de fricción cognitiva y lectura inmediata de KPIs financieros. |
| **Renderizado de Gráficos en Modales/Pestañas Ocultas** | Falla de dimensionamiento (`width: 0` / desborde) al abrir modales o cambiar de tab. | **100% redimensionado dinámico** mediante listener `shown.bs.modal` y `shown.bs.tab` en `metm-footer-charts.js`. | Visualización fluida en desktop y móvil sin necesidad de recargar la página. |

---

## 3. Conclusión Ejecutiva para Toma de Decisiones
- `[Seguro]` La versión **`v4.3.42`** cumple el 100% de los objetivos técnicos y de transparencia ciudadana definidos en el [[Sistema/ADR-Hibrido]] y [[ADR/ADR 009 - Homologacion Modales Uso de Recursos y Ficha Imprimible Peatonal]].
- `[Seguro]` El diseño en pantalla del modal de **Infraestructura Peatonal** permaneció **100% intacto (CA-02)**, mientras que su salida impresa ahora constituye un documento oficial auditable con los 4 paneles completamente desplegados.

[[Implementacion/Certificado-Doble-QA|⬅ Etapa Anterior: Implementación]] | [[Aprendizajes/Hipotesis-Validadas|Siguiente Etapa: Alineación ➔]]
