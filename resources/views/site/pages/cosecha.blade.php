@php
$loc = App::currentLocale();
$es = $loc == 'es';
$active = 'cosecha';
@endphp
@section('title', $es ? 'Cosecha del día' : 'Harvest of the day')
@extends('site.layouts.master')

@section('page')
<section class="padding bg-gris-claro">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="rojo pacifico mb-2">{{ $es ? 'Cosecha del día' : 'Harvest of the day' }}</h1>
            <p class="azul-marino mb-0">{{ $es ? 'Lo que cosechamos fresco para ti, Mr. Lucky.' : 'What we harvested fresh for you, Mr. Lucky.' }}</p>
        </div>

        @forelse($porFecha as $fecha => $registros)
            @php
                $f = \Carbon\Carbon::parse($fecha)->locale($loc);
                $esUltima = $loc && $loop->first;
            @endphp
            <div class="bg-white shadow rounded p-4 mb-4" @if($esUltima) style="border-top:5px solid #003ca6" @endif>
                <h4 class="azul-marino f600 text-uppercase mb-1">{{ $f->translatedFormat($es ? 'l j \d\e F \d\e Y' : 'l, F j, Y') }}</h4>
                <p class="gris small mb-3">{{ $es ? 'Año/Mes/Día' : 'Year/Month/Day' }}: {{ $fecha }}@if($esUltima) · <span class="verde f600">{{ $es ? 'Última cosecha' : 'Latest harvest' }}</span>@endif</p>
                <div class="row">
                    @foreach($registros as $r)
                        @php
                            $nombre = $r->nombre($loc);
                            $alt = $es ? ($r->producto_en ? 'EN: ' . $r->producto_en : '') : 'ES: ' . $r->producto;
                            $fotos = $r->galeria ?: array_filter([$r->imagen_url]);
                        @endphp
                        <div class="col-6 col-md-4 col-lg-3 mb-4">
                            <a href="#" class="text-decoration-none d-block h-100 cosecha-card" data-toggle="modal" data-target="#cosechaModal"
                               data-nombre="{{ $nombre }}"
                               data-alt="{{ $alt }}"
                               data-fecha="{{ $f->translatedFormat($es ? 'j \d\e F \d\e Y' : 'F j, Y') }}"
                               data-peso="{{ $r->peso_caja_kg !== null ? rtrim(rtrim(number_format($r->peso_caja_kg, 2, '.', ''), '0'), '.') : '' }}"
                               data-fotos='@json(array_values($fotos))'>
                                <div class="text-center h-100 p-2" style="background:#f8f8f8;border-radius:12px">
                                    <div class="d-flex align-items-center justify-content-center" style="height:130px">
                                        <img src="{{ $r->imagen_url ?? '/site/img/logo.png' }}" alt="{{ $nombre }}" loading="lazy"
                                             style="max-height:130px;max-width:100%;object-fit:contain;{{ $r->imagen_url ? '' : 'opacity:.25;' }}">
                                    </div>
                                    <p class="azul-marino f600 text-uppercase small mt-2 mb-1">{{ $nombre }}</p>
                                    @if($r->peso_caja_kg !== null)
                                        <p class="gris small mb-0">{{ $es ? 'Peso por caja' : 'Weight per box' }}: <strong>{{ rtrim(rtrim(number_format($r->peso_caja_kg, 2, '.', ''), '0'), '.') }} kg</strong></p>
                                    @endif
                                    @if(count($fotos) > 1)
                                        <p class="small mb-0 mt-1" style="color:#003ca6"><i class="fa fa-camera"></i> {{ count($fotos) }} {{ $es ? 'fotos' : 'photos' }}</p>
                                    @endif
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white shadow rounded p-5 text-center">
                <p class="gris mb-0">{{ $es ? 'Aún no hay cosecha registrada. Vuelve pronto.' : 'No harvest has been recorded yet. Please check back soon.' }}</p>
            </div>
        @endforelse
    </div>
</section>

{{-- Visor de producto: foto grande + miniaturas de los distintos ángulos --}}
<div class="modal fade" id="cosechaModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border-radius:12px;overflow:hidden">
            <div class="modal-header" style="border-bottom:4px solid #003ca6">
                <div>
                    <h5 class="modal-title azul-marino f600 text-uppercase mb-0" id="cosechaModalTitulo"></h5>
                    <small class="gris text-uppercase" id="cosechaModalAlt"></small>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ $es ? 'Cerrar' : 'Close' }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body text-center">
                <img id="cosechaModalImg" src="" alt="" style="max-width:100%;max-height:340px;object-fit:contain">
                <div id="cosechaModalThumbs" class="d-flex justify-content-center flex-wrap mt-3"></div>
                <p id="cosechaModalPeso" class="gris mt-3 mb-0"></p>
                <p id="cosechaModalFecha" class="gris small mb-0"></p>
            </div>
        </div>
    </div>
</div>
@endsection

@section('customJS')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var etiquetaPeso = @json($es ? 'Peso por caja' : 'Weight per box');
    var etiquetaFecha = @json($es ? 'Fecha de cosecha' : 'Harvest date');
    var principal = document.getElementById('cosechaModalImg');
    var thumbs = document.getElementById('cosechaModalThumbs');

    function mostrar(src) {
        principal.src = src;
        thumbs.querySelectorAll('img').forEach(function (t) {
            t.style.borderColor = (t.getAttribute('data-src') === src) ? '#003ca6' : '#e1e1e1';
        });
    }

    document.querySelectorAll('.cosecha-card').forEach(function (card) {
        card.addEventListener('click', function () {
            var fotos = JSON.parse(card.getAttribute('data-fotos') || '[]');
            var nombre = card.getAttribute('data-nombre');
            var peso = card.getAttribute('data-peso');

            document.getElementById('cosechaModalTitulo').textContent = nombre;
            document.getElementById('cosechaModalAlt').textContent = card.getAttribute('data-alt') || '';
            document.getElementById('cosechaModalFecha').textContent = etiquetaFecha + ': ' + card.getAttribute('data-fecha');
            principal.alt = nombre;
            principal.src = fotos[0] || '/site/img/logo.png';
            thumbs.innerHTML = '';
            if (fotos.length > 1) {
                fotos.forEach(function (src, i) {
                    var t = document.createElement('img');
                    t.src = src; t.alt = nombre + ' ' + (i + 1); t.setAttribute('data-src', src);
                    t.style.cssText = 'width:64px;height:64px;object-fit:cover;border-radius:8px;margin:0 4px;cursor:pointer;border:2px solid #e1e1e1';
                    t.addEventListener('click', function () { mostrar(src); });
                    thumbs.appendChild(t);
                });
            }
            mostrar(fotos[0] || '/site/img/logo.png');
            document.getElementById('cosechaModalPeso').innerHTML = peso ? etiquetaPeso + ': <strong>' + peso + ' kg</strong>' : '';
        });
    });
});
</script>
@endsection
