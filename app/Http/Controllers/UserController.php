<?php

// app/Http/Controllers/UserController.php
namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    private const ALL_ROLES = ['superadmin', 'admin_unit', 'staff', 'reviewer', 'kaprodi', 'dosen', 'tata_usaha', 'himpunan'];
    private const UNITLESS_ROLES = ['superadmin', 'reviewer'];

    private function allowedRoles(User $actor): array
    {
        return $actor->can('user.manage') ? self::ALL_ROLES : ['staff'];
    }

    private function rules(Request $request, ?User $target = null): array
    {
        return [
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target?->id)],
            'password' => [$target ? 'nullable' : 'required', 'string', 'min:8'],
            'role' => ['required', Rule::in($this->allowedRoles($request->user()))],
            'unit_id' => ['nullable', 'exists:units,id'],
        ];
    }

    private function resolveUnitId(array $data, User $actor): ?int
    {
        // Admin unit: selalu terkunci ke unitnya
        if (! $actor->can('user.manage')) {
            return $actor->unit_id;
        }

        if (in_array($data['role'], self::UNITLESS_ROLES, true)) {
            return $data['unit_id'] ?? null;
        }

        if (empty($data['unit_id'])) {
            throw ValidationException::withMessages(['unit_id' => 'Unit wajib dipilih untuk role ini.']);
        }

        return (int) $data['unit_id'];
    }

    public function index(Request $request)
    {
        $actor = $request->user();
        $isSuper = $actor->can('user.manage');

        $users = User::with(['unit', 'roles'])
            ->when(! $isSuper, fn ($q) => $q->where('unit_id', $actor->unit_id))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) =>
                $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'units' => $isSuper ? Unit::orderBy('name')->get() : collect(),
            'roles' => $this->allowedRoles($actor),
            'isSuper' => $isSuper,
        ]);
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $data = $request->validate($this->rules($request));
        $unitId = $this->resolveUnitId($data, $actor);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'unit_id' => $unitId,
            'is_active' => true,
        ]);
        $user->assignRole($data['role']);

        return back()->with('success', 'User dibuat.');
    }

    public function update(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->canManageUser($user), 403);

        $data = $request->validate($this->rules($request, $user));

        if ($user->is($actor) && $data['role'] !== $user->getRoleNames()->first()) {
            return back()->with('error', 'Tidak bisa mengubah role akun sendiri.');
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->unit_id = $this->resolveUnitId($data, $actor);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
        $user->syncRoles([$data['role']]);

        return back()->with('success', 'User diperbarui.');
    }

    public function toggle(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->canManageUser($user), 403);

        if ($user->is($actor)) {
            return back()->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'User diaktifkan.' : 'User dinonaktifkan.');
    }
}
