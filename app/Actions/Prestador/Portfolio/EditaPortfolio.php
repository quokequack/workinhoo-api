<?php

namespace App\Actions\Prestador\Portfolio;

use App\DTO\Prestador\NovoPortfolioDTO;
use App\Models\Prestador\Portfolio;
use App\Models\Prestador\Prestador;
use App\Support\Storage\Arquivo;
use App\Support\ValueObjects\UUID;

final readonly class EditaPortfolio
{
    public function __construct(
        private Arquivo $arquivo
    ) {}

    public function executa(Portfolio $portfolio, NovoPortfolioDTO $dto): Portfolio
    {
        $midiaPath = $portfolio->midia_path;
        $prestador = Prestador::where('uuid', $dto->prestadorUUID)->firstOrFail();

        if ($dto->midia) {
            $midiaID = UUID::cria();
            $extensao = $dto->midia->extension();
            $midiaPath = $this->arquivo->persiste($dto->midia, $prestador->uuid, "{$midiaID->recupera()}.{$extensao}", ['disk' => 'portfolios']);

        }

        $anterior = $portfolio->midia_path;
        $portfolio->update([...$dto->toArray($prestador->id), 'midia_path' => $midiaPath]);
        if ($anterior && $anterior !== $midiaPath) {
            $this->arquivo->remove('', $anterior, 'portfolios');
        }

        return $portfolio->refresh();
    }
}
