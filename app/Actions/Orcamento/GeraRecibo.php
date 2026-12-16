<?php

namespace App\Actions\Orcamento;

use App\DTO\Orcamento\ReciboDTO;
use App\Models\Orcamento\Acordo;
use App\Models\Orcamento\Recibo;
use Illuminate\Support\Facades\DB;

class GeraRecibo
{
    public function executa(ReciboDTO $dto): Recibo
    {
        return DB::transaction(function () use ($dto) {

            $acordo = Acordo::query()->lockForUpdate()->findOrFail($dto->acordo_id);
            abort_unless($acordo->orcamento?->aceito, 422, 'O orçamento precisa estar aceito.');
            $acordo->update([
                'finalizado' => true,
            ]);

            return Recibo::query()->firstOrCreate(['acordo_id' => $acordo->id], ['data_servico' => $dto->toArray()['data_servico']]);
        });
    }
}
