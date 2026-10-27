---
tipo: arquitectura
proyecto: "AgendyDB"
estado: no determinado
fecha: null
tags: [agendydb, arquitectura]
adaptado: 2026-10-26
---

# Arquitectura de AgendyDB

La solución es un monorepo dividido en tres partes principales:

1. **Web (UI)**
   - Frontend en React y Vite.
   - Interactúa con la API RESTful de .NET.
2. **API Backend (.NET 8)**
   - API de orquestación, gestión de usuarios, sesiones y persistencia de proyectos en SQLite.
   - Sirve como puente de comunicación para lanzar el motor en Go.
3. **Core Engine (Go)**
   - Motor CLI invocado por el API.
   - **Flujo:** El API le pasa el string de conexión y credenciales, el motor lee los esquemas, calcula el Diff, y retorna un JSON con el plan de ejecución a la API.
