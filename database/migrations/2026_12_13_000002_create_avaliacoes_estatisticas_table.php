<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avaliacoes_estatisticas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestador_id')->unique()->constrained('prestadores')->cascadeOnDelete();
            $table->unsignedInteger('qtd_avaliacoes')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avaliacoes_estatisticas');
    }
};
