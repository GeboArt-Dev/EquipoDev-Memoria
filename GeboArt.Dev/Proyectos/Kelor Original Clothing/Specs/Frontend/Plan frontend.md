---
tags: [kelor, plan]
origen: "frontend/docs/PLAN.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Plan de trabajo del Frontend Kelor

Fecha de corte: 2026-09-23  
Alcance: `frontend/`

## 1. EXPLORE: estado actual

### Arquitectura

- Aplicacion Next.js con React 19 y TypeScript estricto.
- App Router bajo `app/`, con rutas localizadas mediante `[locale]` y endpoints internos bajo `app/api/`.
- Logica reutilizable separada en `src/` (`hooks`, `services`, `server`, `data`, `providers` y `types`), ademas de componentes de dominio en `components/`.
- Integracion con el backend MVC/ASP.NET existente mediante servicios y proxy/configuracion de Next.
- Despliegue como `standalone` de Next.js sobre IIS/FTP; los workflows viven en `.github/workflows/`.

### Dependencias y controles

- Runtime de CI: Node.js 22.
- Produccion: Next.js 16, React 19, TypeScript 5.
- Calidad: ESLint 9, React Doctor y TypeScript durante la build.
- Pruebas: Jest + React Testing Library para unitarias; Playwright para E2E; Lighthouse bajo demanda.
- Configuracion: variables de entorno para seleccionar backend local/remoto y URLs de recursos; no incluir secretos en el repositorio.

### Deuda y riesgos observables

- Cobertura documentada baja: aproximadamente 15% de sentencias y 5% de ramas en la linea base existente.
- `CartCheckoutView.tsx` concentra logica de negocio y tiene una supresion global de ESLint; requiere cambios pequenos y pruebas antes de modularizar.
- El health check del workflow de despliegue esta desactivado temporalmente; el despliegue no debe considerarse completamente validado hasta reactivarlo o reemplazarlo por una comprobacion equivalente.
- El despliegue FTP elimina/sincroniza el destino y depende de secretos y configuracion de entorno; cualquier cambio debe probarse primero en `development`.
- El backend y la base de datos son dependencias externas a este ciclo. Sus contratos deben verificarse antes de cambiar payloads o flujos de checkout.

## 2. PLAN: objetivos y tareas minimas

### Objetivos

- Mantener un frontend compilable, lintable y desplegable en cada cambio.
- Reducir riesgo en los flujos de autenticacion, catalogo, carrito, checkout y pedidos.
- Aumentar la cobertura alrededor de logica de negocio antes de hacer refactorizaciones estructurales.
- Mantener la wiki, README y planes sincronizados con el comportamiento real.

### Checklist de trabajo

- [ ] Cuestionar el requisito y definir el criterio de aceptacion antes de editar codigo.
- [ ] Localizar el modulo propietario y el contrato backend afectado.
- [ ] Escribir o ajustar una prueba que pueda fallar por el cambio.
- [ ] Implementar la modificacion mas pequena que resuelva el requisito.
- [ ] Ejecutar `npm run lint` y las pruebas del slice afectado.
- [ ] Ejecutar `npm run build` antes de solicitar despliegue.
- [ ] Actualizar `README.md` o la wiki cuando cambien instalacion, operacion, arquitectura o despliegue.
- [ ] Registrar riesgos y resultado de validacion en el plan o en `docs/plans/`.
- [ ] Solicitar confirmacion del usuario antes de crear el commit.

### Orden recomendado

1. **Calidad y contratos**: cubrir servicios, autenticacion, carrito y checkout con pruebas deterministas.
2. **Flujos criticos**: validar catalogo, pedidos y checkout contra el backend de `development`.
3. **Refactor controlado**: dividir componentes monoliticos solo cuando las pruebas protejan el comportamiento.
4. **Observabilidad**: reactivar el health check y conservar logs/metricas de despliegue utiles.
5. **Automatizacion**: endurecer CI/CD despues de estabilizar los pasos anteriores.

## 3. IMPLEMENT: reglas de ejecucion

- Preferir cambios locales y reversibles, respetando las APIs publicas existentes.
- Seguir TypeScript estricto, ESLint y las convenciones de la wiki.
- No agregar dependencias si una capacidad existente resuelve el requisito.
- No introducir fallbacks de datos cuando el contrato esperado no este definido; detenerse y aclarar el contrato.
- No mezclar cambios de frontend, backend y base de datos en una misma tarea sin una dependencia explicita.

## 4. VALIDACION Y COMMIT

Comandos base desde `frontend/`:

```powershell
npm ci
npm run lint
npm test -- --runInBand
npm run build
```

Para cambios de navegador o despliegue:

```powershell
npm run test:e2e
npm run quality
```

La secuencia minima depende del alcance, pero todo cambio funcional debe pasar al menos lint, las pruebas relacionadas y build. El commit queda bloqueado hasta confirmacion expresa del usuario y debe usar un mensaje `feat:`, `fix:` o `docs:`.

## 5. DEPLOY

- `development` es el entorno de validacion; `master` representa produccion.
- El workflow de despliegue ejecuta `npm ci`, lint, build, prepara el bundle standalone y publica por FTP.
- Validar variables y secretos del entorno antes de desplegar.
- Revisar el resultado del workflow, el estado del sitio y los logs antes de cerrar la tarea.
- No declarar un despliegue exitoso solo por completar la subida: el health check debe estar activo o existir una comprobacion manual equivalente documentada.

## 6. DOCUMENTACION VIVA

- Cambios de instalacion/configuracion: `docs/wiki/Instalacion.md`.
- Cambios operativos y QA: `docs/wiki/Uso.md`.
- Cambios de arquitectura, contratos o decisiones tecnicas: `docs/wiki/Desarrollo.md`.
- CI/CD y calidad: `docs/wiki/Mantenimiento.md`.
- Planes especificos de una tarea: `docs/plans/`.
- Este archivo mantiene la hoja de ruta y las reglas comunes; no sustituye los planes especificos.

## Criterio de cierre

Una tarea queda cerrada cuando su criterio de aceptacion esta verificado, la documentacion afectada esta actualizada, las validaciones aplicables pasan y el usuario confirma que se puede crear el commit. No se inicia una tarea de naturaleza diferente antes de cerrar la actual.

## Correccion 2026-09-23: carrito WhatsApp sin pedido automatico

Criterio de aceptacion: generar un carrito por WhatsApp debe mantenerlo disponible y sin pedido asociado hasta que un vendedor realice la conversion manual desde el modulo de Pedidos.

- [x] Verificar el endpoint de registro y confirmar que no crea pedidos directamente.
- [x] Identificar la herencia indebida de vinculos al materializar codigos temporales.
- [x] Evitar que el backend copie vinculos historicos al nuevo codigo anual.
- [x] Rotar desde el frontend codigos ya vinculados o protegidos sin token valido.
- [x] Ejecutar lint y build del frontend.
- [x] Compilar las capas afectadas `CapaDatos` y `CapaNegocio`.
- [ ] Compilar la solucion web completa en un entorno con `Microsoft.WebApplication.targets`.
- [ ] Confirmar el flujo con el usuario antes del commit.

## Correccion 2026-09-23: edicion de carrito WhatsApp con datos persistidos

Criterio de aceptacion: al abrir un enlace unico de carrito y pulsar `Editar carrito`, el formulario de WhatsApp debe recuperar nombre, telefono, correo, modalidad y datos de entrega registrados, incluidos provincia/terminal o zona/destino.

- [x] Verificar que el endpoint compartido devuelve el contacto asociado al carrito.
- [x] Separar la recuperacion del contacto de la hidratacion del formulario.
- [x] Rehidratar selecciones geograficas despues de cargar sus catalogos.
- [x] Mantener el canal WhatsApp al editar un carrito creado por ese flujo.
- [x] Bloquear la edicion y mostrar el aviso configurado fuera del horario del asesor.
- [x] Verificar en navegador que el aviso sustituye al boton y conserva `Nuevo carrito`.
- [x] Verificar con Playwright el enlace compartido y la carga de campos sin exponer datos personales.
- [x] Ejecutar lint y build del frontend.
- [ ] Confirmar el flujo con el usuario antes del commit.

## Correccion 2026-09-23: visibilidad del icono de WhatsApp

Criterio de aceptacion: el icono de WhatsApp debe distinguirse claramente en la tarjeta clara de canal de cierre del comprobante.

- [x] Identificar que la variante activa del recurso es blanca.
- [x] Usar la variante verde del icono solo en la tarjeta de canal de cierre.
- [x] Ejecutar lint y verificar visualmente el comprobante.
- [ ] Confirmar el cambio con el usuario antes del commit.

## Correccion 2026-09-23: disponibilidad en enlace unico de carrito

Criterio de aceptacion: un enlace compartido con `APRO` y token validos debe resolver al asesor asociado por el backend y habilitar la edicion cuando su horario indique disponibilidad, aunque `wa_src` no tenga el valor canonico.

- [x] Identificar que `wa_src=agg` descartaba el alias antes de evaluar el horario.
- [x] Recuperar el alias del asesor desde el contacto devuelto tras validar el token.
- [x] Verificar el enlace reportado dentro del horario configurado.
- [x] Ejecutar lint y build del frontend.
- [ ] Confirmar el flujo con el usuario antes del commit.

## Mejora 2026-09-23: estados globales de interfaz

Criterio de aceptacion: toda superficie principal con datos asincronos o colecciones debe comunicar claramente carga, error y ausencia de contenido, con un patron visual accesible, acciones utiles y sin saltos de estructura innecesarios.

- [x] Auditar los estados existentes en catalogo, carrito y cuenta.
- [ ] Crear el componente global de estado y sus pruebas.
- [ ] Integrar carga, error y vacio en las vistas principales que lo ameritan.
- [ ] Incorporar estado de carga para rutas dinamicas.
- [ ] Documentar el patron para futuras pantallas.
- [ ] Validar en escritorio y movil.
- [ ] Ejecutar pruebas, lint y build.
- [ ] Confirmar el resultado con el usuario antes del commit.

---
Proyecto: [[KOC]]
