<?php

namespace App\Actions\Prestador;

use App\DTO\Prestador\NovoPrestadorDTO;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Support\Facades\DB;

final readonly class TornaPrestador
{
    public function __construct(private CriaPrestador $criaPrestador) {}

    public function executa(Usuario $usuario, NovoPrestadorDTO $dto): Prestador
    {
        $prestador = DB::transaction(function () use ($usuario, $dto) {
            $usuarioBloqueado = Usuario::query()->lockForUpdate()->findOrFail($usuario->id);
            $jaPossuiPerfil = $usuarioBloqueado->is_prestador
                || Prestador::query()->where('usuario_id', $usuarioBloqueado->id)->exists();
            abort_if($jaPossuiPerfil, 409, 'Sua conta já possui um perfil de prestador.');

            $prestador = $this->criaPrestador->executa($dto, $usuarioBloqueado->id);
            $usuarioBloqueado->update(['is_prestador' => true]);

            return $prestador;
        });
        $usuario->refresh();

        return $prestador;
    }
}
