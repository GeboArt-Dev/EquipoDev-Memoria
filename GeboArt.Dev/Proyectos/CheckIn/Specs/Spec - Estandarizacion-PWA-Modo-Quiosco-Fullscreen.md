---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-19
p1_backlog: 1
modulo: "Estandarización PWA Modo Quiosco Fullscreen"
---

# Spec - Estandarización PWA Modo Quiosco Fullscreen (manifest.webmanifest + Service Worker para terminales físicas)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro]]

## 1. Objetivo
Las terminales físicas de marcaje (`/kiosk` y `/pair`) desplegadas en tablets de sucursales (iPadOS y Android) operan actualmente sobre navegadores web convencionales, exhibiendo barras de navegación, botones de recarga y gestos táctiles que propician cierres accidentales, navegación no autorizada fuera del sistema y pantallas de error ("Sin conexión") ante micro-cortes de red `[Seguro]`. La estandarización PWA Modo Quiosco Fullscreen transforma la aplicación en una Progressive Web App instalable a pantalla completa con soporte determinista offline-first para assets críticos de interfaz y blindaje de gestos táctiles `[Seguro]`. Beneficia a Supervisores de Sucursal, Oficiales de Operaciones, Colaboradores en registro de asistencia y Administradores de TI `[Seguro]`.

## 2. Historias de Usuario

- **HU-01 (Manifiesto de Aplicación Web y Metadatos de Quiosco Fullscreen)**: Como Administrador de TI o Supervisor de Sucursal, quiero que CheckIn cuente con un manifiesto canónico PWA (`manifest.webmanifest`) y metadatos específicos para iOS y Android, para instalar la aplicación en la pantalla de inicio de tablets corporativas con nombre institucional, iconos dedicados y visualización a pantalla completa sin barras de navegación del explorador `[Seguro]`.
- **HU-02 (Detección de Visualización Standalone y Asistente de Instalación en Terminales)**: Como Supervisor o Encargado de Sucursal que aprovisiona una nueva tablet física en `/kiosk` o `/pair`, quiero que el sistema detecte si la vista se ejecuta dentro de un navegador estándar y presente una guía contextual asistida para instalarla como app fija de quiosco, para garantizar que la terminal quede formalmente fijada antes de entregarla al uso de los colaboradores `[Seguro]`.
- **HU-03 (Resiliencia Operativa y Cacheo de Assets de UI vía Service Worker)**: Como Colaborador o Supervisor en sucursal con conectividad inestable, quiero que la interfaz de marcaje del quiosco físico mantenga su disponibilidad operativa visual y preserve sus assets estáticos (layouts, fuentes, iconos y componentes base) frente a micro-cortes de internet, para evitar que la tablet exhiba la pantalla de fallo de conexión del navegador y se interrumpa el flujo de registro `[Seguro]`.
- **HU-04 (Blindaje de Gestos Táctiles y Prevención de Pull-to-Refresh Accidental)**: Como Supervisor de Sucursal, quiero que la vista de quiosco anule los comportamientos de recarga por deslizamiento vertical ("pull-to-refresh"), rebotes de scroll y gestos accidentales de navegación hacia atrás o zoom descontrolado, para asegurar que la tablet montada en pared o mostrador mantenga una experiencia táctil equivalente a un dispositivo de quiosco dedicado de hardware `[Seguro]`.
- **HU-05 (Persistencia de Identidad de Terminal y Arranque Directo tras Reinicio)**: Como Encargado de Sucursal, quiero que al abrir el icono instalado de la PWA tras un reinicio físico o descarga de batería de la tablet, el sistema cargue de manera inmediata y directa el quiosco activo vinculado a la sucursal sin perder el contexto de sesión ni exigir un nuevo enrolamiento QR u OTP, para mantener la continuidad operativa diaria de la terminal `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Manifiesto de Aplicación Web y Metadatos de Quiosco Fullscreen

```gherkin
Escenario: Resolución del manifiesto PWA con propiedades de modo quiosco
  Dado que un dispositivo móvil, tablet o emulador accede a la URL "/manifest.webmanifest" (o manifest.json)
  Cuando el cliente HTTP solicita el recurso
  Entonces la respuesta entrega código de estado 200 con encabezado "Content-Type: application/manifest+json"
  Y el payload JSON contiene las propiedades mandatorias:
    | Propiedad | Valor Esperado |
    | name | "CheckIn — Terminal de Asistencia" |
    | short_name | "CheckIn" |
    | start_url | "/kiosk" |
    | display | "standalone" |
    | background_color | "#0F172A" |
    | theme_color | "#0F172A" |
    | orientation | "any" |
  Y el arreglo "icons" define recursos válidos en formatos PNG y SVG con propósitos "any" y "maskable" para tamaños mínimos 192x192 y 512x512 píxeles.

Escenario: Soporte estandarizado para dispositivos Apple iOS / iPadOS
  Dado que un navegador Safari en iPadOS o iOS solicita cualquier vista HTML de CheckIn
  Cuando se analiza el elemento "<head>" del documento
  Entonces se identifican las etiquetas de integración web de Apple:
    | Meta / Enlace | Atributo / Valor |
    | meta name="apple-mobile-web-app-capable" | content="yes" |
    | meta name="apple-mobile-web-app-status-bar-style" | content="black-translucent" |
    | meta name="apple-mobile-web-app-title" | content="CheckIn" |
    | link rel="apple-touch-icon" | referencia a imagen PNG cuadrada sin transparencias (180x180 o 192x192) |
```

### HU-02: Detección de Visualización Standalone y Asistente de Instalación en Terminales

```gherkin
Escenario: Detección de ejecución en navegador web estándar en la ruta de quiosco
  Dado que un usuario abre "/kiosk" o "/pair" desde un navegador móvil (Safari, Chrome)
  Cuando la consulta de medios "display-mode: standalone" y la propiedad "window.navigator.standalone" resultan falsas
  Entonces el sistema muestra en la cabecera o esquina inferior una alerta accesible no intrusiva: "Terminal no fijada: Instalar como Quiosco"
  Y se presenta un botón de acción "Instalar / Ver Guía".

Escenario: Disparo de instalación nativa en navegadores Chromium
  Dado que el navegador soporta el evento "beforeinstallprompt"
  Cuando el usuario pulsa sobre el botón "Instalar / Ver Guía"
  Entonces el sistema previene la acción por defecto del navegador y desencadena el prompt nativo de instalación PWA
  Y si el usuario confirma la instalación, el banner contextual se oculta de inmediato.

Escenario: Despliegue de guía visual paso a paso para iPadOS / Safari
  Dado que el dispositivo es identificado como iPadOS o Safari en iOS donde "beforeinstallprompt" no está soportado
  Cuando el usuario pulsa sobre "Instalar / Ver Guía"
  Entonces se abre un modal accesible "<dialog>" detallando las instrucciones gráficas:
    1. Pulsar el icono "Compartir" de Safari (cuadrado con flecha hacia arriba).
    2. Seleccionar la opción "Agregar a la pantalla de inicio".
    3. Confirmar la adición y abrir CheckIn desde el nuevo icono en la pantalla principal.

Escenario: Supresión de banner en modo quiosco standalone
  Dado que la aplicación se ejecuta desde el icono instalado en pantalla de inicio con "display-mode: standalone" activo
  Cuando se renderizan las rutas "/kiosk" o "/pair"
  Entonces el banner y las alertas de instalación permanecen completamente ocultos.
```

### HU-03: Resiliencia Operativa y Cacheo de Assets de UI vía Service Worker

```gherkin
Escenario: Registro exitoso del Service Worker en terminales cliente
  Dado que el navegador cliente soporta la API "serviceWorker" en entorno de producción o local seguro (HTTPS / localhost)
  Cuando se carga la aplicación CheckIn
  Entonces el script del Service Worker se registra satisfactoriamente con ámbito "/"
  Y la consola no genera excepciones de registro de ciclo de vida.

Escenario: Cacheo determinista de interfaz estática (App Shell)
  Dado que el Service Worker se activa por primera vez
  Cuando entra en fase de instalación
  Entonces almacena en el Cache Storage institucional los bundles de estilos CSS, scripts JavaScript de la interfaz, fuentes web locales y logotipo institucional.

Escenario: Comportamiento ante micro-corte de red en la tablet de sucursal
  Dado que una tablet en modo quiosco "/kiosk" sufre una pérdida temporal de conexión a internet
  Cuando el colaborador pulsa sobre la pantalla o el navegador efectúa un refresco de interfaz
  Entonces el Service Worker sirve inmediatamente los assets estáticos desde el caché local sin mostrar la pantalla de error "Sin conexión" del navegador
  Y la interfaz del quiosco presenta un distintivo visual sutil en la cabecera: "Modo sin conexión temporal — Reconectando..."
  Y en cuanto la conexión de red se restablece, el distintivo se actualiza automáticamente a "En línea" en menos de 3 segundos sin requerir recarga manual.
```

### HU-04: Blindaje de Gestos Táctiles y Prevención de Pull-to-Refresh Accidental

```gherkin
Escenario: Bloqueo de recarga por deslizamiento vertical en quiosco
  Dado que la tablet muestra la ruta "/kiosk" en modo táctil
  Cuando un usuario o colaborador desliza el dedo hacia abajo desde el borde superior de la pantalla
  Entonces el comportamiento nativo de "pull-to-refresh" no se ejecuta
  Y el contenedor principal retiene la propiedad de estilo "overscroll-behavior-y: none".

Escenario: Prevención de zoom accidental por doble pulsación
  Dado que un colaborador interactúa rápidamente con el teclado numérico o los botones de marcaje en el quiosco
  Cuando ejecuta toques sucesivos en menos de 300 ms
  Entonces el viewport no sufre ampliaciones de zoom no deseadas
  Y los elementos táctiles operan bajo "touch-action: manipulation".

Escenario: Anulación de selección accidental de texto y menús contextuales en quiosco
  Dado que un usuario mantiene presionado el dedo sobre etiquetas de texto o títulos de la pantalla de quiosco
  Cuando transcurre el tiempo de pulsación larga (long press)
  Entonces no se despliega el menú contextual de copiar/pegar ni barras de selección de texto
  Y el layout del quiosco aplica "user-select: none".
```

### HU-05: Persistencia de Identidad de Terminal y Arranque Directo tras Reinicio

```gherkin
Escenario: Apertura directa de terminal previamente vinculada
  Dado que una tablet física fue vinculada exitosamente con una sucursal mediante sesión de dispositivo válida ("checkin_kiosk_session")
  Cuando la tablet se apaga, se reinicia y el operador pulsa el icono de CheckIn en la pantalla de inicio
  Entonces la PWA se lanza en pantalla completa en "/kiosk"
  Y el quiosco reconoce automáticamente la sucursal y terminal asignada sin mostrar el formulario de emparejamiento "/pair"
  Y la pantalla queda lista para recibir marcajes en un tiempo inferior a 2.5 segundos.

Escenario: Intento de apertura de quiosco sin vinculación previa
  Dado que una tablet nueva abre la PWA instalada sin contar con una sesión de quiosco activa
  Cuando la aplicación intenta inicializar "/kiosk"
  Entonces el sistema redirige de forma segura a la pantalla de emparejamiento "/pair"
  Y despliega el código QR y campo OTP para que el supervisor autorice la terminal.
```

## 4. Prioridad MoSCoW por Historia

- **HU-01 (Manifiesto de Aplicación Web y Metadatos PWA)**: `Must` `[Seguro]`. Requisito habilitante sin el cual los sistemas operativos móviles no permiten la instalación ni el modo standalone.
- **HU-02 (Detección Standalone y Asistente de Instalación)**: `Must` `[Seguro]`. Crítico para que los supervisores de sucursal puedan instalar correctamente la app en tablets sin soporte técnico presencial especializado.
- **HU-03 (Resiliencia Operativa y Cacheo de Assets vía Service Worker)**: `Must` `[Seguro]`. Garantiza que micro-cortes de Wi-Fi o datos móviles en sucursales no dejen la pantalla en blanco ni rompan el quiosco.
- **HU-04 (Blindaje de Gestos Táctiles y Pull-to-Refresh)**: `Should` `[Probable]`. Impide sabotajes involuntarios o salidas accidentales de la pantalla de marcaje por parte de los colaboradores.
- **HU-05 (Persistencia de Identidad y Arranque Directo de Terminal)**: `Must` `[Seguro]`. Vital para la autonomía de la sucursal ante cortes de energía o reinicios programados del hardware.
- **HU-06 (Sincronización Asíncrona de Marcajes Offline en Cola IndexedDB)**: `Won't` `[Seguro]`. La captura y sincronización de marcajes fuera de línea (offline punches) con almacenamiento local cifrado se reserva para una iteración posterior tras la auditoría de seguridad biométrica y no-repudio.

## 5. Fuera de Alcance

- Almacenamiento local de fotografías biométricas o registros de asistencia fuera de línea (los marcajes continúan requiriendo verificación server-side y validación de geocerca en esta entrega) `[Seguro]`.
- Bloqueo de sistema operativo a nivel MDM (Mobile Device Management) o Modo Supervisado de Apple (Guided Access / Kiosk Mode de hardware debe ser configurado en el sistema operativo por el administrador de la tablet si requiere restringir el botón de inicio físico) `[Seguro]`.
- Publicación de empaquetados nativos en tiendas de aplicaciones (Apple App Store o Google Play Store) `[Seguro]`.
- Modificaciones en la lógica de cálculo salarial, turnos o generación de reportes laborales dominicanos `[Seguro]`.

## 6. Métricas de Éxito

1. **Tiempo de Arranque de la PWA Standalone**: $\le 2.0$ segundos en cargar la pantalla interactiva de marcaje en `/kiosk` desde el icono de inicio en dispositivos tablet estándar `[Seguro]`.
2. **Puntuación PWA en Auditoría Lighthouse**: Puntuación de $100\%$ en la categoría de Progressive Web App (manifiesto válido, meta tags, Service Worker activo e instalación disponible) `[Seguro]`.
3. **Tasa de Errores de Conexión en Pantalla ("Sin Conexión")**: Reducción al $0\%$ de pantallas de caída del explorador ante micro-cortes de red inferiores a 60 segundos en sucursales `[Probable]`.
4. **Incidencias por Recarga Accidental en Sucursales**: $0$ reportes de recargas involuntarias o pérdida del formulario de quiosco provocadas por gestos de deslizamiento táctil `[Probable]`.
5. **Autonomía de Instalación en Sucursal**: $\ge 95\%$ de supervisores completan la instalación en pantalla de inicio en menos de 2 minutos siguiendo la guía asistida interactiva `[Probable]`.

## 7. Preguntas Abiertas

1. **Estrategia de Orientación en Manifiesto**: ¿Debe restringirse la orientación en el manifiesto a `portrait` exclusivamente o mantenerse en `any` para admitir quioscos fijados en soportes horizontales (landscape) de mostrador? `[Probable]`
2. **Política de Actualización del Service Worker**: Cuando se despliegue una nueva versión de CheckIn en producción, ¿debe el Service Worker actualizarse en segundo plano con activación inmediata (`skipWaiting`) o esperar al próximo ciclo de inactividad de 30 segundos sin usuarios frente a la cámara? `[Probable]`
3. **Visibilidad del Banner en Rutas Administrativas**: Además de `/kiosk` y `/pair`, ¿conviene desplegar la sugerencia de instalación en `/admin/dispositivos` para que el administrador web pueda previsualizar la experiencia de terminal desde su panel de control? `[Probable]`

---
Spec lista para aprobación del dueño.
