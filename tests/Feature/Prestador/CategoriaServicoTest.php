<?php

use App\Models\Prestador\CategoriaServico;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use Database\Seeders\EspecialidadeSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('catalogo publico inclui as dez categorias com contagens reais e sem dados privados', function () {
    $response = $this->getJson('/api/categorias-servicos')->assertOk()->assertJsonCount(10);

    expect(array_column($response->json(), 'slug'))->toContain('servicos-residenciais', 'eventos-outros');
    foreach ($response->json() as $categoria) {
        expect($categoria['qtd_especialidades'])->toBe(0)
            ->and($categoria['qtd_prestadores'])->toBe(0)
            ->and($categoria['especialidades'])->toBe([]);
    }
    $response->assertJsonMissingPath('0.usuario')->assertJsonMissingPath('0.email');
});

test('categorias listam especialidades e contam prestadores distintos', function () {
    $categoria = CategoriaServico::factory()->create();
    $primeira = Especialidade::factory()->create(['nome' => 'Alvenaria', 'categoria_id' => $categoria->id]);
    $segunda = Especialidade::factory()->create(['nome' => 'Revestimento', 'categoria_id' => $categoria->id]);
    $outraCategoria = CategoriaServico::factory()->create();
    $outraEspecialidade = Especialidade::factory()->create(['categoria_id' => $outraCategoria->id]);
    $prestador = Prestador::factory()->create();
    $prestador->especialidades()->attach([$primeira->id, $segunda->id]);
    $outroPrestador = Prestador::factory()->create();
    $outroPrestador->especialidades()->attach([$primeira->id, $outraEspecialidade->id]);
    Especialidade::factory()->create();

    $response = $this->getJson('/api/categorias-servicos')->assertOk();
    $categoriaRetornada = collect($response->json())->firstWhere('id', $categoria->id);
    $outraRetornada = collect($response->json())->firstWhere('id', $outraCategoria->id);

    expect($categoriaRetornada['qtd_especialidades'])->toBe(2)
        ->and($categoriaRetornada['qtd_prestadores'])->toBe(2)
        ->and(array_column($categoriaRetornada['especialidades'], 'nome'))->toBe(['Alvenaria', 'Revestimento'])
        ->and($outraRetornada['qtd_especialidades'])->toBe(1)
        ->and($outraRetornada['qtd_prestadores'])->toBe(1);
});

test('seeder completa o catalogo sem duplicar nem alterar ids ou especialidades customizadas', function () {
    $existente = Especialidade::factory()->create(['nome' => 'Eletricista']);
    $personalizada = Especialidade::factory()->create(['nome' => 'Ceramista personalizado']);

    $this->seed(EspecialidadeSeeder::class);
    $ids = Especialidade::query()->pluck('id', 'nome')->all();
    $this->seed(EspecialidadeSeeder::class);

    expect(CategoriaServico::query()->count())->toBe(10)
        ->and(Especialidade::query()->count())->toBe(51)
        ->and(Especialidade::query()->pluck('id', 'nome')->all())->toBe($ids)
        ->and($existente->fresh()->id)->toBe($existente->id)
        ->and($existente->fresh()->categoria->slug)->toBe('servicos-residenciais')
        ->and($personalizada->fresh()->categoria_id)->toBeNull()
        ->and(Especialidade::query()->whereNotNull('categoria_id')->count())->toBe(50);
});

test('seeder preserva classificacao personalizada de especialidade conhecida', function () {
    $categoria = CategoriaServico::factory()->create();
    $especialidade = Especialidade::factory()->create(['nome' => 'Eletricista', 'categoria_id' => $categoria->id]);

    $this->seed(EspecialidadeSeeder::class);

    expect($especialidade->fresh()->categoria_id)->toBe($categoria->id);
});

test('migration classifica especialidades de banco existente preservando ids e vinculos', function () {
    // SQLite precisa reconstruir a tabela para adicionar a FK fora de uma transação externa.
    $conexaoOriginal = DB::getDefaultConnection();
    config(['database.connections.upgrade_categorias' => array_replace(config('database.connections.sqlite'), ['database' => ':memory:'])]);
    DB::setDefaultConnection('upgrade_categorias');
    Schema::clearResolvedInstance('db.schema');

    try {
        Artisan::call('migrate', ['--database' => 'upgrade_categorias', '--force' => true]);
        $migration = require database_path('migrations/2026_12_15_000001_create_categorias_servicos_table.php');
        $migration->down();
        $especialidadeId = DB::table('especialidades')->insertGetId(['nome' => 'Eletricista']);
        $personalizadaId = DB::table('especialidades')->insertGetId(['nome' => 'Especialidade local']);
        $prestador = Prestador::factory()->create();
        $prestador->especialidades()->attach($especialidadeId);

        $migration->up();

        $especialidade = Especialidade::query()->findOrFail($especialidadeId);
        expect($especialidade->categoria->slug)->toBe('servicos-residenciais')
            ->and(Especialidade::query()->findOrFail($personalizadaId)->categoria_id)->toBeNull()
            ->and($prestador->especialidades()->sole()->id)->toBe($especialidadeId)
            ->and(CategoriaServico::query()->count())->toBe(10);
    } finally {
        DB::setDefaultConnection($conexaoOriginal);
        DB::purge('upgrade_categorias');
        Schema::clearResolvedInstance('db.schema');
    }
});
