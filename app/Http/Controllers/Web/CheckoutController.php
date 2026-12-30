<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreCheckoutCustomerRequest;
use App\Models\User;
use App\Rules\TurnstileRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
            ->where('status', 'active')
            ->first();

        if (! $user) {
            return response()->json(['found' => false]);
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
}
