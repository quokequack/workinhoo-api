<?php

use App\Models\Avaliacao\Avaliacao;
use App\Models\Localizacao\Bairro;
use App\Models\Localizacao\Cidade;
use App\Models\Prestador\Especialidade;
use App\Models\Prestador\Portfolio;
use App\Models\Prestador\Prestador;
use App\Models\Usuario\Usuario;
use Illuminate\Support\Facades\Storage;

test('busca publica encontra prestadores por nome ou especialidade sem expor dados privados', function () {
    $prestador = Prestador::factory()->create();
    $prestador->usuario->update(['nome' => 'Marina Silva']);
    $especialidade = Especialidade::factory()->create(['nome' => 'Eletricista']);
    $prestador->especialidades()->attach($especialidade);
    Prestador::factory()->create();

    foreach (['marina', 'eletricista'] as $busca) {
        $this->getJson('/api/prestadores?q='.$busca)
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $prestador->id)
            ->assertJsonPath('data.0.nome', 'Marina Silva')
            ->assertJsonMissingPath('data.0.email')
            ->assertJsonMissingPath('data.0.contato')
            ->assertJsonMissingPath('data.0.password');
    }
});

test('filtra cidade e bairro incluindo quem atende a cidade toda', function () {
    $cidade = Cidade::factory()->create();
    $bairro = Bairro::factory()->create(['cidade_id' => $cidade->id]);
    $local = Prestador::factory()->create(['cidade_id' => $cidade->id]);
    $local->bairros()->attach($bairro);
    $cidadeToda = Prestador::factory()->create(['cidade_id' => $cidade->id, 'atende_cidade_toda' => true]);
    Prestador::factory()->create(['cidade_id' => $cidade->id]);
    Prestador::factory()->create(['atende_cidade_toda' => true]);

    $response = $this->getJson('/api/prestadores?cidade_id='.$cidade->id.'&bairro_id='.$bairro->id)
        ->assertOk()->assertJsonCount(2, 'data');

    expect(array_column($response->json('data'), 'id'))->toEqualCanonicalizing([$local->id, $cidadeToda->id]);

    $this->getJson('/api/prestadores?bairro_id='.$bairro->id)->assertOk()->assertJsonCount(2, 'data');
    $this->getJson('/api/prestadores?cidade_id='.$cidade->id)->assertOk()->assertJsonCount(3, 'data');
});

test('combina especialidade e localizacao sem incluir outros servicos', function () {
    $prestador = Prestador::factory()->create();
    $especialidade = Especialidade::factory()->create();
    $prestador->especialidades()->attach($especialidade);
    Prestador::factory()->create(['cidade_id' => $prestador->cidade_id]);

    $this->getJson('/api/prestadores?especialidade_id='.$especialidade->id.'&cidade_id='.$prestador->cidade_id)
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $prestador->id);
});

test('busca sem correspondencia retorna lista vazia', function () {
    Prestador::factory()->create();
    $this->getJson('/api/prestadores?q=servico-inexistente')
        ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
});

test('pagina resultados em ordem estavel', function () {
    Prestador::factory()->count(13)->create();
    $primeira = $this->getJson('/api/prestadores')->assertOk()->assertJsonCount(12, 'data')->assertJsonPath('meta.total', 13);
    $segunda = $this->getJson('/api/prestadores?page=2')->assertOk()->assertJsonCount(1, 'data');
    expect(array_intersect(array_column($primeira->json('data'), 'id'), array_column($segunda->json('data'), 'id')))->toBeEmpty();
});

test('rejeita filtros invalidos ou bairro de outra cidade', function () {
    $cidade = Cidade::factory()->create();
    $bairro = Bairro::factory()->create();

    $this->getJson('/api/prestadores?cidade_id='.$cidade->id.'&bairro_id='.$bairro->id)
        ->assertUnprocessable()->assertJsonValidationErrors('bairro_id');
    $this->getJson('/api/prestadores?cidade_id=invalido&page=0')
        ->assertUnprocessable()->assertJsonValidationErrors(['cidade_id', 'page']);
});

test('perfil publico retorna cadastro portfolio e avaliacoes reais', function () {
    $prestador = Prestador::factory()->create(['descricao' => 'Instalacoes eletricas residenciais', 'instagram' => '@marina']);
    $especialidade = Especialidade::factory()->create(['nome' => 'Eletricista']);
    $prestador->especialidades()->attach($especialidade, ['subcategorias' => json_encode(['Instalacoes'])]);
    $portfolio = Portfolio::factory()->create(['prestador_id' => $prestador->id, 'descricao' => 'Quadro eletrico']);
    $autor = Usuario::factory()->create(['nome' => 'Cliente real']);
    foreach ([5, 3] as $nota) {
        Avaliacao::query()->create(['prestador_id' => $prestador->id, 'usuario_id' => $autor->id, 'nota' => $nota, 'comentario' => 'Servico realizado']);
    }

    $this->getJson('/api/prestadores/'.$prestador->id)->assertOk()
        ->assertJsonPath('id', $prestador->id)
        ->assertJsonPath('descricao', $prestador->descricao)
        ->assertJsonPath('especialidades.0.nome', 'Eletricista')
        ->assertJsonPath('especialidades.0.servicos.0', 'Instalacoes')
        ->assertJsonPath('portfolio.0.uuid', $portfolio->uuid)
        ->assertJsonPath('avaliacoes.0.autor', 'Cliente real')
        ->assertJsonPath('nota_media', 4)
        ->assertJsonPath('qtd_avaliacoes', 2)
        ->assertJsonMissingPath('email')->assertJsonMissingPath('contato')
        ->assertJsonMissingPath('usuario')->assertJsonMissingPath('path_foto');
});

test('perfil sem trabalhos ou avaliacoes retorna listas vazias e nota zero', function () {
    $prestador = Prestador::factory()->create();
    $this->getJson('/api/prestadores/'.$prestador->id)->assertOk()
        ->assertJsonPath('nota_media', 0)->assertJsonPath('qtd_avaliacoes', 0)
        ->assertJsonPath('portfolio', [])->assertJsonPath('avaliacoes', []);
    $this->getJson('/api/prestadores/999999')->assertNotFound();
});

test('midias do perfil sao acessiveis sem publicar caminhos privados', function () {
    Storage::fake('avatars');
    Storage::fake('portfolios');
    $prestador = Prestador::factory()->create();
    Storage::disk('avatars')->put($prestador->usuario->path_foto, 'avatar-real');
    $portfolio = Portfolio::factory()->create(['prestador_id' => $prestador->id, 'midia_path' => 'trabalhos/foto.png']);
    Storage::disk('portfolios')->put($portfolio->midia_path, 'portfolio-real');

    $perfil = $this->getJson('/api/prestadores/'.$prestador->id)->assertOk();
    $this->get($perfil->json('foto_url'))->assertOk()->assertStreamedContent('avatar-real');
    $this->get($perfil->json('portfolio.0.midia_url'))->assertOk()->assertStreamedContent('portfolio-real');

    $outro = Prestador::factory()->create();
    $this->get('/api/prestadores/'.$outro->id.'/portfolio/'.$portfolio->uuid.'/midia')->assertNotFound();
});

test('bairros inativos nao aparecem nos filtros nem podem ser usados na busca', function () {
    $cidade = Cidade::factory()->create();
    $ativo = Bairro::factory()->create(['cidade_id' => $cidade->id]);
    $inativo = Bairro::factory()->create(['cidade_id' => $cidade->id, 'ativo' => false]);

    $this->getJson('/api/bairros?cidade='.$cidade->id)->assertOk()
        ->assertJsonCount(1)->assertJsonPath('0.id', $ativo->id);
    $this->getJson('/api/prestadores?bairro_id='.$inativo->id)->assertUnprocessable();
});

test('perfil identifica video mesmo quando o arquivo foi salvo com extensao de imagem', function () {
    Storage::fake('portfolios');
    $prestador = Prestador::factory()->create();
    $portfolio = Portfolio::factory()->create(['prestador_id' => $prestador->id, 'midia_path' => 'video.webp']);
    Storage::disk('portfolios')->put($portfolio->midia_path, hex2bin('000000186674797069736f6d0000020069736f6d69736f32'));

    $this->getJson('/api/prestadores/'.$prestador->id)->assertOk()->assertJsonPath('portfolio.0.tipo_midia', 'video');
});
