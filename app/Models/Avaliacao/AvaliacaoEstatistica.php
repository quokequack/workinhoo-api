<?php

namespace App\Models\Avaliacao;

use App\Models\Prestador\Prestador;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvaliacaoEstatistica extends Model
{
    protected $table = 'avaliacoes_estatisticas';

    protected $fillable = [
        'prestador_id',
        'qtd_avaliacoes',
    ];

    protected $casts = [
        'qtd_avaliacoes' => 'integer',
    ];

    public function prestador(): BelongsTo
    {
        return $this->belongsTo(Prestador::class);
    }
}
