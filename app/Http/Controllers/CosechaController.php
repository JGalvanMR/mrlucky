<?php

namespace App\Http\Controllers;

use App\Models\CosechaDia;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CosechaController extends Controller
{
    /* ---------- Vista pública ---------- */
    public function index()
    {
        $fechas = CosechaDia::select('fecha')->distinct()
            ->orderByDesc('fecha')
            ->limit(config('cosecha.dias_publicos', 7))
            ->pluck('fecha');

        $porFecha = CosechaDia::whereIn('fecha', $fechas)
            ->orderBy('producto')
            ->get()
            ->groupBy(fn ($r) => $r->fecha->toDateString());

        return view('site.pages.cosecha', ['porFecha' => $porFecha]);
    }

    /* ---------- Captura (solo por enlace con token) ---------- */
    public function captura(Request $request, string $token)
    {
        $this->autorizar($token);

        $fecha = $this->fechaValida($request->query('fecha')) ?? now()->toDateString();

        return response()
            ->view('site.pages.cosecha-captura', [
                'token'       => $token,
                'fecha'       => $fecha,
                'registros'   => CosechaDia::where('fecha', $fecha)->orderBy('producto')->get(),
                'sugerencias' => CosechaDia::select('producto')->distinct()->orderBy('producto')->limit(300)->pluck('producto'),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }

    public function guardar(Request $request, string $token)
    {
        $this->autorizar($token);
        $this->normalizarPeso($request);

        $datos = $request->validate($this->reglas(true), $this->mensajes());
        $producto = $this->limpiar($datos['producto']);

        if (CosechaDia::where('fecha', $datos['fecha'])->where('producto', $producto)->exists()) {
            return back()->withInput()->withErrors(['producto' => 'Ese producto ya está capturado en esa fecha. Edítalo en la lista.']);
        }

        $registro = CosechaDia::create([
            'fecha'         => $datos['fecha'],
            'producto'      => $producto,
            'producto_en'   => $this->limpiar($datos['producto_en'] ?? ''),
            'peso_caja_kg'  => $datos['peso_caja_kg'] ?? null,
            'capturado_por' => $datos['capturado_por'] ?? null,
            'ip_origen'     => $request->ip(),
        ]);

        $this->guardarFotos($request, $registro);

        return redirect()
            ->route('cosecha.captura', ['token' => $token, 'fecha' => $datos['fecha']])
            ->with('ok', 'Producto agregado.');
    }

    public function actualizar(Request $request, string $token, CosechaDia $registro)
    {
        $this->autorizar($token);
        $this->normalizarPeso($request);

        $datos = $request->validate($this->reglas(false), $this->mensajes());
        $producto = $this->limpiar($datos['producto']);

        $duplicado = CosechaDia::where('fecha', $registro->fecha->toDateString())
            ->where('producto', $producto)->where('id', '<>', $registro->id)->exists();
        if ($duplicado) {
            return back()->withInput()->withErrors(['producto' => 'Ya existe otro producto con ese nombre en esa fecha.']);
        }

        $registro->update([
            'producto'     => $producto,
            'producto_en'  => $this->limpiar($datos['producto_en'] ?? ''),
            'peso_caja_kg' => $datos['peso_caja_kg'] ?? null,
        ]);

        // Quitar fotos marcadas
        foreach (CosechaDia::FOTOS as $i => $col) {
            if ($request->boolean('quitar' . ($i + 1)) && $registro->{$col}) {
                $this->borrarArchivo($registro->{$col});
                $registro->{$col} = null;
            }
        }
        $registro->save();

        $this->guardarFotos($request, $registro);

        return redirect()
            ->route('cosecha.captura', ['token' => $token, 'fecha' => $registro->fecha->toDateString()])
            ->with('ok', 'Producto actualizado.');
    }

    public function eliminar(string $token, CosechaDia $registro)
    {
        $this->autorizar($token);
        $fecha = $registro->fecha->toDateString();

        foreach (CosechaDia::FOTOS as $col) {
            $this->borrarArchivo($registro->{$col});
        }
        $registro->delete();

        return redirect()
            ->route('cosecha.captura', ['token' => $token, 'fecha' => $fecha])
            ->with('ok', 'Producto eliminado.');
    }

    /* ---------- Internos ---------- */
    private function reglas(bool $crear): array
    {
        $r = [
            'producto'      => ['required', 'string', 'max:150'],
            'producto_en'   => ['nullable', 'string', 'max:150'],
            'peso_caja_kg'  => ['nullable', 'numeric', 'min:0.01', 'max:999.99'],
            'capturado_por' => ['nullable', 'string', 'max:100'],
        ];
        if ($crear) {
            $r['fecha'] = ['required', 'date_format:Y-m-d', 'before_or_equal:today'];
        }
        foreach (CosechaDia::FOTOS as $i => $col) {
            $r['foto' . ($i + 1)] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        }

        return $r;
    }

    private function mensajes(): array
    {
        return [
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'producto.required'     => 'El nombre en español es obligatorio.',
            'peso_caja_kg.numeric'  => 'El peso por caja debe ser un número (kg).',
            'peso_caja_kg.min'      => 'El peso por caja debe ser mayor a 0.',
            'peso_caja_kg.max'      => 'El peso por caja es demasiado grande.',
            'foto1.image' => 'La foto principal debe ser una imagen.', 'foto2.image' => 'La foto 2 debe ser una imagen.',
            'foto3.image' => 'La foto 3 debe ser una imagen.',         'foto4.image' => 'La foto 4 debe ser una imagen.',
            'foto1.max' => 'La foto principal no debe pesar más de 4 MB.', 'foto2.max' => 'La foto 2 no debe pesar más de 4 MB.',
            'foto3.max' => 'La foto 3 no debe pesar más de 4 MB.',         'foto4.max' => 'La foto 4 no debe pesar más de 4 MB.',
        ];
    }

    private function guardarFotos(Request $request, CosechaDia $registro): void
    {
        foreach (CosechaDia::FOTOS as $i => $col) {
            $archivo = $request->file('foto' . ($i + 1));
            if (!$archivo || !$archivo->isValid()) {
                continue;
            }
            $this->borrarArchivo($registro->{$col});
            $nombre = $registro->id . '-' . ($i + 1) . '-' . time() . '.' . $archivo->extension();
            $archivo->move(public_path('uploads/cosecha'), $nombre);
            $registro->{$col} = 'cosecha/' . $nombre;
        }
        $registro->save();
    }

    private function borrarArchivo(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'cosecha/')) {
            @unlink(public_path('uploads/' . $ruta));
        }
    }

    private function normalizarPeso(Request $request): void
    {
        if ($request->filled('peso_caja_kg')) {
            $request->merge(['peso_caja_kg' => str_replace(',', '.', trim($request->input('peso_caja_kg')))]);
        }
    }

    private function limpiar(string $t): ?string
    {
        $t = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $t)));

        return $t === '' ? null : $t;
    }

    private function autorizar(string $token): void
    {
        $esperado = (string) config('cosecha.capture_token');

        // 404 (no 403) para no revelar que la captura existe.
        abort_unless($esperado !== '' && hash_equals($esperado, $token), 404);
    }

    private function fechaValida(?string $f): ?string
    {
        try {
            return $f ? Carbon::createFromFormat('Y-m-d', $f)->toDateString() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
