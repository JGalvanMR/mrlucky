<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('cosecha_dia', function (Blueprint $table) {
            $table->string('producto_en', 150)->nullable()->after('producto');
            $table->decimal('peso_caja_kg', 6, 2)->nullable()->after('producto_en');
            $table->string('foto2', 255)->nullable()->after('foto');
            $table->string('foto3', 255)->nullable()->after('foto2');
            $table->string('foto4', 255)->nullable()->after('foto3');
        });
    }

    public function down()
    {
        Schema::table('cosecha_dia', function (Blueprint $table) {
            $table->dropColumn(['producto_en', 'peso_caja_kg', 'foto2', 'foto3', 'foto4']);
        });
    }
};
