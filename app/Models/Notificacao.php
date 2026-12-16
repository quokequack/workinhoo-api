<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Notificacao extends Model
{
    use HasUuids;

    protected $table = 'notificacoes';

    protected $fillable = ['usuario_id', 'solicitacao_id', 'tipo', 'titulo', 'texto', 'lida_em'];

    protected $casts = ['lida_em' => 'datetime'];
}
