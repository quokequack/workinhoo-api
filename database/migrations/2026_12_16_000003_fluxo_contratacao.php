<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prestadores_orcamentos', function (Blueprint $t) {
            $t->string('servico')->nullable();
            $t->string('cidade')->nullable();
            $t->string('bairro')->nullable();
            $t->json('horarios')->nullable();
            $t->json('anexos')->nullable();
            $t->timestamp('cancelado_em')->nullable();
            $t->timestamp('respondido_em')->nullable();
            $t->timestamp('decidido_em')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prestadores_orcamentos', fn (Blueprint $t) => $t->dropColumn(['servico', 'cidade', 'bairro', 'horarios', 'anexos', 'cancelado_em', 'respondido_em', 'decidido_em']));
    }
};
