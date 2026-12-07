<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Propaganistas\LaravelPhone\PhoneNumber;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);

        $query = Customer::query()
            ->when($filters['search'] ?? '', fn ($q, $s) =>
                $q->where(fn ($inner) =>
                    $inner->where('name', 'like', "%{$s}%")
                          ->orWhere('phone', 'like', "%{$s}%")
                          ->orWhere('email', 'like', "%{$s}%")
                )
            )
            ->when($filters['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->orderBy('name');

        $stats = [
            'total'   => Customer::count(),
            'active'  => Customer::where('status', 'active')->count(),
            'blocked' => Customer::where('status', 'blocked')->count(),
        ];

        return Inertia::render('customers/Index', [
            'customers' => CustomerResource::collection($query->paginate(15)),
            'filters'   => $filters,
            'stats'     => $stats,
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        Customer::create($this->normalizePhone($request->validated()));

        return redirect()->route('customers.index');
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->normalizePhone($request->validated()));

        return redirect()->route('customers.index');
    }

    private function normalizePhone(array $data): array
    {
        $data['phone'] = PhoneNumber::make($data['phone'])->formatE164();

        return $data;
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index');
    }
}
