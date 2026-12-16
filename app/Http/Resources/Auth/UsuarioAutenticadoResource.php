<?php

namespace App\Http\Resources\Auth;

use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Usuario */
class UsuarioAutenticadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nome' => $this->nome,
            'email' => $this->email,
            'is_prestador' => $this->is_prestador,
            'foto' => $this->path_foto ? route('usuarios.foto', $this->id) : null,
            'contato' => $this->contato,
            'email_verificado' => $this->email_verified_at !== null,
            'prestador_id' => Prestador::query()->where('usuario_id', $this->id)->value('id'),
            'criado_em' => $this->created_at?->toISOString(),
        ];
    }
}
