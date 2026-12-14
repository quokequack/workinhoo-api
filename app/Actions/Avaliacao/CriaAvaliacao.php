<?php

namespace App\Actions\Avaliacao;

use App\DTO\Avaliacao\NovaAvaliacaoDTO;
use App\Models\Avaliacao\Avaliacao;
use App\Models\Avaliacao\AvaliacaoEstatistica;
use App\Support\Storage\Arquivo;
use App\Support\ValueObjects\UUID;
use Illuminate\Support\Facades\DB;

final readonly class CriaAvaliacao
{
    public function __construct(
        private Arquivo $arquivo,
    ) {}

    public function executa(NovaAvaliacaoDTO $dto): Avaliacao
    {
        return DB::transaction(function () use ($dto): Avaliacao {
            $avaliacao = Avaliacao::query()->create([
                'prestador_id' => $dto->prestadorID,
                'usuario_id' => $dto->usuarioID,
                'nota' => $dto->nota,
                'comentario' => $dto->comentario,
            ]);

            $this->criaMidias($avaliacao, $dto);
            $this->atualizaEstatistica($dto->prestadorID);

            return $avaliacao->load('midias');
        });
    }

    private function criaMidias(Avaliacao $avaliacao, NovaAvaliacaoDTO $dto): void
    {
        foreach ($dto->midias as $midia) {
            $nome = UUID::cria()->recupera().'.'.$midia->extension();
            $path = $this->arquivo->persiste(
                $midia,
                (string) $dto->prestadorID,
                $nome,
                ['disk' => 'avaliacoes'],
            );

            $avaliacao->midias()->create(['midia_path' => $path]);
        }
    }

    private function atualizaEstatistica(int $prestadorID): void
    {
        $estatistica = AvaliacaoEstatistica::query()->firstOrCreate(
            ['prestador_id' => $prestadorID],
            ['qtd_avaliacoes' => 0],
        );

        $estatistica->increment('qtd_avaliacoes');
    }
}
