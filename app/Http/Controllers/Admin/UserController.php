<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Show every account with role and activity counts.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim($request->string('q')->toString());
        $role = $request->string('role')->toString();

        if (! in_array($role, array_map(fn (UserRole $case): string => $case->value, UserRole::cases()), true)) {
            $role = '';
        }

        $users = User::query()
            ->with('partner')
            ->withCount(['deposits', 'wasteItems', 'redemptions'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'roleCounts' => User::query()
                ->selectRaw('role, count(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role'),
            'totalCount' => User::query()->count(),
        ]);
    }

    /**
     * Show the form for creating an account.
     */
    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Store a new account with the chosen role.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'password' => $validated['password'],
        ]);

        $user->forceFill([
            'role' => UserRole::from($validated['role']),
            'point_balance' => 0,
            'email_verified_at' => now(),
        ])->save();

        ActivityLog::record('user.created', $user, [
            'email' => $user->email,
            'role' => $user->role->value,
        ], $request->user());

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Akun {$user->name} berhasil dibuat.");
    }

    /**
     * Change the role of an existing account.
     */
    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $newRole = UserRole::from($request->validated('role'));

        if ($user->is($request->user()) && $newRole !== UserRole::Admin) {
            return back()->with('error', 'Kamu tidak bisa menurunkan peran akunmu sendiri.');
        }

        if ($user->isAdmin() && $newRole !== UserRole::Admin
            && User::query()->where('role', UserRole::Admin)->count() <= 1) {
            return back()->with('error', 'Platform harus memiliki minimal satu admin.');
        }

        $previousRole = $user->role;
        $partner = $user->partner;

        $user->forceFill(['role' => $newRole])->save();

        if ($partner !== null && $newRole !== UserRole::Partner) {
            $partner->update(['is_active' => false]);

            ActivityLog::record('partner.deactivated', $partner, [
                'reason' => 'partner_role_removed',
                'user_id' => $user->id,
            ], $request->user());
        }

        ActivityLog::record('user.role_changed', $user, [
            'from' => $previousRole->value,
            'to' => $newRole->value,
        ], $request->user());

        $message = "Peran {$user->name} diubah dari {$previousRole->label()} menjadi {$newRole->label()}.";

        if ($partner !== null && $newRole !== UserRole::Partner) {
            $message .= " Lokasi {$partner->location_name} otomatis dinonaktifkan agar tidak muncul di direktori.";
        }

        return back()->with('status', $message);
    }
}
