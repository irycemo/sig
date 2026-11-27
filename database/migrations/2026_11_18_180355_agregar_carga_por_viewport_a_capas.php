<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('capas', function (Blueprint $table) {
            $table->boolean('carga_por_viewport')->default(false)->after('visible_por_defecto');
            $table->unsignedTinyInteger('zoom_minimo')->default(0)->after('carga_por_viewport');
        });
    }

    public function down(): void
    {
        Schema::table('capas', function (Blueprint $table) {
            $table->dropColumn(['carga_por_viewport', 'zoom_minimo']);
        });
    }
};
