<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias_servicos', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('slug')->unique();
        });

        Schema::table('especialidades', function (Blueprint $table) {
            $table->foreignId('categoria_id')->nullable()->constrained('categorias_servicos')->nullOnDelete();
        });

        $catalogo = require database_path('data/catalogo-servicos.php');
        foreach ($catalogo as $slug => $categoria) {
            $categoriaId = DB::table('categorias_servicos')->insertGetId(['nome' => $categoria['nome'], 'slug' => $slug]);
            DB::table('especialidades')->whereNull('categoria_id')->whereIn('nome', $categoria['especialidades'])
                ->update(['categoria_id' => $categoriaId]);
        }
    }

    public function down(): void
    {
        Schema::table('especialidades', function (Blueprint $table) {
            $table->dropConstrainedForeignId('categoria_id');
        });

        Schema::dropIfExists('categorias_servicos');
    }
};
