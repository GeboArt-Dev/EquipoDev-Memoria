---
tags: [kelor, wiki]
origen: "frontend/docs/wiki/Mantenimiento.md"
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Mantenimiento y Calidad Técnica

Esta sección define las reglas, procesos de CI/CD, responsables y métricas de calidad que garantizan la estabilidad del Frontend a largo plazo.

## Roles y Responsabilidades
- **Líder Técnico Frontend**: Responsable de definir las reglas de arquitectura y asegurar que esta Wiki se actualice con cada decisión crítica.
- **Desarrolladores**: Deben ejecutar `npm run quality` localmente antes de cada Pull Request y mantener actualizado el archivo `Desarrollo.md` si alteran contratos con BFF, integran librerías nuevas o cambian flujos críticos.

## Herramientas de Calidad Estática

El proyecto usa dos herramientas complementarias:

### 1. ESLint (`npm run lint`)
- Reglas estáticas convencionales de JavaScript/TypeScript y React.
- Mantiene el enforcement sobre la reactividad segura (Ej: `react-hooks/exhaustive-deps`, `react-hooks/set-state-in-effect`).
- **Política**: Toda build debe compilar sin errores de Lint. Los warnings heredados deben sanearse gradualmente.

### 2. React Doctor (`npm run doctor`)
- Análisis estructural de concurrencia, re-renderizado en cascada, y estado vs efectos.
- Evita antipatrones graves de performance.
- Los falsos positivos se manejan de manera local con comentarios de supresión documentados.

## CI/CD (GitHub Actions)
- **Despliegues Automáticos (`deploy.yml`)**:
  - Al realizar Push a las ramas `master` o `development`.
  - El Workflow detecta automáticamente el entorno:
    - `master` despliega a Producción.
    - `development` despliega a un entorno de pruebas/Staging.
  - El pipeline realiza una limpieza previa (`glob -a rm -rf ./*`) en el FTP antes de sincronizar el `standalone` de Next.js.
  - React Doctor está excluido intencionalmente para no bloquear el build de CD por falsos positivos (su resolución es requerida en etapa local/PR).

## Regla de Mantenimiento de la Wiki
1. Si un cambio afecta la operación para levantar el entorno o hacer QA, actualizar **`Uso.md`** o **`Instalacion.md`**.
2. Si un cambio altera la estructura de código, APIs internas, proxy CORS o proxy de imágenes, registrar un *log* en **`Desarrollo.md`**.
3. **No duplicar contenido** entre las secciones.

---
Proyecto: [[KOC]]
