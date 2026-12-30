<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'role', 'sort_by', 'sort_dir', 'date_from', 'date_to']);

        $allowedSort = ['name', 'email', 'status', 'created_at'];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSort) ? $filters['sort_by'] : 'created_at';
        $sortDir = in_array($filters['sort_dir'] ?? '', ['asc', 'desc']) ? $filters['sort_dir'] : 'desc';

        $query = User::with('roles')
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'customer'))
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where(fn ($inner) => $inner->where('name', 'ilike', "%{$s}%")
                ->orWhere('email', 'ilike', "%{$s}%")
                ->orWhere('phone', 'ilike', "%{$s}%")
            )
            )
            ->when($filters['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->when($filters['role'] ?? '', fn ($q, $s) => $q->role($s))
            ->when($filters['date_from'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['date_to'] ?? '', fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'desc');

        $baseStats = User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'customer'));

        $stats = [
            'total' => (clone $baseStats)->count(),
            'pending' => (clone $baseStats)->where('status', 'pending')->count(),
            'active' => (clone $baseStats)->where('status', 'active')->count(),
            'blocked' => (clone $baseStats)->where('status', 'blocked')->count(),
        ];

        return Inertia::render('users/Index', [
            'users' => UserResource::collection($query->paginate(12)),
            'filters' => $filters,
            'stats' => $stats,
            'roles' => Role::orderBy('name')->whereNotIn('name', ['dev', 'owner', 'customer'])->pluck('name'),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        if (! $request->user()->can('users.create')) {
            return back()->with('error', 'No tienes permiso para crear users.');
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        $user->syncRoles($request->role);

        if ($request->hasFile('avatar')) {
            $user->addMediaFromRequest('avatar')->toMediaCollection('avatar');
        }

        return redirect()->back();
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        if (! $request->user()->can('users.update')) {
            return back()->with('error', 'No tienes permiso para editar users.');
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'status' => $request->status,
            'notes' => $request->notes,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
        $user->syncRoles($request->role);

        if ($request->hasFile('avatar')) {
            $user->clearMediaCollection('avatar');
            $user->addMediaFromRequest('avatar')->toMediaCollection('avatar');
        } elseif ($request->boolean('remove_avatar')) {
            $user->clearMediaCollection('avatar');
        }

        return redirect()->back();
    }

    public function updateStatus(User $user, Request $request): RedirectResponse
    {
        if (! $request->user()->can('users.update')) {
            return back()->with('error', 'No tienes permiso para editar usuarios.');
        }

        $request->validate(['status' => ['required', 'in:pending,active,blocked']]);

        $user->update(['status' => $request->status]);

        return redirect()->back();
    }

    public function updateOrderNotifications(User $user, Request $request): RedirectResponse
    {
        if (! $request->user()->can('users.update')) {
            return back()->with('error', 'No tienes permiso para editar usuarios.');
        }

        $user->update(['receives_order_notifications' => ! $user->receives_order_notifications]);

        return redirect()->back();
    }

    public function destroy(User $user, Request $request): RedirectResponse
    {
        if (! $request->user()->can('users.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar users.');
        }

        $user->delete();

        return redirect()->back();
    }
}
