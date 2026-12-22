<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // El envío supera post_max_size: ocurre antes de iniciar sesión, por eso se responde HTML directo.
        $this->renderable(function (PostTooLargeException $e) {
            return response(
                '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
                . '<div style="font-family:sans-serif;max-width:480px;margin:48px auto;padding:0 16px">'
                . '<h2>Los archivos son demasiado grandes</h2>'
                . '<p>No se guardó la información. Regresa e intenta con menos fotos o con fotos más ligeras.</p>'
                . '<p><a href="javascript:history.back()">Regresar</a></p></div>',
                413
            );
        });
    }
}
