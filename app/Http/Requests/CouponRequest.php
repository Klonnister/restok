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
        $discountType = $this->input('discount_type', 'percentage');

        return [
            'code' => ['required', 'string', 'min:4', 'max:10', 'alpha_num', Rule::unique('coupons', 'code')->ignore($couponId)->whereNull('deleted_at')],
            'discount_type' => ['required', 'in:percentage,amount'],
            'discount' => $discountType === 'percentage'
                ? ['required', 'numeric', 'min:1', 'max:100']
                : ['required', 'numeric', 'min:0.01'],
            'is_active' => ['boolean'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return [
            'code' => 'código',
            'discount_type' => 'tipo de descuento',
            'discount' => 'descuento',
            'is_active' => 'estado',
            'max_uses' => 'usos máximos',
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'Ya existe un cupón con ese código.',
            'code.alpha_num' => 'El código solo puede contener letras y números.',
            'discount_type.in' => 'El tipo de descuento debe ser porcentaje o monto.',
            'discount.min' => 'El descuento debe ser mayor a cero.',
            'discount.max' => 'El porcentaje de descuento no puede exceder 100%.',
            'max_uses.min' => 'Los usos máximos deben ser al menos 1.',
        ];
    }
}
