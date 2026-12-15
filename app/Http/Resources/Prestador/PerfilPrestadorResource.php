<?php

namespace App\Http\Resources\Prestador;

use App\Models\Prestador\Portfolio;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PerfilPrestadorResource extends ResumoPrestadorResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'descricao' => $this->descricao,
            'instagram' => $this->instagram,
            'especialidades' => $this->especialidades->map(fn ($especialidade) => [
                'id' => $especialidade->id,
                'nome' => $especialidade->nome,
                'servicos' => json_decode($especialidade->pivot->subcategorias ?? '[]', true) ?? [],
            ]),
            'portfolio' => $this->portfolios->map(fn ($portfolio) => [
                'uuid' => $portfolio->uuid,
                'descricao' => $portfolio->descricao,
                'midia_url' => $portfolio->midia_path ? route('prestadores.portfolio.midia', [$this->id, $portfolio->uuid]) : null,
                'tipo_midia' => $this->tipoMidia($portfolio),
                'created_at' => $portfolio->created_at ? Carbon::parse($portfolio->created_at)->toISOString() : null,
            ]),
            'avaliacoes' => $this->avaliacoes->map(fn ($avaliacao) => [
                'id' => $avaliacao->id,
                'nota' => $avaliacao->nota,
                'comentario' => $avaliacao->comentario,
                'autor' => $avaliacao->usuario->nome,
                'created_at' => $avaliacao->created_at->toISOString(),
            ]),
        ];
    }

    private function tipoMidia(Portfolio $portfolio): string
    {
        $disk = Storage::disk('portfolios');
        if (! $portfolio->midia_path || ! $disk->exists($portfolio->midia_path)) {
            return 'imagem';
        }

        return str_starts_with($disk->mimeType($portfolio->midia_path) ?: '', 'video/') ? 'video' : 'imagem';
    }
}
