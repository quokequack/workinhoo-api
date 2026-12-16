<?php

namespace App\Actions\Avaliacao;

use App\DTO\Avaliacao\NovaAvaliacaoDTO;
use App\Models\Avaliacao\Avaliacao;
use App\Models\Avaliacao\AvaliacaoEstatistica;
use App\Models\Orcamento\PrestadorOrcamento;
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
            $solicitacao = $this->solicitacaoElegivel($dto);
            $avaliaPrestador = $solicitacao->solicitante_id === $dto->usuarioID;
            $avaliadoID = $solicitacao->solicitante_id;
            $papel = 'contratador';
            if ($avaliaPrestador) {
                $avaliadoID = $solicitacao->prestador->usuario_id;
                $papel = 'prestador';
            }
            $avaliacao = Avaliacao::query()->create([
                'solicitacao_id' => $solicitacao->id,
                'avaliado_id' => $avaliadoID,
                'papel_avaliado' => $papel,
                'tags' => $dto->tags,
                'prestador_id' => $dto->prestadorID,
                'usuario_id' => $dto->usuarioID,
                'nota' => $dto->nota,
                'comentario' => $dto->comentario,
            ]);

            $this->criaMidias($avaliacao, $dto);
            if ($avaliaPrestador) {
                $this->atualizaEstatistica($dto->prestadorID);
            }

            return $avaliacao->load('midias');
        });
    }

    private function solicitacaoElegivel(NovaAvaliacaoDTO $dto): PrestadorOrcamento
    {
        $query = PrestadorOrcamento::query()->where('prestador_id', $dto->prestadorID)->lockForUpdate();
        if ($dto->solicitacaoID !== null) {
            $query->whereKey($dto->solicitacaoID);
        } else {
            $query->where('solicitante_id', $dto->usuarioID)
                ->whereHas('acordo', fn ($acordo) => $acordo->where('finalizado', true))
                ->whereNotIn('id', Avaliacao::query()->select('solicitacao_id')->whereNotNull('solicitacao_id')->where('usuario_id', $dto->usuarioID));
        }
        $solicitacao = $query->latest('id')->first();
        abort_unless($solicitacao !== null, 422, 'Você não possui um serviço concluído disponível para avaliação.');
        $participante = in_array($dto->usuarioID, [$solicitacao->solicitante_id, $solicitacao->prestador->usuario_id], true);
        abort_unless($participante, 403);
        abort_unless($solicitacao->aceito === true && ! $solicitacao->cancelado_em && $solicitacao->acordo?->finalizado, 422, 'Avalie somente após a conclusão do serviço.');
        $jaAvaliou = Avaliacao::query()->where('solicitacao_id', $solicitacao->id)->where('usuario_id', $dto->usuarioID)->exists();
        abort_if($jaAvaliou, 409, 'Você já avaliou este serviço.');

        return $solicitacao;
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
