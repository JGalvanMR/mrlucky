<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CosechaDia extends Model
{
    protected $table = 'cosecha_dia';

    /** Columnas de foto en orden: la primera es la principal. */
    public const FOTOS = ['foto', 'foto2', 'foto3', 'foto4'];

    protected $fillable = [
        'fecha', 'producto', 'producto_en', 'peso_caja_kg',
        'foto', 'foto2', 'foto3', 'foto4', 'capturado_por', 'ip_origen',
    ];

    protected $casts = ['fecha' => 'date', 'peso_caja_kg' => 'float'];

    /** Nombre según idioma; si no hay traducción cae al español. */
    public function nombre(string $locale): string
    {
        return ($locale === 'en' && $this->producto_en) ? $this->producto_en : $this->producto;
    }

    /** URLs de las fotos subidas (hasta 4), en orden. */
    public function getGaleriaAttribute(): array
    {
        $urls = [];
        foreach (self::FOTOS as $col) {
            if ($this->{$col}) {
                $urls[] = self::url($this->{$col});
            }
        }

        return $urls;
    }

    /**
     * Imagen principal: 1) primera foto subida, 2) imagen del catálogo de productos
     * cuyo título aparece en el nombre (gana el más largo), 3) null.
     */
    public function getImagenUrlAttribute(): ?string
    {
        if ($this->foto) {
            return self::url($this->foto);
        }

        $nombre = ' ' . self::normalizar($this->producto) . ' ';
        $mejor = null;
        $largo = 0;

        foreach (self::catalogo() as $titulo => $imagen) {
            if ($titulo !== '' && str_contains($nombre, ' ' . $titulo . ' ') && strlen($titulo) > $largo) {
                $mejor = $imagen;
                $largo = strlen($titulo);
            }
        }

        return $mejor ? self::url($mejor) : null;
    }

    private static function url(string $ruta): string
    {
        return '/uploads/' . implode('/', array_map('rawurlencode', explode('/', $ruta)));
    }

    private static function normalizar(string $t): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($t))));
    }

    /** [titulo normalizado => ruta de imagen] de productos activos con imagen. */
    private static function catalogo(): array
    {
        return Cache::remember('cosecha.catalogo_imagenes', 600, function () {
            return Producto::whereNotNull('imagen')->where('imagen', '<>', '')
                ->where('activo', 1)
                ->get(['titulo', 'imagen'])
                ->mapWithKeys(fn ($p) => [self::normalizar($p->titulo) => $p->imagen])
                ->all();
        });
    }
}
