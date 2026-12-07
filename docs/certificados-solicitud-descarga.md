# Solicitud de descarga de certificados

Los certificados se consultan en línea (solo lectura) y su descarga se solicita por formulario. La solicitud llega por correo al área responsable, que decide cómo entregar el documento.

## Tipos de certificado

1. **Generales** (catálogo de la empresa): CCOF, C-TPAT, SQF, Kosher, Fair Trade USA, SMETA, GLOBAL G.A.P. y USDA Organic. Se definen en `config/certificaciones.php` → `catalogo_general`.
2. **Por rancho** (PrimusGFS, etc.): registros de la tabla `certificaciones`, administrados desde el panel.

## Flujo

1. El visitante abre `/certificaciones` y pulsa "Solicitar descarga".
2. Llena el formulario (nombre, puesto, empresa, correo, teléfono, contacto en GAB, uso). Se valida en backend, con honeypot y Cloudflare Turnstile. Límite: 5 envíos por minuto por IP.
3. Se envía el correo a los destinatarios de `config('certificaciones.request_recipients')` (variable `CERTIFICATE_REQUEST_RECIPIENTS`, separada por comas). El visitante nunca define el destinatario.
4. En certificados por rancho se guarda además un registro en `solicitudes_descarga_certificado` con el estado del envío (`enviado` / `error`) y el detalle del error.

Rutas principales:

| Ruta | Uso |
| --- | --- |
| `/certificaciones/solicitar-descarga-general/{slug}` (GET/POST) | Formulario de certificados generales |
| `/certificaciones/solicitar-descarga/{id}` (GET/POST) | Formulario de certificados por rancho |
| `/certificaciones/consultar/{slug}`, `/certificaciones/ver/{id}` | Visor en línea (PDF `inline`) |

Hay equivalentes en inglés bajo `/en/certifications/...`.

## Correo

Plantilla: `resources/views/mails/solicitud-descarga-certificado.blade.php`. Incluye el logo del certificado:

- Generales: `config('certificaciones.logos_general')` → archivo en `public/site/img/certificaciones/`.
- Por rancho: logo del tipo de certificación (`logo_path`) o, si no tiene, `public/site/img/certificaciones/primusgfs.jpg`.

El logo se referencia por URL absoluta `https`. Si el archivo no existe en el servidor, el correo sale sin imagen. Verifica siempre que el archivo esté publicado.

## Agregar un certificado general nuevo

1. Subir el PDF a `storage/app/private/certificaciones-generales/`.
2. Agregarlo en `config/certificaciones.php`:
   - `catalogo_general`: `'slug' => ['nombre' => '...', 'archivo' => 'certificaciones-generales/archivo.pdf']`
   - `logos_general`: `'slug' => 'logo.jpg'` (subir el logo a `public/site/img/certificaciones/`)
3. Agregar la tarjeta en `resources/views/site/pages/certificaciones.blade.php` con el mismo `slug`.
4. `php artisan config:clear`.

Un `slug` que aparece en la página pero no en `catalogo_general` produce **404** en el formulario. Fue la causa del error de GLOBAL G.A.P. y USDA Organic.

## Pendientes conocidos

- Falta el PDF de USDA Organic (`certificaciones-generales/usda-organic.pdf`): el formulario funciona, pero el botón de consulta da 404 hasta subirlo.
- GLOBAL G.A.P. usa `FS-GG_CRT_IFA_V6_Aguilares_043026_UPD.pdf` (confirmado por el área).
