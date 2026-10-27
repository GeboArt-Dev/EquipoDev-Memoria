---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Workplan: Limpieza de Mojibake + Ortografía (Frontend for Backend + Frontend)

## Contexto
Aplicar corrección integral de textos con mojibake y optimización ortográfica en:
- backend (Frontend for Backend)
- frontend

## Metodología aplicada
1. EXPLORE
2. PLAN
3. IMPLEMENT
4. COMMIT

## Alcance
- backend/README.TECNICO.md
- backend/CapaPresentacionAdmin/ecommerce.js
- backend/CapaPresentacionAdmin/Scripts/Ecommerce/ecommerce.js
- backend/CapaPresentacionAdmin/Views/Pedidos/_PedidoConsultaLegacy.cshtml
- frontend/components/cart/CartCheckoutView.tsx
- frontend/README.TECNICO.md

## Exclusiones
- Archivos de backup (`*.bak*`)
- Contenido vendor/terceros (ej. CodeMirror)
- `.git/**`
- `backend/Database` y `.workplans` excluidos de commit/PR (según regla operativa)

## Checklist
- [x] Inventario de mojibake confirmado
- [x] Corrección en Backend F4B
- [x] Corrección en Frontend
- [x] Revisión ortográfica puntual (tildes/comas/puntos)
- [x] Verificación final con `rg`
- [x] Commit en backend
- [x] Commit en frontend

## Riesgos y control
- Evitar cambios semánticos/funcionales.
- Tocar solo cadenas de texto visibles/documentación.
- Mantener consistencia entre copias espejo de ecommerce.js.
