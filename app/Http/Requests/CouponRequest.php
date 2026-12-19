<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $couponId = $this->route('coupon')?->id;

        return [
            'code' => ['required', 'string', 'min:4', 'max:10', 'alpha_num', Rule::unique('coupons', 'code')->ignore($couponId)->whereNull('deleted_at')],
            'discount' => ['required', 'numeric', 'min:1', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'código',
            'discount' => 'descuento',
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'Ya existe un cupón con ese código.',
            'code.alpha_num' => 'El código solo puede contener letras y números.',
            'discount.min' => 'El descuento debe ser al menos 1%.',
            'discount.max' => 'El descuento no puede exceder 100%.',
        ];
    }
}
