<?php

use App\Models\Avaliacao\Avaliacao;
use App\Models\Localizacao\Bairro;
use App\Models\Localizacao\Cidade;
use App\Models\Localizacao\Estado;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Support\Facades\Http;

test('prestador autenticado nao aparece na propria busca e nao ocupa vaga na pagina', function () {
    Usuario::factory()->create();
    $proprio = Prestador::factory()->create();
    $outros = Prestador::factory()->count(12)->create();

    $response = $this->actingAs($proprio->usuario)
        ->getJson('/api/prestadores?usuario_id='.$outros->first()->usuario_id)
        ->assertOk()->assertJsonCount(12, 'data')
        ->assertJsonPath('meta.total', 12)->assertJsonPath('meta.last_page', 1);

    expect(array_column($response->json('data'), 'id'))->toBe($outros->pluck('id')->all());
    $this->getJson('/api/prestadores/'.$proprio->id)->assertOk();
});

test('busca continua listando todos os prestadores para visitantes e contas clientes', function (bool $autenticado) {
    $prestadores = Prestador::factory()->count(2)->create();
    if ($autenticado) {
        $this->actingAs(Usuario::factory()->create(['is_prestador' => false]));
    }

    $response = $this->getJson('/api/prestadores')->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);

    expect(array_column($response->json('data'), 'id'))->toBe($prestadores->pluck('id')->all());
})->with(['visitante' => false, 'cliente autenticado' => true]);

test('destaques excluem o proprio prestador antes de limitar os resultados', function () {
    $proprio = Prestador::factory()->create();
    $outros = Prestador::factory()->count(10)->create();
    $cliente = Usuario::factory()->create();
    foreach ([$proprio, ...$outros] as $prestador) {
        Avaliacao::query()->create([
            'prestador_id' => $prestador->id, 'usuario_id' => $cliente->id,
            'nota' => $prestador->is($proprio) ? 5 : 4,
        ]);
    }

    $response = $this->actingAs($proprio->usuario)->getJson('/api/prestadores/destaques')
        ->assertOk()->assertJsonCount(10);

    expect(array_column($response->json(), 'id'))->toBe($outros->pluck('id')->all());
});

test('top dez por localizacao exclui o proprio prestador antes de montar o ranking', function () {
    Http::preventStrayRequests();
    config(['services.geocodificacao.reverse_url' => 'https://geocodificacao.test/reverse']);
    Http::fake(['geocodificacao.test/*' => Http::response(['address' => [
        'city' => 'Maceió', 'suburb' => 'Centro',
        'ISO3166-2-lvl4' => 'BR-AL', 'country_code' => 'br',
    ]])]);
    $estado = Estado::factory()->create(['uf' => 'AL']);
    $cidade = Cidade::factory()->create(['nome' => 'Maceió', 'slug' => 'maceio', 'estado_id' => $estado->id]);
    Bairro::factory()->create(['nome' => 'Centro', 'slug' => 'centro', 'cidade_id' => $cidade->id]);
    $proprio = Prestador::factory()->create(['cidade_id' => $cidade->id, 'atende_cidade_toda' => true]);
    $outros = Prestador::factory()->count(10)->create(['cidade_id' => $cidade->id, 'atende_cidade_toda' => true]);
    $cliente = Usuario::factory()->create();
    foreach ([$proprio, ...$outros] as $prestador) {
        Avaliacao::query()->create([
            'prestador_id' => $prestador->id, 'usuario_id' => $cliente->id,
            'nota' => $prestador->is($proprio) ? 5 : 4,
        ]);
    }

    $response = $this->actingAs($proprio->usuario)
        ->getJson('/api/prestadores/top-10?latitude=-9.6498&longitude=-35.7089')
        ->assertOk()->assertJsonCount(10);

    expect(array_column($response->json(), 'id'))->toBe($outros->pluck('id')->all());
});
