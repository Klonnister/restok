<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Bundle;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('orders/Index', [
            'orders'    => OrderResource::collection(
                Order::with(['customer', 'items.lines', 'items.product.media', 'items.bundle.media'])->latest()->get()
            )->resolve(),
            'customers' => Customer::orderBy('name')->get(['id', 'name'])->toArray(),
            'bundles'   => Bundle::where('is_active', true)->with('media')->orderBy('name')->get()->map(fn ($b) => [
                'id'            => $b->id,
                'name'          => $b->name,
                'price'         => (float) $b->price,
                'thumbnail_url' => $b->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            ])->toArray(),
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        $order = Order::create([
            'customer_id'      => $request->customer_id,
            'fulfillment_type' => $request->fulfillment_type,
            'notes'            => $request->notes,
            'status'           => 'pending',
            'total'            => 0,
        ]);

        $total = 0;

        foreach ($request->items as $rawItem) {
            if ($rawItem['type'] === 'product') {
                $product   = Product::findOrFail($rawItem['product_id']);
                $unitPrice = (float) $product->price;
                $name      = $product->name;
                $lines     = [];
            } else {
                $bundle    = Bundle::with('products')->findOrFail($rawItem['bundle_id']);
                $unitPrice = (float) $bundle->price;
                $name      = $bundle->name;
                $lines     = $bundle->products->map(fn ($p) => [
                    'product_id'   => $p->id,
                    'product_name' => $p->name,
                    'quantity'     => $p->pivot->quantity,
                ])->toArray();
            }

            $subtotal = $unitPrice * $rawItem['quantity'];
            $total   += $subtotal;

            $orderItem = $order->items()->create([
                'type'       => $rawItem['type'],
                'product_id' => $rawItem['product_id'] ?? null,
                'bundle_id'  => $rawItem['bundle_id'] ?? null,
                'name'       => $name,
                'unit_price' => $unitPrice,
                'quantity'   => $rawItem['quantity'],
                'subtotal'   => $subtotal,
                'notes'      => $rawItem['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $orderItem->lines()->create($line);
            }
        }

        $order->update(['total' => $total]);

        return redirect()->route('orders.index');
    }

    public function updateStatus(OrderStatusRequest $request, Order $order): RedirectResponse
    {
        $order->update(['status' => $request->status]);

        return redirect()->route('orders.index');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('orders.index');
    }
}
