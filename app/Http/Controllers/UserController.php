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
        $filters = $request->only(['search', 'status', 'role']);

        $query = User::with('roles')
            ->when($filters['search'] ?? '', fn ($q, $s) => $q->where(fn ($inner) => $inner->where('name', 'like', "%{$s}%")
                ->orWhere('email', 'like', "%{$s}%")
            )
            )
            ->when($filters['status'] ?? '', fn ($q, $s) => $q->where('status', $s))
            ->when($filters['role'] ?? '', fn ($q, $s) => $q->role($s))
            ->orderBy('name');

        $stats = [
            'total' => User::count(),
            'pending' => User::where('status', 'pending')->count(),
            'active' => User::where('status', 'active')->count(),
            'blocked' => User::where('status', 'blocked')->count(),
        ];

        return Inertia::render('users/Index', [
            'users' => UserResource::collection($query->paginate(15)),
            'filters' => $filters,
            'stats' => $stats,
            'roles' => Role::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        if (! $request->user()->can('usuarios.create')) {
            return back()->with('error', 'No tienes permiso para crear usuarios.');
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        $user->syncRoles($request->role);

        return redirect()->route('users.index');
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        if (! $request->user()->can('usuarios.update')) {
            return back()->with('error', 'No tienes permiso para editar usuarios.');
        }

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'status' => $request->status,
            'notes' => $request->notes,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
        $user->syncRoles($request->role);

        return redirect()->route('users.index');
    }

    public function destroy(User $user, Request $request): RedirectResponse
    {
        if (! $request->user()->can('usuarios.delete')) {
            return back()->with('error', 'No tienes permiso para eliminar usuarios.');
        }

        $user->delete();

        return redirect()->route('users.index');
    }
}
