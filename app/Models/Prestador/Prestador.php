<?php

namespace App\Models\Prestador;

use App\Models\Avaliacao\Avaliacao;
use App\Models\Avaliacao\AvaliacaoEstatistica;
use App\Models\Localizacao\Bairro;
use App\Models\Localizacao\Cidade;
use App\Models\Orcamento\Acordo;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Usuario\Usuario;
use App\Support\ValueObjects\UUID;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Prestador extends Model
{
    use HasFactory;

    protected $table = 'prestadores';

    protected $fillable = [
        'uuid',
        'usuario_id',
        'descricao',
        'instagram',
        'cidade_id',
        'atende_cidade_toda',
        'latitude',
        'longitude',
        'precos_referencia', 'formas_pagamento', 'extras',
    ];

    protected $casts = [
        'atende_cidade_toda' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'precos_referencia' => 'array', 'formas_pagamento' => 'array', 'extras' => 'array',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Prestador $prestador) {
            $prestador->uuid = UUID::cria()->recupera();
        });
    }

    /** @return BelongsTo<Usuario, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'id');
    }

    /** @return BelongsTo<Cidade, $this> */
    public function cidade(): BelongsTo
    {
        return $this->belongsTo(Cidade::class);
    }

    /** @return BelongsToMany<Especialidade, $this> */
    public function especialidades(): BelongsToMany
    {
        return $this->belongsToMany(Especialidade::class, 'prestador_especialidades')
            ->withPivot('subcategorias', 'preco_base', 'servicos');
    }

    /** @return BelongsToMany<Bairro, $this> */
    public function bairros(): BelongsToMany
    {
        return $this->belongsToMany(Bairro::class, 'prestador_bairros');
    }

    public function solicitacoesOrcamento(): HasMany
    {
        return $this->hasMany(PrestadorOrcamento::class, 'prestador_id', 'id');
    }

    /** @return HasMany<Avaliacao, $this> */
    public function avaliacoes(): HasMany
    {
        return $this->hasMany(Avaliacao::class)->where('papel_avaliado', 'prestador');
    }

    /** @return HasMany<Portfolio, $this> */
    public function portfolios(): HasMany
    {
        return $this->hasMany(Portfolio::class);
    }

    public function mediaAvaliacoes(): float
    {
        return (float) $this->avaliacoes()->avg('nota');
    }

    public function avaliacaoEstatistica(): HasOne
    {
        return $this->hasOne(AvaliacaoEstatistica::class);
    }

    public function acordos(): HasManyThrough
    {
        return $this->hasManyThrough(
            Acordo::class,
            PrestadorOrcamento::class,
            'prestador_id',
            'orcamento_id',
            'id',
            'id');
    }

    public static function porId(int $id): Model
    {
        return self::query()->find($id);
    }
}
