# Documentación del sitio web de Mr. Lucky

Sitio institucional de Mr. Lucky (Laravel 8, PHP 8.1, MySQL). Esta carpeta documenta las funciones agregadas en diciembre de 2026 y cómo operarlas.

## Índice

| Documento | Para quién | Contenido |
| --- | --- | --- |
| [correo-microsoft-graph.md](correo-microsoft-graph.md) | Desarrollo / Sistemas | Envío de correos por Microsoft Graph: configuración, Azure, pruebas y errores |
| [certificados-solicitud-descarga.md](certificados-solicitud-descarga.md) | Desarrollo / Calidad | Flujo de "Solicitar descarga" de certificados y cómo agregar uno |
| [contacto-formulario.md](contacto-formulario.md) | Desarrollo / Sistemas | Enrutamiento por área del formulario de contacto |
| [cosecha-del-dia.md](cosecha-del-dia.md) | Desarrollo | Diseño técnico de la cosecha del día (BD, rutas, imágenes, seguridad) |
| [guia-captura-cosecha.md](guia-captura-cosecha.md) | Personal autorizado | Paso a paso para capturar la cosecha |
| [operacion-y-mantenimiento.md](operacion-y-mantenimiento.md) | Sistemas | Despliegue, respaldos, Matomo, PHP-FPM y solución de problemas |
| [variables-de-entorno.md](variables-de-entorno.md) | Desarrollo / Sistemas | Variables `.env` del sitio |

## Resumen de funciones (diciembre 2026)

- **Correo vía Microsoft Graph.** Reemplaza al SMTP (que fallaba por autenticación). Todos los correos del sitio salen por este canal.
- **Solicitud de descarga de certificados.** Corregida para GLOBAL G.A.P. y USDA Organic; el correo muestra el logo del certificado.
- **Cosecha del día.** Página pública en español e inglés y captura privada por enlace con token.
- **Correos rediseñados** (solicitud de certificado y contacto) con el estilo del sitio.
- **Contacto.** El área Mantenimiento ya tiene correo destino.
- **Matomo.** Se corrigió el error 503 del panel (ver operación).

## Importante

Este repositorio es público. No escribas aquí contraseñas, tokens, secretos ni enlaces privados. Esos datos viven solo en el `.env` del servidor.
