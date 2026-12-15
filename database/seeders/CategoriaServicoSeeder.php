<?php

namespace Database\Seeders;

use App\Models\Prestador\CategoriaServico;
use Illuminate\Database\Seeder;

class CategoriaServicoSeeder extends Seeder
{
    public function run(): void
    {
        $catalogo = require database_path('data/catalogo-servicos.php');
        foreach ($catalogo as $slug => $categoria) {
            CategoriaServico::query()->firstOrCreate(['slug' => $slug], ['nome' => $categoria['nome']]);
        }
    }
}
