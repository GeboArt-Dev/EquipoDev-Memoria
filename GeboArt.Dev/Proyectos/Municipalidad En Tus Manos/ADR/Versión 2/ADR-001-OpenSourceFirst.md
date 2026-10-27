---
tipo: adr
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, adr]
adaptado: 2026-10-26
---

# ADR-001

## Título

Adopción de Estrategia Open Source First

## Estado

Aceptado

## Fecha

2026

---

## Contexto

La plataforma será utilizada a escala nacional y deberá mantenerse durante múltiples administraciones gubernamentales.

El uso excesivo de soluciones propietarias puede generar:

- Vendor Lock-In

- Costos crecientes

- Dependencia tecnológica

- Menor transparencia

---

## Decisión

Priorizar tecnologías Open Source.

---

## Tecnologías Aprobadas

### Backend

- NestJS

- Node.js

### Base de Datos

- PostgreSQL

- PostGIS

### Seguridad

- Keycloak

### Infraestructura

- Docker

- Kubernetes

### Observabilidad

- Prometheus

- Grafana

### Mensajería

- Kafka

### Analítica

- Metabase

- Superset

---

## Consecuencias Positivas

- Menor costo total.

- Mayor independencia.

- Comunidad global.

- Facilidad de auditoría.

---

## Riesgos

- Mayor responsabilidad operativa.

- Necesidad de capacitación especializada.

---

## Resultado

ADR Aprobado.