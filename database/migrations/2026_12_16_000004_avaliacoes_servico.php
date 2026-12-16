<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('avaliacoes', function (Blueprint $t) {
            $t->foreignId('solicitacao_id')->nullable()->constrained('prestadores_orcamentos');
            $t->foreignId('avaliado_id')->nullable()->constrained('usuarios');
            $t->string('papel_avaliado')->default('prestador');
            $t->json('tags')->nullable();
            $t->unique(['solicitacao_id', 'usuario_id']);
        });
    }

    public function down(): void
    {
        Schema::table('avaliacoes', function (Blueprint $t) {
            $t->dropUnique(['solicitacao_id', 'usuario_id']);
            $t->dropConstrainedForeignId('solicitacao_id');
            $t->dropConstrainedForeignId('avaliado_id');
            $t->dropColumn(['papel_avaliado', 'tags']);
        });
    }
};
