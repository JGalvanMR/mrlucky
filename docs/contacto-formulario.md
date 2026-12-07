# Formulario de contacto

## Enrutamiento por área

El `<option>` del formulario envía una **clave** de área (por ejemplo `sistemas`), nunca un correo. El backend resuelve la clave con `config/contacto.php` → `areas`. Si la clave no existe, la solicitud se rechaza.

| Clave | Variable de entorno |
| --- | --- |
| `capital_humano` | `CONTACTO_CAPITAL_HUMANO` |
| `calidad` | `CONTACTO_CALIDAD` |
| `proveedores` | `CONTACTO_PROVEEDORES` |
| `mantenimiento` | `CONTACTO_MANTENIMIENTO` (por defecto `mantenimiento@mrlucky.com.mx`) |
| `mercadotecnia` | `CONTACTO_MERCADOTECNIA` |
| `recursos_humanos_2` | `CONTACTO_RH2` |
| `sistemas` | `CONTACTO_SISTEMAS` |
| `ventas_exportacion` | `CONTACTO_VENTAS_EXPORTACION` |
| `ventas_nacional` | `CONTACTO_VENTAS_NACIONAL` |

Varias direcciones se separan con comas. Para cambiar un destino sin tocar código, define la variable en el `.env` y ejecuta `php artisan config:clear`.

Un área sin correo configurado muestra un error amable al visitante y registra en el log: `Intento de envío de contacto a un área sin correo configurado`.

## Correo

Plantilla: `resources/views/mails/contacto.blade.php`. El mensaje sale del remitente del sitio y el correo del visitante va en `replyTo`; el botón "Responder al contacto" abre un correo a esa dirección. El texto del visitante se escapa antes de mostrarse.

Validación (`ContactoRequest`): nombre, correo (con verificación DNS), ciudad y comentarios obligatorios; honeypot anti-spam.
