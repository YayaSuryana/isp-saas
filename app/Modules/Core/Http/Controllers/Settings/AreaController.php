<?php

namespace App\Modules\Core\Http\Controllers\Settings;

use App\Modules\Core\Http\Requests\AreaRequest;
use App\Modules\Core\Models\Area;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditTrail;
use App\Shared\Tenancy\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Areas form a tree through parent_id within one branch. BelongsToBranch
 * already limits a branch user to the areas of their branch.
 */
class AreaController
{
    public function __construct(private AuditTrail $audit) {}

    public function index(Request $request): View
    {
        $branches = $this->branchOptions();
        $branchId = $request->integer('branch') ?: null;

        $areas = Area::query()
            ->with('branch')
            ->withCount('children')
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        return view('core::settings.areas.index', [
            'rows' => $this->flattenTree($areas),
            'branches' => $branches,
            'branchId' => $branchId,
        ]);
    }

    public function create(Request $request): View
    {
        $area = new Area(['is_active' => true, 'branch_id' => $request->integer('branch') ?: null]);

        return view('core::settings.areas.form', $this->formData($area));
    }

    public function store(AreaRequest $request): RedirectResponse
    {
        $area = Area::query()->create($request->validated());
        $this->audit->created($area);

        return redirect()->route('settings.areas.index')->with('status', "{$area->name} dibuat.");
    }

    public function edit(Area $area): View
    {
        return view('core::settings.areas.form', $this->formData($area));
    }

    public function update(AreaRequest $request, Area $area): RedirectResponse
    {
        $this->audit->saveChanges($area, $request->validated());

        return redirect()->route('settings.areas.index')->with('status', "{$area->name} diperbarui.");
    }

    public function destroy(Area $area): RedirectResponse
    {
        if ($area->children()->exists() || User::query()->where('area_id', $area->getKey())->exists()) {
            return back()->withErrors(['delete' => "{$area->name} masih punya sub-area atau pengguna. Pindahkan atau hapus dulu."]);
        }

        $area->delete();
        $this->audit->deleted($area);

        return redirect()->route('settings.areas.index')->with('status', "{$area->name} dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Area $area): array
    {
        $parents = Area::query()
            ->with('branch')
            ->when($area->exists, fn ($query) => $query->whereKeyNot($area->getKey()))
            ->orderBy('name')
            ->get();

        return [
            'area' => $area,
            'branches' => $this->branchOptions(),
            'parentRows' => $this->flattenTree($parents),
        ];
    }

    /**
     * @return Collection<int, Branch>
     */
    private function branchOptions(): Collection
    {
        $branchContext = app(BranchContext::class);

        return Branch::query()
            ->when($branchContext->has(), fn ($query) => $query->whereKey($branchContext->id()))
            ->orderBy('name')
            ->get();
    }

    /**
     * Orders areas parent first, children below, with their depth. An area
     * whose parent is not in the list is shown at the top level.
     *
     * @param  Collection<int, Area>  $areas
     * @return list<array{area: Area, depth: int}>
     */
    private function flattenTree(Collection $areas): array
    {
        $ids = $areas->modelKeys();
        $byParent = $areas->groupBy(fn (Area $area) => in_array($area->parent_id, $ids, true) ? $area->parent_id : 0);
        $rows = [];

        $walk = function (int $parentId, int $depth) use (&$walk, &$rows, $byParent): void {
            foreach ($byParent->get($parentId, []) as $area) {
                $rows[] = ['area' => $area, 'depth' => $depth];
                $walk($area->getKey(), $depth + 1);
            }
        };

        $walk(0, 0);

        return $rows;
    }
}
