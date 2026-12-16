<?php

namespace App\Http\Resources\Prestador;

use App\Models\Prestador\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Portfolio */
class PortfolioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'descricao' => $this->descricao,
            'titulo' => $this->titulo ?? $this->descricao,
            'categorias' => $this->categorias ?? [],
            'created_at' => $this->created_at?->toISOString(),
            'midia_url' => $this->midia_path
                ? route('prestadores.portfolio.midia', [$this->prestador_id, $this->uuid])
                : null,
            'tipo_midia' => $this->tipoMidia(),
        ];
    }

    private function tipoMidia(): string
    {
        $disk = Storage::disk('portfolios');
        if (! $this->midia_path || ! $disk->exists($this->midia_path)) {
            return 'imagem';
        }

        if (str_starts_with($disk->mimeType($this->midia_path) ?: '', 'video/')) {
            return 'video';
        }

        return 'imagem';
    }
}
