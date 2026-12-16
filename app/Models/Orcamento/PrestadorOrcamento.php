<?php

namespace App\Models\Orcamento;

use App\Models\Avaliacao\Avaliacao;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class PrestadorOrcamento extends Model
{
    use HasFactory;

    protected $table = 'prestadores_orcamentos';

    protected $fillable = [
        'id',
        'solicitante_id',
        'prestador_id',
        'especialidade_prestador_id',
        'descricao',
        'valor',
        'observacao_prestador',
        'aceito', 'servico', 'cidade', 'bairro', 'horarios', 'anexos', 'cancelado_em', 'respondido_em', 'decidido_em',
    ];

    protected $casts = [
        'horarios' => 'array', 'anexos' => 'array', 'cancelado_em' => 'datetime', 'respondido_em' => 'datetime', 'decidido_em' => 'datetime',
        'aceito' => 'boolean',
        'valor' => 'decimal:2',
    ];

    /** @return BelongsTo<Prestador, $this> */
    public function prestador(): BelongsTo
    {
        return $this->belongsTo(Prestador::class);
    }

    /** @return HasOne<Acordo, $this> */
    public function acordo(): HasOne
    {
        return $this->hasOne(Acordo::class, 'orcamento_id')->orderByDesc('finalizado')->orderByDesc('id');
    }

    /** @return HasMany<Avaliacao, $this> */
    public function avaliacoes(): HasMany
    {
        return $this->hasMany(Avaliacao::class, 'solicitacao_id');
    }

    /** @return HasOne<Usuario, $this> */
    public function solicitante(): HasOne
    {
        return $this->hasOne(Usuario::class, 'id', 'solicitante_id');
    }

    /**
     * @return HasOneThrough<Usuario, Prestador, $this>
     */
    public function usuarioPrestador(): HasOneThrough
    {
        return $this->hasOneThrough(
            Usuario::class,
            Prestador::class,
            'id',
            'id',
            'prestador_id',
            'usuario_id');
    }

    /** @return HasOne<Especialidade, $this> */
    public function especialidadePrestador(): HasOne
    {
        return $this->hasOne(Especialidade::class, 'id', 'especialidade_prestador_id');
    }

    public static function porId(int $id): ?PrestadorOrcamento
    {
        return PrestadorOrcamento::query()->find($id);
    }
}
