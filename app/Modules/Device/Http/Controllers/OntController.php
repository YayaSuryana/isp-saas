<?php

namespace App\Modules\Device\Http\Controllers;

use App\Modules\Customer\Services\CustomerDirectory;
use App\Modules\Device\Http\Requests\WifiRequest;
use App\Modules\Device\Integrations\AcsDriver;
use App\Modules\Device\Integrations\AcsTask;
use App\Modules\Device\Integrations\AcsTaskStatus;
use App\Modules\Device\Integrations\DeviceStatus;
use App\Modules\Device\Jobs\SyncAcsDevices;
use App\Modules\Device\Models\AcsDevice;
use App\Modules\Device\Services\OntActions;
use App\Shared\Integrations\IntegrationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Devices menu (UI Perangkat ONT): ONTs from acs_devices, live status from
 * AcsDriver, Wi-Fi change and reboot through OntActions (audited). A user
 * bound to a branch sees only ONTs of customers in that branch.
 */
class OntController
{
    public function __construct(private CustomerDirectory $customers) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $state = in_array($request->query('status'), ['online', 'offline'], true) ? $request->query('status') : null;

        $devices = $this->visible()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereLike('serial_number', "%{$search}%")
                ->orWhereRaw('mac_address::text ilike ?', ['%'.mb_strtolower(str_replace('-', ':', $search)).'%'])
                ->orWhereIn('customer_id', $this->customers->idsMatching($search))))
            ->when($state === 'online', fn (Builder $query) => $query->where('last_inform_at', '>=', AcsDevice::onlineSince()))
            ->when($state === 'offline', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereNull('last_inform_at')->orWhere('last_inform_at', '<', AcsDevice::onlineSince())))
            ->orderByDesc('last_inform_at')
            ->orderBy('serial_number')
            ->paginate(20)
            ->withQueryString();

        $total = $this->visible()->count();
        $online = $this->visible()->where('last_inform_at', '>=', AcsDevice::onlineSince())->count();

        return view('device::devices.index', [
            'devices' => $devices,
            'customers' => $this->customers->summaries($devices->getCollection()->pluck('customer_id')->all()),
            'usernames' => $this->customers->serviceUsernames($devices->getCollection()->pluck('internet_service_id')->filter()->values()->all()),
            'stats' => ['total' => $total, 'online' => $online, 'offline' => $total - $online],
            'search' => $search,
            'state' => $state,
        ]);
    }

    public function show(AcsDevice $acsDevice, AcsDriver $driver): View
    {
        $customer = $this->customerOf($acsDevice);
        $status = null;
        $statusError = null;

        try {
            $status = $driver->deviceStatus($acsDevice->genieacs_id);
        } catch (IntegrationException $exception) {
            $statusError = $exception->getMessage();
        }

        return view('device::devices.show', [
            'device' => $acsDevice,
            'customer' => $customer,
            'username' => $acsDevice->internet_service_id ? ($this->customers->serviceUsernames([$acsDevice->internet_service_id])[$acsDevice->internet_service_id] ?? null) : null,
            'status' => $status,
            'statusError' => $statusError,
            'online' => $status instanceof DeviceStatus ? $status->online : $acsDevice->isOnline(),
            'lastInformAt' => $status?->lastInformAt ?? $acsDevice->last_inform_at,
        ]);
    }

    public function wifi(WifiRequest $request, AcsDevice $acsDevice, OntActions $actions): RedirectResponse
    {
        $this->customerOf($acsDevice);
        $ssid = (string) $request->validated('ssid');

        try {
            $task = $actions->setWifi($acsDevice->id, $ssid, (string) $request->validated('password'));
        } catch (IntegrationException $exception) {
            return back()->withErrors(['ont' => 'Wi-Fi tidak diubah: '.$exception->getMessage()]);
        }

        return back()->with('status', $this->taskMessage($task, "SSID {$ssid} dan password Wi-Fi baru diterapkan di {$acsDevice->serial_number}.", 'Perubahan Wi-Fi'));
    }

    public function reboot(AcsDevice $acsDevice, OntActions $actions): RedirectResponse
    {
        $this->customerOf($acsDevice);

        try {
            $task = $actions->reboot($acsDevice->id);
        } catch (IntegrationException $exception) {
            return back()->withErrors(['ont' => 'Reboot tidak dikirim: '.$exception->getMessage()]);
        }

        return back()->with('status', $this->taskMessage($task, "{$acsDevice->serial_number} sedang di-reboot; koneksi pelanggan putus 1–3 menit.", 'Reboot'));
    }

    public function sync(): RedirectResponse
    {
        SyncAcsDevices::dispatch();

        return back()->with('status', 'Sinkron dari GenieACS dijadwalkan. Daftar diperbarui setelah antrean menjalankannya.');
    }

    private function taskMessage(AcsTask $task, string $done, string $action): string
    {
        return $task->status === AcsTaskStatus::Done
            ? $done
            : "{$action} diantre: perangkat tidak menjawab sekarang. GenieACS menerapkannya saat perangkat terhubung lagi.";
    }

    /**
     * ONTs of the tenant, limited to the customers the user may see.
     *
     * @return Builder<AcsDevice>
     */
    private function visible(): Builder
    {
        $visibleIds = $this->customers->visibleIds();

        return AcsDevice::query()->when($visibleIds !== null, fn (Builder $query) => $query->whereIn('customer_id', $visibleIds));
    }

    /**
     * @return array{name: string, code: string}
     */
    private function customerOf(AcsDevice $device): array
    {
        return $this->customers->summaries([$device->customer_id])[$device->customer_id] ?? abort(404);
    }
}
