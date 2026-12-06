<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'name'   => ['required', 'string', 'min:2', 'max:150'],
            'phone'  => ['required', 'string', 'max:30', Rule::unique('customers', 'phone')->ignore($customer)],
            'email'  => ['nullable', 'email', 'max:150'],
            'status' => ['required', 'in:active,blocked'],
            'notes'  => ['nullable', 'string', 'max:1000'],
        ];
    }


}
