---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# Arquitectura General

## Paradigma

Monolito Modular Evolutivo.

---

## Backend

- NestJS
- TypeScript

---

## Frontend

- Next.js
- React
- Tailwind CSS

---

## Datos

- PostgreSQL
- PostGIS
- Redis
- Elasticsearch

---

## Seguridad

- Keycloak

---

## Infraestructura

- Docker
- Kubernetes

---

## Arquitectura

```text
Frontend
    â†“
API
    â†“
Modular Core
    â†“
PostgreSQL
    â†“
PostGIS

IA
 â†“
Servicio Independiente
```

---

## Objetivo

Mantener simplicidad operacional con capacidad de evoluciÃ³n progresiva hacia servicios especializados.
