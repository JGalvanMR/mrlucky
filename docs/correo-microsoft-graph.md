# Correo por Microsoft Graph

## Qué hace

El sitio envía sus correos (contacto y solicitud de descarga de certificados) con la API de Microsoft Graph, usando OAuth2 `client_credentials`. Ya no usa SMTP.

Componentes:

- `app/Mail/Transport/GraphTransport.php`: transporte de Swift Mailer para Laravel 8. Obtiene el token, arma el mensaje y llama a `POST /users/{buzón}/sendMail`.
- `app/Providers/AppServiceProvider.php`: registra el driver con `Mail::extend('graph', ...)`.
- `config/mail.php`: mailer `graph`.
- `config/services.php`: bloque `graph` (tenant, cliente, secreto, remitente).

## Configuración

Variables en el `.env` (ver [variables-de-entorno.md](variables-de-entorno.md)):

```
MAIL_MAILER=graph
MS_GRAPH_TENANT_ID=<id de directorio (tenant)>
MS_GRAPH_CLIENT_ID=<id de aplicación (cliente)>
MS_GRAPH_CLIENT_SECRET=<valor del secreto, no el id del secreto>
MS_GRAPH_SENDER=            # opcional; si está vacío usa MAIL_FROM_ADDRESS
```

Después de cambiar el `.env`:

```
sudo -u nuevo php artisan config:clear
sudo -u nuevo php artisan cache:clear
```

El token se guarda en caché (clave `graph_mail_token`, 50 minutos). Si se rota el secreto hay que limpiar la caché para no reutilizar el token anterior.

## Requisitos en Azure (Microsoft Entra ID)

- Registro de aplicación con el permiso de **aplicación** `Mail.Send` (Microsoft Graph) y consentimiento de administrador otorgado.
- El buzón remitente (`MS_GRAPH_SENDER` o `MAIL_FROM_ADDRESS`) debe existir en Microsoft 365.
- Los secretos de cliente caducan. Anota la fecha de vencimiento al crearlo y renuévalo antes: al caducar, el sitio deja de enviar correos.

## Rotar el secreto

1. En Azure, crear un secreto nuevo en el registro de la aplicación y copiar su **valor** (se muestra una sola vez).
2. Actualizar `MS_GRAPH_CLIENT_SECRET` en el `.env` del servidor.
3. `config:clear` y `cache:clear`.
4. Enviar una prueba (ver abajo).
5. Eliminar el secreto anterior en Azure.

## Probar el envío

Desde la raíz del sitio, con el usuario del sitio:

```
sudo -u nuevo php artisan tinker
>>> Mail::html('<p>Prueba</p>', fn($m) => $m->to('correo@mrlucky.com.mx')->subject('Prueba Graph'));
```

Si no lanza excepción, Graph aceptó el mensaje (respuesta 202).

## Errores frecuentes

| Mensaje | Causa probable | Solución |
| --- | --- | --- |
| `Graph: no se pudo obtener token (invalid_client)` | Secreto incorrecto o caducado; se usó el *id* del secreto en vez del valor | Revisar `MS_GRAPH_CLIENT_SECRET` |
| `... (invalid_request)` / tenant inválido | `MS_GRAPH_TENANT_ID` o `MS_GRAPH_CLIENT_ID` incorrectos | Corregir en `.env` |
| `sendMail falló (403) ... Authorization_RequestDenied` / `ErrorAccessDenied` | Falta `Mail.Send` de aplicación o el consentimiento de administrador | Otorgarlo en Azure |
| `sendMail falló (404) ... MailboxNotFound` | El remitente no existe en Microsoft 365 | Usar un buzón válido en `MS_GRAPH_SENDER` |
| `sendMail falló (401)` tras rotar el secreto | Token viejo en caché | `php artisan cache:clear` |

## Límites conocidos

- Los adjuntos se envían como `fileAttachment` en base64; Graph limita el tamaño total del mensaje. Los correos actuales no llevan adjuntos.
- El transporte usa el remitente configurado; el "From" del mensaje original no se respeta. Por eso las plantillas usan `replyTo` con el correo del visitante.
