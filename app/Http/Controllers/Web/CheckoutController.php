<?php

namespace App\Http\Controllers\Web;

use App\Enums\FulfillmentType;
use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreCheckoutCustomerRequest;
use App\Http\Requests\Web\StoreCheckoutOrderRequest;
use App\Models\Bundle;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Rules\TurnstileRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;
use Propaganistas\LaravelPhone\PhoneNumber;

class CheckoutController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('web/Checkout');
    }

    public function lookupCustomer(Request $request): JsonResponse
    {
        $request->validate([
            'cf_turnstile_response' => ['required', new TurnstileRule],
        ]);

        $phone = trim($request->query('phone', ''));

        if (! $phone) {
            return response()->json(['found' => false]);
        }

        $user = User::role('customer')
            ->where('phone', $phone)
            ->first();

        if (! $user) {
            return response()->json(['found' => false]);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'found' => false,
                'blocked' => true,
                'message' => 'Tu cuenta se encuentra desactivada y no puedes realizar pedidos por el momento. Contáctanos para recibir asistencia y continuar con tu pedido.',
            ]);
        }

        return response()->json([
            'found' => true,
            'customer' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function verifyCustomer(Request $request): JsonResponse
    {
        $phone = trim($request->input('phone', ''));
        $pin = trim($request->input('pin', ''));

        $user = User::role('customer')
            ->where('phone', $phone)
            ->where('status', 'active')
            ->first();

        if (! $user || ! Hash::check($pin, $user->password)) {
            return response()->json([
                'verified' => false,
                'message' => 'PIN incorrecto. Intenta de nuevo.',
            ], 422);
        }

        return response()->json(['verified' => true]);
    }

    public function storeCustomer(StoreCheckoutCustomerRequest $request): JsonResponse
    {
        $data = $request->validated();

        $customer = User::create([
            'name' => $data['name'],
            'phone' => (new PhoneNumber($data['phone']))->formatE164(),
            'email' => $data['email'] ?? null,
            'password' => Hash::make($data['pin']),
            'status' => 'active',
        ]);

        $customer->assignRole('customer');

        return response()->json([
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
            ],
        ], 201);
    }

    public function storeOrder(StoreCheckoutOrderRequest $request): JsonResponse
    {
        $data = $request->validated();

        $customer = User::role('customer')
            ->where('id', $data['customer_id'])
            ->first();

        if (! $customer) {
            return response()->json(['message' => 'Cliente no encontrado.'], 422);
        }

        if ($customer->status !== 'active') {
            return response()->json([
                'message' => 'Tu cuenta se encuentra desactivada y no puedes realizar pedidos por el momento. Contáctanos para recibir asistencia y continuar con tu pedido.',
            ], 403);
        }

        if (! Hash::check($data['pin'], $customer->password)) {
            return response()->json([
                'message' => 'No fue posible verificar tu identidad. Intenta de nuevo.',
                'errors' => ['pin' => ['PIN incorrecto.']],
            ], 422);
        }

        $coupon = null;
        if (! empty($data['coupon_code'])) {
            $coupon = Coupon::where('code', $data['coupon_code'])->first();
            if (! $coupon || ! $coupon->isValid()) {
                return response()->json([
                    'message' => 'El cupón ingresado no es válido.',
                    'errors' => ['coupon_code' => ['El cupón no es válido o ha expirado.']],
                ], 422);
            }
        }

        $order = Order::create([
            'customer_id' => $customer->id,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $customer->phone,
            'customer_email' => $data['customer_email'] ?? $customer->email,
            'fulfillment_type' => FulfillmentType::Delivery,
            'order_type' => OrderType::Retail,
            'status' => 'pending',
            'payment_status' => 'pending',
            'total' => 0,
            'discount_amount' => 0,
        ]);

        $itemsSubtotal = 0;

        foreach ($data['items'] as $rawItem) {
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

        return response()->json(['order' => ['id' => $order->id]], 201);
    }
}
