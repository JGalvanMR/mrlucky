<?php

return [
    /*
    | Token secreto del enlace de captura de "Cosecha del día":
    |   https://mrlucky.com.mx/captura-cosecha/{token}
    | Solo debe compartirse con el personal autorizado. Si se filtra,
    | cámbialo en .env (HARVEST_CAPTURE_TOKEN) y el enlace anterior deja de servir.
    */
    'capture_token' => env('HARVEST_CAPTURE_TOKEN'),

    // Cuántos días recientes (con captura) muestra la página pública.
    'dias_publicos' => 7,
];
