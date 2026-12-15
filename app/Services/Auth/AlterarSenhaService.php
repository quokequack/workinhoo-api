<?php

namespace App\Services\Auth;

use App\Actions\Auth\AlteraSenha;
use App\Exceptions\TokenInvalidoException;
use App\Exceptions\UsuarioNaoEncontradoException;
use App\Models\Usuario\Usuario;
use Illuminate\Http\JsonResponse;
use App\Models\Usuario\PasswordResetTokens;
use App\Models\Usuario\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AlterarSenhaService
{
    public function __construct(private readonly AlteraSenha $alteraSenha) {}

    public function alterarSenha(string $senha): ?Usuario
    {
        $usuario = DB::transaction(function () use ($senha): ?Usuario {
            $token = $this->recuperaTokenValidado();
            $usuario = Usuario::porEmail($token->email);

            if (! $usuario) {
                throw UsuarioNaoEncontradoException::exception();
            }

            $alterado = $this->alteraSenha->executa($usuario, $senha);
            $token->delete();

            return $alterado;
        });

        session()->forget(['recuperacao_senha_validada', 'email_recuperacao', 'expires_at']);

        return $usuario;
    }

    private function recuperaTokenValidado(): PasswordResetTokens
    {
        $autorizacao = session('recuperacao_senha_validada');

        if (! is_array($autorizacao) || ! isset($autorizacao['email'], $autorizacao['token']) ||
            ! is_string($autorizacao['email']) || ! is_string($autorizacao['token'])) {
            throw TokenInvalidoException::exception();
        }

        $token = PasswordResetTokens::query()
            ->where('email', $autorizacao['email'])
            ->lockForUpdate()
            ->first();

        if (! $token || ! hash_equals($token->token, $autorizacao['token']) ||
            ! Carbon::parse($token->created_at)->addMinutes((int) config('auth.token_ttl.expire'))->isFuture()) {
            session()->forget('recuperacao_senha_validada');

            throw TokenInvalidoException::exception();
        }

        return $token;
    }
}
