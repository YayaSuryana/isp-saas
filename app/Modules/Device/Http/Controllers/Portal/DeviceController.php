<?php

namespace App\Modules\Device\Http\Controllers\Portal;

use App\Modules\Customer\Services\PortalCustomer;
use App\Modules\Device\Http\Requests\WifiRequest;
use App\Modules\Device\Services\CustomerOnts;
use App\Shared\Integrations\IntegrationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Perangkat in the customer portal (customer-perangkat.png, ACS part): the
 * customer's ONTs, live status, Wi-Fi name and password, restart. Every
 * action goes through Device\Services\CustomerOnts and lands in the audit
 * trail; restart and Wi-Fi changes are rate limited (docs/rbac.md, Akses
 * Portal Pelanggan).
 */
class DeviceController
{
    public const REBOOT_LIMIT = 3;

    public const REBOOT_WINDOW = 30 * 60;

    public const WIFI_LIMIT = 5;

    public const WIFI_WINDOW = 60 * 60;

    public function __construct(
        private PortalCustomer $customer,
        private CustomerOnts $onts,
    ) {}

    public function index(): View
    {
        return view('device::portal.index', ['onts' => $this->onts->of($this->customer->id())]);
    }

    public function status(int $ont): RedirectResponse
    {
        try {
            $result = $this->onts->checkStatus($this->customer->id(), $ont);
        } catch (IntegrationException) {
            return $this->back()->withErrors(['portal' => 'Status perangkat belum bisa dibaca. Pastikan perangkat menyala, lalu coba lagi.']);
        }

        return $this->back()->with('status', 'Status perangkat diperbarui.')->with('checked', [$result->id => [
            'online' => $result->online,
            'lastInformAt' => $result->lastInformAt?->format(DATE_ATOM),
            'uptime' => $result->uptimeSeconds,
            'ssid' => $result->ssid,
        ]]);
    }

    public function wifi(WifiRequest $request, int $ont): RedirectResponse
    {
        $key = 'portal-wifi:'.$this->customer->id();

        if (RateLimiter::tooManyAttempts($key, self::WIFI_LIMIT)) {
            return $this->limited($key, 'Pengaturan Wi-Fi sudah diubah '.self::WIFI_LIMIT.' kali dalam satu jam.');
        }

        try {
            $done = $this->onts->setWifi($this->customer->id(), $ont, (string) $request->string('ssid'), (string) $request->string('password'));
        } catch (IntegrationException) {
            return $this->back()->withErrors(['portal' => 'Pengaturan Wi-Fi belum terkirim ke perangkat. Coba lagi beberapa saat lagi.']);
        }

        RateLimiter::hit($key, self::WIFI_WINDOW);

        return $this->back()->with('status', $done
            ? 'Wi-Fi diperbarui. Sambungkan ulang ponsel dan laptop dengan nama dan kata sandi baru.'
            : 'Perangkat sedang tidak terhubung. Pengaturan Wi-Fi diterapkan begitu perangkat menyala dan terhubung lagi.');
    }

    public function reboot(int $ont): RedirectResponse
    {
        $key = 'portal-reboot:'.$this->customer->id().':'.$ont;

        if (RateLimiter::tooManyAttempts($key, self::REBOOT_LIMIT)) {
            return $this->limited($key, 'Perangkat sudah di-restart '.self::REBOOT_LIMIT.' kali dalam 30 menit.');
        }

        try {
            $done = $this->onts->reboot($this->customer->id(), $ont);
        } catch (IntegrationException) {
            return $this->back()->withErrors(['portal' => 'Perintah restart belum terkirim. Coba lagi beberapa saat lagi.']);
        }

        RateLimiter::hit($key, self::REBOOT_WINDOW);

        return $this->back()->with('status', $done
            ? 'Perangkat sedang restart. Internet terputus sekitar 1 sampai 3 menit.'
            : 'Perangkat sedang tidak terhubung. Restart dijalankan begitu perangkat terhubung lagi.');
    }

    private function limited(string $key, string $message): RedirectResponse
    {
        $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

        return $this->back()->withErrors(['portal' => "{$message} Coba lagi dalam {$minutes} menit."]);
    }

    private function back(): RedirectResponse
    {
        return redirect()->route('portal.devices.index');
    }
}
