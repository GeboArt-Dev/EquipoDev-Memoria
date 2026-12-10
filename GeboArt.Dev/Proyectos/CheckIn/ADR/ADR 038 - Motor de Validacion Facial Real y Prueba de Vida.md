---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
numero: 38
estado: aprobado por el dueño (2026-12-09)
fecha: 2026-12-09
autor: architect
---
# ADR 038 - Motor de Validación Facial Real y Prueba de Vida

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]
Estado: **pendiente de aprobación del dueño**
Origen: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - integrar-motor-facial-real|Decisión - Integrar un motor de validación facial real]] (2026-12-09)
Relacionados: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 011 - Marcaje con Selfie y Validacion Facial Antisuplantacion|ADR 011]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 014 - Sistema de Colaboradores Onboarding con OCR Biometria Facial y Enrolamiento OTP|ADR 014]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 029 - Auto-Onboarding OCR Cedula y Enrolamiento OTP Quiosco|ADR 029]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 034 - Estandarizacion PWA Modo Quiosco Fullscreen|ADR 034]]
Specs que desbloquea: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - antifraude-marcaje|Spec - Antifraude (#25b, P-1, H1, H5)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-offline-quiosco|Spec - Marcaje offline del quiosco (#24, P-2)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-con-selfie-y-validacion-facial|Spec - Marcaje con selfie]]

---

## 0. Pre-flight de memoria

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` de la organización (HV-FE-001) solo regula primitivas Baseline en interfaz; se respeta en §3.
- [Seguro] El aprendizaje del proyecto `Proyectos/CheckIn/Aprendizajes/Hipotesis-Validadas.md` (2026-11-08, §3.3) afirma que la «inferencia biométrica» se desacopló «mediante APIs especializadas» con coste de US$0.048 por alta. El código lo contradice: el único motor que existe es el simulado (§1). **Esa afirmación no debe usarse como evidencia de coste ni de viabilidad biométrica**; se recomienda al dueño anotarla como no verificada.
- [Grounding Memoria]: Se descarta la alternativa «extracción biométrica en el navegador como fuente de verdad» debido a la decisión histórica ADR 011 §3 alt. 3 registrada en el ADR 011 (consumo de datos, calentamiento y tiempos de carga en móviles de gama baja), reforzada aquí por un motivo de seguridad (el cliente no es confiable, §4 opción D).
- [Grounding Memoria]: El ADR 011 §3 alt. 4 descartó **acoplar** las rutas al SDK de un proveedor cloud por coste en pymes y dependencia. Este ADR mantiene ese criterio: cualquier motor entra detrás de la interfaz de dominio y por variable de entorno.
- [Grounding Memoria]: El ADR 034 §4.3 y §6.1 prohíben guardar selfies o vectores en el navegador. Ninguna opción recomendada lleva plantillas al dispositivo; la validación de marcas offline ocurre en el servidor al sincronizar (Spec #24, P-2).

---

## 1. Estado actual (verificado en el código, rama `development`, 2026-12-09)

| # | Hecho | Evidencia | Certeza |
|---|---|---|---|
| E1 | El servicio activo es el simulado, sin selección por entorno. | `src/lib/domain/biometrics/service.ts:9` (`new MockFaceBiometricService()`); `setFaceBiometricService` solo se llama en tests. | [Seguro] |
| E2 | El simulado devuelve 0.94, coincidencia y `livenessOk = true` con cualquier foto real; 0.85 y coincidencia si no hay referencia. | `src/lib/domain/biometrics/mock.ts:66-84`. | [Seguro] |
| E3 | Interfaz única `compareFaces(selfie, reference, threshold)` con resultado `{score, isMatch, livenessOk, confidence, details}`. No separa enrolamiento de verificación ni tiene estado «no concluyente». | `src/lib/domain/biometrics/types.ts`. | [Seguro] |
| E4 | Dos puntos de llamada, ambos síncronos en la petición del marcaje: móvil y quiosco. | `src/app/api/punches/route.ts:139` y `src/app/api/kiosk/punch/route.ts:197`. | [Seguro] |
| E5 | Si falla el descifrado de la referencia se compara contra un buffer vacío, y con el simulado eso equivale a «coincide» (aprobación silenciosa). | `punches/route.ts:131-135`, `kiosk/punch/route.ts:190-194`. | [Seguro] |
| E6 | `faceTemplateEnc` **no es un vector**: guarda la **foto de enrolamiento completa** cifrada con AES-256-GCM. Solo se escribe en el canje de la invitación de onboarding. | `src/lib/devices/invitations.ts:169-176, 197`; `prisma/schema.prisma:346`. | [Seguro] |
| E7 | La clave de cifrado cae a `SESSION_SECRET` y, si tampoco existe, a una **clave por defecto escrita en el código**. `BIOMETRIC_ENCRYPTION_KEY` no figura en `.env.example`. | `src/lib/domain/biometrics/crypto.ts:7, 21-26`; `.env.example`. | [Seguro] el código; [Probable] que producción cifre con la derivada de `SESSION_SECRET`. |
| E8 | El revisor nunca ve la foto de referencia: se firma `biometrics-templates/.../reference.webp`, pero ningún código sube ese objeto. | `src/lib/punch/review-queries.ts:110-111`; `supabase-storage.ts` solo sube a `selfies-punches`. | [Seguro] |
| E9 | El resultado de subir la selfie se ignora: si Supabase falla, el marcaje guarda un `selfieKey` sin objeto. | `punches/route.ts:145`, `kiosk/punch/route.ts:202`. | [Seguro] |
| E10 | `selfieRetentionDays` (30/60/90/180, por defecto 90) se configura pero **no existe proceso de purga**. | `prisma/schema.prisma:227`; `company-validation.ts:58`; sin coincidencias en jobs/cron. | [Seguro] |
| E11 | Umbral duplicado: `DEFAULT_FACE_MIN_SCORE = 0.80` (biometría) y `FACE_MIN_SCORE = 0.8` (reglas). `evaluatePunch` recalcula `FACE_MISMATCH` desde el score e ignora `isMatch`. | `types.ts:3`; `src/lib/punch/evaluate.ts:5, 41-42`. | [Seguro] |
| E12 | Colaboradores que dan consentimiento por `/api/employee/biometric-consent` no capturan foto de referencia; la versión del consentimiento la envía el cliente. | `src/app/api/employee/biometric-consent/route.ts:8-11, 31-37`. | [Seguro] |
| E13 | Captura: 640×480, WebP 0.82 (JPEG 0.85 de reserva), foto fija, cámara frontal. Límite servidor 2.5 MB. | `kiosk/terminal-view.tsx:175, 217`; `marcar/camera-capture-modal.tsx:175`. | [Seguro] |
| E14 | Infraestructura: app en **Netlify Free** (funciones serverless), BD y Storage en **Supabase Free, región East US (N. Virginia)**. Los datos ya residen fuera de RD. | `Proyectos/CheckIn/DESPLIEGUE.md` §1. | [Seguro] |
| E15 | `instrumentation.ts` ya ejecuta un chequeo de arranque (ADR 037); es el punto natural para el guard de producción. | `src/instrumentation.ts`. | [Seguro] |

**Consecuencia.** [Seguro] Hoy no existe verificación facial ni prueba de vida en producción; `FACE_MISMATCH` y `LIVENESS_FAILED` solo los produce el simulado con imágenes de prueba. E5, E7, E8, E9 y E10 son deudas que este ADR corrige porque un motor real las vuelve críticas.

---

## 2. Requisitos

| ID | Requisito | Fuente |
|---|---|---|
| R1 | Verificación **1:1** de la selfie contra la referencia del colaborador (identificado antes por sesión o por código + PIN). 1:N queda fuera (ADR 019, Spec #25b H15). | Decisión del dueño; Spec selfie H4 |
| R2 | **Prueba de vida pasiva**: detectar foto impresa y pantalla sin pedir gestos; resultado tri-estado `superada / fallida / no concluyente`. | Spec #25b H1, PR-4 |
| R3 | Latencia añadida **≤ 1 s p95** por marca; confirmación en pantalla < 4 s. | Spec #25b H1 y §9.4 |
| R4 | Funciona en **quiosco y móvil** con la captura actual de foto fija (E13) y en **marcas offline validadas al sincronizar** (sin sesión de vídeo en vivo). | ADR 012, ADR 034, Spec #24 P-2 |
| R5 | Procesamiento en **servidor**; el cliente nunca decide ni recibe plantillas. | ADR 011, ADR 034 §6.1 |
| R6 | Coste sostenible a escala pyme: 50 a 2.000 colaboradores × 4 marcas/día. | Decisión del dueño |
| R7 | Ley 172-13: consentimiento previo, transferencia internacional informada, minimización, retención y borrado, derechos de acceso. | Spec #25b §7 |
| R8 | **Fallo seguro**: si el motor no responde, la marca se guarda en `PENDING`; nunca se rechaza en silencio ni se aprueba sola. | Brief del dueño; Spec #25b PR-1, PR-2 |
| R9 | Exención de la prueba de vida por discapacidad (estado `EXEMPT`), sin dato médico. | Spec #25b H5 |
| R10 | El simulado no puede ejecutarse en producción. | Brief del dueño |

### 2.1 Volumen de referencia

Supuesto: 4 marcas por colaborador y día, 26 días laborables al mes [Probable] → **104 marcas por colaborador al mes**.

| Colaboradores (agregado de todos los clientes) | Marcas/mes | Pico estimado (40 % de la plantilla en 10 min) |
|---|---|---|
| 50 | 5.200 | 0,03 marcas/s |
| 500 | 52.000 | 0,33 marcas/s |
| 2.000 | 208.000 | 1,3 marcas/s |

[Probable] Como CheckIn es multi-tenant, el volumen relevante para un coste fijo es el **agregado de todos los clientes**, no el de una empresa.

### 2.2 ¿Se guardan plantillas biométricas?

**Sí, y ya se guardan hoy** (E6: la foto de enrolamiento cifrada es dato biométrico). Propuesta (§5.6): guardar **el vector (embedding) cifrado y versionado por modelo** y **conservar la foto de referencia cifrada**, porque (a) el revisor la necesita junto a la selfie (Spec #25b H3) y (b) permite recalcular vectores al cambiar de modelo sin re-enrolar a todos. Las selfies de marcaje **no** generan plantilla; se purgan según `selfieRetentionDays`. La conservación de la foto es decisión del dueño (Q3) y punto para el abogado (L3).

---

## 3. Decisión de stack visual y UI

- **Librería de componentes UI**: ninguna nueva. Se reutilizan FlyonUI y los componentes existentes del proyecto (ADR 016). [Seguro] El cambio visual es mínimo: mensajes de estado, reintento de captura y etiquetas de evidencia.
- **Iconografía**: `lucide-react` (ya instalado, `package.json`). Sin paquetes nuevos.
- **Visualización de datos**: no aplica.
- **Layout Shell**: sin cambios (Sidebar, Topbar con selector claro/oscuro, Bento Grid existentes).
- **Primitivas Baseline (HV-FE-001)**: el aviso de reintento usa el `<dialog>` o el patrón de modal ya usado en `camera-capture-modal.tsx`; no se añade ninguna librería de detección facial en el cliente. La API `FaceDetector` del navegador **no** es Baseline y no se usa.
- **Autorización de dependencias**: `frontend-dev` **no** queda autorizado a instalar paquetes de visión en el cliente. `backend-dev` queda autorizado a instalar, **solo dentro del servicio `services/face`**, `onnxruntime-node` y `sharp` (decodificación de imagen), sujeto a la aprobación de la opción C por el dueño. Si el dueño eligiera la opción A, se autorizaría `@aws-sdk/client-rekognition` en la app y `@aws-amplify/ui-react-liveness` en el cliente.

---

## 4. Opciones evaluadas

Precios consultados el 2026-12-09 (fuentes en §11). Coste por marca = verificación 1:1 + prueba de vida.

### A. AWS Rekognition (CompareFaces + Face Liveness)
- Flujo de prueba de vida: el backend crea una sesión (`CreateFaceLivenessSession`), el componente Amplify `FaceLivenessDetector` **transmite vídeo desde el navegador directamente a AWS** (`StartFaceLivenessSession`) y el backend lee el resultado y una imagen de referencia (`GetFaceLivenessSessionResults`) [Seguro, documentación AWS]. La comparación 1:1 posterior usa `CompareFaces` [Seguro].
- El reto pide encajar la cara en un óvalo y mantenerla quieta mientras la pantalla emite **destellos de colores** [Seguro, Service Card de AWS]. No es pasiva en el sentido de R2, añade varios segundos [Probable] y los destellos exigen cuidado de accesibilidad (fotosensibilidad) [Probable].
- Certificación iBeta ISO 30107-3 PAD nivel 1 y 2 [Seguro, carta de iBeta y FAQ de AWS]. CompareFaces: TMR y TNMR > 99,9 % en la evaluación de iBeta con umbral 95 sobre imágenes de alta calidad [Seguro según la Service Card; no es una prueba con datos de RD].
- **No sirve para marcas offline** (R4): la sesión de vídeo debe ser en vivo; al sincronizar solo queda una foto fija [Seguro por diseño del flujo].
- Precio: CompareFaces US$0,001/imagen en el primer millón mensual en US East; Face Liveness US$0,015/chequeo en el primer tramo, cobrado también si falla y por cada reintento [Probable: cifras de terceros y de re:Post; la página oficial no devolvió la cifra exacta].
- Privacidad: añade a AWS como encargado biométrico; permite excluirse del uso del contenido para mejorar el servicio con una política de AWS Organizations [Seguro].

### B. Azure AI Face (Verify + Liveness with Verification)
- Flujo equivalente al de AWS: el servidor crea la sesión y el SDK web del navegador ejecuta la prueba con un token de sesión; «liveness with verification» compara además contra una imagen dada [Seguro, documentación Microsoft].
- **Acceso limitado**: identificación, verificación y liveness requieren aprobación previa mediante formulario; la prueba de vida está disponible solo para «clientes y socios gestionados por Microsoft» [Seguro según la documentación consultada]. [Probable] GeboArt no califica hoy, lo que **bloquea la opción de entrada**.
- Precio: Liveness US$15 por 1.000 y Liveness with Verification US$15,50 por 1.000 transacciones (anuncio oficial de febrero de 2024; las páginas de precio actuales no mostraron la cifra) [Probable].
- Misma limitación offline que A [Seguro por diseño].

### C. Servicio propio de código abierto (recomendada)
- Microservicio sin estado `checkin-face` en contenedor, CPU, ONNX Runtime: detector de rostro + extractor de vector (familia ArcFace) + clasificador **pasivo** de suplantación sobre foto fija (familia MiniFASNet).
- **Licencias** [Seguro]: el código de InsightFace es MIT, pero los **pesos preentrenados** (`buffalo_l`, `antelopev2`) son solo para investigación no comercial; su uso comercial exige licencia de InsightFace (precio no publicado). MiniFASNet de Minivision figura como Apache-2.0 en fuentes secundarias [Probable; verificar el LICENSE oficial]. Hay extractores con licencia permisiva (por ejemplo SFace de OpenCV Zoo) cuya licencia y precisión hay que verificar [Especulando].
- Precisión: ArcFace está entre los modelos abiertos de referencia [Probable]; un modelo permisivo más pequeño rinde menos [Probable]. La prueba de vida pasiva de un solo fotograma **no está certificada** y es más débil ante reproducciones de pantalla de alta calidad o máscaras [Probable]; el autor del port ONNX declara ~98 % en su propio set [Especulando para nuestros datos]. Se exige el piloto de la Spec #25b §9 (≥ 95 % de 200 ataques; ≤ 2 % de falsos positivos).
- Funciona con la **foto fija actual** y **al sincronizar marcas offline** (R4) [Seguro por diseño: no necesita vídeo].
- Latencia: inferencia CPU estimada 100-300 ms por selfie, más red intra-región [Especulando; se mide en T-B12].
- Privacidad: ningún encargado biométrico nuevo aparte del proveedor del contenedor; región elegible (misma de Supabase); las imágenes no se persisten en el servicio.
- Coste: fijo por instancia, marginal casi nulo por marca. Rango orientativo US$30-120/mes para 1-2 instancias de 2 vCPU/4 GB [Especulando: requiere cotización]. Si se elige ArcFace: licencia InsightFace adicional [Especulando: precio desconocido].
- No cabe en Netlify Functions (tamaño del runtime y modelos, arranques en frío) [Probable]; requiere un host de contenedores.

### D. Procesamiento en el navegador (MediaPipe, Human, face-api.js)
- El cliente calcula vector y vivacidad. **El servidor no puede confiar en el resultado**: un atacante modifica el JavaScript o envía un resultado fabricado [Seguro]. Viola R5 y el ADR 011.
- Solo es útil como **ayuda de encuadre** (hay cara, está centrada), y para eso basta el aviso de luminancia existente.

### E. Híbrido: C en cada marca + AWS Face Liveness solo en el enrolamiento (opcional, fase 2)
- La referencia es el ancla de confianza: certificar con vídeo en vivo **una vez por colaborador** (US$0,015 + 0,001) impide enrolar con una foto de otra persona, sin coste por marca.
- Añade AWS como encargado solo en el enrolamiento y la dependencia `@aws-amplify/ui-react-liveness` en el flujo de onboarding.

### 4.1 Tabla comparativa

| Criterio | A. AWS Rekognition | B. Azure AI Face | C. Servicio propio | D. Navegador | E. Híbrido C + AWS enrolamiento |
|---|---|---|---|---|---|
| Precisión 1:1 | Muy alta; iBeta > 99,9 % (umbral 95) [Seguro, del proveedor] | Alta; sin cifras públicas verificadas en esta revisión [Especulando] | Alta con ArcFace con licencia; media con modelo permisivo [Probable]; se mide en piloto | Media y **no confiable** [Seguro] | Como C en marcas |
| Prueba de vida | Certificada iBeta PAD L1/L2; activa con destellos; varios segundos [Seguro/Probable] | Certificable; gated [Seguro] | Pasiva sobre foto fija, no certificada [Probable] | Manipulable [Seguro] | Certificada al enrolar + pasiva en marcas |
| Funciona offline al sincronizar | **No** | **No** | **Sí** | No aplica | Sí en marcas |
| Latencia añadida | > 1 s por el reto de vídeo [Probable] | > 1 s [Probable] | 0,1-0,3 s + red [Especulando] | Baja, pero inútil | Como C en marcas |
| Coste mensual 5.200 marcas | ≈ US$83 | ≈ US$81 | ≈ US$30-120 fijo | US$0 | C + ≈ US$0,8 por 50 enrolamientos |
| Coste mensual 52.000 | ≈ US$832 | ≈ US$806 | ≈ US$30-120 fijo | US$0 | C + enrolamientos |
| Coste mensual 208.000 | ≈ US$3.328 | ≈ US$3.224 | ≈ US$60-120 fijo | US$0 | C + ≈ US$32 por 2.000 enrolamientos |
| Privacidad (172-13) | Nuevo encargado biométrico en EE. UU.; exclusión de mejora configurable | Nuevo encargado; acceso limitado | Sin encargado biométrico nuevo; región elegible | Datos en dispositivo | Encargado solo al enrolar |
| Dependencia del proveedor | Alta (SDK cliente Amplify + API) | Alta + aprobación revocable | Baja (modelos ONNX intercambiables) | Baja | Media |
| Complejidad | Media (SDK cliente, IAM, sesiones) | Media-alta (aprobación + SDK) | Alta (operar servicio, calibrar, licencias) | Baja | Alta |
| Bloqueante | Offline y latencia | Aprobación de acceso | Licencia de pesos y hosting (gasto > $0) | Seguridad | Como C |

Costes A y B calculados con 104 marcas/colaborador/mes y las tarifas de §4; solo inferencia, sin reintentos ni transferencia.

---

## 5. Decisión

### 5.1 Recomendación

**Opción C (servicio propio de código abierto) como motor de cada marca, detrás de la interfaz de dominio, con la opción E (AWS Face Liveness solo en el enrolamiento) como fase 2 opcional a decidir tras el piloto.**

Justificación:
1. [Seguro] Es la única que cumple R4: las marcas offline del quiosco (Spec #24 P-2) se validan al sincronizar sobre una foto fija; A y B necesitan una sesión de vídeo en vivo.
2. [Probable] Es la única que cumple R3 (≤ 1 s) con prueba de vida **pasiva** (R2); los retos de A y B duran varios segundos.
3. [Probable] A partir de ~500 colaboradores agregados su coste fijo es inferior al de A/B, que escalan linealmente hasta ≈ US$3.300/mes a 2.000.
4. [Seguro] No añade un encargado biométrico nuevo; las imágenes se procesan en memoria en la misma región de Supabase (E14).
5. [Seguro] B queda bloqueada por el acceso limitado; D no es segura.

Contrapartidas aceptadas: la prueba de vida pasiva no está certificada y debe demostrarse en el piloto; hay que operar un servicio más; hay que resolver la licencia de los pesos (Q2). Si el piloto no alcanza las metas de la Spec #25b §9, el adaptador permite cambiar a A o E sin tocar las rutas.

### 5.2 Arquitectura

```mermaid
sequenceDiagram
    autonumber
    participant C as Móvil / Quiosco
    participant API as Next.js (Netlify) /api/punches | /api/kiosk/punch
    participant BIO as Dominio biometrics (adaptador)
    participant FACE as checkin-face (contenedor, us-east)
    participant DB as Postgres (Supabase)
    participant ST as Storage privado

    C->>API: selfie + datos del marcaje
    API->>DB: colaborador + faceEmbeddingEnc
    API->>BIO: verify(selfie, embedding, policy)
    BIO->>FACE: POST /v1/verify (timeout 1.500 ms)
    alt Responde
        FACE-->>BIO: faceStatus, liveness, scores
    else Timeout / 5xx / circuito abierto
        BIO-->>API: ENGINE_UNAVAILABLE
    end
    API->>API: evaluatePunch(faceStatus, livenessStatus, ...)
    API->>ST: subir selfie (resultado comprobado)
    API->>DB: Punch (+ BiometricRecheck si ENGINE_UNAVAILABLE)
    API-->>C: 201 {status, review}
```

```mermaid
flowchart LR
    ENV["FACE_ENGINE"] --> F{"Fábrica"}
    F -->|selfhosted| S["SelfHostedFaceService (HTTP)"]
    F -->|rekognition| R["RekognitionFaceService (fase 2 / alternativa)"]
    F -->|mock| M["MockFaceBiometricService (solo test y desarrollo)"]
    G["Guard de arranque (instrumentation.ts)"] -. bloquea mock y config incompleta en producción .-> F
```

### 5.3 Adaptador sobre la interfaz existente

Se **evoluciona** `FaceBiometricService` (`src/lib/domain/biometrics/types.ts`) en lugar de sustituirla. Contrato ilustrativo (no es código de producción):

```ts
type FaceStatus = "MATCH" | "MISMATCH" | "NO_FACE" | "MULTIPLE_FACES" | "LOW_QUALITY"
  | "NO_REFERENCE" | "REFERENCE_UNREADABLE" | "ENGINE_UNAVAILABLE";
type LivenessStatus = "PASSED" | "FAILED" | "INCONCLUSIVE" | "NOT_EVALUATED" | "EXEMPT";

interface FaceBiometricService {
  readonly engineId: string;                       // p. ej. "selfhosted:<modelo>@<versión>"
  enroll(image: Buffer, opts: { signal: AbortSignal }): Promise<FaceEnrollResult>;
  verify(selfie: Buffer, ref: { embedding: Float32Array; model: string },
         opts: { liveness: boolean; signal: AbortSignal }): Promise<FaceVerifyResult>;
  health(): Promise<{ ok: boolean; engineId: string }>;
}
```

- `compareFaces(...)` queda como envoltorio deprecado hasta migrar las dos rutas (E4) y se elimina en la misma entrega.
- Fábrica `getFaceBiometricService()` lee `FACE_ENGINE` (`selfhosted` | `rekognition` | `mock`). **Sin valor por defecto en producción.** En `NODE_ENV=test` o desarrollo el valor por defecto es `mock`.
- `MockFaceBiometricService` se conserva para tests y desarrollo; se retira del barrel `index.ts` y se importa explícitamente desde `mock.ts` en los tests.
- La decisión de banderas pasa a basarse en `faceStatus` y `livenessStatus`, no en recomputar el score (corrige E11). Se elimina `FACE_MIN_SCORE` de `evaluate.ts`; los umbrales viven en la configuración del motor.
- Circuito: tras 5 fallos consecutivos el adaptador deja de llamar durante 30 s y devuelve `ENGINE_UNAVAILABLE` de inmediato, para no sumar el timeout a cada marca.

### 5.4 Fallo seguro (R8)

| Situación | Estado de la marca | Bandera | Qué ve el colaborador |
|---|---|---|---|
| Motor caído, timeout o circuito abierto | `PENDING` | `FACE_ENGINE_UNAVAILABLE` | «Marca registrada, en revisión» |
| Sin referencia enrolada | `PENDING` | `FACE_NO_REFERENCE` | «Marca registrada, en revisión» |
| Referencia ilegible (descifrado falla, corrige E5) | `PENDING` | `FACE_REFERENCE_UNREADABLE` | «Marca registrada, en revisión» |
| `MISMATCH` | `PENDING` | `FACE_MISMATCH` | «Marca registrada, en revisión» |
| Prueba de vida `FAILED` (modo revisión) | `PENDING` | `LIVENESS_FAILED` | «Marca registrada, en revisión» |
| `NO_FACE` / `LOW_QUALITY` en intentos 1 y 2 | No se crea marca | — | 422 `FACE_CAPTURE_RETRY`: «No vimos bien tu rostro, intenta de nuevo» |
| `NO_FACE` / `LOW_QUALITY` en el intento 3 | `PENDING` | `FACE_CAPTURE_INCONCLUSIVE` | «Marca registrada, en revisión» |
| Prueba de vida `INCONCLUSIVE` | Según el modo de la empresa: informativo no cambia el estado (Spec #25b H1) | `LIVENESS_INCONCLUSIVE` (solo informativa) | — |
| Subida de selfie fallida (corrige E9) | `PENDING` | `SELFIE_UPLOAD_FAILED` | «Marca registrada, en revisión» |

Reglas invariantes:
- [Seguro] Ninguna rama rechaza la marca ni la aprueba sin motor: el único caso sin marca es el 422 de reintento visible, limitado a 2 y nunca por señal antifraude.
- Una marca con `FACE_ENGINE_UNAVAILABLE` genera un registro `BiometricRecheck`. Un job reintenta la verificación (backoff 1, 5, 15, 60 min; máximo 4) y **adjunta el resultado como evidencia para el revisor sin cambiar el estado** (Q6).
- Marcas offline (Spec #24): mismo `verify` al sincronizar; `occurredAt` conserva la hora del dispositivo.

### 5.5 Umbrales

- El score de un modelo de vectores es una similitud coseno sin escala común; el `0.80` actual no es trasladable [Seguro]. Se guarda el score bruto y un umbral **por motor y versión de modelo**:
  - `FACE_MATCH_THRESHOLD`: calibrado para una tasa de falsas coincidencias (FMR) ≤ 0,1 % sobre el set del piloto, con informe de tasa de falsos rechazos (FNMR) por grupo demográfico.
  - `FACE_PAD_THRESHOLD_FAIL` y `FACE_PAD_THRESHOLD_PASS`: la franja intermedia es `INCONCLUSIVE`.
  - Valores iniciales en configuración versionada del servicio, no por empresa. La empresa solo elige el modo (informativo o revisión) de la prueba de vida (Spec #25b H13).
- `faceScore` conserva el significado actual para la interfaz (0-1, mayor es mejor) mediante una normalización documentada; `faceRawScore` guarda el valor del modelo.

### 5.6 Plantillas y migración de las referencias existentes

1. Nuevo flujo de enrolamiento (onboarding): `enroll()` exige 1 rostro, calidad mínima y prueba de vida `PASSED`; guarda la foto cifrada (`faceTemplateEnc`, sin cambio de semántica), el vector cifrado y el modelo. Si falla, el onboarding pide repetir la foto.
2. **No hace falta re-enrolar a todos** [Probable]: como E6 guarda la foto completa, un job de **backfill** descifra cada referencia, ejecuta `enroll()` y guarda el vector. Resultado por colaborador: `ACTIVE` o `REENROL_REQUIRED` (sin rostro, varios rostros, calidad baja, prueba de vida fallida o referencia ilegible).
3. Clave: el backfill prueba en orden `BIOMETRIC_ENCRYPTION_KEY`, la derivada de `SESSION_SECRET` y la clave por defecto (E7); **recifra todo con `BIOMETRIC_ENCRYPTION_KEY`** añadiendo un prefijo de versión de clave. Después se elimina el fallback inseguro de `crypto.ts`. Cualquier referencia cifrada con la clave por defecto se trata como comprometida → `REENROL_REQUIRED` (Q4).
4. Re-enrolamiento: solo por canal supervisado (invitación de onboarding existente con propósito `REENROL`, o captura en quiosco autorizada por Gestión Humana). **Nunca se enrola automáticamente desde la primera selfie de marcaje** [Seguro: cualquiera podría enrolarse como otro].
5. Cambio futuro de modelo: se recalculan los vectores desde la foto cifrada (mismo job), sin molestar al colaborador. Sin la foto (si Q3 decide borrarla) habría que re-enrolar a todos.
6. Revocación del consentimiento y salida > 12 meses: se borran foto y vector en la misma transacción (regla ya aprobada por el abogado para la plantilla, `Legal - validacion-abogado-anexo-a`, pregunta 5).

### 5.7 Contratos

#### 5.7.1 Esquema de datos (migración Prisma aditiva, sin pérdida)

| Modelo | Campo | Tipo | Nota |
|---|---|---|---|
| `Employee` | `faceEmbeddingEnc` | `Bytes?` | Vector cifrado AES-256-GCM con prefijo de versión de clave |
| `Employee` | `faceEmbeddingModel` | `String?` | Motor y versión del modelo |
| `Employee` | `faceEnrollStatus` | enum `NONE \| ACTIVE \| REENROL_REQUIRED` | Por defecto `NONE` |
| `Employee` | `faceEnrolledAt` | `DateTime?` | |
| `Punch` | `faceStatus` | enum `FaceStatus?` | Null = sin selfie |
| `Punch` | `livenessStatus` | enum `LivenessStatus?` | `livenessOk` se mantiene derivado (`PASSED` → true, `FAILED` → false, resto → null) por compatibilidad |
| `Punch` | `faceRawScore`, `livenessScore` | `Float?` | |
| `Punch` | `faceEngine` | `String?` | Trazabilidad del motor |
| `Punch` | `faceLatencyMs` | `Int?` | Métrica R3 |
| nuevo `BiometricRecheck` | `id, companyId, punchId (unique), attempts, nextAttemptAt, lastError, resultJson, createdAt` | | Índice `(nextAttemptAt)`; se borra al purgar la selfie |

`Company`: sin cambios en este ADR; la exención (H5) y los modos de la prueba de vida los define el ADR de la Spec #25b. El adaptador ya admite `liveness: false` → `EXEMPT`.

#### 5.7.2 Servicio interno `checkin-face` (Next.js → contenedor)

Autenticación: `Authorization: Bearer <FACE_SERVICE_TOKEN>` sobre HTTPS; el servicio solo acepta tráfico TLS y no persiste ni registra imágenes. Imagen enviada como `multipart/form-data` (campo `image`, máx. 2,5 MB, `image/webp` o `image/jpeg`).

`POST /v1/enroll`
```json
{
  "request": { "multipart": { "image": "binary", "requestId": "string<=64" } },
  "response200": {
    "type": "object",
    "required": ["status", "model"],
    "properties": {
      "status": { "enum": ["OK", "NO_FACE", "MULTIPLE_FACES", "LOW_QUALITY", "LIVENESS_FAILED"] },
      "model": { "type": "string" },
      "embedding": { "type": "string", "contentEncoding": "base64", "description": "solo si status = OK" },
      "quality": { "type": "number", "minimum": 0, "maximum": 1 },
      "livenessScore": { "type": "number" }
    }
  }
}
```

`POST /v1/verify`
```json
{
  "request": {
    "multipart": {
      "image": "binary",
      "reference": "{ \"embedding\": \"base64\", \"model\": \"string\" }",
      "liveness": "boolean",
      "requestId": "string<=64"
    }
  },
  "response200": {
    "type": "object",
    "required": ["faceStatus", "livenessStatus", "model", "latencyMs"],
    "properties": {
      "faceStatus": { "enum": ["MATCH", "MISMATCH", "NO_FACE", "MULTIPLE_FACES", "LOW_QUALITY"] },
      "livenessStatus": { "enum": ["PASSED", "FAILED", "INCONCLUSIVE", "NOT_EVALUATED"] },
      "rawScore": { "type": "number" },
      "score": { "type": "number", "minimum": 0, "maximum": 1 },
      "livenessScore": { "type": "number" },
      "model": { "type": "string" },
      "latencyMs": { "type": "integer" }
    }
  }
}
```

`GET /v1/health` → `200 {"ok": true, "engineId": "string"}`.

Errores tipados del servicio (todos `application/json` `{ "error": "<CODE>", "requestId": "..." }`):

| HTTP | Código | Tratamiento en Next.js |
|---|---|---|
| 400 | `INVALID_IMAGE` | `LOW_QUALITY` (cuenta como intento de captura) |
| 401 | `UNAUTHORIZED` | `ENGINE_UNAVAILABLE` + alerta operativa |
| 409 | `MODEL_MISMATCH` (vector de otro modelo) | `REFERENCE_UNREADABLE` + encolar recálculo |
| 413 | `IMAGE_TOO_LARGE` | `LOW_QUALITY` |
| 429 / 503 | `OVERLOADED` | `ENGINE_UNAVAILABLE` |
| 500 | `INTERNAL` | `ENGINE_UNAVAILABLE` |

#### 5.7.3 Cambios en las APIs públicas existentes

`POST /api/punches` y `POST /api/kiosk/punch`:
- Request: se añade `captureAttempt: integer 1..3` (por defecto 1). Resto sin cambios.
- Response 201/200: se añade `review: boolean` (`status === "PENDING"`). No se devuelven `faceStatus`, scores ni motivos al colaborador (Spec #25b P-5). Se retira `faceScore` de la respuesta del quiosco.
- Nuevo error **422** `{ "error": "FACE_CAPTURE_RETRY", "attemptsLeft": 1|2, "message": "No vimos bien tu rostro, intenta de nuevo" }`, solo si `captureAttempt < 3` y el motor devolvió `NO_FACE`, `MULTIPLE_FACES` o `LOW_QUALITY`. No se crea marca ni se guarda la selfie.
- Errores existentes (400, 401, 403, 429) sin cambios. **Ningún 5xx por fallo del motor.**

Nuevos endpoints de administración (rol ADMIN o Gestión Humana, alcance de empresa):

| Método y ruta | Request | Response | Errores |
|---|---|---|---|
| `GET /api/admin/punches/{id}/reference-photo` | — | `image/*`, `Cache-Control: no-store`; foto de referencia descifrada (corrige E8) | 401, 403 (supervisor sin alcance de sucursal), 404 (sin referencia o purgada) |
| `GET /api/admin/biometrics/enrollment-status` | `?status=REENROL_REQUIRED&page=1` | `{ items: [{employeeId, name, code, faceEnrollStatus, reason}], total }` | 401, 403 |
| `POST /api/admin/employees/{id}/face/reenroll` | `{ "channel": "INVITATION" \| "KIOSK" }` | `201 { invitationId, expiresAt }` | 401, 403, 404, 409 (sin consentimiento vigente) |

Validación de entrada con Zod en todos los endpoints, como hoy.

### 5.8 Seguridad y secretos

- Secretos solo por entorno (GitHub Environments → Netlify y host del contenedor): `FACE_ENGINE`, `FACE_SERVICE_URL` (https obligatorio en producción), `FACE_SERVICE_TOKEN` (≥ 32 caracteres, rotación trimestral), `BIOMETRIC_ENCRYPTION_KEY` (32 bytes en hex, sin fallback), y si se aprueba la fase 2: credenciales IAM de alcance mínimo (`rekognition:CreateFaceLivenessSession`, `GetFaceLivenessSessionResults`, `CompareFaces`). Se documentan vacíos en `.env.example`.
- Los vectores viajan al servicio solo en la petición; el servicio es sin estado, sin disco persistente y con logs que excluyen cuerpos de petición.
- Autorización: el vector y la foto solo se descifran en el servidor de la app; ningún endpoint devuelve vectores. La foto de referencia solo a supervisor con alcance, Gestión Humana y ADMIN.
- Auditoría: re-enrolamiento, backfill (resumen), lectura de foto de referencia y cambios de `faceEnrollStatus` quedan en `AuditLog`.
- El consentimiento deja de aceptar la versión enviada por el cliente; el servidor fija la versión vigente (corrige E12).

### 5.9 Gobernanza Nivel 3

- El hosting del contenedor implica **gasto > US$0** y la eventual licencia InsightFace también: requieren aprobación expresa del dueño antes de contratar (Q1, Q2).
- El backfill recifra datos biométricos (mutación masiva): se ejecuta primero en staging, con respaldo previo (`pg_dump`) y autorización del dueño para producción.
- La eliminación del fallback de clave en `crypto.ts` se despliega **después** del recifrado verificado.

---

## 6. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| A. AWS Rekognition en cada marca | [Seguro] No valida marcas offline al sincronizar (Spec #24 P-2). [Probable] Su reto con destellos añade varios segundos (incumple R3) y no es pasivo. [Probable] Coste lineal hasta ≈ US$3.300/mes a 2.000 colaboradores. Se conserva como adaptador alternativo y para la fase 2 de enrolamiento. |
| B. Azure AI Face | [Seguro] Acceso limitado que exige aprobación; liveness restringido a clientes gestionados por Microsoft. Misma limitación offline y de latencia que A. |
| D. Inferencia en el navegador como verdad | [Seguro] Resultado manipulable por el cliente; contradice ADR 011 y ADR 034 §6.1. |
| Pesos InsightFace sin licencia comercial | [Seguro] Su licencia los limita a investigación no comercial. |
| Mantener el simulado y declarar la función inactiva | Descartada por el dueño (Decisión 2026-12-09). |
| Auto-enrolar con la primera selfie de marcaje | [Seguro] Permite suplantar en el enrolamiento. |

---

## 7. Plan de implementación

Orden: el bloque 0 se puede hacer ya; el bloque 1 requiere la aprobación de este ADR y de Q1 y Q2.

### Bloque 0. Correcciones independientes del motor (`backend-dev`)
- **T-B01** Guard de configuración biométrica `assertBiometricConfig()` en `src/lib/domain/biometrics/config.ts`, invocado desde `src/instrumentation.ts` antes del bootstrap de BD. En `NODE_ENV=production` falla si: `FACE_ENGINE` vacío o `mock`; `FACE_SERVICE_URL` ausente o no `https`; `FACE_SERVICE_TOKEN` < 32; `BIOMETRIC_ENCRYPTION_KEY` ausente o mal formada.
- **T-B02** `/api/health` informa `faceEngine` (sin secretos) y la prueba de humo del workflow de deploy falla si es `mock` o si el guard no pasa.
- **T-B03** Comprobar el resultado de `uploadSelfie` y aplicar `SELFIE_UPLOAD_FAILED` (E9).
- **T-B04** Referencia ilegible → `FACE_REFERENCE_UNREADABLE`, sin comparar contra buffer vacío (E5).
- **T-B05** Endpoint `GET /api/admin/punches/{id}/reference-photo` (E8) y adaptar `review-queries.ts`.
- **T-B06** Job de purga de selfies por `selfieRetentionDays` con `CRON_SECRET` (E10); marca `selfiePurgedAt` para el texto «Imagen eliminada por política de retención» (Spec #25b H3).
- **T-B07** Versión de consentimiento fijada por el servidor (E12).

### Bloque 1. Motor real (`backend-dev`, incluye DevOps)
- **T-B08** Evolución de la interfaz (§5.3), fábrica por `FACE_ENGINE`, circuito, retirada del mock del barrel; migrar `punches` y `kiosk/punch`; eliminar `FACE_MIN_SCORE` duplicado.
- **T-B09** Migración Prisma aditiva (§5.7.1); fijar `DATABASE_URL` y `DIRECT_URL` al ensayarla (aprendizaje del proyecto).
- **T-B10** Servicio `services/face` (Node 22 + `onnxruntime-node` + `sharp`), Dockerfile, endpoints §5.7.2, logs sin imágenes, `docker-compose.yml` para desarrollo, workflow de build y deploy del contenedor. Verificar y registrar en el repo las licencias de cada modelo.
- **T-B11** `SelfHostedFaceService` (cliente HTTP con `AbortSignal`, timeout 1.500 ms, mapeo de errores §5.7.2).
- **T-B12** Benchmark de latencia p50/p95 desde Netlify al servicio con 500 selfies; criterio R3.
- **T-B13** Flujo de enrolamiento con `enroll()` en `completeEmployeeInvitation`.
- **T-B14** Backfill y recifrado (§5.6 pasos 2 y 3), idempotente y con informe; luego eliminar el fallback de `crypto.ts`.
- **T-B15** `BiometricRecheck` + job de reintento (§5.4).
- **T-B16** Endpoints de estado de enrolamiento y re-enrolamiento (§5.7.3).
- **T-B17** (Fase 2, si se aprueba Q7) `RekognitionFaceService.enrollWithLiveness`.

### Bloque 2. Interfaz (`frontend-dev`)
- **T-F01** `/marcar` y quiosco: manejar `review: true` con «Marca registrada, en revisión» y 422 `FACE_CAPTURE_RETRY` con reintento (máximo 2), enviando `captureAttempt`. El quiosco vuelve a espera en 3 s, como hoy.
- **T-F02** Detalle de revisión: foto de referencia desde el nuevo endpoint; etiquetas en lenguaje no técnico para `faceStatus` y `livenessStatus` («Rostro coincide», «Posible foto o pantalla», «No concluyente», «Motor no disponible», «Sin foto de referencia»), con valor y umbral (Spec #25b H3).
- **T-F03** Ficha y tabla de colaboradores: estado biométrico (`Enrolado`, `Requiere re-enrolamiento`, `Sin enrolar`) y acción «Re-enrolar».
- **T-F04** Onboarding: mensajes de repetición de foto según `enroll()` (sin rostro, varios rostros, poca calidad, posible foto).
- **T-F05** Accesibilidad WCAG 2.1 AA: mensajes con `role="status"`/`aria-live`, foco gestionado en el reintento, contraste y textos alternativos; mobile-first sin cambios de layout.

### Bloque 3. Pruebas y documentación (`qa-engineer`)
- **T-Q01 Guard (bloqueante)**:
  - producción + `FACE_ENGINE=mock` → `register()` lanza y el arranque falla;
  - producción + `FACE_ENGINE` vacío → falla;
  - producción + URL `http://` o sin token → falla;
  - producción sin `BIOMETRIC_ENCRYPTION_KEY` → falla y **no** usa `SESSION_SECRET` ni clave por defecto;
  - `NODE_ENV=test` → mock permitido;
  - `/api/health` expone `faceEngine` sin secretos; la prueba de humo rechaza `mock`.
- **T-Q02** Fallo seguro: timeout, 5xx, 401, circuito abierto, referencia ilegible, sin referencia y subida fallida → marca creada en `PENDING` con su bandera; nunca `APPROVED`, nunca 5xx.
- **T-Q03** Reintento de captura: intentos 1 y 2 → 422 sin marca ni selfie; intento 3 → marca `PENDING`.
- **T-Q04** Contrato del servicio con fixtures (sin red real) y prueba de integración opcional con contenedor.
- **T-Q05** Backfill: idempotencia, recifrado, `REENROL_REQUIRED` por cada causa, clave por defecto tratada como comprometida.
- **T-Q06** Regresión de `evaluatePunch` con `faceStatus`/`livenessStatus` y modo informativo.
- **T-Q07** Plan del piloto (Spec #25b §9): 200 ataques (100 impresos, 100 pantalla), FMR/FNMR por grupo, latencia p95, tasa de `PENDING`.
- **T-Q08** README (versión menor), `.env.example`, `DESPLIEGUE.md` en la bóveda y documentación de funciones del dominio biométrico.

---

## 8. Riesgos y consecuencias

**Positivas**
- [Seguro] La antisuplantación deja de ser simulada; se cierran E5, E7, E8, E9 y E10.
- [Probable] Coste casi plano al crecer y compatible con el quiosco offline.
- [Seguro] El cambio de proveedor queda encapsulado en un adaptador.

**Negativas y riesgos**

| Riesgo | Certeza | Mitigación |
|---|---|---|
| La prueba de vida pasiva no alcanza el 95 % frente a pantallas de alta calidad | [Probable] | Piloto obligatorio en modo informativo; si falla, fase 2 (E) o adaptador A |
| Sesgo demográfico del modelo (FNMR mayor en algunos tonos de piel) | [Probable] | Medir FNMR por grupo en el piloto; umbral único solo si las diferencias son aceptables; un falso rechazo nunca rechaza la marca (PENDING) |
| Carga de revisión por `NO_REFERENCE`/`REENROL_REQUIRED` al activar | [Probable] | Backfill antes de activar; activar por empresa tras revisar el informe |
| Referencias cifradas con la clave por defecto del código | [Probable] | Tratarlas como comprometidas y re-enrolar (Q4) |
| Operar un servicio nuevo (caídas, parches, escalado) | [Seguro] | Fallo seguro, circuito, `/v1/health` monitorizado, 2 instancias en producción |
| Licencia de pesos no resuelta | [Seguro] | Bloquea la elección de modelo; alternativa permisiva medida en piloto |
| Arranque en frío del contenedor en el primer marcaje del día | [Probable] | Instancia mínima siempre encendida |
| Riesgo legal por transferencia internacional y datos biométricos | [Probable] | Puntos L1-L10 antes de activar en producción |

---

## 9.0 Aprobación del dueño (2026-12-09)
- **ADR aprobado**: opción C (motor propio en servidor) y gasto del host de contenedores.
- **Sin piloto ni modo sombra.** El proyecto está en desarrollo, sin clientes: se implementa todo y se prueba antes de salir. Los umbrales se calibran con pruebas internas (incluidas las pruebas de ataque con voluntarios internos) antes del lanzamiento, no con un piloto en producción.
- **No hay clientes a quienes avisar** de que la validación era simulada (Q8 no aplica).
- Recomendaciones del arquitecto aceptadas para el resto:
  - Q2: empezar con modelos de licencia permisiva y medir.
  - Q3: conservar la foto de referencia cifrada.
  - Q4: re-enrolamiento supervisado.
  - Q6: tras una caída, la marca sigue en PENDING.
  - Q7: fase 2 de AWS opcional y fuera de este alcance.
  - Q9: 2 reintentos.
- Se empieza por el Bloque 0.

## 9. Preguntas para el dueño

| # | Pregunta | Recomendación |
|---|---|---|
| Q1 | ¿Apruebas la opción C y el gasto de un host de contenedores (rango orientativo US$30-120/mes) en la región East US? ¿Qué proveedor prefieres? | Sí; misma región que Supabase. El architect cotiza 2-3 proveedores antes de contratar. |
| Q2 | ¿Pagamos licencia comercial de InsightFace (ArcFace, mejor precisión, precio a consultar) o empezamos con modelos de licencia permisiva y medimos? | Pedir cotización a InsightFace en paralelo; arrancar el piloto con el modelo permisivo y decidir con datos. |
| Q3 | ¿Conservamos la foto de referencia cifrada además del vector? | Sí: la necesita el revisor y evita re-enrolar a todos al cambiar de modelo. Sujeto a L3. |
| Q4 | Las referencias que no pasen el backfill, o cifradas con la clave por defecto: ¿re-enrolamiento supervisado obligatorio? ¿Qué pasa con sus marcas mientras tanto? | Re-enrolar por invitación; mientras tanto sus marcas quedan `PENDING` con «Sin foto de referencia válida». |
| Q5 | ¿Activamos la coincidencia facial en modo sombra (registra sin mandar a revisión) 2-4 semanas para calibrar umbrales? | Sí, igual que el modo informativo de la prueba de vida (Spec #25b P-4). |
| Q6 | Si el motor estaba caído y el reintento posterior da coincidencia, ¿la marca sigue `PENDING` o se aprueba sola? | Sigue `PENDING` (es lo que pediste); el revisor ve el resultado y puede aprobar en lote. |
| Q7 | ¿Fase 2: certificar el enrolamiento con AWS Face Liveness (≈ US$0,016 por colaborador)? | Decidir tras el piloto; solo si la prueba pasiva no basta. |
| Q8 | ¿Informamos a los clientes actuales de que la validación facial era simulada? | Sí (Spec #25b P-1), con el plan de activación. |
| Q9 | ¿Aceptas que una foto sin rostro o de poca calidad devuelva «intenta de nuevo» hasta 2 veces antes de registrar la marca? | Sí; es el comportamiento de la Spec #25b H1 y nunca bloquea al tercer intento. |
| Q10 | ¿Autorizas el piloto de ataques con voluntarios internos (con su consentimiento escrito)? | Sí; sin datos de clientes. |

---

## 10. Puntos a validar con el abogado

| # | Punto |
|---|---|
| L1 | La Ley 172-13 no define expresamente los datos biométricos [Probable, según DataGuidance y opinión publicada]. ¿Los tratamos como datos sensibles con consentimiento expreso (art. 76 según DataGuidance) en todos los casos? |
| L2 | Transferencia internacional: los datos ya residen en EE. UU. (Supabase y Netlify, E14). ¿El consentimiento actual cubre la transferencia y la lista de encargados? ¿Basta el consentimiento o hace falta otra base (contrato, tratado)? ¿Existe obligación de residencia en RD? |
| L3 | Proporcionalidad de guardar foto de referencia **y** vector; plazos: vigencia laboral, borrado a los 12 meses tras la salida y borrado inmediato al revocar. |
| L4 | Retención de selfies de marcaje (30-180 días) frente a la necesidad de prueba en disputas laborales. |
| L5 | Validez del consentimiento en una relación laboral (libertad real) y obligación de ofrecer un método alternativo a quien no consiente o no puede (Spec #25b H5, P-9). |
| L6 | Decisiones automatizadas: confirmar que «PENDING + revisión humana, sin efecto salarial» es suficiente. |
| L7 | Contrato de encargado de tratamiento con el proveedor del contenedor (y con AWS si se aprueba la fase 2), incluida la exclusión del uso de contenido para mejorar servicios. |
| L8 | Obligaciones de notificación ante una brecha de datos biométricos. |
| L9 | Consentimiento escrito para el piloto de ataques con voluntarios. |
| L10 | Texto de la nueva versión del consentimiento: vector biométrico, resultado de prueba de vida, motor y país de procesamiento. |

---

## 11. Fuentes (consultadas el 2026-12-09)

- AWS, precios de Amazon Rekognition: https://aws.amazon.com/rekognition/pricing/
- Resumen de precios de terceros (CompareFaces y Face Liveness): https://stork.ai/en/amazon-rekognition · https://www.activepieces.com/blog/aws-rekognition-pricing-cost-per-feature-2026
- AWS re:Post, cobro de Face Liveness por intento: https://repost.aws/questions/QUvjRd9nCgS66oQ_Vv1rLJUg/how-does-amazon-rekognition-liveness-charges-users-per-successful-or-unsuccessful-attempt-or-both
- AWS, Face Liveness (flujo y API): https://docs.aws.amazon.com/rekognition/latest/dg/face-liveness.html · https://docs.aws.amazon.com/rekognition/latest/dg/face-liveness-programming-api.html
- AWS, FAQ de Face Liveness: https://docs.aws.amazon.com/rekognition/latest/dg/face-liveness-faq.html
- AWS AI Service Cards (Face Liveness y Face Matching): https://docs.aws.amazon.com/ai/responsible-ai/rekognition-face-liveness/overview.html · https://docs.aws.amazon.com/ai/responsible-ai/rekognition-face-matching/overview.html
- iBeta, carta de conformidad PAD nivel 2: https://www.ibeta.com/wp-content/uploads/2023/10/231019-Amazon-Rekognition-PAD-Level-2-Confirmation-Letter.pdf
- AWS Organizations, política de exclusión de servicios de IA: https://docs.aws.amazon.com/organizations/latest/userguide/orgs_manage_policies_ai-opt-out.html
- Microsoft, precios de Face Liveness (anuncio de 2024): https://techcommunity.microsoft.com/blog/azure-ai-foundry-blog/announcing-face-api-liveness-pricing/4066296 · página de precios: https://azure.microsoft.com/pricing/details/cognitive-services/face-api
- Microsoft, tutorial de liveness y acceso limitado: https://learn.microsoft.com/azure/ai-services/computer-vision/tutorials/liveness · https://learn.microsoft.com/en-us/rest/api/face/liveness-session-operations/create-liveness-with-verify-session · https://learn.microsoft.com/azure/foundry/responsible-ai/face/transparency-note
- InsightFace, licencias de modelos: https://www.insightface.ai/services/models-commercial-licensing · https://raw.githubusercontent.com/deepinsight/insightface/HEAD/README.md · https://github.com/deepinsight/insightface/blob/e68b8b076fb11e9f75c87244d234385f0f318181/model_zoo/README.md
- MiniFASNet (Silent-Face-Anti-Spoofing) en ONNX: https://github.com/suriAI/face-antispoof-onnx · https://huggingface.co/yakhyo/uniface-weights
- Ley 172-13: https://www.DataGuidance.com/notes/dominican-republic-data-protection-overview · https://phlaw.com/es/ley-172-13-sobre-proteccion-de-datos-personales/ · https://acento.com.do/opinion/privacidad-y-proteccion-de-datos-personales-9327790.html · https://www.dlapiperdataprotection.com/index.html?c=DO&t=law

[Seguro] Las cifras de terceros (stork.ai, activepieces, re:Post) y el anuncio de Microsoft de 2024 deben confirmarse en la calculadora oficial antes de cualquier gasto.

---

ADR listo para aprobación del dueño.

## Validación legal con el cuaderno (Ley 172-13, 2026-12-09)
L1 a L8 resueltos en [[GeboArt.Dev/Proyectos/CheckIn/Aprendizaje/Aprendizaje - ley-172-13-datos-personales|Aprendizaje Ley 172-13]].
- **L1:** la biometría no es dato sensible por ley; se mantiene el consentimiento expreso por prudencia.
- **L2:** el consentimiento basta para la transferencia a EE. UU. (Art. 80.1). No hay obligación de residencia en RD.
- **L6:** la revisión humana es suficiente; la ley no regula las decisiones automatizadas.
- **L8:** la ley no regula la notificación de brechas.
- **Pendientes:** L9 y L10, que son textos de consentimiento por redactar.
