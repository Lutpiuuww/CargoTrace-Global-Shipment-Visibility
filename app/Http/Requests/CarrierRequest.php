<?php

namespace App\Http\Requests;

use App\Models\Carrier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CarrierRequest extends FormRequest
{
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
            'name' => [$required, 'required', 'string', 'max:255'],
            'code' => [$required, 'required', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9_-]*$/',
                Rule::unique('carriers', 'code')->ignore($carrier instanceof Carrier ? $carrier->getKey() : null)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
