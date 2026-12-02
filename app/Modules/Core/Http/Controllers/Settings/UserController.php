<?php

namespace App\Modules\Core\Http\Controllers\Settings;

use App\Modules\Core\Http\Requests\UserRequest;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Role;
use App\Modules\Core\Models\User;
use App\Modules\Core\Rbac\RoleAssignment;
use App\Modules\Core\Services\AuditTrail;
use App\Shared\Tenancy\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Users of the active tenant. There is no delete: users table has no
 * deleted_at, so an account is deactivated instead (decision K4).
 */
class UserController
{
    public function __construct(private AuditTrail $audit, private RoleAssignment $roleAssignment) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->with(['roles', 'branch', 'area'])
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('email', "%{$search}%")))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('core::settings.users.index', ['users' => $users, 'search' => $search]);
    }

    public function create(Request $request): View
    {
        return view('core::settings.users.form', $this->formData($request, new User));
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->create([...$request->userAttributes(), 'status' => 'active', 'is_active' => true]);
            $roles = $this->roleAssignment->resolve($request->user(), $user, $request->roleIds());
            $user->syncRoles($roles);

            $this->audit->created($user, ['roles' => $roles->pluck('name')->all()]);

            return $user;
        });

        return redirect()->route('settings.users.index')->with('status', "Pengguna {$user->name} dibuat.");
    }

    public function edit(Request $request, User $user): View
    {
        return view('core::settings.users.form', $this->formData($request, $user));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $this->audit->saveChanges($user, $request->userAttributes());

            $before = $user->roles->pluck('name')->sort()->values()->all();
            $roles = $this->roleAssignment->resolve($request->user(), $user, $request->roleIds());
            $after = $roles->pluck('name')->sort()->values()->all();

            if ($before !== $after) {
                $user->syncRoles($roles);
                $this->audit->updated($user, ['roles' => $before], ['roles' => $after]);
            }
        });

        return redirect()->route('settings.users.index')->with('status', "Pengguna {$user->name} diperbarui.");
    }

    public function deactivate(User $user): RedirectResponse
    {
        $this->audit->saveChanges($user, ['is_active' => false]);

        return back()->with('status', "Pengguna {$user->name} dinonaktifkan. Sesinya berakhir pada permintaan berikutnya.");
    }

    public function activate(User $user): RedirectResponse
    {
        $this->audit->saveChanges($user, ['is_active' => true]);

        return back()->with('status', "Pengguna {$user->name} diaktifkan kembali.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, User $user): array
    {
        $branchContext = app(BranchContext::class);
        $assignable = $this->roleAssignment->assignableBy($request->user());
        $assignableIds = $assignable->modelKeys();

        return [
            'user' => $user,
            'branches' => Branch::query()
                ->when($branchContext->has(), fn ($query) => $query->whereKey($branchContext->id()))
                ->orderBy('name')
                ->get(),
            'areas' => Area::query()->with('branch')->orderBy('name')->get(),
            'branchLocked' => $branchContext->has(),
            'assignableRoles' => $assignable,
            'lockedRoles' => $user->exists
                ? $user->roles->reject(fn (Role $role): bool => in_array($role->getKey(), $assignableIds, true))->values()
                : collect(),
            'selectedRoleIds' => array_map('intval', (array) old('roles', $user->exists ? $user->roles->modelKeys() : [])),
        ];
    }
}
