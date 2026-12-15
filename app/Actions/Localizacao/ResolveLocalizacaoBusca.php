<?php

namespace App\Actions\Localizacao;

use App\Models\Localizacao\Bairro;
use App\Models\Localizacao\Cidade;
use App\Services\Localizacao\GeocodificacaoClient;
use App\Services\Localizacao\ViaCepClient;
use App\Support\GeraSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

final readonly class ResolveLocalizacaoBusca
{
    public function __construct(
        private ViaCepClient $viaCep,
        private GeocodificacaoClient $geocodificacao,
        private GeraSlug $geraSlug,
    ) {}

    public function executa(array $filtros): array
    {
        if (! empty($filtros['cep'])) {
            return $this->combinaFiltros($filtros, $this->porCep($filtros['cep']));
        }

        if (isset($filtros['latitude'], $filtros['longitude'])) {
            return $this->combinaFiltros($filtros, $this->porCoordenadas((float) $filtros['latitude'], (float) $filtros['longitude']));
        }

        return $filtros;
    }

    private function porCep(string $cep): array
    {
        $endereco = $this->viaCep->consulta($cep);
        $cidade = Cidade::query()->where('codigo_ibge', $endereco['ibge'])->first();
        if (! $cidade) {
            throw ValidationException::withMessages(['cep' => 'A cidade deste CEP ainda não está cadastrada.']);
        }

        if (trim($endereco['bairro']) === '') {
            return ['cidade_id' => $cidade->id, 'bairro_id' => null];
        }

        $bairro = $this->buscaBairro($cidade, [$endereco['bairro']], 'cep');

        return ['cidade_id' => $cidade->id, 'bairro_id' => $bairro->id];
    }

    private function porCoordenadas(float $latitude, float $longitude): array
    {
        $endereco = $this->geocodificacao->consulta($latitude, $longitude);
        $codigoEstado = $endereco['ISO3166-2-lvl4'] ?? '';
        $localizacaoBrasileira = ($endereco['country_code'] ?? '') === 'br'
            && is_string($codigoEstado) && preg_match('/^BR-[A-Z]{2}$/', $codigoEstado);
        if (! $localizacaoBrasileira) {
            throw ValidationException::withMessages(['latitude' => 'A localização informada não corresponde a uma cidade brasileira cadastrada.']);
        }

        $cidades = $this->nomesDoEndereco($endereco, ['city', 'town', 'village', 'municipality']);
        $cidade = Cidade::query()->whereIn('slug', $this->slugs($cidades))
            ->whereHas('estado', fn (Builder $query) => $query->where('uf', substr($codigoEstado, 3)))
            ->first();
        if (! $cidade) {
            throw ValidationException::withMessages(['latitude' => 'A cidade desta localização ainda não está cadastrada.']);
        }

        $nomes = $this->nomesDoEndereco($endereco, ['suburb', 'quarter', 'neighbourhood', 'city_district']);
        $bairro = $this->buscaBairro($cidade, $nomes, 'latitude');

        return ['cidade_id' => $cidade->id, 'bairro_id' => $bairro->id];
    }

    private function buscaBairro(Cidade $cidade, array $nomes, string $campo): Bairro
    {
        $slugs = $this->slugs($nomes);
        $bairros = Bairro::query()->where('cidade_id', $cidade->id)->where('ativo', true)
            ->whereIn('slug', $slugs)->get()->keyBy('slug');

        foreach ($slugs as $slug) {
            if ($bairros->has($slug)) {
                return $bairros->get($slug);
            }
        }

        throw ValidationException::withMessages([$campo => 'Não foi possível identificar um bairro ativo cadastrado. Selecione o bairro para buscar.']);
    }

    private function nomesDoEndereco(array $endereco, array $campos): array
    {
        $nomes = array_map(fn (string $campo) => $endereco[$campo] ?? null, $campos);

        return array_values(array_filter($nomes,
            fn ($nome) => is_string($nome) && trim($nome) !== ''));
    }

    private function slugs(array $nomes): array
    {
        return array_map(fn (string $nome) => $this->geraSlug->executa($nome), $nomes);
    }

    private function combinaFiltros(array $filtros, array $localizacao): array
    {
        $cidadeIncompativel = ! empty($filtros['cidade_id']) && (int) $filtros['cidade_id'] !== $localizacao['cidade_id'];
        if ($cidadeIncompativel) {
            throw ValidationException::withMessages(['cidade_id' => 'A cidade informada não corresponde à localização da busca.']);
        }

        return array_replace($filtros, $localizacao);
    }
}
