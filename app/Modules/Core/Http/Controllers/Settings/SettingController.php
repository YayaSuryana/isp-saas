<?php

namespace App\Modules\Core\Http\Controllers\Settings;

use App\Modules\Core\Http\Requests\SettingRequest;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Key-value settings of the active tenant, grouped by `group` (decision K5).
 * The table has no deleted_at, so delete is permanent (core.delete only).
 */
class SettingController
{
    public function __construct(private AuditTrail $audit) {}

    public function index(Request $request): View
    {
        $group = trim((string) $request->query('group'));

        $settings = Setting::query()
            ->when($group !== '', fn ($query) => $query->where('group', $group))
            ->orderBy('group')
            ->orderBy('key')
            ->paginate(50)
            ->withQueryString();

        return view('core::settings.values.index', [
            'settings' => $settings,
            'groups' => Setting::query()->distinct()->orderBy('group')->pluck('group'),
            'group' => $group,
        ]);
    }

    public function create(): View
    {
        return view('core::settings.values.form', ['setting' => new Setting(['type' => 'string'])]);
    }

    public function store(SettingRequest $request): RedirectResponse
    {
        $setting = Setting::query()->create($request->validated());
        $this->audit->created($setting);

        return redirect()->route('settings.values.index')->with('status', "Parameter {$setting->group}.{$setting->key} dibuat.");
    }

    public function edit(Setting $setting): View
    {
        return view('core::settings.values.form', ['setting' => $setting]);
    }

    public function update(SettingRequest $request, Setting $setting): RedirectResponse
    {
        $this->audit->saveChanges($setting, $request->validated());

        return redirect()->route('settings.values.index')->with('status', "Parameter {$setting->group}.{$setting->key} diperbarui.");
    }

    public function destroy(Setting $setting): RedirectResponse
    {
        $setting->delete();
        $this->audit->deleted($setting);

        return redirect()->route('settings.values.index')->with('status', "Parameter {$setting->group}.{$setting->key} dihapus.");
    }
}
