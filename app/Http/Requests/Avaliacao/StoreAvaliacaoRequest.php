<?php

namespace App\Http\Requests\Avaliacao;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreAvaliacaoRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'solicitacao_id' => 'nullable|integer|exists:prestadores_orcamentos,id',
            'nota' => 'required|integer|between:1,5',
            'comentario' => 'nullable|string|max:255',
            'descricao' => 'nullable|string|max:255',
            'midias' => 'nullable|array|max:5',
            'midias.*' => 'file|mimes:jpg,jpeg,png,webp,mp4|max:10240',
            'midia' => 'nullable|file|mimes:jpg,jpeg,png,webp,mp4|max:10240',
        ];
    }

    public function comentario(): ?string
    {
        return $this->input('comentario') ?? $this->input('descricao');
    }

    /**
     * @return array<int, UploadedFile>
     */
    public function midias(): array
    {
        $midias = $this->file('midias', []);
        $midia = $this->file('midia');

        if ($midia) {
            $midias[] = $midia;
        }

        return $midias;
    }
}
