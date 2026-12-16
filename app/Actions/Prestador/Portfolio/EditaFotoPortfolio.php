<?php

namespace App\Actions\Prestador\Portfolio;

use App\Models\Prestador\Portfolio;
use App\Support\Storage\Arquivo;
use App\Support\ValueObjects\UUID;
use Illuminate\Http\UploadedFile;

final readonly class EditaFotoPortfolio
{
    public function __construct(
        private Arquivo $arquivo
    ) {}

    public function executa(Portfolio $portfolio, UploadedFile $midia): Portfolio
    {
        $anterior = $portfolio->midia_path;
        $midiaID = UUID::cria();
        $extensao = $midia->extension();
        $midiaPath = $this->arquivo->persiste($midia, $portfolio->prestador->uuid, "{$midiaID->recupera()}.{$extensao}", ['disk' => 'portfolios']);

        $portfolio->update(['midia_path' => $midiaPath]);
        if ($anterior) {
            $this->arquivo->remove('', $anterior, 'portfolios');
        }

        return $portfolio->refresh();
    }
}
