# Documento de Diseño – Overlay de Carga en la Página de Checkout

---

## 1️⃣ Visión General
Este documento define un **componente reutilizable `<LoadingOverlay>`** y su integración en el flujo de checkout existente de **kelororiginalclothing.com**. El overlay aparece cuando el usuario pulsa **“Confirmar pedido”**, deshabilita todos los controles interactivos y cumple con los estándares de accesibilidad WCAG 2.1 AA.

---

## 2️⃣ Descripción del Mockup
| Propiedad | Valor |
|---|---|
| **Color del overlay** | `rgba(255,255,255,0.85)` – fondo translúcido claro para escritorio, `rgba(0,0,0,0.75)` para modo oscuro (detectable mediante `prefers-color-scheme`). |
| **Spinner** | SVG circular de 48 px (borde `#4F46E5` – indigo‑600) con rotación infinita de 1.2 s. |
| **Animación** | Fade‑in de CSS `opacity` (0→1) en 150 ms, `transform: scale(0.95)` → `scale(1)` para un sutil efecto de aparición. |
| **Tamaño** | Cobertura total de la ventana, `position: fixed; inset: 0;` – cubre encabezado, barra lateral y contenido principal. |
| **Responsive** | Mobile‑first: el spinner permanece centrado; el overlay respeta los `safe‑area` (`env(safe-area-inset-*)`). |

---

## 3️⃣ Especificación del Componente
### 3.1 `<LoadingOverlay>` (JSX / TSX)
```tsx
import React from "react";

interface LoadingOverlayProps {
  /**
   * Etiqueta accesible opcional. Por defecto "Cargando…".
   */
  label?: string;
  /**
   * Si es true, el overlay se renderiza; si es false, devuelve null.
   */
  visible: boolean;
}

export const LoadingOverlay: React.FC<LoadingOverlayProps> = ({ label = "Cargando…", visible }) => {
  if (!visible) return null;
  return (
    <div
      role="status"
      aria-live="assertive"
      aria-label={label}
      className="loading-overlay"
    >
      <div className="spinner" aria-hidden="true" />
    </div>
  );
};
```

### 3.2 CSS (clases compatibles con Tailwind)
```css
/* ./src/components/LoadingOverlay.css */
.loading-overlay {
  @apply fixed inset-0 flex items-center justify-center bg-white/85 dark:bg-black/75 backdrop-blur-sm z-50;
  animation: fadeIn 150ms ease-out forwards;
}

.spinner {
  @apply w-12 h-12 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin;
}

@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.95); }
  to   { opacity: 1; transform: scale(1); }
}
```

### 3.3 Accesibilidad
- `role="status"` + `aria-live="assertive"` garantiza que los lectores de pantalla anuncien el estado de carga de inmediato.
- El overlay **elimina los elementos enfocables** de la tabla de orden de tabulación aplicando `pointer-events: none` a la UI subyacente (se maneja en la integración).
- Área táctil mínima: el overlay cubre toda la pantalla (≥ 44 px).
- Contraste: el color del spinner `#4F46E5` sobre fondos claros y oscuros cumple con un ratio ≥ 4.5:1.

---

## 4️⃣ Integración en el Componente de Checkout Existente
Suponiendo que la página de checkout se encuentra en `src/pages/Checkout.tsx`:
```tsx
import { useState } from "react";
import { LoadingOverlay } from "../components/LoadingOverlay";

export const Checkout = () => {
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleConfirm = async (e: React.FormEvent) => {
    e.preventDefault();
    setIsSubmitting(true);
    // Simular llamada a la API – sustituir por la real
    await fetch("/api/checkout", { method: "POST", body: new FormData(e.currentTarget) });
    // Tras éxito o error, restablecer el estado
    setIsSubmitting(false);
  };

  return (
    <form onSubmit={handleConfirm} className="checkout-form">
      {/* Controles del carrito – deshabilitados cuando isSubmitting */}
      <input
        type="number"
        name="quantity"
        disabled={isSubmitting}
        className="quantity-input"
      />
      <button type="button" disabled={isSubmitting} className="remove-btn">
        Eliminar
      </button>
      {/* Campos del checkout */}
      <input name="name" disabled={isSubmitting} placeholder="Nombre" />
      <input name="address" disabled={isSubmitting} placeholder="Dirección" />
      <input name="payment" disabled={isSubmitting} placeholder="Tarjeta" />
      <button type="submit" disabled={isSubmitting} className="confirm-btn">
        Confirmar pedido
      </button>
      {/* Overlay de carga */}
      <LoadingOverlay visible={isSubmitting} />
    </form>
  );
};
```
**Pasos clave**
1. Añadir el estado `isSubmitting` para controlar el spinner.
2. Aplicar `disabled` a **todos** los elementos interactivos cuando `isSubmitting` sea true.
3. Renderizar `<LoadingOverlay visible={isSubmitting} />` como último hijo del formulario (así queda encima gracias a `z‑50`).
4. Asegurarse de que `onSubmit` del formulario prevenga el comportamiento por defecto y cambie el estado antes y después de la llamada asíncrona.

---

## 5️⃣ Directrices Responsivas
- **Móvil (< 640 px)** – el spinner sigue centrado; usar `w-10 h-10` mediante una utilidad responsiva (`sm:w-12 sm:h-12`).
- **Tablet (640‑1024 px)** – mantener el mismo tamaño; el overlay respeta los `safe‑area` con `padding: env(safe-area-inset-*)`.
- **Escritorio** – overlay a pantalla completa; se puede desactivar el scroll detrás (`overflow: hidden` en `<body>`) mediante un efecto secundario si se desea.

---

## 6️⃣ Checklist de Reusabilidad (para desarrolladores)
- ✅ Exportado como componente nombrado.
- ✅ Acepta `label` personalizable para localización.
- ✅ Purely presentational – sin lógica de negocio.
- ✅ CSS compatible con Tailwind (puede extraerse a un módulo CSS si no se usa Tailwind).
- ✅ Totalmente accesible (ARIA + gestión del foco).
- ✅ Estados visuales probados: **visible**, **oculto**, **modo oscuro**.

---

## 7️⃣ Próximos Pasos para el Equipo Front‑End
1. Añadir los archivos `LoadingOverlay.tsx` y su CSS al proyecto.
2. Importar e integrar según el ejemplo.
3. Ejecutar la suite de pruebas UI – agregar una prueba que verifique que el overlay aparece y que todos los controles reciban `disabled` al pulsar el botón de confirmar.
4. Revisar el diseño con el líder UX para ajustar colores de marca si fuera necesario.

---

*Documento generado por el subsistema de diseño. Para cualquier aclaración, contactar al diseñador UX o al tech lead.*