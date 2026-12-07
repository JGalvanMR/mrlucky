# Variables de entorno

El archivo `.env` vive solo en el servidor y **nunca** se versiona (está en `.gitignore`). `.env.example` es la plantilla sin valores sensibles. Después de cambiar el `.env`:

```
sudo -u nuevo php artisan config:clear
```

## Correo (Microsoft Graph)

| Variable | Descripción |
| --- | --- |
| `MAIL_MAILER` | `graph` para usar Microsoft Graph |
| `MAIL_FROM_ADDRESS` / `MAIL_FROM_NAME` | Remitente y nombre mostrado |
| `MS_GRAPH_TENANT_ID` | Id de directorio (tenant) de Azure |
| `MS_GRAPH_CLIENT_ID` | Id de aplicación (cliente) |
| `MS_GRAPH_CLIENT_SECRET` | **Valor** del secreto de cliente (caduca; ver [correo-microsoft-graph.md](correo-microsoft-graph.md)) |
| `MS_GRAPH_SENDER` | Buzón emisor; si está vacío se usa `MAIL_FROM_ADDRESS` |

Las variables `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` y `MAIL_ENCRYPTION` ya no se usan con `MAIL_MAILER=graph` (se conservan por si se necesita volver a SMTP).

## Cosecha del día

| Variable | Descripción |
| --- | --- |
| `HARVEST_CAPTURE_TOKEN` | Token secreto del enlace de captura. Vacío = captura deshabilitada (404) |

## Certificados y contacto

| Variable | Descripción |
| --- | --- |
| `CERTIFICATE_REQUEST_RECIPIENTS` | Destinatarios de las solicitudes de descarga, separados por comas (tiene valores por defecto en `config/certificaciones.php`) |
| `CONTACTO_*` | Correo de cada área del formulario de contacto (ver [contacto-formulario.md](contacto-formulario.md)) |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Cloudflare Turnstile del formulario de certificados |

## Aplicación y base de datos

| Variable | Descripción |
| --- | --- |
| `APP_URL` | URL base. Las plantillas de correo la usan (forzando `https`) para armar las URLs de imágenes |
| `APP_ENV`, `APP_DEBUG` | En producción debe ser `production` y `false` |
| `DB_*` | Conexión MySQL del sitio (la misma base aloja las tablas de Matomo con prefijo `matomo_`) |
