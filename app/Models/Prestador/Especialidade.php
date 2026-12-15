<?php

namespace App\Models\Prestador;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Especialidade extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['nome', 'categoria_id'];

    /** @return BelongsTo<CategoriaServico, $this> */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaServico::class, 'categoria_id');
    }
}
