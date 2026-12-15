<?php

namespace App\Models\Orcamento;

use App\Models\Prestador\Prestador;
use App\Models\Prestador\PrestadorEspecialidade;
use Illuminate\Database\Eloquent\Model;
use App\Models\Prestador\Especialidade;
use App\Models\Usuario\Usuario;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'aceito',
    ];

    protected $casts = [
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
