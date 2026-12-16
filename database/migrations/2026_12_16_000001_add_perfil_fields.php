<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->timestamp('excluido_em')->nullable();
        });
        Schema::table('prestadores', function (Blueprint $table) {
            $table->json('precos_referencia')->nullable();
            $table->json('formas_pagamento')->nullable();
            $table->json('extras')->nullable();
        });
        Schema::table('prestador_especialidades', function (Blueprint $table) {
            $table->decimal('preco_base', 10, 2)->nullable();
            $table->json('servicos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prestador_especialidades', fn (Blueprint $t) => $t->dropColumn(['preco_base', 'servicos']));
        Schema::table('prestadores', fn (Blueprint $t) => $t->dropColumn(['precos_referencia', 'formas_pagamento', 'extras']));
        Schema::table('usuarios', fn (Blueprint $t) => $t->dropColumn('excluido_em'));
    }
};
