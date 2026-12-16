<?php

namespace App\Http\Controllers\Orcamento;

use App\Events\Orcamento\NovaSolicitacaoOrcamentoEvent;
use App\Events\Orcamento\RespostaSolicitacaoOrcamentoEvent;
use App\Http\Resources\Orcamento\SolicitacaoCompletaResource;
use App\Models\Orcamento\Acordo;
use App\Models\Orcamento\PrestadorOrcamento;
use App\Models\Orcamento\Recibo;
use App\Models\Prestador\Prestador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class IntegracaoOrcamentoController
{
    public function index(Request $request)
    {
        $dados = $request->validate(['papel' => 'nullable|in:prestador,contratador']);
        $consulta = PrestadorOrcamento::query()->with(['prestador.usuario', 'prestador.cidade', 'solicitante', 'especialidadePrestador', 'acordo.recibo', 'avaliacoes.usuario']);
        if (! isset($dados['papel'])) {
            $consulta->where(function ($consulta) use ($request) {
                $consulta->where('solicitante_id', $request->user()->id)
                    ->orWhereHas('prestador', fn ($prestador) => $prestador->where('usuario_id', $request->user()->id));
            });
        } elseif ($dados['papel'] === 'prestador') {
            $consulta->whereHas('prestador', fn ($prestador) => $prestador->where('usuario_id', $request->user()->id));
        } else {
            $consulta->where('solicitante_id', $request->user()->id);
        }

        return SolicitacaoCompletaResource::collection($consulta->latest('id')->get());
    }

    public function show(PrestadorOrcamento $solicitacao)
    {
        Gate::authorize('view', $solicitacao);

        return new SolicitacaoCompletaResource($solicitacao);
    }

    public function criar(Request $request)
    {
        $dados = $request->validate(['prestador_id' => 'required|integer|exists:prestadores,id', 'especialidade_prestador_id' => 'nullable|integer|exists:especialidades,id', 'especialidade' => 'required_without:especialidade_prestador_id|string|max:150', 'descricao' => 'required|string|max:10000', 'servico' => 'nullable|string|max:200', 'cidade' => 'nullable|string|max:150', 'bairro' => 'nullable|string|max:150', 'horarios' => 'nullable|array', 'horarios.*' => 'in:Manhã,Tarde,Noite', 'anexos' => 'nullable|array|max:5', 'anexos.*' => 'file|mimes:jpg,jpeg,png,webp,pdf,mp4|max:10240']);
        $prestador = Prestador::query()->findOrFail($dados['prestador_id']);
        abort_if($prestador->usuario->excluido_em !== null, 422, 'Este prestador não está mais disponível.');
        abort_if($prestador->usuario_id === $request->user()->id, 422, 'Você não pode contratar a si mesmo.');
        $consulta = $prestador->especialidades();
        if (isset($dados['especialidade_prestador_id'])) {
            $consulta->where('especialidades.id', $dados['especialidade_prestador_id']);
        } else {
            $consulta->where('especialidades.nome', $dados['especialidade']);
        }
        $especialidade = $consulta->first();
        if (! $especialidade) {
            throw ValidationException::withMessages(['especialidade_prestador_id' => 'A especialidade deve ser oferecida pelo prestador.']);
        }
        $arquivos = [];
        try {
            foreach ($request->file('anexos', []) as $arquivo) {
                $arquivos[] = $arquivo->store('orcamentos', 'local');
            }
            $solicitacao = DB::transaction(fn () => PrestadorOrcamento::query()->create(['solicitante_id' => $request->user()->id, 'prestador_id' => $prestador->id, 'especialidade_prestador_id' => $especialidade->id, 'descricao' => $dados['descricao'], 'servico' => $dados['servico'] ?? null, 'cidade' => $dados['cidade'] ?? null, 'bairro' => $dados['bairro'] ?? null, 'horarios' => $dados['horarios'] ?? [], 'anexos' => $arquivos]));
        } catch (\Throwable $erro) {
            Storage::disk('local')->delete($arquivos);
            throw $erro;
        }
        NovaSolicitacaoOrcamentoEvent::dispatch($prestador->usuario->email, $prestador->usuario->nome);

        return (new SolicitacaoCompletaResource($solicitacao))->response()->setStatusCode(200);
    }

    public function responder(Request $request)
    {
        $dados = $request->validate(['solicitacao_id' => 'required|integer|exists:prestadores_orcamentos,id', 'valor' => 'required|numeric|gt:0|max:999999.99', 'observacao' => 'nullable|string|max:5000', 'observacao_prestador' => 'nullable|string|max:5000']);
        $solicitacao = $this->alterar($dados['solicitacao_id'], function ($solicitacao) use ($dados) {
            Gate::authorize('responder', $solicitacao);
            $this->exigeAberta($solicitacao);
            $solicitacao->update(['valor' => $dados['valor'], 'observacao_prestador' => $dados['observacao_prestador'] ?? $dados['observacao'] ?? null, 'respondido_em' => now()]);
        });
        RespostaSolicitacaoOrcamentoEvent::dispatch($solicitacao->solicitante->email, $solicitacao->solicitante->nome, $solicitacao->usuarioPrestador->nome);

        return new SolicitacaoCompletaResource($solicitacao);
    }

    public function aceitar(int $idSolicitacao)
    {
        return new SolicitacaoCompletaResource($this->alterar($idSolicitacao, function ($solicitacao) {
            Gate::authorize('decidir', $solicitacao);
            if ($solicitacao->aceito === true && ! $solicitacao->cancelado_em) {
                return;
            }
            $this->exigeAberta($solicitacao);
            abort_if($solicitacao->valor === null, 422, 'Aguarde a resposta do prestador.');
            $solicitacao->update(['aceito' => true, 'decidido_em' => now()]);
            Acordo::query()->firstOrCreate(['orcamento_id' => $solicitacao->id], ['finalizado' => false]);
        }));
    }

    public function recusar(int $idSolicitacao)
    {
        return new SolicitacaoCompletaResource($this->alterar($idSolicitacao, function ($solicitacao) {
            Gate::authorize('decidir', $solicitacao);
            if ($solicitacao->aceito === false) {
                return;
            }
            $this->exigeAberta($solicitacao);
            abort_if($solicitacao->valor === null, 422, 'Aguarde a resposta do prestador.');
            $solicitacao->update(['aceito' => false, 'decidido_em' => now()]);
        }));
    }

    public function cancelar(int $idSolicitacao)
    {
        return new SolicitacaoCompletaResource($this->alterar($idSolicitacao, function ($solicitacao) {
            Gate::authorize('decidir', $solicitacao);
            if ($solicitacao->cancelado_em) {
                return;
            }
            $this->exigeAberta($solicitacao);
            $solicitacao->update(['cancelado_em' => now()]);
        }));
    }

    public function finalizar(int $idSolicitacao)
    {
        return new SolicitacaoCompletaResource($this->alterar($idSolicitacao, function ($solicitacao) {
            Gate::authorize('responder', $solicitacao);
            abort_unless($solicitacao->aceito === true && ! $solicitacao->cancelado_em, 422, 'O orçamento precisa estar aceito.');
            $acordo = $solicitacao->acordo;
            abort_unless($acordo, 422, 'Acordo não encontrado.');
            $acordo->update(['finalizado' => true]);
            Recibo::query()->firstOrCreate(['acordo_id' => $acordo->id], ['data_servico' => today()->toDateString()]);
        }));
    }

    public function whatsapp(Request $request, int $idSolicitacao)
    {
        $solicitacao = PrestadorOrcamento::query()->findOrFail($idSolicitacao);
        Gate::authorize('view', $solicitacao);
        abort_unless($solicitacao->aceito === true && ! $solicitacao->cancelado_em, 422, 'O contato é liberado após o aceite.');
        $destino = $solicitacao->usuarioPrestador;
        if ($request->user()->id === $destino->id) {
            $destino = $solicitacao->solicitante;
        }
        $numero = preg_replace('/\D/', '', $destino->contato);
        if (strlen($numero) === 11) {
            $numero = '55'.$numero;
        }
        $url = 'https://wa.me/'.$numero.'?text='.urlencode('Olá! Sobre o serviço: '.$solicitacao->descricao);
        if ($request->query('formato') === 'json') {
            return response()->json(['url' => $url]);
        }

        return redirect()->away($url);
    }

    public function anexo(PrestadorOrcamento $solicitacao, int $indice)
    {
        Gate::authorize('view', $solicitacao);
        $arquivo = $solicitacao->anexos[$indice] ?? null;
        abort_unless($arquivo && Storage::disk('local')->exists($arquivo), 404);

        return Storage::disk('local')->response($arquivo, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function alterar(int $id, callable $acao): PrestadorOrcamento
    {
        return DB::transaction(function () use ($id, $acao) {
            $solicitacao = PrestadorOrcamento::query()->lockForUpdate()->findOrFail($id);
            $acao($solicitacao);

            return $solicitacao->fresh();
        });
    }

    private function exigeAberta(PrestadorOrcamento $solicitacao): void
    {
        abort_if($solicitacao->cancelado_em || $solicitacao->aceito !== null || $solicitacao->acordo?->finalizado, 422, 'Esta solicitação não pode mais ser alterada.');
    }
}
