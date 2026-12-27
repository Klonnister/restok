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
        $filters = $request->only(['search', 'status', 'sort_by', 'sort_dir', 'date_from', 'date_to']);

        $sortBy = in_array($filters['sort_by'] ?? '', ['code', 'discount', 'created_at']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Coupon::query()
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where('code', 'ilike', "%{$s}%"))
            ->when($filters['status'] ?? '', function ($q, $s) {
                if ($s === 'active') {
                    $q->where('is_active', true);
                } elseif ($s === 'inactive') {
                    $q->where('is_active', false);
                }
            })
            ->when($filters['date_from'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'desc');

        $stats = [
            'total' => Coupon::count(),
            'active' => Coupon::where('is_active', true)->count(),
            'inactive' => Coupon::where('is_active', false)->count(),
        ];

        return Inertia::render('coupons/Index', [
            'coupons' => CouponResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        if (! $request->user()->can('coupons.create')) {
            return back()->with('error', 'No tienes permiso para crear cupones.');
        }

        Coupon::create([
            'code' => Str::upper($request->code),
            'discount_type' => $request->discount_type,
            'discount' => $request->discount,
            'is_active' => $request->boolean('is_active', true),
            'max_uses' => $request->max_uses,
            'uses_count' => 0,
        ]);

        return back()->with('success', 'Cupón creado exitosamente.');
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        if (! $request->user()->can('coupons.update')) {
            return back()->with('error', 'No tienes permiso para editar cupones.');
        }

        if ($coupon->uses_count >= 1) {
            return back()->with('error', 'No se puede editar un cupón que ya ha sido utilizado.');
        }

        $coupon->update([
            'code' => Str::upper($request->code),
            'discount_type' => $request->discount_type,
            'discount' => $request->discount,
            'is_active' => $request->boolean('is_active', true),
            'max_uses' => $request->max_uses,
        ]);

        return back()->with('success', 'Cupón actualizado exitosamente.');
    }

    public function updateStatus(Request $request, Coupon $coupon): RedirectResponse
    {
        if (! $request->user()->can('coupons.update')) {
            return back()->with('error', 'No tienes permiso para editar cupones.');
        }

        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back();
    }

    public function destroy(Coupon $coupon, Request $request): RedirectResponse
    {
        if (! $request->user()->can('coupons.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar cupones.');
        }

        if ($coupon->uses_count >= 1) {
            return back()->with('error', 'No se puede eliminar un cupón que ya ha sido utilizado.');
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

        if (! $coupon->is_active) {
            return response()->json(['valid' => false, 'message' => 'Este cupón está inactivo.']);
        }

        if ($coupon->isExhausted()) {
            return response()->json(['valid' => false, 'message' => 'Este cupón ha alcanzado su límite de usos.']);
        }

        return response()->json([
            'valid' => true,
            'id' => $coupon->id,
            'code' => $coupon->code,
            'discount_type' => $coupon->discount_type,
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
