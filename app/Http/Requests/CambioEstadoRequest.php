<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class CambioEstadoRequest extends ApiRequest
{
    public function rules(): array
    {
        $estados = ['lleno', 'vacio', 'mantenimiento', 'mal_estado'];

        return [
            'balon_id'    => ['required', 'exists:balones,id'],
            'almacen_id'  => ['required', 'exists:almacenes,id'],
            'user_id'     => ['required', 'exists:users,id'],
            'desde'       => ['required', Rule::in($estados)],
            'hacia'       => ['required', Rule::in($estados), 'different:desde'],
            'cantidad'    => ['required', 'integer', 'min:1'],
            'observacion' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'hacia.different'      => 'El estado de destino debe ser distinto al de origen.',
            'observacion.required' => 'RN-03: todo cambio de estado debe registrar su motivo.',
        ]);
    }
}
