<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('portfolios_prestadores', function (Blueprint $table) {
            $table->string('titulo', 160)->nullable();
            $table->json('categorias')->nullable();
        });

        Schema::create('notificacoes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('usuario_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('solicitacao_id')->nullable()->constrained('prestadores_orcamentos')->nullOnDelete();
            $table->string('tipo', 40);
            $table->string('titulo');
            $table->text('texto');
            $table->timestamp('lida_em')->nullable();
            $table->timestamps();
            $table->index(['usuario_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacoes');
        Schema::table('portfolios_prestadores', function (Blueprint $table) {
            $table->dropColumn(['titulo', 'categorias']);
        });
    }
};
