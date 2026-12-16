<?php

namespace App\Http\Controllers\Perfil;

use App\Http\Resources\Auth\UsuarioAutenticadoResource;
use App\Http\Resources\Prestador\PerfilPrestadorResource;
use App\Models\Avaliacao\Avaliacao;
use App\Models\Localizacao\Bairro;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Prestador\Prestador;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PerfilController
{
    private function perfil(Request $request): Prestador
    {
        return Prestador::query()->where('usuario_id', $request->user()->id)->firstOrFail();
    }

    private function recurso(Prestador $prestador): PerfilPrestadorResource
    {
        $prestador->load(['usuario', 'cidade.estado', 'bairros', 'especialidades', 'portfolios', 'avaliacoes.usuario'])->loadAvg('avaliacoes', 'nota')->loadCount('avaliacoes')->loadCount(['solicitacoesOrcamento as qtd_servicos_concluidos' => fn ($query) => $query->whereHas('acordo', fn ($acordo) => $acordo->where('finalizado', true))]);

        return PerfilPrestadorResource::make($prestador);
    }

    public function prestador(Request $request): PerfilPrestadorResource
    {
        return $this->recurso($this->perfil($request));
    }

    public function resumo(Request $request): array
    {
        $query = PrestadorOrcamento::query()->where('solicitante_id', $request->user()->id);
        $avaliacoes = Avaliacao::query()->where('avaliado_id', $request->user()->id)->where('papel_avaliado', 'contratador');

        return ['solicitacoes' => (clone $query)->count(), 'emAndamento' => (clone $query)->where('aceito', true)->whereDoesntHave('acordo', fn ($q) => $q->where('finalizado', true))->count(), 'concluidas' => (clone $query)->whereHas('acordo', fn ($q) => $q->where('finalizado', true))->count(), 'notaMedia' => (float) (clone $avaliacoes)->avg('nota'), 'totalAvaliacoes' => (clone $avaliacoes)->count()];
    }

    public function usuario(Request $request): UsuarioAutenticadoResource
    {
        $dados = $request->validate(['nome' => 'required|string|max:255', 'contato' => 'required|string|max:30']);
        $request->user()->update($dados);

        return UsuarioAutenticadoResource::make($request->user());
    }

    public function email(Request $request): UsuarioAutenticadoResource
    {
        $dados = $request->validate(['email' => ['required', 'email', 'max:255', Rule::unique('usuarios')->ignore($request->user()->id)]]);
        if ($dados['email'] !== $request->user()->email) {
            $request->user()->update([...$dados, 'email_verified_at' => null]);
        }

        return UsuarioAutenticadoResource::make($request->user());
    }

    public function foto(Request $request): UsuarioAutenticadoResource
    {
        $request->validate(['foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120']);
        $anterior = $request->user()->path_foto;
        $path = $request->file('foto')->store('avatars', 'avatars');
        $request->user()->update(['path_foto' => $path]);
        if ($anterior) {
            Storage::disk('avatars')->delete($anterior);
        }

        return UsuarioAutenticadoResource::make($request->user());
    }

    public function senha(Request $request): Response
    {
        $dados = $request->validate(['senha_atual' => 'required|string', 'senha' => 'required|string|min:8|max:255']);
        $this->confereSenha($request, $dados['senha_atual']);
        $request->user()->update(['password' => $dados['senha']]);

        return response()->noContent();
    }

    private function confereSenha(Request $request, string $senha): void
    {
        if (! Hash::check($senha, $request->user()->password)) {
            throw ValidationException::withMessages(['senha_atual' => 'A senha atual está incorreta.']);
        }
    }

    public function profissional(Request $request): PerfilPrestadorResource
    {
        $perfil = $this->perfil($request);
        $dados = $request->validate(['descricao' => 'required|string|max:5000', 'instagram' => 'nullable|string|max:100', 'cidade_id' => 'required|integer|exists:cidades,id', 'atende_cidade_toda' => 'required|boolean', 'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90', 'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180', 'bairros' => 'present|array', 'bairros.*' => 'integer|distinct|exists:bairros,id']);
        $bairros = $dados['bairros'];
        unset($dados['bairros']);
        if (! $request->boolean('atende_cidade_toda')) {
            $validos = Bairro::query()->whereIn('id', $bairros)->where('cidade_id', $dados['cidade_id'])->where('ativo', true)->count();
            if (! $bairros || $validos !== count($bairros)) {
                throw ValidationException::withMessages(['bairros' => 'Escolha bairros ativos da cidade informada.']);
            }
        }
        DB::transaction(function () use ($perfil, $dados, $bairros, $request) {
            $perfil->update($dados);
            $perfil->bairros()->sync($request->boolean('atende_cidade_toda') ? [] : $bairros);
        });

        return $this->recurso($perfil);
    }

    public function servicos(Request $request): PerfilPrestadorResource
    {
        $perfil = $this->perfil($request);
        $dados = $request->validate(['especialidades' => 'required|array|min:1', 'especialidades.*.id' => 'required|integer|distinct|exists:especialidades,id', 'especialidades.*.precoBase' => 'nullable|numeric|min:0|max:99999999', 'especialidades.*.servicos' => 'present|array', 'especialidades.*.servicos.*.nome' => 'required|string|max:120', 'especialidades.*.servicos.*.preco' => 'nullable|numeric|min:0|max:99999999', 'precosReferencia' => 'required|array:hora,diaria,quinzena,mes', 'precosReferencia.*' => 'nullable|numeric|min:0|max:99999999', 'formasPagamento' => 'present|array', 'formasPagamento.*' => 'string|max:100', 'extras' => 'present|array', 'extras.*.nome' => 'required|string|max:120', 'extras.*.preco' => 'nullable|numeric|min:0|max:99999999']);
        $pivot = [];
        foreach ($dados['especialidades'] as $item) {
            $pivot[$item['id']] = ['preco_base' => $item['precoBase'] ?? null, 'servicos' => json_encode($item['servicos']), 'subcategorias' => json_encode(array_column($item['servicos'], 'nome'))];
        }
        DB::transaction(function () use ($perfil, $dados, $pivot) {
            $perfil->especialidades()->sync($pivot);
            $perfil->update(['precos_referencia' => $dados['precosReferencia'], 'formas_pagamento' => $dados['formasPagamento'], 'extras' => $dados['extras']]);
        });

        return $this->recurso($perfil);
    }

    public function excluir(Request $request): Response
    {
        $dados = $request->validate(['senha' => 'required|string']);
        $this->confereSenha($request, $dados['senha']);
        $usuario = $request->user();
        $foto = $usuario->path_foto;
        DB::transaction(function () use ($usuario) {
            $usuario->update(['nome' => 'Conta excluída', 'email' => Str::uuid().'@conta.excluida.invalid', 'password' => Str::random(64), 'contato' => '', 'path_foto' => '', 'is_prestador' => false, 'excluido_em' => now()]);
            DB::table('sessions')->where('user_id', $usuario->id)->delete();
        });
        if ($foto) {
            Storage::disk('avatars')->delete($foto);
        }
        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }
}
