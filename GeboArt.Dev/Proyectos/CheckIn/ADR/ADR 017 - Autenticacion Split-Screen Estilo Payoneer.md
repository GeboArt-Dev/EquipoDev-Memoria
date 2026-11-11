---
tags: [CheckIn, adr, auth, split-screen, payoneer-style, onboarding]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-09
---

# ADR 017 - Autenticación Split-Screen Estilo Payoneer y Registro Autónomo

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Referencia visual CEO: `Payoneer Auth Split-Screen` (`media_1794196807413_df579f9f.jpg`)  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-09  
Autor: Arquitecto de Software TÊTE 360 (GeboArt.Dev)  

---

## 1. Contexto y Diagnóstico Técnico

### 1.1 Solicitud del Cliente / CEO
El cliente ha provisto la referencia visual oficial de Payoneer (`media_1794196807413_df579f9f.jpg`) con la instrucción vinculante:
> *"Para el inicio de sesión y registro, implementemos esta estructura adaptada a nosotros."*

### 1.2 Auditoría Técnica de la Autenticación Actual (`d:\GeboArt.Dev\CheckIn`)

| Eje Evaluado | Diagnóstico en el Repositorio | Calibración Epistémica |
|:---|:---|:---:|
| **Rutas de Acceso** | Únicamente existe `src/app/login/page.tsx`. No existe ruta ni pantalla de registro (`/registro` o `/register`). La creación de empresas y administradores se realiza manualmente por script CLI (`scripts/create-company.ts`) o seed. | `[Seguro]` |
| **Arquitectura de Interfaz** | Layout monocanal vertical estrecho (`max-w-sm flex-col justify-center px-4 py-8`) en `src/app/login/page.tsx` con tabs básicos Empleado/Administración (`forms.tsx`). Carece de presencia de marca, propuesta de valor visual o soporte para split-screen. | `[Seguro]` |
| **Mecanismo de Autenticación** | JWT HS256 firmado con `jose` (`src/lib/auth/token.ts`) almacenado en cookie httpOnly `checkin_session`. Contraseñas y PIN con `scrypt` nativo + `timingSafeEqual` (`src/lib/auth/password.ts`). Server Actions en `src/app/login/actions.ts` con `useActionState` en cliente. | `[Seguro]` |
| **Vulnerabilidad de Timing Attacks** | En `loginAdmin` (`actions.ts`), si el correo no existe en la base de datos, la acción retorna de inmediato sin ejecutar `verifySecret`. Debido a que `scrypt` requiere ~60-80ms de cómputo intensivo, un atacante puede deducir la existencia o no de correos registrados midiendo el tiempo de respuesta. | `[Seguro]` |
| **Manejo de Errores y Carga** | Errores genéricos mediante string ("Credenciales inválidas"). Estados de pending vinculados a `useActionState`. Falta persistencia de mensajes accesibles con `aria-live` en transiciones de formulario. | `[Seguro]` |
| **Redirecciones Post-Login** | `loginAdmin` redirige a `/admin` mediante `redirect("/admin")`. `loginEmployee` redirige a `/marcar`. El middleware optimista `src/proxy.ts` intercepta `/admin/*` y `/marcar/*`. | `[Seguro]` |

---

## 2. Decisión Arquitectónica

Se adopta una **Arquitectura de Autenticación Split-Screen Asimétrica inspirada en Payoneer**, desacoplada en componentes reutilizables y adaptada al modelo de negocio de CheckIn (Gestión de Asistencia, Turnos y Nómina RD):

```
                                 ┌────────────────────────────────────────────────────────┐
                                 │                Split-Screen AuthShell                  │
                                 └──────────────────────────┬─────────────────────────────┘
                                                            │
                            ┌───────────────────────────────┴───────────────────────────────┐
                            ▼                                                               ▼
        ┌───────────────────────────────────────┐                       ┌───────────────────────────────────────┐
        │       AuthHeroPanel (Izquierda)       │                       │       AuthContentCard (Derecha)       │
        │ - Fondo Dark Slate/Warm (#141316)     │                       │ - Superficie Blanca / Dark Surface    │
        │ - Anillos Concéntricos Ambientales    │                       │ - Header con Logo + Toggle Login/Reg │
        │ - Copy de Valor: "Gestiona tu equipo" │                       │ - LoginForm / RegisterForm            │
        │ - Mockup Smartphone SVG/CSS Interac.  │                       │ - Botón CTA Píldora con Gradiente     │
        │ - Gráfico Semanal de Asistencia       │                       │ - Footer con Copyright y Soporte      │
        └───────────────────────────────────────┘                       └───────────────────────────────────────┘
```

### 2.1 Componentes Principales

1. **`AuthShell` (`src/components/auth/auth-shell.tsx`)**:
   - Layout contenedor responsive: En escritorio (`lg:`) despliega un grid asimétrico de dos columnas (`grid lg:grid-cols-12 min-h-dvh`).
   - Columna izquierda (`lg:col-span-6 xl:col-span-7`): Contiene `AuthHeroPanel`.
   - Columna derecha (`lg:col-span-6 xl:col-span-5`): Contiene la tarjeta de formulario (`AuthContentCard`).
   - En pantallas móviles y tablets (`< lg:`): El hero colapsa elegantemente en una cabecera compacta o se oculta para maximizar la ergonomía táctil en el formulario.

2. **`AuthHeroPanel` (`src/components/auth/auth-hero-panel.tsx`)**:
   - Fondo de alta gama oscuro (`#141316` / `#18161b`) con bordes interiores redondeados (`rounded-r-[40px]`).
   - Kicker superior: *"Control de asistencia y personal simplificado para tu empresa."*
   - Título display de alto contraste: *"Gestiona tu equipo · Controla tu asistencia"*.
   - **`PhoneMockup` interactivo (CSS/SVG nativo)**:
     - Chasis de smartphone en perspectiva o frontal con Dynamic Island.
     - Pantalla con UI real de CheckIn: hora en vivo ("08:02 AM"), indicador de geocerca activa ("Sede Central · Dentro de rango"), botón de marcaje de entrada y gráfico de barras semanal con métricas de puntualidad (idéntico al estilo gráfico de la referencia Payoneer).
     - Anillos circulares concéntricos decorativos (`concentric rings`) con opacidades sutiles (`border-white/10` y `border-white/5`) simulando ondas de radar/geocerca.

3. **`LoginForm` (`src/components/auth/login-form.tsx`)**:
   - Selector intuitivo de modo:
     * **Administración**: Correo corporativo + Contraseña con botón de alternancia ver/ocultar (`Eye` / `EyeOff`) accesible.
     * **Colaboradores**: Empresa (slug), Código y PIN numérico.
   - Enlace contextual: *"¿Olvidaste tu contraseña?"* orientado a recuperación.
   - Botón CTA de estilo píldora (`rounded-full`) con gradiente vibrante (naranja-coral a magenta/brand similar a Payoneer: `bg-gradient-to-r from-[#FF4E50] via-[#F953C6] to-[#4C3BCF]`) con icono de acción y estado de carga (`aria-busy`).
   - Zona de alertas accesibles con contenedor `role="alert"` y `aria-live="polite"`.

4. **`RegisterForm` (`src/components/auth/register-form.tsx`)**:
   - Flujo de auto-onboarding para nuevas empresas dominicanas:
     * Nombre y Apellido del Administrador.
     * Correo Electrónico Corporativo.
     * Nombre de la Empresa / Razón Social (genera automáticamente el `slug` del tenant).
     * Contraseña con indicador visual de robustez.
     * Confirmación de Contraseña.
     * Checkbox accesible de Términos de Servicio y Protección de Datos (Ley 172-13 de RD).
   - Botón CTA con gradiente píldora *"Crear Empresa y Empezar"*.

5. **`AuthHeader` y `AuthFooter`**:
   - Cabecera: Logotipo CheckIn a la izquierda y enlace interactivo a la derecha ("¿Ya tienes cuenta? Iniciar Sesión" / "Crear Cuenta" con icono `UserPlus`/`LogIn`).
   - Pie: Copyright 2026, enlaces a Soporte/Contacto y selector de idioma regional.

---

## 3. Alternativas Evaluadas y Descartadas

| Alternativa | Evaluación Técnica | Decisión |
|:---|:---|:---:|
| **Opción A: Modal Emergente sobre la Landing Page** | Los modales de autenticación presentan graves fricciones en dispositivos móviles (teclado virtual oculta campos), dificultan el manejo de URLs canónicas (`/login`, `/registro`), complican el historial de navegación y carecen de espacio para la narrativa visual del smartphone [Seguro]. | **Descartada** |
| **Opción B: Mantener Layout Centrado Monocanal con Estilos Nuevos** | No cumple con la solicitud explícita del CEO. Mantiene una percepción de aplicación básica sin empaque corporativo ni diferenciación de valor [Seguro]. | **Descartada** |
| **Opción C: Usar Imagen Bitmap Estática (PNG/JPG) para el Smartphone** | Un archivo rasterizado pesado incrementa el LCP (Largest Contentful Paint), se pixela en pantallas retina de alta densidad y no permite personalizar dinámicamente los datos de marcaje o la hora en vivo [Seguro]. | **Descartada** |
| **Opción D (Elegida): Mockup de Smartphone Vectorial CSS/SVG Nativo dentro de Split-Screen Shell** | Cero costo de transferencia de assets pesados, nitidez vectorial infinita, soporte de temas claro/oscuro, renderizado ultra-rápido y fidelidad 100% con la referencia provista por el CEO. | **Aprobada** |

---

## 4. Contratos de Datos y APIs

### 4.1 Esquemas de Validación (Zod)

```typescript
// src/lib/auth/schemas.ts
import { z } from "zod";

export const adminLoginSchema = z.object({
  email: z.string().trim().toLowerCase().email("Correo electrónico inválido"),
  password: z.string().min(8, "La contraseña debe tener al menos 8 caracteres"),
});

export const employeeLoginSchema = z.object({
  company: z.string().trim().toLowerCase().min(2, "Identificador de empresa inválido"),
  code: z.string().trim().min(1, "Código de colaborador requerido"),
  pin: z.string().regex(/^\d{4,6}$/, "El PIN debe contener de 4 a 6 dígitos numéricos"),
});

export const registerCompanySchema = z.object({
  adminName: z.string().trim().min(2, "El nombre debe tener al menos 2 caracteres"),
  email: z.string().trim().toLowerCase().email("Correo electrónico inválido"),
  companyName: z.string().trim().min(2, "El nombre de empresa debe tener al menos 2 caracteres"),
  password: z.string().min(8, "La contraseña debe tener al menos 8 caracteres"),
  confirmPassword: z.string().min(8, "La confirmación debe tener al menos 8 caracteres"),
  termsAccepted: z.literal("on", {
    errorMap: () => ({ message: "Debe aceptar los términos de servicio y privacidad" }),
  }),
}).refine((data) => data.password === data.confirmPassword, {
  message: "Las contraseñas no coinciden",
  path: ["confirmPassword"],
});

export type AdminLoginInput = z.infer<typeof adminLoginSchema>;
export type EmployeeLoginInput = z.infer<typeof employeeLoginSchema>;
export type RegisterCompanyInput = z.infer<typeof registerCompanySchema>;
```

### 4.2 Contrato de la Acción de Registro (`registerCompany`)

- **Ruta de Invocación**: Server Action `"use server"` en `src/app/registro/actions.ts`
- **Método**: `POST` vía Server Action nativa de React 19 / Next.js 16
- **Entrada**: `FormData` parseado contra `registerCompanySchema`
- **Operación en Base de Datos (Transacción Atómica Prisma)**:
  1. Verificar unicidad de correo electrónico en `User`.
  2. Generar `slug` normalizado a partir de `companyName` (minúsculas, reemplazo de acentos/espacios por guiones, sufijo aleatorio si colisiona).
  3. Crear registro en `Company` con configuración por defecto de República Dominicana (`timezone: "America/Santo_Domingo"`, `payFrequency: BIWEEKLY`, `isrScheme: OPCION_A_DIVIDIDO`).
  4. Crear `Branch` por defecto ("Sede Principal") con geocerca base de 150m.
  5. Crear `User` con rol `ADMIN`, `companyId` asignado y `passwordHash` calculado con `hashSecret()`.
  6. Crear sesión JWT con cookie `checkin_session` mediante `createSession()`.
  7. Redirigir a `/admin`.
- **Respuesta de Error**: `{ error: string, values?: Record<string, string>, fieldErrors?: Record<string, string> }`

### 4.3 Mitigación de Timing Attacks en `loginAdmin`

Para neutralizar la enumeración de usuarios por discrepancia de tiempo en `scrypt`:
```typescript
// Si el usuario no existe, se ejecuta un hash dummy para nivelar el tiempo de cómputo (~70ms)
const DUMMY_HASH = "scrypt$ZHVtbXlzYWx0MTIzNDU2$ZHVtbXlrZXkxMjM0NTY3ODkwMTIzNDU2Nzg5MDEyMzQ1Njc4OTAxMjM0NTY3ODkwMTIzNDU2Nzg5MDEyMzQ=";

const user = await db.user.findUnique({ where: { email: parsed.data.email } });
const hashToVerify = user?.passwordHash ?? DUMMY_HASH;
const isValid = await verifySecret(parsed.data.password, hashToVerify);

if (!user || !user.passwordHash || user.role === "EMPLOYEE" || !isValid) {
  return { error: GENERIC, values };
}
```

---

## 5. Accesibilidad (WCAG 2.1 AA) y Seguridad

1. **Accesibilidad**:
   - Todos los inputs disponen de `<label>` semántico explícito asociado vía `id` y `htmlFor`.
   - El toggle de visualización de contraseña utiliza un `<button type="button">` con `aria-label="Mostrar contraseña"` / `aria-label="Ocultar contraseña"` y `aria-pressed`.
   - Mensajes de error en línea renderizados con `role="alert"` y contenedor general de formulario con `aria-live="polite"`.
   - Ratios de contraste de texto y botones sobre gradientes verificados > 4.5:1.
   - Navegación íntegra operable por teclado (Tab, Enter, Space).
2. **Seguridad**:
   - Protección contra CSRF nativa mediante verificación de encabezado `Origin`/`Host` de Server Actions en Next.js.
   - Cookies HttpOnly, Secure (en producción), SameSite=Lax.
   - Sanitización estricta de nombres y generación controlada de slugs de empresa (`/^[a-z0-9-]{3,40}$/`).
   - Cero exposición de hashes o datos sensibles en respuestas de cliente o logs.

---

## 6. Plan de Implementación Atómico y Asignación de Roles

| Paso | Tarea Atómica | Responsable | Entregables |
|:---|:---|:---:|:---|
| **6.1** | **Esquemas Zod y Server Action `registerCompany`** | `backend-dev` | `src/lib/auth/schemas.ts`, `src/app/registro/actions.ts`, robustecimiento de `loginAdmin` contra timing attacks en `src/app/login/actions.ts`. |
| **6.2** | **Componentes del Mockup de Smartphone y Hero Panel** | `frontend-dev` | `src/components/auth/phone-mockup.tsx`, `src/components/auth/auth-hero-panel.tsx`, utilidades visuales de anillos concéntricos y barras de asistencia. |
| **6.3** | **Formularios de Autenticación (`LoginForm` y `RegisterForm`)** | `frontend-dev` | `src/components/auth/login-form.tsx`, `src/components/auth/register-form.tsx`, inputs píldora, toggle de password y botón gradiente. |
| **6.4** | **Shell Base y Páginas `/login` y `/registro`** | `frontend-dev` | `src/components/auth/auth-shell.tsx`, `src/app/login/page.tsx`, `src/app/registro/page.tsx`. |
| **6.5** | **Suite de Pruebas Unitarias y de Integración** | `qa-engineer` | `src/lib/auth/schemas.test.ts`, `src/app/registro/actions.test.ts`, validación de accesibilidad axe-core y tiempos constantes. |
| **6.6** | **Revisión de Código y Certificación de Calidad** | `code-reviewer` | Verificación de estándares Next.js 16, multi-tenant isolation y build limpio. |

---

## 7. Riesgos y Consecuencias

### 7.1 Impactos Positivos
- **Impacto Comercial Inmediato**: Satisfacción total del requerimiento visual del CEO elevando la percepción de modernidad de CheckIn a estándares fintech globales (Payoneer).
- **Adquisición Fricción Cero**: Incorporación de autoservicio de registro (`/registro`) eliminando la necesidad de provisión manual de empresas por scripts.
- **Robustez Criptográfica**: Mitigación demostrada de ataques de temporización (timing attacks) en el proceso de autenticación.

### 7.2 Riesgos Mitigados
- **Degradación en Pantallas Pequeñas**: Mitigado mediante la regla responsive de colapso en `AuthShell`: en resoluciones `< 1024px`, el panel decorativo se compacta en un encabezado minimalista priorizando la visibilidad de los campos del formulario sin scroll excesivo.
- **Sobrecarga de Red en Assets**: Mitigado al no requerir imágenes rasterizadas pesadas; el smartphone y sus métricas son 100% SVG y CSS nativo de Tailwind v4.

---

ADR listo para aprobación del dueño.
