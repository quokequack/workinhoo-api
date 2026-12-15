<?php

namespace Database\Seeders;

use App\Models\Prestador\CategoriaServico;
use App\Models\Prestador\Especialidade;
use Illuminate\Database\Seeder;

class EspecialidadeSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategoriaServicoSeeder::class);
        $catalogo = require database_path('data/catalogo-servicos.php');
        $categorias = CategoriaServico::query()->pluck('id', 'slug');

        foreach ($catalogo as $slug => $categoria) {
            $this->semeiaEspecialidades($categorias->get($slug), $categoria['especialidades']);
        }
    }

    private function semeiaEspecialidades(int $categoriaId, array $nomes): void
    {
        foreach ($nomes as $nome) {
            Especialidade::query()->firstOrCreate(['nome' => $nome], ['categoria_id' => $categoriaId]);
            Especialidade::query()->where('nome', $nome)->whereNull('categoria_id')->update(['categoria_id' => $categoriaId]);
        }
    }
}
