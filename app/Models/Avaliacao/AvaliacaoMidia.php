<?php

namespace App\Models\Avaliacao;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AvaliacaoMidia extends Model
{
    protected $table = 'avaliacoes_midias';

    protected $fillable = [
        'avaliacao_id',
        'midia_path',
    ];

    public function avaliacao(): BelongsTo
    {
        return $this->belongsTo(Avaliacao::class);
    }
}
