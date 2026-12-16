<?php

namespace App\Models\Usuario;

use App\Models\Avaliacao\Avaliacao;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Support\ValueObjects\UUID;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

#[Hidden(['password', 'remember_token'])]
class Usuario extends Authenticatable implements JWTSubject
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'nome',
        'email',
        'password',
        'contato',
        'path_foto',
        'is_prestador',
        'email_verified_at',
        'excluido_em',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Usuario $usuario) {
            $usuario->uuid = UUID::cria()->recupera();
        });
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'excluido_em' => 'datetime',
            'is_prestador' => 'boolean',
        ];
    }

    public static function porEmail(string $email): ?Usuario
    {
        return self::query()->where('email', $email)->first();
    }

    public static function porId(int $id): ?Usuario
    {
        return self::query()->where('id', $id)->first();
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'email' => $this->email,
            'nome' => $this->nome,
        ];
    }

    public function solicitacoesOrcamento(): HasMany
    {
        return $this->hasMany(PrestadorOrcamento::class, 'solicitante_id', 'id');
    }

    public function avaliacoes(): HasMany
    {
        return $this->hasMany(Avaliacao::class);
    }
}
