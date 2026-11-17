<?php

namespace App\Http\Requests;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CarrierRequest extends FormRequest
{
    private const CATALOG = [
        'MOLX' => 'Meridian Ocean Lines',
        'ATFX' => 'Atlas Freight Network',
        'BHLX' => 'BlueHarbor Logistics',
        'NSCX' => 'Northstar Cargo Group',
        'PBTX' => 'Pacific Bridge Transport',
        'GGEX' => 'GlobalGate Express',
        'DEMA' => 'CargoTrace Global Air Express',
        'DEMS' => 'CargoTrace Global Ocean Line',
        'DEML' => 'CargoTrace Trans-Sumatra Freight',
    ];

    public function authorize(): bool
    {
        $carrier = $this->route('carrier');

        return $carrier instanceof Carrier
            ? Gate::allows('update', $carrier)
            : Gate::allows('create', Carrier::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $carrier = $this->route('carrier');
        $required = $carrier instanceof Carrier ? 'sometimes' : 'required';

        return [
            'name' => [$required, 'required', 'string', 'max:255', Rule::in(array_values(self::CATALOG))],
            'code' => [$required, 'required', 'string', 'max:30', Rule::in(array_keys(self::CATALOG)),
                Rule::unique('carriers', 'code')->ignore($carrier instanceof Carrier ? $carrier->getKey() : null)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $code = $this->input('code');
            $name = $this->input('name');
            if (($this->exists('code') xor $this->exists('name'))) {
                $validator->errors()->add('name', 'Send the carrier name and code together as an approved pair.');
                return;
            }
            if (is_string($code) && is_string($name) && (self::CATALOG[$code] ?? null) !== $name) {
                $validator->errors()->add('name', 'Choose a matching carrier name and code from the catalog.');
            }
        });
    }
}
