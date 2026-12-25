<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Propaganistas\LaravelPhone\PhoneNumber;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'sort_by', 'sort_dir']);

        $sortBy = in_array($filters['sort_by'] ?? '', ['name', 'created_at']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = Customer::withCount('orders')
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where(fn ($inner) => $inner->where('name', 'ilike', "%{$s}%")
                ->orWhere('phone', 'ilike', "%{$s}%")
                ->orWhere('email', 'ilike', "%{$s}%")
            ))
            ->when($filters['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'desc');

        $stats = [
            'total' => Customer::count(),
            'active' => Customer::where('status', 'active')->count(),
            'blocked' => Customer::where('status', 'blocked')->count(),
        ];

        return Inertia::render('customers/Index', [
            'customers' => CustomerResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function store(CustomerRequest $request): RedirectResponse
    {
        if (! $request->user()->can('customers.create')) {
            return back()->with('error', 'No tienes permiso para crear clientes.');
        }

        Customer::create($this->normalizePhone($request->validated()));

        return redirect()->back();
    }

    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        if (! $request->user()->can('customers.update')) {
            return back()->with('error', 'No tienes permiso para editar clientes.');
        }

        $customer->update($this->normalizePhone($request->validated()));

        return redirect()->back();
    }

    public function updateStatus(Customer $customer, Request $request): RedirectResponse
    {
        if (! $request->user()?->can('customers.update')) {
            return back()->with('error', 'No tienes permiso para editar clientes.');
        }

        $customer->update(['status' => $request->input('status')]);

        return redirect()->back();
    }

    public function destroy(Customer $customer, Request $request): RedirectResponse
    {
        if (! $request->user()->can('customers.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar clientes.');
        }

        $customer->delete();

        return redirect()->back();
    }

    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q', '');

        if (strlen($q) < 4) {
            return response()->json([]);
        }

        return response()->json(
            Customer::where('status', 'active')
                ->where(fn ($inner) => $inner->where('name', 'ilike', "%{$q}%")
                    ->orWhere('email', 'ilike', "%{$q}%")
                    ->orWhere('phone', 'ilike', "%{$q}%"))
                ->select('id', 'name', 'phone', 'email', 'bg_color')
                ->orderBy('name')
                ->limit(10)
                ->get()
        );
    }

    private function normalizePhone(array $data): array
    {
        $data['phone'] = (new PhoneNumber($data['phone']))->formatE164();

        return $data;
    }
}
