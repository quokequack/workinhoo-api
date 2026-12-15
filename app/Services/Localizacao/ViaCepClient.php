<?php

namespace App\Services\Localizacao;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final readonly class ViaCepClient
{
    public function consulta(string $cep): array
    {
        $cep = str_replace('-', '', $cep);
        $url = rtrim(config('services.viacep.url'), '/')."/{$cep}/json/";

        try {
            $response = Http::acceptJson()->connectTimeout(2)->timeout(5)->get($url);
        } catch (ConnectionException) {
            abort(503, 'O serviço de consulta de CEP está indisponível. Tente novamente.');
        }

        abort_unless($response->successful(), 503, 'O serviço de consulta de CEP está indisponível. Tente novamente.');
        $endereco = $response->json();
        abort_unless(is_array($endereco), 503, 'O serviço de consulta de CEP retornou uma resposta inválida.');

        if (! empty($endereco['erro'])) {
            throw ValidationException::withMessages(['cep' => 'O CEP informado não foi encontrado.']);
        }

        $enderecoValido = is_scalar($endereco['ibge'] ?? null) && is_string($endereco['bairro'] ?? null);
        abort_unless($enderecoValido, 503, 'O serviço de consulta de CEP retornou uma resposta inválida.');

        return $endereco;
    }
}
