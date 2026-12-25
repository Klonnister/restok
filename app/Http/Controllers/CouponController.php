<?php

namespace App\Http\Controllers;

use App\Http\Requests\CouponRequest;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $query = Coupon::query()
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where('code', 'like', "%{$s}%"))
            ->when($filters['status'] ?? '', function ($q, $s) {
                if ($s === 'available') {
                    $q->whereNull('used_at');
                } elseif ($s === 'used') {
                    $q->whereNotNull('used_at');
                }
            })
            ->orderBy('id', 'desc');

        return Inertia::render('coupons/Index', [
            'coupons' => CouponResource::collection($query->paginate(20)),
            'filters' => $filters,
        ]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        if (! $request->user()->can('coupons.create')) {
            return back()->with('error', 'No tienes permiso para crear coupons.');
        }

        Coupon::create([
            'code' => Str::upper($request->code),
            'discount' => $request->discount,
        ]);

        return back()->with('success', 'Cupón creado exitosamente.');
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        if (! $request->user()->can('coupons.update')) {
            return back()->with('error', 'No tienes permiso para editar coupons.');
        }

        $coupon->update([
            'code' => Str::upper($request->code),
            'discount' => $request->discount,
        ]);

        return back()->with('success', 'Cupón actualizado exitosamente.');
    }

    public function destroy(Coupon $coupon, Request $request): RedirectResponse
    {
        if (! $request->user()->can('coupons.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar coupons.');
        }

        $coupon->delete();

        return back()->with('success', 'Cupón eliminado.');
    }

    public function check(Request $request): JsonResponse
    {
        $code = Str::upper(trim($request->query('code', '')));

        if (strlen($code) < 4) {
            return response()->json(['valid' => false, 'message' => 'Código inválido.']);
        }

        $coupon = Coupon::where('code', $code)->first();

        if (! $coupon) {
            return response()->json(['valid' => false, 'message' => 'El cupón no existe.']);
        }

        if ($coupon->isUsed()) {
            return response()->json(['valid' => false, 'message' => 'Este cupón ya fue utilizado.']);
        }

        return response()->json([
            'valid' => true,
            'id' => $coupon->id,
            'code' => $coupon->code,
            'discount' => (float) $coupon->discount,
        ]);
    }

    public static function generateCode(int $length = 6): string
    {
        do {
            $code = Str::upper(Str::random($length));
        } while (Coupon::where('code', $code)->exists());

        return $code;
    }
}
