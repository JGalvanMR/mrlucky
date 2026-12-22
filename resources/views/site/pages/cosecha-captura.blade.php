@php $active = 'cosecha'; @endphp
@section('title', 'Captura de cosecha del día')
@extends('site.layouts.master')

@section('customCSS')
<meta name="robots" content="noindex, nofollow">
<style>
    .cap-form label { font-size: 12px; margin-bottom: 2px; }
    .cap-form .form-control, .cap-form .input-group-text { height: 34px; padding: 4px 10px; font-size: 14px; }
    .cap-form .form-group { margin-bottom: 8px; }
    .cap-form input[type=file] { font-size: 11px; width: 100%; }
</style>
@endsection

@section('page')
<section class="py-3 bg-gris-claro">
    <div class="container" style="max-width:900px">
        <div class="d-flex align-items-baseline justify-content-center flex-wrap mb-2">
            <h2 class="rojo pacifico mb-0 mr-3">Cosecha del día</h2>
            <span class="azul-marino small">Captura interna · solo personal autorizado</span>
        </div>

        @if(session('ok'))
            <div class="alert alert-success py-2 mb-2">{{ session('ok') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger py-2 mb-2"><ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        {{-- Alta de producto --}}
        <div class="bg-white shadow rounded px-4 py-3 mb-4">
            <form method="POST" class="cap-form" action="{{ route('cosecha.guardar', $token) }}" enctype="multipart/form-data">
                @csrf
                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label class="azul-marino f600" for="fecha">Fecha de cosecha</label>
                        <input type="date" id="fecha" name="fecha" class="form-control" value="{{ old('fecha', $fecha) }}" max="{{ now()->toDateString() }}" required
                               onchange="location.href='{{ route('cosecha.captura', $token) }}?fecha='+this.value">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="azul-marino f600" for="capturado_por">Capturado por (opcional)</label>
                        <input type="text" id="capturado_por" name="capturado_por" class="form-control" maxlength="100" value="{{ old('capturado_por') }}">
                    </div>
                    <div class="form-group col-md-3">
                        <label class="azul-marino f600" for="peso_caja_kg">Peso por caja (kg)</label>
                        <div class="input-group">
                            <input type="text" inputmode="decimal" id="peso_caja_kg" name="peso_caja_kg" class="form-control" value="{{ old('peso_caja_kg') }}" placeholder="9.07">
                            <div class="input-group-append"><span class="input-group-text">kg</span></div>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="azul-marino f600" for="producto">Nombre en español *</label>
                        <input type="text" id="producto" name="producto" class="form-control" maxlength="150" list="sugerencias" value="{{ old('producto') }}" required placeholder="LECHUGA ITALIANA 24s C/B">
                        <datalist id="sugerencias">@foreach($sugerencias as $s)<option value="{{ $s }}">@endforeach</datalist>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="azul-marino f600" for="producto_en">Nombre en inglés</label>
                        <input type="text" id="producto_en" name="producto_en" class="form-control" maxlength="150" value="{{ old('producto_en') }}" placeholder="ITALIAN LETTUCE 24s">
                    </div>
                </div>

                <label class="azul-marino f600 d-block mb-1">Fotos (hasta 4, distintos ángulos · JPG/PNG/WebP, máx. 4 MB c/u)</label>
                <div class="form-row">
                    @foreach(['Principal','Foto 2','Foto 3','Foto 4'] as $i => $et)
                        <div class="form-group col-6 col-md-3">
                            <small class="gris d-block">{{ $et }}</small>
                            <input type="file" name="foto{{ $i + 1 }}" accept="image/png,image/jpeg,image/webp">
                        </div>
                    @endforeach
                </div>
                <div class="d-flex align-items-center flex-wrap">
                    <button class="btn text-white f600 text-uppercase px-4 mr-3" style="background:#003ca6" type="submit">Guardar producto</button>
                    <small class="gris">Sin foto principal se usa la imagen del catálogo si el nombre coincide.</small>
                </div>
            </form>
        </div>

        {{-- Lista del día --}}
        <div class="bg-white shadow rounded p-4 mb-3">
            <h5 class="azul-marino f600 text-uppercase">Registrado para {{ $fecha }} ({{ $registros->count() }})</h5>
            @forelse($registros as $r)
                <div class="border-bottom py-3">
                    <div class="d-flex align-items-center">
                        <div style="width:64px;height:64px;flex:none" class="d-flex align-items-center justify-content-center mr-3">
                            <img src="{{ $r->imagen_url ?? '/site/img/logo.png' }}" alt="" style="max-width:64px;max-height:64px;{{ $r->imagen_url ? '' : 'opacity:.25;' }}">
                        </div>
                        <div class="flex-grow-1">
                            <span class="f600">{{ $r->producto }}</span>
                            @if($r->producto_en)<small class="d-block gris">EN: {{ $r->producto_en }}</small>@endif
                            <small class="d-block gris">
                                {{ $r->peso_caja_kg !== null ? rtrim(rtrim(number_format($r->peso_caja_kg, 2, '.', ''), '0'), '.') . ' kg por caja' : 'Sin peso' }}
                                · {{ count($r->galeria) }} foto(s){{ (!$r->foto && $r->imagen_url) ? ' · imagen automática del catálogo' : '' }}
                                @if($r->capturado_por) · {{ $r->capturado_por }}@endif
                            </small>
                        </div>
                        <form method="POST" action="{{ route('cosecha.eliminar', [$token, $r->id]) }}" onsubmit="return confirm('¿Eliminar {{ e($r->producto) }}?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                        </form>
                    </div>

                    <details class="mt-2">
                        <summary class="azul-marino f600" style="cursor:pointer">Editar</summary>
                        <form method="POST" class="cap-form mt-3" action="{{ route('cosecha.actualizar', [$token, $r->id]) }}" enctype="multipart/form-data">
                            @csrf @method('PUT')
                            <div class="form-row">
                                <div class="form-group col-md-5">
                                    <label class="f600">Nombre en español *</label>
                                    <input type="text" name="producto" class="form-control" maxlength="150" value="{{ $r->producto }}" required>
                                </div>
                                <div class="form-group col-md-5">
                                    <label class="f600">Nombre en inglés</label>
                                    <input type="text" name="producto_en" class="form-control" maxlength="150" value="{{ $r->producto_en }}">
                                </div>
                                <div class="form-group col-md-2">
                                    <label class="f600">Peso (kg)</label>
                                    <input type="text" inputmode="decimal" name="peso_caja_kg" class="form-control" value="{{ $r->peso_caja_kg !== null ? rtrim(rtrim(number_format($r->peso_caja_kg, 2, '.', ''), '0'), '.') : '' }}">
                                </div>
                            </div>
                            <div class="form-row">
                                @foreach(\App\Models\CosechaDia::FOTOS as $i => $col)
                                    <div class="form-group col-6 col-md-3">
                                        <small class="d-block f600">{{ $i === 0 ? 'Principal' : 'Foto ' . ($i + 1) }}</small>
                                        @if($r->{$col})
                                            <img src="/uploads/{{ $r->{$col} }}" alt="" style="height:48px;border-radius:6px" class="mb-1 d-block">
                                            <label class="small mb-1"><input type="checkbox" name="quitar{{ $i + 1 }}" value="1"> Quitar</label>
                                        @endif
                                        <input type="file" name="foto{{ $i + 1 }}" accept="image/png,image/jpeg,image/webp">
                                        @if($r->{$col})<small class="gris">Subir otra la reemplaza.</small>@endif
                                    </div>
                                @endforeach
                            </div>
                            <button class="btn btn-sm text-white f600" style="background:#003ca6" type="submit">Guardar cambios</button>
                        </form>
                    </details>
                </div>
            @empty
                <p class="gris mb-0">Sin productos capturados para esta fecha.</p>
            @endforelse
            <p class="mt-3 mb-0"><a href="{{ route('es.cosecha') }}" target="_blank">Ver página pública →</a></p>
        </div>
    </div>
</section>
@endsection

@section('customJS')
<script>
// Reduce las fotos en el teléfono antes de enviarlas: las originales juntas superan el límite del servidor.
(function () {
    var LADO_MAX = 1600, CALIDAD = 0.82;
    var pendientes = 0;

    function reducir(archivo) {
        return new Promise(function (resolve) {
            var url = URL.createObjectURL(archivo), img = new Image();
            img.onload = function () {
                var escala = Math.min(1, LADO_MAX / Math.max(img.naturalWidth, img.naturalHeight));
                var c = document.createElement('canvas');
                c.width = Math.round(img.naturalWidth * escala);
                c.height = Math.round(img.naturalHeight * escala);
                var ctx = c.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, c.width, c.height);
                ctx.drawImage(img, 0, 0, c.width, c.height);
                URL.revokeObjectURL(url);
                c.toBlob(function (blob) {
                    if (!blob || blob.size >= archivo.size) { return resolve(archivo); }
                    resolve(new File([blob], archivo.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }));
                }, 'image/jpeg', CALIDAD);
            };
            img.onerror = function () { URL.revokeObjectURL(url); resolve(archivo); };
            img.src = url;
        });
    }

    function botones(deshabilitar) {
        document.querySelectorAll('.cap-form button[type=submit]').forEach(function (b) { b.disabled = deshabilitar; });
    }

    document.querySelectorAll('.cap-form input[type=file]').forEach(function (input) {
        input.addEventListener('change', function () {
            var archivo = input.files[0];
            if (!archivo || !window.DataTransfer) { return; }
            pendientes++;
            botones(true);
            reducir(archivo).then(function (nuevo) {
                if (nuevo !== archivo && input.files[0] === archivo) {
                    var dt = new DataTransfer();
                    dt.items.add(nuevo);
                    input.files = dt.files;
                }
            }).catch(function () {}).then(function () {
                if (--pendientes === 0) { botones(false); }
            });
        });
    });
})();
</script>
@endsection
