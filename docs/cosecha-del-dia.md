# Cosecha del día (diseño técnico)

Reemplaza a la página antigua `gab.mrlucky.com.mx/productos.php` (tabla `Cosecha_deldia`). Hay dos partes: una página pública y una captura privada.

## Rutas

| Ruta | Descripción |
| --- | --- |
| `GET /cosecha-del-dia`, `GET /en/harvest-of-the-day` | Página pública (ES / EN). Nombres: `es.cosecha`, `en.cosecha` |
| `GET /captura-cosecha/{token}` | Pantalla de captura (`cosecha.captura`) |
| `POST /captura-cosecha/{token}` | Alta de producto (`cosecha.guardar`) |
| `PUT /captura-cosecha/{token}/{registro}` | Edición (`cosecha.actualizar`) |
| `DELETE /captura-cosecha/{token}/{registro}` | Eliminación (`cosecha.eliminar`) |

Las rutas de captura tienen `throttle:60,1`.

## Seguridad de la captura

- El acceso es solo por enlace: `https://<sitio>/captura-cosecha/<HARVEST_CAPTURE_TOKEN>`.
- El token se compara con `hash_equals` contra `config('cosecha.capture_token')`. Con un token incorrecto, o si la variable está vacía, la ruta responde **404** (no 403), para no revelar que existe.
- Las respuestas llevan `X-Robots-Tag: noindex, nofollow` y `Cache-Control: no-store`.
- Quien tenga el enlace puede capturar. No hay usuarios individuales ni bitácora de quién entró; el campo "Capturado por" es opcional y libre. Se registra la IP de origen del alta.
- **Rotar el enlace**: cambiar `HARVEST_CAPTURE_TOKEN` en el `.env` (por ejemplo con `openssl rand -hex 24`) y ejecutar `php artisan config:clear`. El enlace anterior deja de funcionar al instante. Compartir el nuevo solo con el personal autorizado.

## Datos

Tabla `cosecha_dia` (migraciones `2026_12_07_000001` a `000003`):

| Columna | Descripción |
| --- | --- |
| `fecha` | Fecha de cosecha (no puede ser futura) |
| `producto` | Nombre en español, en mayúsculas. Único por fecha junto con `fecha` |
| `producto_en` | Nombre en inglés (opcional) |
| `peso_caja_kg` | Peso por caja en kg, decimal (0.01 – 999.99, opcional) |
| `foto`, `foto2`, `foto3`, `foto4` | Rutas relativas a `public/uploads/`; `foto` es la principal |
| `capturado_por`, `ip_origen` | Trazabilidad básica |

Los nombres se normalizan: espacios colapsados y mayúsculas. Un producto repetido en la misma fecha se rechaza con un aviso.

## Imágenes

- Se aceptan JPG, PNG y WebP de hasta 4 MB cada una, máximo 4 por producto. Se guardan en `public/uploads/cosecha/` con nombre `{id}-{n}-{timestamp}.{ext}`.
- Al reemplazar o quitar una foto, o al eliminar el producto, el archivo se borra del disco.
- **Imagen automática**: si el producto no tiene foto principal, el modelo (`CosechaDia::getImagenUrlAttribute`) busca en el catálogo de productos del sitio (`productos`, activos y con imagen) un título que aparezca completo en el nombre, y gana el más largo. Por ejemplo, "BROCOLI MR LUCKY CORONAS" coincide con "Brócoli". El catálogo se cachea 10 minutos (`cosecha.catalogo_imagenes`). Si no hay coincidencia se muestra el logo atenuado.
- Las URLs se codifican (`rawurlencode`) porque algunos archivos del catálogo tienen espacios.

## Página pública

- Muestra los últimos `dias_publicos` días con captura (`config/cosecha.php`, por defecto 7), con la fecha más reciente destacada como "Última cosecha".
- Cada tarjeta muestra foto, nombre según el idioma (cae al español si falta la traducción), peso por caja y número de fotos.
- Al hacer clic se abre un visor (modal de Bootstrap 4) con: nombre, nombre en el otro idioma, foto grande con miniaturas, peso por caja y fecha de cosecha.
- Sin datos: "Aún no hay cosecha registrada".

El menú CLIENTES → "Cosecha del día" apunta a estas rutas (`resources/views/site/partials/header.blade.php`, escritorio y móvil).

## Archivos

- `app/Http/Controllers/CosechaController.php`
- `app/Models/CosechaDia.php`
- `config/cosecha.php`
- `resources/views/site/pages/cosecha.blade.php` (pública) y `cosecha-captura.blade.php` (captura)
- `database/migrations/2026_12_07_00000{1,2,3}_*.php`

## Instalación en un servidor nuevo

1. Definir `HARVEST_CAPTURE_TOKEN` en el `.env`.
2. `php artisan migrate --path=database/migrations/2026_12_07_000001_create_cosecha_dia_table.php` y las dos siguientes (o `php artisan migrate` completo si no hay migraciones antiguas pendientes).
3. Crear `public/uploads/cosecha/` con permisos de escritura para el usuario de PHP.
4. `php artisan config:clear && php artisan view:clear`.

## Limitaciones y posibles mejoras

- No se migraron datos de la tabla antigua `Cosecha_deldia`.
- El sistema antiguo capturaba también nombre y descripción en francés; esta versión no.
- Captura sin usuarios individuales. Si se requiere auditoría, agregar autenticación por persona.
