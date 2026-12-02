# Integrasi Eksternal

Status: **berlaku sejak S2.8 (2026-12-02).** Semua integrasi lewat interface; driver nyata belum dibuat, sehingga setiap lingkungan memakai FakeDriver.

Sumber: `docs/decisions.md` (Integrasi eksternal, GenieACS), `docs/scope.md` (aturan MUST), `docs/_sumber/arsitektur.md` (Integrasi sistem: API MikroTik RouterOS, TR-069 lewat GenieACS, Payment Gateway Midtrans/Xendit/Tripay dengan webhook, WhatsApp API resmi dan Email). Keputusan INT-A sampai INT-G di PROGRESS.md.

## 1. Letak dan aturan umum

| Interface | Modul | Namespace | Fake |
|---|---|---|---|
| `RouterDriver` | Network | `App\Modules\Network\Integrations` | `FakeRouterDriver` |
| `AcsDriver` | Device | `App\Modules\Device\Integrations` | `FakeAcsDriver` |
| `MessageDriver` | Helpdesk | `App\Modules\Helpdesk\Integrations` | `FakeMessageDriver` |
| `PaymentGateway` | Billing | `App\Modules\Billing\Integrations` | `FakePaymentGateway` |

- Interface, DTO, dan driver milik modulnya (INT-A). Modul lain tidak memanggil driver langsung; mereka memakai `Services` modul pemilik (Deptrac menolak selain itu). Contoh: isolir dari Billing memanggil servis Network, bukan `RouterDriver`.
- Kerangka bersama ada di `app/Shared/Integrations`: hierarki galat, `FakeBehaviour`, `RecordedCall`, `DriverResolver`.
- DTO bersifat `readonly` dan memvalidasi isinya sendiri (`InvalidArgumentException`), sehingga driver selalu menerima nilai bersih. Kata sandi ditandai `#[SensitiveParameter]` dan disembunyikan dari dump.
- Uang selalu string desimal dua angka di belakang koma (`'150000.00'`), sama dengan kolom `decimal(15,2)`. Tidak ada `float`. Lihat `Billing\Integrations\Money`.
- Waktu memakai `DateTimeImmutable`.
- Kredensial Payment Gateway dan WhatsApp tidak ada di interface (INT-C). Sumbernya (per tenant atau global) diputuskan bersama driver nyata, lihat pertanyaan I1.

## 2. Galat

Setiap method boleh melempar turunan `App\Shared\Integrations\IntegrationException`. Driver nyata wajib menerjemahkan galat pustakanya ke salah satu dari tiga kelas ini; pemanggil tidak boleh bergantung pada galat pustaka.

| Kelas | Arti | Boleh diulang? |
|---|---|---|
| `ConnectionFailedException` | Sistem luar tidak bisa dihubungi (jaringan, DNS, port ditolak) | Ya, nanti |
| `TimeoutException` | Tidak ada jawaban tepat waktu; operasi mungkin sudah atau belum berlaku | Hanya untuk operasi yang dinyatakan idempoten |
| `RejectedException` | Sistem luar menjawab dan menolak (kredensial salah, perangkat tidak dikenal, penerima ditolak, tanda tangan salah) | Tidak; hasilnya akan sama |

## 3. Kontrak

### RouterDriver (API MikroTik RouterOS, KAK Modul 2)

Setiap method menerima `RouterConnection` (host, port, user, password dari baris `routers`); driver tidak menyimpan keadaan per router. Semua method bisa melempar `ConnectionFailedException`, `TimeoutException`, atau `RejectedException` (login ditolak).

| Method | Hasil | Aturan |
|---|---|---|
| `testConnection(RouterConnection)` | `ConnectionResult` (identity, version, latencyMilliseconds) | identity dan version tidak kosong |
| `fetchResources(RouterConnection)` | `RouterResources` (cpuLoadPercent, totalMemoryBytes, freeMemoryBytes, uptimeSeconds, boardName, version) | CPU 0–100; memori bebas ≤ total |
| `listProfiles(RouterConnection)` | `list<PppProfile>` (mikrotikId, name, localAddress, remoteAddress, rateLimit) | Membaca dari router untuk disinkronkan ke `router_profiles`; `mikrotikId` unik |
| `listIpPools(RouterConnection)` | `list<IpPool>` (mikrotikId, name, ranges, nextPool) | Untuk `ip_pools`; `mikrotikId` unik |
| `setQueue(RouterConnection, QueueRule)` | — | Buat atau perbarui simple queue bernama sama. **Idempoten**: aturan yang sama dua kali tetap satu queue. `QueueRule.maxLimit` berbentuk `upload/download`, mis. `20M/20M` |
| `disconnectSession(RouterConnection, username)` | `bool` | `true` bila ada sesi yang diputus, `false` bila tidak ada. **Idempoten**: panggilan kedua `false` |

Penyimpanan hasil sinkron ke tabel dikerjakan modul Network di sesinya, bukan oleh driver.

### AcsDriver (TR-069 lewat GenieACS, KAK Modul 5)

Satu server GenieACS melayani semua tenant (`acs_devices.genieacs_id` unik global). ID perangkat adalah `_id` GenieACS. ID yang tidak dikenal melempar `RejectedException`.

| Method | Hasil | Aturan |
|---|---|---|
| `listDevices()` | `list<AcsDevice>` (id, serialNumber, vendor, productClass, softwareVersion, macAddress, lastInformAt) | ID unik |
| `deviceStatus(deviceId)` | `DeviceStatus` (deviceId, online, lastInformAt, ssid, uptimeSeconds) | Dasar status online/offline (`acs_devices.last_inform_at`) |
| `setWifi(deviceId, WifiSettings)` | `AcsTask` (id, deviceId, status) | SSID 1–32 karakter, password 8–63. Perangkat online: `Done` dan `deviceStatus` langsung menampilkan SSID baru. Perangkat offline: `Queued`, berlaku saat inform berikutnya |
| `reboot(deviceId)` | `AcsTask` | Aturan kirim sama dengan `setWifi` |

Izin di aplikasi: `device.ont.configure` untuk `setWifi`, `device.ont.reboot` untuk `reboot` (docs/rbac.md); diperiksa oleh pemanggil, bukan driver.

### MessageDriver (WhatsApp API resmi dan Email, KAK Modul 7)

| Method | Hasil | Aturan |
|---|---|---|
| `send(OutgoingMessage)` | `MessageReceipt` (providerMessageId, channel, recipient, acceptedAt) | Satu pesan ke satu penerima. `providerMessageId` unik per pengiriman. Penerima yang ditolak penyedia: `RejectedException`. **Tidak idempoten**: mengulang setelah `TimeoutException` bisa mengirim dua kali, jadi antrean yang memutuskan |

- `OutgoingMessage::whatsApp(nomor, isi)` menormalkan nomor ke bentuk internasional tanpa `+` (`0812…` → `62812…`). `OutgoingMessage::email(alamat, subjek, isi)` mewajibkan subjek.
- `MessageChannel` (`whatsapp`, `email`) sama dengan nilai `notification_logs.channel`.
- Batching dan jeda bertingkat GAMAS (docs/scope.md) tugas Queue Worker, bukan driver.

### PaymentGateway (Midtrans/Xendit/Tripay, KAK Modul 6)

| Method | Hasil | Aturan |
|---|---|---|
| `name()` | `string` | Nilai `payments.gateway` (INT-G) |
| `createCharge(ChargeRequest)` | `Charge` (gateway, reference, invoiceNumber, amount, paymentUrl, expiresAt) | **Idempoten per nomor invoice**: invoice yang sama mengembalikan tagihan yang sama, sehingga retry setelah timeout tidak membuat dua tagihan. Invoice sama dengan nominal berbeda: `RejectedException` |
| `verifyWebhookSignature(payload, headers)` | `bool` | `payload` adalah body mentah. Nama header tidak peka huruf besar/kecil. Header hilang berarti `false` |
| `parseWebhook(payload, headers)` | `PaymentNotification` (gateway, reference, invoiceNumber, status, amount, paidAt) | Tanda tangan salah atau isi tak terbaca: `RejectedException` (INT-B). `(gateway, reference)` cocok dengan indeks unik `payments`, sehingga webhook ganda tercatat sekali |

`PaymentStatus`: `pending`, `paid`, `expired`, `failed`.

## 4. FakeDriver

Semua Fake memakai trait `FakeBehaviour`:

| Method | Fungsi |
|---|---|
| `calls(?method)` | Daftar `RecordedCall` (method, arguments, calledAt) |
| `assertCalled(method, ?filter, ?times)`, `assertNotCalled(method)` | Asersi PHPUnit untuk tes |
| `failNext(method, ?exception)` | Panggilan berikutnya ke method itu gagal sekali (bawaan `TimeoutException`) |
| `failAlways(?exception)`, `recover()` | Semua panggilan gagal (bawaan `ConnectionFailedException`) sampai `recover()` |
| `slowDown(ms)` | Setiap panggilan menunggu sungguhan (`usleep`) sebelum menjawab (INT-E) |
| `resetCalls()` | Mengosongkan rekaman |

Perilaku per Fake:

| Fake | Keadaan awal | Pengatur untuk tes |
|---|---|---|
| `FakeRouterDriver` | Router mana pun menjawab dengan data contoh (2 profil HF, 2 pool), agar layar pengembangan jalan tanpa MikroTik | `markUnreachable(host)`, `requirePassword(host, password)`, `withProfiles()`, `withIpPools()`, `withActiveSession(host, username)`, `queuesOn(host)` |
| `FakeAcsDriver` | Tanpa perangkat | `addDevice(AcsDevice, online, ssid)`, `comeOnline(id)` (menjalankan task antre), `queuedTasks(id)` |
| `FakeMessageDriver` | Menerima semua penerima | `rejectRecipient(recipient)`, `sent(?channel)`, `sentTo(recipient)` |
| `FakePaymentGateway` | Tanpa tagihan; webhook JSON bertanda tangan HMAC-SHA256 di header `X-Fake-Signature` | `charges()`, `webhookFor(Charge, PaymentStatus)` |

Fake diikat sebagai *scoped singleton*: dalam satu request, job, atau tes, `app(RouterDriver::class)` selalu instance yang sama, sehingga tes bisa memeriksa panggilannya setelah kode aplikasi berjalan.

## 5. Konfigurasi

`config/integrations.php` membaca satu variabel per integrasi (INT-D):

```dotenv
INTEGRATION_ROUTER_DRIVER=fake
INTEGRATION_ACS_DRIVER=fake
INTEGRATION_MESSAGE_DRIVER=fake
INTEGRATION_PAYMENT_DRIVER=fake
```

- Bawaan `fake` di semua lingkungan. `phpunit.xml` memaksa `fake` untuk tes, apa pun isi `.env`.
- Nama driver yang tidak dikenal gagal saat interface pertama kali diminta, dengan pesan yang menyebut pilihan yang ada.
- Pengikatan ada di `register()` provider modul pemilik lewat `DriverResolver::make($app, 'router', ['fake' => FakeRouterDriver::class])`.

## 6. Contract test

Satu kelas abstrak per interface di `tests/Feature/Integrations/Contracts/` (`RouterDriverContract`, `AcsDriverContract`, `MessageDriverContract`, `PaymentGatewayContract`) memuat perilaku wajib di bagian 3. Kelas turunan menyediakan driver dan data uji lewat method abstrak (hook), mis. `reachableRouter()`, `onlineDeviceId()`, `signedWebhook()`.

Turunan untuk Fake ada di `tests/Feature/Integrations/Fake/` dan berjalan di setiap `php artisan test`. Perilaku khusus Fake (rekaman, gagal, lambat) diuji terpisah di `FakeBehaviourTest`, validasi DTO di `DtoValidationTest`.

## 7. Menambah driver nyata

1. Buat kelas di namespace `Integrations` modul pemilik, mis. `MikrotikRouterDriver implements RouterDriver`. Terjemahkan galat pustaka ke tiga kelas di bagian 2.
2. Daftarkan namanya di provider modul: `['fake' => FakeRouterDriver::class, 'mikrotik' => MikrotikRouterDriver::class]`.
3. Tambah turunan kontrak, mis. `tests/Feature/Integrations/Real/MikrotikRouterDriverContractTest extends RouterDriverContract`, yang mengisi hook dari variabel lingkungan uji (router lab, GenieACS uji, sandbox gateway) dan memanggil `markTestSkipped()` bila variabel itu kosong. Tes ini tidak boleh mengubah perangkat produksi.
4. Pilih driver per lingkungan lewat `.env`, mis. `INTEGRATION_ROUTER_DRIVER=mikrotik`.
5. Bila kontrak perlu diubah, ubah dokumen ini, kelas kontrak, dan semua driver bersama-sama.
