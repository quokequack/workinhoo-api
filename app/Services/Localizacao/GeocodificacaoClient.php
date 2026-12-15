<?php

namespace App\Services\Localizacao;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

final readonly class GeocodificacaoClient
{
    public function consulta(float $latitude, float $longitude): array
    {
        $url = config('services.geocodificacao.reverse_url');
        abort_unless($url, 503, 'O serviço de localização não está configurado. Busque por CEP ou bairro.');

        try {
            $response = Http::acceptJson()->withUserAgent('Workinhoo/1.0')
                ->connectTimeout(2)->timeout(5)->get($url, [
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'accept-language' => 'pt-BR',
                    'zoom' => 18,
                    'lat' => $latitude,
                    'lon' => $longitude,
                ]);
        } catch (ConnectionException) {
            abort(503, 'O serviço de localização está indisponível. Tente novamente.');
        }

        if ($response->status() === 404) {
            throw ValidationException::withMessages(['latitude' => 'Não foi possível identificar o bairro da localização informada.']);
        }

        abort_unless($response->successful(), 503, 'O serviço de localização está indisponível. Tente novamente.');
        $endereco = $response->json();
        abort_unless(is_array($endereco), 503, 'O serviço de localização retornou uma resposta inválida.');

        if (! empty($endereco['error'])) {
            throw ValidationException::withMessages(['latitude' => 'Não foi possível identificar o bairro da localização informada.']);
        }

        abort_unless(is_array($endereco['address'] ?? null), 503, 'O serviço de localização retornou uma resposta inválida.');

        return $endereco['address'];
    }
}
