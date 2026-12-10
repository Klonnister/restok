<?php

namespace App\Http\Controllers;

use App\Http\Requests\FulfillOrderRequest;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\OrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Bundle;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $typeId = (int) $request->query('tipo', 1);
        $productType = ProductType::find($typeId);

        if ($productType && ! $productType->accepts_orders) {
            abort(403, 'Este tipo de producto no acepta pedidos.');
        }

        $filters = $request->only(['search', 'status', 'fulfillment_type']);

        $query = Order::with(['customer', 'items.lines', 'items.product.media', 'items.bundle.media'])
            ->where('product_type_id', $typeId)
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where(fn ($inner) => $inner->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%"))
                ->orWhere('id', 'like', "%{$s}%")
            )
            )
            ->when($filters['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->when($filters['fulfillment_type'] ?? '', fn ($q, $s) => $q->where('fulfillment_type', $s))
            ->latest();

        $stats = [
            'total' => Order::where('product_type_id', $typeId)->count(),
            'pending' => Order::where('product_type_id', $typeId)->where('status', 'pending')->count(),
            'preparing' => Order::where('product_type_id', $typeId)->where('status', 'preparing')->count(),
            'ready' => Order::where('product_type_id', $typeId)->where('status', 'ready')->count(),
        ];

        return Inertia::render('orders/Index', [
            'orders' => OrderResource::collection($query->paginate(15)),
            'filters' => $filters,
            'stats' => $stats,
            'customers' => Customer::orderBy('name')->get(['id', 'name'])->toArray(),
            'bundles' => Bundle::where('is_active', true)->with('media')->orderBy('name')->get()->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'price' => (float) $b->price,
                'thumbnail_url' => $b->getFirstMediaUrl('cover', 'thumbnail') ?: null,
            ])->toArray(),
        ]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        if (! $request->user()->can('pedidos.create')) {
            return back()->with('error', 'No tienes permiso para crear pedidos.');
        }

        $typeId = (int) $request->query('tipo', 1);

        $order = Order::create([
            'product_type_id' => $typeId,
            'customer_id' => $request->customer_id,
            'fulfillment_type' => $request->fulfillment_type,
            'notes' => $request->notes,
            'status' => 'pending',
            'total' => 0,
        ]);

        $total = 0;

        foreach ($request->items as $rawItem) {
            if ($rawItem['type'] === 'product') {
                $product = Product::findOrFail($rawItem['product_id']);
                $unitPrice = (float) $product->price;
                $name = $product->name;
                $lines = [];
            } else {
                $bundle = Bundle::with('products')->findOrFail($rawItem['bundle_id']);
                $unitPrice = (float) $bundle->price;
                $name = $bundle->name;
                $lines = $bundle->products->map(fn ($p) => [
                    'product_id' => $p->id,
                    'product_name' => $p->name,
                    'quantity' => $p->pivot->quantity,
                ])->toArray();
            }

            $subtotal = $unitPrice * $rawItem['quantity'];
            $total += $subtotal;

            $orderItem = $order->items()->create([
                'type' => $rawItem['type'],
                'product_id' => $rawItem['product_id'] ?? null,
                'bundle_id' => $rawItem['bundle_id'] ?? null,
                'name' => $name,
                'unit_price' => $unitPrice,
                'quantity' => $rawItem['quantity'],
                'subtotal' => $subtotal,
                'notes' => $rawItem['notes'] ?? null,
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
        if (! $request->user()->can('pedidos.update')) {
            return back()->with('error', 'No tienes permiso para actualizar pedidos.');
        }

        $order->update(['status' => $request->status]);

        return redirect()->route('orders.index');
    }

    public function fulfill(FulfillOrderRequest $request, Order $order): RedirectResponse
    {
        if (! $request->user()->can('pedidos.fulfill')) {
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

        return redirect()->route('orders.index');
    }

    public function destroy(Order $order, Request $request): RedirectResponse
    {
        if (! $request->user()->can('pedidos.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar pedidos.');
        }

        $order->delete();

        return redirect()->route('orders.index');
    }
}
