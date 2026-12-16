<?php

namespace App\Models\Orcamento;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property-read PrestadorOrcamento|null $orcamento
 */
class Acordo extends Model
{
    use HasFactory;

    protected $table = 'acordos';

    protected $fillable = ['id', 'orcamento_id', 'finalizado'];

    protected $casts = ['finalizado' => 'boolean'];

    public function orcamento(): BelongsTo
    {
        return $this->belongsTo(PrestadorOrcamento::class, 'orcamento_id', 'id');
    }

    /** @return HasOne<Recibo, $this> */
    public function recibo(): HasOne
    {
        return $this->hasOne(Recibo::class);
    }
}
