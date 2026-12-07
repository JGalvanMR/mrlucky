# Operación y mantenimiento

## Entorno

- Servidor Linux (Rocky Linux) con Apache 2.4 y PHP-FPM 8.1; un pool por sitio (`nuevo`, `viejo`, `pruebas`).
- Sitio actual: usuario `nuevo`, raíz `/home/nuevo/public_html`, `DocumentRoot` en `public/`.
- Base de datos MySQL `web` (incluye las tablas de Matomo con prefijo `matomo_`).
- Laravel 8.83. Los comandos `artisan` se ejecutan como el usuario del sitio: `sudo -u nuevo php artisan ...`.
- Matomo vive en `/home/nuevo/public_html/matomo` y se sirve en `/matomo/`. Sitio 1 = mrlucky.com.mx.

## Despliegue

El servidor **no es una copia de git**: los cambios se copian por SSH/SCP. Procedimiento seguido:

1. Respaldar en el servidor los archivos que se van a reemplazar (carpeta `/root/bak-AAAAMMDD...`).
2. Copiar los archivos nuevos respetando rutas.
3. Cambiar propietario al usuario del sitio: `chown nuevo:nuevo <archivo>`.
4. Verificar sintaxis: `php -l <archivo.php>`.
5. Migraciones nuevas, **solo las propias**: `php artisan migrate --path=database/migrations/<archivo>.php --force`. No ejecutar `migrate` completo sin revisar `migrate:status` (ver nota).
6. Limpiar cachés: `php artisan config:clear && php artisan view:clear && php artisan cache:clear`.
7. Probar las páginas afectadas (código 200) y el flujo modificado.

Nota: `2026_07_23_000002_create_solicitudes_descarga_certificado_table` figura como pendiente en el servidor aunque su tabla ya existe (se creó fuera de `migrate`). No ejecutarla sin antes comprobar que la tabla no existe.

El código fuente está en GitHub (repositorio público). `main` coincide con producción tras la fusión del PR #3. Los cambios futuros conviene hacerlos por Pull Request.

## Respaldos antes de cambios

Antes de cada cambio se guardan copias en carpetas `/root/bak-*` del servidor, y la configuración de PHP-FPM como `/etc/php-fpm.d/nuevo.conf.bak-AAAAMMDD`. Para revertir un archivo, copiarlo de vuelta, ajustar propietario y limpiar cachés.

## Matomo: error 503 en el panel (resuelto)

**Síntoma:** `/matomo/index.php` respondía 503 mientras el seguimiento (`matomo.php`) seguía funcionando.

**Causa:** los procesos de PHP-FPM vivían hasta ~12 días y terminaban con `SIGSEGV` dentro de `opcache.so` (memoria compartida de OPcache degradada). En el log de Apache aparecía `Connection reset by peer` / `Failed to read FastCGI header`, y en `dmesg` el `segfault ... in opcache.so`.

**Solución aplicada:** en `/etc/php-fpm.d/nuevo.conf` se fijó `pm.max_requests = 500` (los procesos se reciclan solos) y se hizo `systemctl reload php-fpm`.

**Si reaparece:**
1. `systemctl reload php-fpm` (recarga sin cortar peticiones; limpia OPcache).
2. Revisar `/var/log/php-fpm/error.log` por `exited on signal 11` y `dmesg | grep segfault`.
3. Si persiste, bajar `pm.max_requests` o desactivar el JIT/OPcache en el pool para aislar el fallo.

**Aviso menor conocido:** en `error_log` aparece `Error in Matomo (tracker): Invalid idSite: '0'` en visitas desde `www.mrlucky.com.mx`. No afecta al sitio.

## Solución de problemas

| Problema | Dónde mirar / qué hacer |
| --- | --- |
| Los correos no salen | `storage/logs/laravel.log` (buscar `Graph`); ver [correo-microsoft-graph.md](correo-microsoft-graph.md). Causas típicas: secreto caducado, buzón remitente inexistente |
| "Solicitar descarga" da 404 | El `slug` no está en `catalogo_general` ([certificados-solicitud-descarga.md](certificados-solicitud-descarga.md)) |
| El correo no muestra el logo del certificado | El archivo no está en `public/site/img/certificaciones/` del servidor |
| La captura de cosecha da 404 | Token incorrecto o `HARVEST_CAPTURE_TOKEN` vacío/cambiado |
| No se suben fotos de cosecha | Permisos de `public/uploads/cosecha/` (propietario `nuevo`); tamaño > 4 MB; formato no admitido |
| Un producto de la cosecha no muestra imagen | No hay foto propia ni coincidencia con el catálogo; subir foto principal |
| Mensajes de un área de contacto no llegan | Correo del área en `config/contacto.php` / `CONTACTO_*`; buscar en el log `área sin correo configurado` |
| Error 500 sin detalle | Revisar `storage/logs/laravel.log` |

## Mantenimiento recurrente

- **Secreto de Microsoft Graph:** renovar antes de que caduque (ver su fecha en Azure).
- **Logs:** `storage/logs/laravel.log` crece sin rotación; programar rotación o archivarlo periódicamente.
- **Fotos de cosecha:** `public/uploads/cosecha/` se limpia solo al eliminar o reemplazar; revisar el espacio en disco si se capturan muchas.
- **Token de captura:** rotarlo cuando cambie el personal autorizado o ante cualquier sospecha de filtración.
- **Backups de base de datos:** confirmar con el proveedor que existan respaldos automáticos de la base `web`.
