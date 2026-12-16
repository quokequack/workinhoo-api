<?php

namespace App\Http\Controllers;

use App\Http\Requests\NotificacoesLidasRequest;
use App\Http\Resources\NotificacaoResource;
use App\Models\Notificacao;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificacaoController
{
    public function index(): AnonymousResourceCollection
    {
        return NotificacaoResource::collection(Notificacao::query()->where('usuario_id', auth()->id())
            ->latest('created_at')->orderByDesc('id')->limit(100)->get());
    }

    public function lidas(NotificacoesLidasRequest $request): AnonymousResourceCollection
    {
        Notificacao::query()->where('usuario_id', auth()->id())->whereIn('id', $request->validated('ids'))
            ->whereNull('lida_em')->update(['lida_em' => now()]);

        return $this->index();
    }
}
