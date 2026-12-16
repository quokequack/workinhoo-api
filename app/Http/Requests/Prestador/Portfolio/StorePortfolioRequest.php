<?php

namespace App\Http\Requests\Prestador\Portfolio;

use App\Models\Prestador\Portfolio;
use App\Models\Prestador\Prestador;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePortfolioRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $prestador = $this->route('prestador');

        return $prestador instanceof Prestador && $this->user()->can('create', [Portfolio::class, $prestador]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'descricao' => 'required|string|max:255',
            'titulo' => 'nullable|string|max:160',
            'categorias' => 'nullable|array|max:20',
            'categorias.*' => 'string|max:120|distinct',
            'midia' => 'required|file|mimes:jpg,jpeg,png,webp,mp4|max:10240',
        ];
    }

    public function messages(): array
    {
        return [
            'descricao.required' => 'A descrição é obrigatória.',
            'midia.required' => 'A mídia é obrigatória.',
            'midia.file' => 'A mídia deve ser um arquivo.',
            'midia.mimes' => 'A mídia deve ser jpg, jpeg, png, webp ou mp4.',
            'midia.max' => 'A mídia não pode ter mais de 10MB.',
        ];
    }
}
