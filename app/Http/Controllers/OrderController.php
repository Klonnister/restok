<?php

namespace App\Http\Controllers;

use App\Http\Requests\FulfillOrderRequest;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Bundle;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $typeId = (int) $request->query('tipo', 1);
        $productType = ProductType::find($typeId);

        if ($productType && ! $productType->accepts_orders) {
            abort(403, 'Este tipo de producto no acepta orders.');
        }

        $filters = $request->only(['search', 'status', 'fulfillment_type', 'sort_by', 'sort_dir']);

        $sortBy = in_array($filters['sort_by'] ?? '', ['created_at', 'total', 'status']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Order::with(['customer', 'coupon', 'items.lines', 'items.product.media', 'items.bundle.media'])
            ->where('product_type_id', $typeId)
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where(fn ($inner) => $inner->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%"))
                ->orWhere('id', 'like', "%{$s}%")
            )
            )
            ->when($filters['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->when($filters['fulfillment_type'] ?? '', fn ($q, $s) => $q->where('fulfillment_type', $s))
            ->orderBy($sortBy, $sortDir);

        $stats = [
            'total' => Order::where('product_type_id', $typeId)->count(),
            'pending' => Order::where('product_type_id', $typeId)->where('status', 'pending')->count(),
            'preparing' => Order::where('product_type_id', $typeId)->where('status', 'preparing')->count(),
            'ready' => Order::where('product_type_id', $typeId)->where('status', 'ready')->count(),
        ];

        return Inertia::render('orders/Index', [
            'orders' => OrderResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
            'bundles' => Bundle::where('is_active', true)->with('media')->orderBy('name')->get()->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'price' => (float) $b->price,
                'sale_price' => $b->sale_price ? (float) $b->sale_price : null,
                'sale_percentage' => $b->sale_percentage ? (float) $b->sale_percentage : null,
                'thumbnail_url' => $b->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            ])->toArray(),
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        if (! $request->user()->can('orders.create')) {
            return back()->with('error', 'No tienes permiso para crear pedidos.');
        }

        $typeId = (int) $request->input('product_type_id', 1);

        $coupon = null;
        $couponCode = $request->coupon_code ? Str::upper(trim($request->coupon_code)) : null;

        if ($couponCode) {
            $coupon = Coupon::where('code', $couponCode)->whereNull('used_at')->first();

            if (! $coupon) {
                return back()->withErrors(['coupon_code' => 'El cupón no existe o ya fue utilizado.']);
            }
        }

        $order = Order::create([
            'product_type_id' => $typeId,
            'customer_id' => $request->customer_id,
            'fulfillment_type' => $request->fulfillment_type,
            'notes' => $request->notes,
            'status' => 'pending',
            'total' => 0,
            'discount_amount' => 0,
        ]);

        $itemsSubtotal = 0;

        foreach ($request->items as $rawItem) {
            if ($rawItem['type'] === 'product') {
                $product = Product::findOrFail($rawItem['product_id']);
                $unitPrice = (float) $product->price;
                $salePrice = $product->sale_price ? (float) $product->sale_price : null;
                $salePercentage = $product->sale_percentage ? (float) $product->sale_percentage : null;
                $name = $product->name;
                $lines = [];
            } else {
                $bundle = Bundle::with('products')->findOrFail($rawItem['bundle_id']);
                $unitPrice = (float) $bundle->price;
                $salePrice = $bundle->sale_price ? (float) $bundle->sale_price : null;
                $salePercentage = $bundle->sale_percentage ? (float) $bundle->sale_percentage : null;
                $name = $bundle->name;
                $lines = $bundle->products->map(fn ($p) => [
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'quantity' => $p->pivot->quantity,
                ])->toArray();
            }

            $subtotal = ($salePrice ?? $unitPrice) * $rawItem['quantity'];
            $itemsSubtotal += $subtotal;

            $orderItem = $order->items()->create([
                'type' => $rawItem['type'],
                'product_id' => $rawItem['product_id'] ?? null,
                'bundle_id' => $rawItem['bundle_id'] ?? null,
                'name' => $name,
                'unit_price' => $unitPrice,
                'sale_price' => $salePrice,
                'sale_percentage' => $salePercentage,
                'quantity' => $rawItem['quantity'],
                'subtotal' => $subtotal,
                'notes' => $rawItem['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $orderItem->lines()->create($line);
            }
        }

        $discountAmount = $coupon ? round($itemsSubtotal * ($coupon->discount / 100), 2) : 0;

        $order->update([
            'total' => $itemsSubtotal - $discountAmount,
            'discount_amount' => $discountAmount,
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
        ]);

        $coupon?->update(['used_at' => now()]);

        return redirect()->route('orders.index', ['tipo' => $typeId]);
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        if (! $request->user()->can('orders.update')) {
            return back()->with('error', 'No tienes permiso para editar pedidos.');
        }

        $couponCode = $request->coupon_code ? Str::upper(trim($request->coupon_code)) : null;
        $oldCouponId = $order->coupon_id;
        $oldCouponCode = $order->coupon_code;

        $coupon = null;

        if ($couponCode) {
            if ($couponCode === $oldCouponCode && $oldCouponId) {
                $coupon = Coupon::find($oldCouponId);
            } else {
                $coupon = Coupon::where('code', $couponCode)->whereNull('used_at')->first();

                if (! $coupon) {
                    return back()->withErrors(['coupon_code' => 'El cupón no existe o ya fue utilizado.']);
                }

                if ($oldCouponId) {
                    Coupon::find($oldCouponId)?->update(['used_at' => null]);
                }
            }
        } elseif ($oldCouponId) {
            Coupon::find($oldCouponId)?->update(['used_at' => null]);
        }

        $order->update([
            'customer_id' => $request->customer_id,
            'fulfillment_type' => $request->fulfillment_type,
            'notes' => $request->notes,
        ]);

        $order->items()->each(fn ($item) => $item->lines()->delete());
        $order->items()->delete();

        $itemsSubtotal = 0;

        foreach ($request->items as $rawItem) {
            if ($rawItem['type'] === 'product') {
                $product = Product::findOrFail($rawItem['product_id']);
                $unitPrice = (float) $product->price;
                $salePrice = $product->sale_price ? (float) $product->sale_price : null;
                $salePercentage = $product->sale_percentage ? (float) $product->sale_percentage : null;
                $name = $product->name;
                $lines = [];
            } else {
                $bundle = Bundle::with('products')->findOrFail($rawItem['bundle_id']);
                $unitPrice = (float) $bundle->price;
                $salePrice = $bundle->sale_price ? (float) $bundle->sale_price : null;
                $salePercentage = $bundle->sale_percentage ? (float) $bundle->sale_percentage : null;
                $name = $bundle->name;
                $lines = $bundle->products->map(fn ($p) => [
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'quantity' => $p->pivot->quantity,
                ])->toArray();
            }

            $subtotal = ($salePrice ?? $unitPrice) * $rawItem['quantity'];
            $itemsSubtotal += $subtotal;

            $orderItem = $order->items()->create([
                'type' => $rawItem['type'],
                'product_id' => $rawItem['product_id'] ?? null,
                'bundle_id' => $rawItem['bundle_id'] ?? null,
                'name' => $name,
                'unit_price' => $unitPrice,
                'sale_price' => $salePrice,
                'sale_percentage' => $salePercentage,
                'quantity' => $rawItem['quantity'],
                'subtotal' => $subtotal,
                'notes' => $rawItem['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $orderItem->lines()->create($line);
            }
        }

        $discountAmount = $coupon ? round($itemsSubtotal * ($coupon->discount / 100), 2) : 0;

        $order->update([
            'total' => $itemsSubtotal - $discountAmount,
            'discount_amount' => $discountAmount,
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
        ]);

        if ($coupon && $coupon->id !== $oldCouponId) {
            $coupon->update(['used_at' => now()]);
        }

        return redirect()->route('orders.index', ['tipo' => $order->product_type_id]);
    }

    public function updateStatus(OrderStatusRequest $request, Order $order): RedirectResponse
    {
        if (! $request->user()->can('orders.update')) {
            return back()->with('error', 'No tienes permiso para actualizar pedidos.');
        }

        $order->update(['status' => $request->status]);

        return redirect()->route('orders.index', ['tipo' => $order->product_type_id]);
    }

    public function fulfill(FulfillOrderRequest $request, Order $order): RedirectResponse
    {
        if (! $request->user()->can('orders.fulfill')) {
            return back()->with('error', 'No tienes permiso para actualizar este pedido.');
        }

        $data = [
            'status' => $request->status,
            'fulfillment_type' => $request->fulfillment_type,
        ];

        if ($request->filled('notes')) {
            $data['notes'] = $order->notes
                ? $order->notes."\n".$request->notes
                : $request->notes;
        }

        $order->update($data);

        return redirect()->route('orders.index', ['tipo' => $order->product_type_id]);
    }

    public function destroy(Order $order, Request $request): RedirectResponse
    {
        if (! $request->user()->can('orders.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar pedidos.');
        }

        $typeId = $order->product_type_id;
        $order->delete();

        return redirect()->route('orders.index', ['tipo' => $typeId]);
    }
}
