<?php

namespace App\Http\Requests\Prestador;

use App\Models\Prestador\Especialidade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TornaPrestadorRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'descricao' => 'required|string|max:5000',
            'instagram' => 'nullable|string|max:100',
            'cidade_id' => 'bail|required|integer|exists:cidades,id',
            'atende_cidade_toda' => 'required|boolean',
            'latitude' => 'bail|nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'bail|nullable|required_with:latitude|numeric|between:-180,180',
            'especialidades' => 'required|array|min:1',
            'especialidades.*' => 'array',
            'especialidades.*.*' => 'string|max:120',
            'bairros' => 'exclude_if:atende_cidade_toda,true|required|array|min:1',
            'bairros.*' => ['bail', 'integer', 'distinct', Rule::exists('bairros', 'id')
                ->where('ativo', true)->where('cidade_id', $this->integer('cidade_id'))],
            'usuario_id' => 'prohibited',
            'is_prestador' => 'prohibited',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('especialidades')) {
                return;
            }

            $identificadores = array_keys($this->input('especialidades', []));
            $identificadoresValidos = array_filter($identificadores,
                fn ($identificador) => filter_var($identificador, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false);
            if (count($identificadoresValidos) !== count($identificadores)) {
                $validator->errors()->add('especialidades', 'Informe as especialidades por seus identificadores válidos.');

                return;
            }

            $quantidadeCadastrada = Especialidade::query()->whereIn('id', $identificadores)->count();
            if ($quantidadeCadastrada !== count($identificadores)) {
                $validator->errors()->add('especialidades', 'Uma ou mais especialidades não estão cadastradas.');
            }
        }];
    }
}
