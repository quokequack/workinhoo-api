<?php

namespace App\Models\Prestador;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaServico extends Model
{
    use HasFactory;

    protected $table = 'categorias_servicos';

    public $timestamps = false;

    protected $fillable = ['nome', 'slug'];

    /** @return HasMany<Especialidade, $this> */
    public function especialidades(): HasMany
    {
        return $this->hasMany(Especialidade::class, 'categoria_id');
    }
}
