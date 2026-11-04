---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: pendiente de QA y reviewer
fecha: 2026-11-03
---

# Fix: la vigencia del enlace de "Continuar por WhatsApp" sale de la configuración existente

- **Fecha**: 2026-11-03
- **Tipo**: /devfix pedido por el dueño
- **Repo y rama**: `backend/` (worktree `worktrees/backend-pedidos`), `feature/pedidos-acceso-por-cuenta` (PR #236). Sin commit ni push.
- **Relacionado**: ADR 017 (B-10), [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Contexto/Entrega - backend ADR 017|Entrega - backend ADR 017]].

## 1. Verificación (solo lectura)

- **Configuración**: admin, Configuraciones de e-Commerce, "Vigencia del carrito en días" (`txtCartLifetimeDays`, `CapaPresentacionAdmin/Views/Ecommerce/_EcommerceConfiguraciones.cshtml`). Se guarda en `dbo.APP_TIENDA_PARAMETRO`, clave `CART_LIFETIME_DAYS` (`EcommerceController`, `GuardarParametroSeguro`). Rango 1-30, defecto 2.
- **Valor en desarrollo**: `CART_LIFETIME_DAYS = 2`, `ACTIVO = 1`. `WHATSAPP_ENLACE_VIGENCIA_DIAS` no existe en la BD (ni en `Web.config`).
- **Cómo la lee hoy la tienda**: `ClienteController.ReadCartLifetimeDays` (BD, luego `appSettings`, defecto 2, ajusta a 1-30). La usa en la respuesta del registro de "Continuar por WhatsApp" (`CART_LIFETIME_DAYS`) y en el correo del carrito compartido ("La sesión normal de este carrito en el portal se conserva por N días. Si necesitas retomarlo más tarde, usa este enlace…").
- **Cómo la usa el Next**: `publicConfig.cartLifetimeDays` va a `cart-store.ts` (`setCartLifetimeDays`, 1-30, defecto 2), que fija la caducidad local del carrito (`expiresAt = ahora + días`, en `localStorage` y cookie). `CartCheckoutView` muestra "La vigencia configurada del carrito es de N días" justo después de registrar el pedido por WhatsApp.

## 2. ¿Es el mismo concepto?

Sí, con una diferencia que se documenta.

- A favor: la tienda y el frontend ya presentan esa cifra al cliente como la duración del carrito que se comparte por WhatsApp (mensaje tras el registro y correo con el enlace). Leerla desde ahí no toca el carrito normal: solo se lee, no se modifica.
- Diferencia de fecha de referencia: el carrito normal del navegador cuenta desde la última escritura local; el enlace de WhatsApp cuenta desde `APP_CLIENTE_WHATSAPP_CONTACTO.FECHA_REGISTRO` (fecha fija, en el servidor). No es un bloqueo porque el parche no cambia ninguna de las dos fechas, solo el número de días del enlace.
- Efecto a conocer: el defecto de la configuración (2) es mucho menor que los 30 días del ADR 017. En desarrollo, 261 de 264 contactos activos tienen más de 2 días de antigüedad, así que sus enlaces pasan a `TOKEN_INVALIDO`. Subir la cifra en el admin alarga también el carrito normal del navegador (máximo 30).

## 3. Causa raíz (RCA)

El ADR 017 (B-10) creó una clave nueva, `WHATSAPP_ENLACE_VIGENCIA_DIAS` (defecto 30, rango 1-90), sin comprobar que el admin ya tenía "Vigencia del carrito en días". Quedaron dos controles para el mismo concepto: el admin cambiaba una cifra que el enlace ignoraba, y la clave nueva no existía en la BD ni en el admin, así que el enlace siempre valía 30 días, distinto de lo que se comunicaba al cliente.

## 4. Parche mínimo

- `CapaNegocio/SharedCartStatusPolicy.cs`: `ParametroVigenciaDias = "CART_LIFETIME_DAYS"`, defecto 2, rango 1-30 (el del admin), lectura como `ReadCartLifetimeDays`. Nuevo `ResolverVigenciaDias(valor, out incidencia)`; `NormalizarVigenciaDias` lo envuelve. `EnlaceVigente` ajusta al mismo rango. Un valor desmedido no alarga el enlace más de 30 días.
- `CapaPresentacionTienda/Controllers/CarritoController.cs`: `LeerVigenciaEnlaceDias` registra con `Trace.TraceWarning` una vez por tipo de incidencia (sin valor, no numérico, fuera de rango), sin repetir el valor recibido ni datos personales.
- `README.md` (sección ADR 017 y configuración), `config/secretos-tienda.example.config` (se quita la clave antigua).
- Pruebas ajustadas: `WhatsappEnlaceAccesoTests.cs` (rango 1-30, defecto 2) y `ConfiguracionAccesoAdr017Tests.cs` (sin la clave antigua).

## 5. Test de regresión

`tests/KelorMVC.Tests/Services/WhatsappVigenciaConfiguradaTests.cs` (7 pruebas):
- la clave leída es `CART_LIFETIME_DAYS`;
- 7 días configurados: válido a los 6 y a los 7, caduca a los 8;
- sin valor o inválido: 2 días;
- rango 1-30, y `EnlaceVigente` no supera 30;
- la incidencia no repite el valor recibido;
- el controlador no contiene la clave antigua.

**Fallaban antes**: con el código anterior (más un método `ResolverVigenciaDias` provisional) fallaron 6 de 7: `Expected:<CART_LIFETIME_DAYS> Actual:<WHATSAPP_ENLACE_VIGENCIA_DIAS>`; defecto `Expected:<2> Actual:<30>`; tope `Expected:<30> Actual:<90>`; `EnlaceVigente` a 60 días con 90 seguía vigente; el controlador contenía la clave antigua. La prueba de 7 días (6 válido, 8 caduca) pasa también antes, porque la aritmética de la política siempre dependió del número recibido; lo que fallaba era qué clave se leía y su defecto y tope.

## 6. Verificación

- `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: 773 aprobadas, 0 falladas, 11 omitidas (las `Real_*` con BD). Antes del cambio 766 y 11; +7 pruebas nuevas. Una prueba existente se ajustó al nuevo tope (de 90 a 30).
- Escáner `tools/secretos/escanear-secretos.ps1 -Modo arbol`: 0 hallazgos.
- Límites: no se probó contra IIS ni staging; el valor de producción de `CART_LIFETIME_DAYS` no se consultó.

## 7. Pendiente para el dueño

- Decidir si 2 días de enlace es lo deseado, o si el admin debe dejar el valor más alto (máximo 30). Hoy, con 2, casi todos los enlaces existentes en desarrollo caducan.
- Revisar el valor de `CART_LIFETIME_DAYS` en producción antes de desplegar.

## 8. Ronda 2 (R-1 de la revisión, 2026-11-03)

Hallazgo R-1 (Mayor): el correo del carrito compartido (`ClienteController`, `BuildSharedCartEmailHtml`) decía que la sesión normal se conserva N días y que se podía "retomar más tarde" con el enlace. Con el fix el enlace vence a la vez o antes, así que la promesa era falsa. Es la única plantilla con ese texto (búsqueda en `.cs`, `.cshtml` y `.html`; los otros hallazgos son el texto del admin, que describe la sesión normal y es correcto).

**Cambios**
- `CapaNegocio/SharedCartStatusPolicy.cs`: nuevo `TextoVigenciaEnlace(dias, vencimientoLocal)`. Texto: "Este enlace vale N dias desde que registraste tu carrito: puedes abrirlo hasta el D de mes de AAAA a las H:MM AM/PM (hora local), siempre que el carrito no haya sido convertido en pedido." Sin tildes, como el resto del correo.
- `CapaPresentacionTienda/Controllers/ClienteController.cs`: `BuildWhatsappLinkValidityText` calcula `FECHA_REGISTRO` + días (misma regla que el acceso por enlace; si no halla el contacto cuenta desde ahora) y lo convierte a la zona horaria del horario de atención. `BuildSharedCartEmailHtml` recibe el texto y se quita la comparación con la sesión normal.
- Tests: `WhatsappVigenciaConfiguradaTests.cs` (+3) y `SharedCartEmailTotalsTests.cs` (firma con el texto y aserción de que sale en el HTML).

**Fallaban antes** (con un `TextoVigenciaEnlace` provisional vacío y el controlador anterior): `String '' does not contain string '2 dias'`, `String '' does not contain string '1 dia '` y `La promesa anterior ya no es cierta` (el controlador aún tenía "retomarlo mas tarde").

**Cifras**: `dotnet test`: 776 aprobadas, 0 falladas, 11 omitidas (antes 773; +3). Escáner `-Modo arbol`: 0 hallazgos.

**Texto del checkout en el Next** (solo lectura, `worktrees/frontend-pedidos`, `CartCheckoutView.tsx`, `buildCartLifetimeCopy`): "La vigencia configurada del carrito es de N días" (y en inglés "The cart session is configured to last N days"). No promete nada falso: N es el mismo valor que ahora vale para el enlace. Queda incompleto: no dice que el enlace cuenta desde el registro ni da la fecha de vencimiento, y la sesión del navegador se renueva con cada cambio mientras el enlace no. No se cambió.

---
Proyecto: [[KOC]]

## Decisión del dueño (2026-11-03)
- **Vigencia:** el dueño mantiene `CART_LIFETIME_DAYS` = **2 días**.
- **Se acepta el efecto:**
  - los enlaces de "Continuar por WhatsApp" caducan a los 2 días de `FECHA_REGISTRO` del contacto, aunque el cliente siga editando el carrito;
  - en dev, 261 de 264 enlaces activos pasan a `TOKEN_INVALIDO` al desplegar.
- **Antes de desplegar en producción:** revisar allí el valor de `CART_LIFETIME_DAYS`, solo con SELECT.
