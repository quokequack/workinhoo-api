<?php

namespace App\Models\Prestador;

use App\Support\ValueObjects\UUID;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

// propriedade para phpstan
/**
 * @property Prestador $prestador
 */
class Portfolio extends Model
{
    use HasFactory;

    protected $table = 'portfolios_prestadores';

    protected $fillable = [
        'id',
        'uuid',
        'prestador_id',
        'descricao',
        'midia_path',
        'titulo',
        'categorias',
    ];

    protected $casts = ['categorias' => 'array'];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Portfolio $portfolio) {
            $portfolio->uuid = UUID::cria()->recupera();
        });
    }

    /** @return BelongsTo<Prestador, $this> */
    public function prestador(): BelongsTo
    {
        return $this->belongsTo(Prestador::class, 'prestador_id');
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        if ($field !== null) {
            return $this->newQuery()->where($field, $value)->firstOrFail();
        }

        if (Str::isUuid((string) $value)) {
            return $this->newQuery()->where('uuid', $value)->firstOrFail();
        }

        abort_unless(ctype_digit((string) $value), 404);

        return $this->newQuery()->whereKey($value)->firstOrFail();
    }
}
