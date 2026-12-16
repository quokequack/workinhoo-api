<?php

namespace App\Http\Controllers\Perfil;

use App\Models\Usuario\Usuario;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsuarioFotoController
{
    public function __invoke(Usuario $usuario): StreamedResponse
    {
        abort_if($usuario->excluido_em !== null, 404);
        $disk = Storage::disk('avatars');
        abort_unless($usuario->path_foto && $disk->exists($usuario->path_foto), 404);

        return $disk->response($usuario->path_foto);
    }
}
