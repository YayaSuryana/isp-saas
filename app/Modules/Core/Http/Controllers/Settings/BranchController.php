<?php

namespace App\Modules\Core\Http\Controllers\Settings;

use App\Modules\Core\Http\Requests\BranchRequest;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditTrail;
use App\Shared\Tenancy\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BranchController
{
    public function __construct(private AuditTrail $audit) {}

    /**
     * A user tied to a branch only sees that branch (K6).
     */
    public function index(Request $request, BranchContext $branchContext): View
    {
        $search = trim((string) $request->query('q'));

        $branches = Branch::query()
            ->withCount(['areas', 'users'])
            ->when($branchContext->has(), fn ($query) => $query->whereKey($branchContext->id()))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('code', "%{$search}%")))
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('core::settings.branches.index', ['branches' => $branches, 'search' => $search]);
    }

    public function create(): View
    {
        return view('core::settings.branches.form', ['branch' => new Branch(['is_active' => true])]);
    }

    public function store(BranchRequest $request): RedirectResponse
    {
        $branch = DB::transaction(function () use ($request): Branch {
            $branch = Branch::query()->create($request->validated());
            $this->unsetOtherMainBranches($branch);
            $this->audit->created($branch);

            return $branch;
        });

        return redirect()->route('settings.branches.index')->with('status', "{$branch->name} dibuat.");
    }

    public function edit(Branch $branch): View
    {
        return view('core::settings.branches.form', ['branch' => $branch]);
    }

    public function update(BranchRequest $request, Branch $branch): RedirectResponse
    {
        DB::transaction(function () use ($request, $branch): void {
            $this->audit->saveChanges($branch, $request->validated());
            $this->unsetOtherMainBranches($branch);
        });

        return redirect()->route('settings.branches.index')->with('status', "{$branch->name} diperbarui.");
    }

    /**
     * Soft delete does not trigger the RESTRICT foreign keys, so a branch
     * still in use is refused here.
     */
    public function destroy(Branch $branch): RedirectResponse
    {
        if ($branch->areas()->exists() || User::query()->where('branch_id', $branch->getKey())->exists()) {
            return back()->withErrors(['delete' => "{$branch->name} masih punya area atau pengguna. Pindahkan atau hapus dulu."]);
        }

        $branch->delete();
        $this->audit->deleted($branch);

        return redirect()->route('settings.branches.index')->with('status', "{$branch->name} dihapus.");
    }

    /**
     * Only one main branch per tenant.
     */
    private function unsetOtherMainBranches(Branch $branch): void
    {
        if (! $branch->is_main) {
            return;
        }

        Branch::query()
            ->where('is_main', true)
            ->whereKeyNot($branch->getKey())
            ->get()
            ->each(fn (Branch $other) => $this->audit->saveChanges($other, ['is_main' => false]));
    }
}
