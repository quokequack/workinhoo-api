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
            'usuario_uuid' => $this->usuario->uuid,
            'membro_desde' => $this->created_at?->toISOString(),
            'precos_referencia' => $this->precos_referencia ?? ['hora' => null, 'diaria' => null, 'quinzena' => null, 'mes' => null],
            'formas_pagamento' => $this->formas_pagamento ?? [],
            'extras' => $this->extras ?? [],
            'localizacao' => $this->when($request->user()?->id === $this->usuario_id, fn () => ['latitude' => $this->latitude, 'longitude' => $this->longitude]),
            'especialidades' => $this->especialidades->map(fn ($especialidade) => [
                'id' => $especialidade->id,
                'nome' => $especialidade->nome,
                'preco_base' => $especialidade->getRelation('pivot')->getAttribute('preco_base') === null ? null : (float) $especialidade->getRelation('pivot')->getAttribute('preco_base'),
                'servicos' => json_decode($especialidade->pivot->subcategorias ?? '[]', true) ?? [],
                'servicos_detalhados' => json_decode($especialidade->pivot->servicos ?? 'null', true),
            ]),
            'portfolio' => $this->portfolios->map(fn ($portfolio) => [
                'uuid' => $portfolio->uuid,
                'titulo' => $portfolio->titulo ?? $portfolio->descricao,
                'categorias' => $portfolio->categorias ?? [],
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
                'avatar_url' => route('usuarios.foto', $avaliacao->usuario_id),
                'tags' => $avaliacao->tags ?? [],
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
