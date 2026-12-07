<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Cosecha del día": productos cosechados por fecha. Reemplaza a la tabla
 * Cosecha_deldia del sitio anterior (gab.mrlucky.com.mx/productos.php).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('cosecha_dia', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->index();
            $table->string('producto', 150);
            $table->string('capturado_por', 100)->nullable();
            $table->string('ip_origen', 45)->nullable();
            $table->timestamps();

            $table->unique(['fecha', 'producto']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('cosecha_dia');
    }
};
