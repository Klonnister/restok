<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Propaganistas\LaravelPhone\PhoneNumber;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'sort_by', 'sort_dir', 'date_from', 'date_to']);

        $sortBy = in_array($filters['sort_by'] ?? '', ['name', 'created_at', 'orders_count']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query = User::role('customer')
            ->withCount(['orders' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where(fn ($inner) => $inner->where('name', 'ilike', "%{$s}%")
                ->orWhere('phone', 'ilike', "%{$s}%")
                ->orWhere('email', 'ilike', "%{$s}%")
            ))
            ->when($filters['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->when($filters['date_from'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'desc');

        $counts = User::role('customer')
            ->selectRaw('status, count(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $stats = [
            'total' => $counts->sum(),
            'active' => (int) ($counts['active'] ?? 0),
            'blocked' => (int) ($counts['blocked'] ?? 0),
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

        $data = $this->normalizePhone($request->validated());
        $data['password'] = Hash::make($data['password']);

        $customer = User::create($data);
        $customer->assignRole('customer');

        return redirect()->back();
    }

    public function update(CustomerRequest $request, User $customer): RedirectResponse
    {
        if (! $request->user()->can('customers.update')) {
            return back()->with('error', 'No tienes permiso para editar clientes.');
        }

        $data = $this->normalizePhone($request->validated());

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $customer->update($data);

        return redirect()->back();
    }

    public function updateStatus(User $customer, Request $request): RedirectResponse
    {
        if (! $request->user()?->can('customers.update')) {
            return back()->with('error', 'No tienes permiso para editar clientes.');
        }

        $customer->update(['status' => $request->input('status')]);

        return redirect()->back();
    }

    public function destroy(User $customer, Request $request): RedirectResponse
    {
        if (! $request->user()->can('customers.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar clientes.');
        }

        $customer->orders()->delete();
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
            User::role('customer')
                ->where('status', 'active')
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
