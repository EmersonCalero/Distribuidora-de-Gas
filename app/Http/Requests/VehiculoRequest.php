<?php

namespace App\Http\Requests;

use App\Models\Vehiculo;
use Illuminate\Validation\Rule;

class VehiculoRequest extends ApiRequest
{
    // "4521 1x" -> "4521-1X" antes de validar
    protected function prepareForValidation(): void
    {
        if ($this->has('placa')) {
            $this->merge(['placa' => Vehiculo::normalizarPlaca($this->input('placa'))]);
        }
    }

    public function rules(): array
    {
        $r = $this->req();

        return [
            'placa'             => [$r, 'string', 'max:10', 'regex:'.Vehiculo::FORMATO_PLACA, Rule::unique('vehiculos', 'placa')->ignore($this->route('vehiculo'))],
            'marca'             => [$r, 'string', 'max:100'],
            'modelo'            => [$r, 'string', 'max:100'],
            'capacidad_balones' => [$r, 'integer', 'min:1', 'max:4'],
            'almacen_id'        => [$r, 'exists:almacenes,id'],
            'empleado_id'       => ['nullable', Rule::exists('empleados', 'id')->where('activo', true), Rule::unique('vehiculos', 'empleado_id')->ignore($this->route('vehiculo'))],
            'estado'            => ['sometimes', Rule::in(['disponible', 'en_ruta', 'mantenimiento'])],
        ];
    }

    public function attributes(): array
    {
        return ['capacidad_balones' => 'balones de 10 kg por viaje', 'almacen_id' => 'sede', 'empleado_id' => 'repartidor'];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'placa.unique' => 'Ya existe una moto con esa placa.',
            'placa.regex' => 'Placa de moto no válida. Ej.: 4521-1X, AB-1234 o ABC-1234.',
            'capacidad_balones.min' => 'Debe llevar al menos 1 balón por viaje.',
            'empleado_id.unique' => 'Ese repartidor ya tiene otra moto asignada.',
        ]);
    }
}
