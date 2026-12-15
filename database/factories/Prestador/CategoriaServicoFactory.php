<?php

namespace Database\Factories\Prestador;

use App\Models\Prestador\CategoriaServico;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CategoriaServico> */
class CategoriaServicoFactory extends Factory
{
    protected $model = CategoriaServico::class;

    public function definition(): array
    {
        $nome = fake()->unique()->words(3, true);

        return ['nome' => $nome, 'slug' => str($nome)->slug()->value()];
    }
}
