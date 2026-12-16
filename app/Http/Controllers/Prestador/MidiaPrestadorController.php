<?php

namespace App\Http\Controllers\Prestador;

use App\Models\Prestador\Portfolio;
use App\Models\Prestador\Prestador;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MidiaPrestadorController
{
    public function foto(Prestador $prestador): StreamedResponse
    {
        $path = $prestador->usuario->path_foto;
        abort_unless($path && Storage::disk('avatars')->exists($path), 404);

        return Storage::disk('avatars')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function portfolio(Prestador $prestador, Portfolio $portfolio): StreamedResponse
    {
        abort_if($prestador->usuario->excluido_em !== null, 404);
        abort_unless($portfolio->prestador_id === $prestador->id, 404);
        $path = $portfolio->midia_path;
        abort_unless($path && Storage::disk('portfolios')->exists($path), 404);

        return Storage::disk('portfolios')->response($path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
