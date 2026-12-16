<?php

namespace App\Http\Controllers;

use App\Actions\Avaliacao\CriaAvaliacao;
use App\DTO\Avaliacao\NovaAvaliacaoDTO;
use App\Http\Resources\Orcamento\SolicitacaoCompletaResource;
use App\Models\Avaliacao\Avaliacao;
use App\Models\Orcamento\PrestadorOrcamento;
use Illuminate\Http\Request;

class AvaliacaoServicoController
{
    public function store(Request $request, CriaAvaliacao $action)
    {
        $dados = $request->validate(['solicitacao_id' => 'required|integer|exists:prestadores_orcamentos,id', 'nota' => 'required|integer|between:1,5', 'texto' => 'nullable|string|max:5000', 'tags' => 'nullable|array|max:10', 'tags.*' => 'string|max:80']);
        $solicitacao = PrestadorOrcamento::query()->findOrFail($dados['solicitacao_id']);
        $action->executa(new NovaAvaliacaoDTO(
            prestadorID: $solicitacao->prestador_id,
            usuarioID: $request->user()->id,
            nota: $dados['nota'],
            comentario: $dados['texto'] ?? null,
            solicitacaoID: $solicitacao->id,
            tags: $dados['tags'] ?? [],
        ));

        return new SolicitacaoCompletaResource($solicitacao);
    }

    public function recebidas(Request $request)
    {
        $dados = $request->validate(['como' => 'nullable|in:prestador,contratador']);
        $consulta = Avaliacao::query()->with('usuario');
        $consulta->where(function ($consulta) use ($request) {
            $consulta->where('avaliado_id', $request->user()->id)->orWhere(function ($legado) use ($request) {
                $legado->whereNull('avaliado_id')->whereHas('prestador', fn ($prestador) => $prestador->where('usuario_id', $request->user()->id));
            });
        });
        if (isset($dados['como'])) {
            $consulta->where('papel_avaliado', $dados['como']);
        }

        return response()->json($consulta->latest('id')->get()->map(fn ($avaliacao) => ['id' => $avaliacao->id, 'nota' => $avaliacao->nota, 'texto' => $avaliacao->comentario ?? '', 'autor' => $avaliacao->usuario->nome, 'avatarUrl' => url('/api/usuarios/'.$avaliacao->usuario_id.'/foto'), 'data' => $avaliacao->created_at?->toISOString(), 'tags' => $avaliacao->tags ?? []]));
    }

    public function pendente(Request $request, int $prestador)
    {
        $solicitacao = PrestadorOrcamento::query()->where('prestador_id', $prestador)->where('solicitante_id', $request->user()->id)->whereHas('acordo', fn ($avaliacao) => $avaliacao->where('finalizado', true))
            ->whereNotIn('id', Avaliacao::query()->select('solicitacao_id')->whereNotNull('solicitacao_id')->where('usuario_id', $request->user()->id))->latest('id')->first();

        return response()->json(['solicitacaoId' => $solicitacao?->id]);
    }
}
