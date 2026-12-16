<?php

namespace App\Models\Avaliacao;

use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Avaliacao extends Model
{
    use HasFactory;

    protected $table = 'avaliacoes';

    protected $fillable = [
        'prestador_id',
        'usuario_id',
        'nota',
        'comentario', 'solicitacao_id', 'avaliado_id', 'papel_avaliado', 'tags',
    ];

    protected $casts = [
        'nota' => 'integer', 'tags' => 'array',
    ];

    /** @return BelongsTo<Prestador, $this> */
    public function prestador(): BelongsTo
    {
        return $this->belongsTo(Prestador::class);
    }

    /** @return BelongsTo<Usuario, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    /**
     * @return HasMany<AvaliacaoMidia, $this>
     */
    public function midias(): HasMany
    {
        return $this->hasMany(AvaliacaoMidia::class);
    }
}
