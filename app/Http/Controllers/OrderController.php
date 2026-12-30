<?php

namespace App\Http\Controllers;

use App\Http\Requests\FulfillOrderRequest;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Http\Resources\OrderResource;
use App\Models\Bundle;
use App\Models\CompanyMeta;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Propaganistas\LaravelPhone\PhoneNumber;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'fulfillment_type', 'sort_by', 'sort_dir', 'date_from', 'date_to']);

        $sortBy = in_array($filters['sort_by'] ?? '', ['created_at', 'total', 'status']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Order::with(['coupon', 'items.lines', 'items.product.media', 'items.bundle.media'])
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where(fn ($inner) => $inner->whereHas('customer', fn ($c) => $c->where('name', 'ilike', "%{$s}%"))
                ->orWhere('id', 'like', "%{$s}%")
            )
            )
            ->when($filters['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->when($filters['fulfillment_type'] ?? '', fn ($q, $s) => $q->where('fulfillment_type', $s))
            ->when($filters['date_from'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'desc');

        $counts = Order::selectRaw('status, count(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $stats = [
            'total' => $counts->sum(),
            'pending' => (int) ($counts['pending'] ?? 0),
            'preparing' => (int) ($counts['preparing'] ?? 0),
            'ready' => (int) ($counts['ready'] ?? 0),
        ];

        return Inertia::render('orders/Index', [
            'orders' => OrderResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
            'fulfillment_types' => CompanyMeta::activeFulfillmentTypes(),
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        if (! $request->user()->can('orders.create')) {
            return back()->with('error', 'No tienes permiso para crear pedidos.');
        }

        $coupon = null;
        $couponCode = $request->coupon_code ? Str::upper(trim($request->coupon_code)) : null;

        if ($couponCode) {
            $coupon = Coupon::where('code', $couponCode)->first();

            if (! $coupon || ! $coupon->isValid()) {
                return back()->withErrors(['coupon_code' => 'El cupón no existe, está inactivo o ha alcanzado su límite de usos.']);
            }
        }

        $customer = User::findOrFail($request->customer_id);

        $paymentStatus = $request->payment_status ?? 'pending';
        $isNowPaid = $paymentStatus === 'paid';

        $order = Order::create([
            'customer_id' => $customer->id,
            'customer_name' => $request->customer_name,
            'customer_phone' => $request->customer_phone ? (new PhoneNumber($request->customer_phone))->formatE164() : null,
            'customer_email' => $request->customer_email,
            'fulfillment_type' => $request->fulfillment_type,
            'notes' => $request->notes,
            'status' => 'pending',
            'payment_status' => $paymentStatus,
            'payment_method' => $request->payment_method,
            'paid_at' => $isNowPaid ? now() : null,
            'paid_by' => $isNowPaid ? $request->user()->id : null,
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

        $discountAmount = 0;
        if ($coupon) {
            $discountAmount = $coupon->discount_type === 'percentage'
                ? round($itemsSubtotal * ($coupon->discount / 100), 2)
                : min((float) $coupon->discount, $itemsSubtotal);
        }

        $order->update([
            'total' => $itemsSubtotal - $discountAmount,
            'discount_amount' => $discountAmount,
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
        ]);

        $coupon?->increment('uses_count');

        $recipients = User::query()
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'customer'))
            ->where('receives_order_notifications', true)
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new NewOrderNotification($order->load('items')));
        }

        return redirect()->back();
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        if (! $request->user()->can('orders.update')) {
            return back()->with('error', 'No tienes permiso para editar pedidos.');
        }

        if ($order->isResolved()) {
            return back()->with('error', 'Este pedido ya fue resuelto y no puede editarse.');
        }

        $couponCode = $request->coupon_code ? Str::upper(trim($request->coupon_code)) : null;
        $oldCouponId = $order->coupon_id;
        $oldCouponCode = $order->coupon_code;

        $coupon = null;

        if ($couponCode) {
            if ($couponCode === $oldCouponCode && $oldCouponId) {
                $coupon = Coupon::find($oldCouponId);
            } else {
                $coupon = Coupon::where('code', $couponCode)->first();

                if (! $coupon || ! $coupon->isValid()) {
                    return back()->withErrors(['coupon_code' => 'El cupón no existe, está inactivo o ha alcanzado su límite de usos.']);
                }

                if ($oldCouponId) {
                    Coupon::find($oldCouponId)?->decrement('uses_count');
                }
            }
        } elseif ($oldCouponId) {
            Coupon::find($oldCouponId)?->decrement('uses_count');
        }

        $customer = User::findOrFail($request->customer_id);

        $updateData = [
            'customer_id' => $customer->id,
            'customer_name' => $request->customer_name,
            'customer_phone' => $request->customer_phone ? (new PhoneNumber($request->customer_phone))->formatE164() : null,
            'customer_email' => $request->customer_email,
            'fulfillment_type' => $request->fulfillment_type,
            'notes' => $request->notes,
        ];

        if ($order->canUpdatePaymentMethod()) {
            $updateData['payment_method'] = $request->payment_method;
        }

        $order->update($updateData);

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

        $discountAmount = 0;
        if ($coupon) {
            $discountAmount = $coupon->discount_type === 'percentage'
                ? round($itemsSubtotal * ($coupon->discount / 100), 2)
                : min((float) $coupon->discount, $itemsSubtotal);
        }

        $order->update([
            'total' => $itemsSubtotal - $discountAmount,
            'discount_amount' => $discountAmount,
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
        ]);

        if ($coupon && $coupon->id !== $oldCouponId) {
            $coupon->increment('uses_count');
        }

        return redirect()->back();
    }

    public function updateStatus(OrderStatusRequest $request, Order $order): RedirectResponse
    {
        if (! $request->user()->can('orders.update')) {
            return back()->with('error', 'No tienes permiso para actualizar pedidos.');
        }

        if (! $order->canUpdateStatus()) {
            return back()->with('error', 'Este pedido ya fue resuelto y no puede modificarse.');
        }

        $isResolved = in_array($request->status, ['delivered', 'cancelled']);

        $order->update([
            'status' => $request->status,
            'resolved_at' => $isResolved ? now() : null,
            'resolved_by' => $isResolved ? $request->user()->id : null,
        ]);

        return redirect()->back();
    }

    public function fulfill(FulfillOrderRequest $request, Order $order): RedirectResponse
    {
        if (! $request->user()->can('orders.fulfill')) {
            return back()->with('error', 'No tienes permiso para actualizar este pedido.');
        }

        if (! $order->canUpdateStatus()) {
            return back()->with('error', 'Este pedido ya fue resuelto y no puede modificarse.');
        }

        $isResolved = in_array($request->status, ['delivered', 'cancelled']);

        $data = [
            'status' => $request->status,
            'fulfillment_type' => $request->fulfillment_type,
            'resolved_at' => $isResolved ? now() : null,
            'resolved_by' => $isResolved ? $request->user()->id : null,
        ];

        $data['notes'] = $request->notes ?: null;

        if ($request->filled('payment_status') && $order->canUpdatePaymentStatus()) {
            $isNowPaid = $request->payment_status === 'paid';
            $data['payment_status'] = $request->payment_status;
            $data['paid_at'] = $isNowPaid ? now() : null;
            $data['paid_by'] = $isNowPaid ? $request->user()->id : null;

            if ($order->canUpdatePaymentMethod()) {
                $data['payment_method'] = $request->payment_method;
            }
        }

        $order->update($data);

        return redirect()->back();
    }

    public function updatePayment(UpdatePaymentRequest $request, Order $order): RedirectResponse
    {
        if (! $request->user()->canAny(['orders.update', 'orders.fulfill'])) {
            return back()->with('error', 'No tienes permiso para actualizar este pedido.');
        }

        if (! $order->canUpdatePaymentStatus()) {
            return back()->with('error', 'El estado de pago ya no puede modificarse.');
        }

        $newStatus = $request->payment_status;
        $isNowPaid = $newStatus === 'paid';

        $data = [
            'payment_status' => $newStatus,
            'paid_at' => $isNowPaid ? now() : null,
            'paid_by' => $isNowPaid ? $request->user()->id : null,
        ];

        if ($order->canUpdatePaymentMethod()) {
            $data['payment_method'] = $request->payment_method;
        }

        $order->update($data);

        return redirect()->back();
    }

    public function activate(Order $order, Request $request): RedirectResponse
    {
        if (! $request->user()->can('orders.activate')) {
            return back()->with('error', 'No tienes permiso para reactivar pedidos.');
        }

        if (! $order->isResolved()) {
            return back()->with('error', 'Este pedido no está resuelto.');
        }

        $order->update([
            'status' => 'pending',
            'resolved_at' => null,
            'resolved_by' => null,
        ]);

        return redirect()->back();
    }

    public function destroy(Order $order, Request $request): RedirectResponse
    {
        if (! $request->user()->can('orders.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar pedidos.');
        }

        $order->delete();

        return redirect()->back();
    }
}
