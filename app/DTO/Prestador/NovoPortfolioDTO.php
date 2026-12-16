<?php

namespace App\DTO\Prestador;

use Illuminate\Http\UploadedFile;

final readonly class NovoPortfolioDTO
{
    public function __construct(
        public string $prestadorUUID,
        public string $descricao,
        public ?UploadedFile $midia = null, // midia_path será gerado pelo action
        public ?string $titulo = null,
        public ?array $categorias = null,
    ) {}

    public function toArray(int $prestadorID): array
    {
        $dados = [
            'prestador_id' => $prestadorID,
            'descricao' => $this->descricao,
        ];
        if ($this->titulo !== null) {
            $dados['titulo'] = $this->titulo;
        }
        if ($this->categorias !== null) {
            $dados['categorias'] = $this->categorias;
        }

        return $dados;
    }
}
