<?php

namespace App\Http\Controllers;

use App\Models\Avaliacao\Avaliacao;
use App\Models\Avaliacao\AvaliacaoMidia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AvaliacaoMidiaController
{
    public function __invoke(Avaliacao $avaliacao, AvaliacaoMidia $midia): StreamedResponse
    {
        abort_unless($midia->avaliacao_id === $avaliacao->id, 404);
        abort_if($avaliacao->prestador->usuario->excluido_em !== null, 404);
        abort_unless(Storage::disk('avaliacoes')->exists($midia->midia_path), 404);

        return Storage::disk('avaliacoes')->response($midia->midia_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
