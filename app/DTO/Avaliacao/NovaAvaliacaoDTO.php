<?php

namespace App\DTO\Avaliacao;

use Illuminate\Http\UploadedFile;

final readonly class NovaAvaliacaoDTO
{
    /**
     * @param  array<int, UploadedFile>  $midias
     */
    public function __construct(
        public int $prestadorID,
        public int $usuarioID,
        public int $nota,
        public ?string $comentario,
        public array $midias = [],
        public ?int $solicitacaoID = null,
        public array $tags = [],
    ) {}
}
