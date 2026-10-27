---
tags: [kelor, wiki]
origen: "frontend/docs/wiki/Instalacion.md"
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Instalación y Configuración Local

## Requisitos mínimos
- **Node.js** (v20+) y **npm** instalados.
- Acceso al backend objetivo (`local` o `remote`).
- Variables de entorno en `frontend/.env.local`.

## Inicio rápido

1. Entrar a la carpeta `frontend/`.
2. Instalar dependencias: 
   ```bash
   npm install
   ```
3. Configurar `.env.local` (ejemplo base):
   ```env
   BACKEND_TARGET=local
   API_URL_LOCALHOST=https://localhost:44366
   NEXT_PUBLIC_API_URL_LOCALHOST=/api/legacy
   NEXT_PUBLIC_API_BASE_URL_LOCALHOST=/api/legacy
   NEXT_PUBLIC_FRONTEND_URL_LOCALHOST=https://localhost:3000
   LEGACY_MVC_BASE_URL_LOCALHOST=https://localhost:44366
   LEGACY_ASSETS_BASE_URL_LOCALHOST=/api/legacy
   ```
4. Ejecutar el servidor de desarrollo nativo en HTTPS (recomendado para integraciones estrictas):
   ```bash
   npm run dev
   ```
5. Abrir `https://localhost:3000` (acepta el certificado autofirmado la primera vez que se genere mediante `mkcert`).

> **Nota sobre HTTPS local**: Next.js generará un certificado autofirmado local de forma automática. Si tu navegador muestra una advertencia, debes permitir la conexión a localhost de todas formas. Para Server-Side Rendering (Node.js), el frontend ya incluye internamente la regla `NODE_TLS_REJECT_UNAUTHORIZED=0` en desarrollo.

---
Proyecto: [[KOC]]
