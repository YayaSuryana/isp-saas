# Integrasi Eksternal

Status: **berlaku sejak S2.8 (2026-12-02).** Semua integrasi lewat interface; driver nyata belum dibuat, sehingga setiap lingkungan memakai FakeDriver.

Sumber: `docs/decisions.md` (Integrasi eksternal, GenieACS), `docs/scope.md` (aturan MUST), `docs/_sumber/arsitektur.md` (Integrasi sistem: API MikroTik RouterOS, TR-069 lewat GenieACS, Payment Gateway Midtrans/Xendit/Tripay dengan webhook, WhatsApp API resmi dan Email). Keputusan INT-A sampai INT-G di PROGRESS.md.

## 1. Letak dan aturan umum

| Interface | Modul | Namespace | Fake |
|---|---|---|---|
| `RouterDriver` | Network | `App\Modules\Network\Integrations` | `FakeRouterDriver` |
| `AcsDriver` | Device | `App\Modules\Device\Integrations` | `FakeAcsDriver`; nyata: `GenieAcsDriver` (bagian 8) |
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
| `listDevices()` | `list<AcsDevice>` (id, serialNumber, vendor, productClass, softwareVersion, macAddress, lastInformAt, pppoeUsername) | ID unik. `pppoeUsername` adalah akun PPPoE yang tersimpan di ONT, `null` bila tidak dilaporkan; dipakai menautkan perangkat ke layanan (ACS-B) |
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

## 8. Driver GenieACS (`genieacs`)

`App\Modules\Device\Integrations\GenieAcsDriver` memakai NBI REST GenieACS 1.2 lewat HTTP client Laravel. Keputusan ACS-A sampai ACS-G di PROGRESS.md.

### Menyalakan dan mematikan GenieACS

GenieACS dan MongoDB ada di profile Compose `acs`; MongoDB hanya dipakai GenieACS.

```bash
docker compose --profile acs up -d            # nyalakan (image GenieACS dibangun dari docker/genieacs saat pertama)
docker compose --profile acs stop genieacs mongo   # matikan, data MongoDB tetap di volume mongodata
docker compose --profile acs down             # hentikan dan hapus kontainer profile (volume tetap)
```

| Layanan | Image | `mem_limit` | Port |
|---|---|---|---|
| `mongo` | `mongo:7` (cache WiredTiger 0,25 GB) | 256m | tidak dibuka ke host |
| `genieacs` | `saas-isp-genieacs:1.2` (npm `genieacs` 1.2.16 di `node:22`) | 256m | CWMP `7547` dan FS `7567` untuk ONT; NBI `127.0.0.1:7557` dan `genieacs:7557` di jaringan Docker |

Satu kontainer menjalankan `genieacs-cwmp`, `genieacs-nbi`, dan `genieacs-fs` dengan satu worker per layanan (`ACS_CWMP_WORKERS`, `ACS_NBI_WORKERS`, `ACS_FS_WORKERS`; bawaan GenieACS satu worker per CPU). Terukur ±150 MiB. UI GenieACS tidak dijalankan. ONT diarahkan ke `http://<alamat server>:7547/` sebagai ACS URL.

Lalu pilih driver di `.env`: `INTEGRATION_ACS_DRIVER=genieacs` dan `GENIEACS_NBI_URL` (`http://genieacs:7557` di Docker, `http://127.0.0.1:7557` dari host).

### Perilaku

| Bagian | NBI | Aturan |
|---|---|---|
| `listDevices` | `GET /devices/?projection=…&sort={"_id":1}&limit=500&skip=…` | Semua halaman dibaca. Projection hanya `_id`, `_deviceId`, `_lastInform`, dan path di `config/acs-parameters.php` |
| `deviceStatus` | `GET /devices/?query={"_id":…}` | Online bila `_lastInform` dalam `GENIEACS_ONLINE_WITHIN_MINUTES` (bawaan 10) menit terakhir (ACS-D). Hasil kosong = `RejectedException` |
| `setWifi` | baca perangkat, lalu `POST /devices/{id}/tasks?timeout=10000&connection_request` dengan `setParameterValues` SSID dan password | 200 = `Done`, 202 = `Queued`, 404/400 = `RejectedException` |
| `reboot` | `POST …/tasks?…&connection_request` dengan `reboot` | Sama |

- Waktu: connect 3 detik, total 20 detik, GenieACS menunggu perangkat 10 detik (`GENIEACS_TASK_TIMEOUT_MS`) sebelum menjawab 202.
- Bacaan dicoba ulang 2 kali (jeda 300 ms) bila koneksi gagal. Task tidak pernah dikirim ulang, karena reboot yang terkirim dua kali me-reboot dua kali.
- Galat: gagal saat menghubungkan (termasuk cURL "Connection timed out") = `ConnectionFailedException`; tidak ada jawaban setelah permintaan terkirim (cURL "Operation timed out") = `TimeoutException`; HTTP 5xx = `ConnectionFailedException`.
- Pesan galat ditulis driver sendiri dan tidak memuat isi permintaan, jadi password Wi-Fi tidak masuk log atau respons. `WifiSettings` menyembunyikan password dari dump; parameter password ditandai `#[SensitiveParameter]`.

### Parameter TR-069 per vendor (`config/acs-parameters.php`)

Vendor dikenali dari `DeviceID.Manufacturer` (potongan teks, tanpa beda huruf besar-kecil): `zte` → ZTE, `huawei` → Huawei, `fiberhome` → Fiberhome. Vendor lain memakai `default` dan namanya disimpan apa adanya. Setiap field punya daftar path kandidat:

| Field | Path pertama | ZTE | Huawei | Fiberhome |
|---|---|---|---|---|
| SSID | `…LANDevice.1.WLANConfiguration.1.SSID` | sama | sama | sama |
| Password Wi-Fi | — | `…WLANConfiguration.1.KeyPassphrase` | `…WLANConfiguration.1.PreSharedKey.1.PreSharedKey` | `…WLANConfiguration.1.PreSharedKey.1.KeyPassphrase` |
| Username PPPoE | `…WANDevice.1.WANConnectionDevice.{1,2,3}.WANPPPConnection.1.Username` | sama | sama | sama |
| MAC | `…WANPPPConnection.1.MACAddress`, lalu MAC LAN | sama | sama | sama |
| Versi software, uptime | `InternetGatewayDevice.DeviceInfo.SoftwareVersion`, `.UpTime` | sama | sama | sama |

Membaca memakai path pertama yang dilaporkan perangkat. Menulis memakai path pertama yang dilaporkan perangkat, atau path pertama di daftar bila tidak ada.

**Perlu diverifikasi di perangkat.** Path di atas adalah path TR-098 yang umum untuk ZTE F6xx, Huawei HG8xxx, dan Fiberhome AN55xx (ACS-C), belum dicocokkan dengan ONT lapangan. Path berbeda antar model dan firmware; periksa di data perangkat GenieACS (`GET /devices/?query={"_id":"…"}`) lalu ubah config, tanpa mengubah kode.

### Sinkron `acs_devices`

`App\Modules\Device\Jobs\SyncAcsDevices` dijadwalkan setiap 10 menit (nama `acs-sync`, butuh worker dan scheduler: `docker compose --profile queue up -d`). Jalankan langsung dengan `php artisan acs:sync`.

- Perangkat ditautkan ke tenant, pelanggan, dan layanan lewat username PPPoE di ONT yang sama dengan `internet_services.username` (ACS-B). Yang tidak cocok atau tanpa username tidak disimpan, karena `acs_devices.customer_id` wajib; jumlahnya dicetak dan dicatat di log.
- Kolom yang diisi: `genieacs_id` (kunci upsert), serial, MAC (dinormalkan; nilai yang bukan MAC menjadi `null`), vendor, `product_class`, versi software, `last_inform_at`.
- Perangkat yang hilang dari GenieACS tetap di `acs_devices` dengan waktu inform terakhirnya.

### Aksi ONT dan audit

`App\Modules\Device\Services\OntActions` (`setWifi`, `reboot`) adalah pintu untuk modul lain dan UI nanti. Berjalan di tenant aktif; pemanggil memeriksa `device.ont.configure` atau `device.ont.reboot`. Aksi yang diterima GenieACS (`Done` atau `Queued`) dicatat di `audit_logs`:

| Aksi | `action` | `new_values` |
|---|---|---|
| Ubah Wi-Fi | `ont_wifi_changed` | `ssid`, `wifi_password_changed: true`, `genieacs_id`, `task_id`, `task_status` (tanpa password) |
| Reboot | `ont_rebooted` | `genieacs_id`, `task_id`, `task_status` |

Galat driver diteruskan ke pemanggil dan tidak dicatat.

Dari portal pelanggan (PRT-F) aksi yang sama dicatat dengan `user_id` kosong dan `new_values` ditambah `via: portal` dan `customer_id`. Portal membatasi restart 3 kali per 30 menit per perangkat dan ubah Wi-Fi 5 kali per jam per pelanggan; galat driver tampil sebagai pesan ramah tanpa dicatat.

### Tes

- `tests/Feature/Integrations/GenieAcs/GenieAcsDriverContractTest`: `AcsDriverContract` terhadap driver nyata dengan NBI tiruan (`FakeGenieAcsNbi`, `Http::fake`), di setiap `php artisan test` (ACS-E). `GenieAcsDriverTest` menguji pemetaan vendor, halaman, jendela online, galat, coba ulang, dan password.
- `tests/Feature/Integrations/Real/GenieAcsLiveContractTest`: kontrak yang sama terhadap GenieACS nyata, hanya bila variabel berikut diisi (perangkat online diubah SSID dan password-nya lalu di-reboot; pakai ONT lab, bukan milik pelanggan):

```bash
docker compose exec -e ACS_TEST_URL=http://genieacs:7557 \
  -e ACS_TEST_ONLINE_DEVICE=<_id ONT yang menjawab connection request> \
  -e ACS_TEST_OFFLINE_DEVICE=<_id ONT yang mati> \
  app php artisan test tests/Feature/Integrations/Real/GenieAcsLiveContractTest.php
```

## 9. Webhook payment gateway

`POST /api/billing/webhooks/{gateway}/{tenant}` (`Billing\\Http\\Controllers\\PaymentWebhookController`), satu URL per tenant karena nomor invoice hanya unik per tenant dan tiap ISP punya akun gateway sendiri (PAY-D). `{gateway}` harus sama dengan `PaymentGateway::name()` driver aktif; tenant tak dikenal = 404. Tanpa sesi dan CSRF, dibatasi 120 permintaan per menit.

| Keadaan | Jawaban | `payment_webhook_logs.result` |
|---|---|---|
| Tanda tangan salah atau hilang | 401 | `rejected` |
| Isi tak terbaca, invoice tidak dikenal | 422 (gateway mengulang) | `error` |
| Status `pending`, `expired`, `failed` | 200, tidak ada pembayaran | `ignored` |
| `paid`, referensi baru | 200, pembayaran dicatat (`PaymentService::recordGateway`) | `recorded` |
| `paid`, referensi sudah ada | 200, tidak ada yang berubah | `duplicate` |

Kurang bayar menjadi cicilan; lebih bayar dicatat penuh dan ditandai untuk ditangani manual (PAY-A, PAY-B). Pembayaran gateway tidak membuat `cash_transactions`, karena uangnya masuk rekening settlement gateway.

`FakePaymentGateway::signedWebhook(array $data)` menandatangani body JSON apa pun untuk tes (mis. dengan field kartu atau nominal berbeda), di samping `webhookFor(Charge, PaymentStatus)`.

Kwitansi WhatsApp (`Billing\\Jobs\\SendPaymentReceipt`) memakai `MessageDriver` lewat `Helpdesk\\Services\\NotificationSender`, yang mencatat ke `notification_logs` dan tidak mengirim ulang pesan dengan kunci yang sama (`payment:{id}`). Isinya teks dengan tautan bertanda tangan ke struk PDF, berlaku 30 hari (`/receipts/{tenant}/{payment}`).

### Bayar dari portal pelanggan (PRT-E)

1. Pelanggan menekan Bayar. `Billing\\Services\\PortalCheckout::start` memanggil `PaymentGateway::createCharge` dan menyimpan hasilnya di `payment_charges` (`pending`, berlaku 24 jam). Tagihan `pending` yang masih berlaku lebih dari 10 menit dengan nominal sama dipakai ulang, sehingga tekan dua kali tidak membuat dua tagihan di gateway.
2. Pelanggan diarahkan ke `payment_url` gateway.
3. Gateway mengirim webhook ke URL di atas. `PaymentService::recordGateway` mencatat pembayaran, menandai `payment_charges` menjadi `paid`, dan `InvoicePaid` membuka isolir lewat `RestoreService` (bagian 10).

Dengan `FakePaymentGateway` (driver `fake`, bukan production) langkah 2 diganti halaman simulasi `/portal/simulasi-bayar/{reference}`: tombol "Bayar (simulasi berhasil)" membuat webhook bertanda tangan dan memprosesnya lewat `PaymentWebhookController`, jadi jalurnya sama dengan webhook sungguhan. Di production atau dengan driver lain halaman ini 404.


## 10. Job antrean ke router dan RADIUS (isolir otomatis)

Alur isolir (keputusan ISO-A sampai ISO-G di PROGRESS.md):

1. `billing:isolate` (tiap 15 menit; tiap tenant sekali sehari setelah `billing.isolation_time`) mengantre `Billing\Jobs\IsolateService` per layanan aktif yang menunggak lewat `billing.isolation_grace_days`, dan `RestoreService` per isolir sistem yang sudah tidak menunggak.
2. `IsolateService` mengubah `internet_services.status` lewat `Customer\Services\InternetServiceStatus` (dengan audit), mencatat `service_isolations`.
3. Event `InternetServiceChanged` (setelah commit) → `Network\Jobs\SyncServiceToRadius` (grup `t{tenant}-isolir`) → `DisconnectServiceSession` (`RouterDriver::disconnectSession`) agar pelanggan otentikasi ulang.
4. `InvoicePaid` → `RestoreService` → langkah 3 dengan grup paket.

Aturan job:

| Hal | Aturan |
|---|---|
| Percobaan | 5 kali, jeda 30 dtk, 2 mnt, 10 mnt, 30 mnt (`App\Shared\Queue\Retry`); timeout 60 dtk |
| Idempoten | Setiap job membaca keadaan terbaru saat berjalan; `IsolateService`/`RestoreService` unik per layanan dan dikunci advisory lock per layanan; `disconnectSession` kedua mengembalikan `false` |
| Gagal permanen | Masuk `failed_jobs`; job yang menerapkan `AlertsOnFailure` menjadi baris `system_alerts` dengan UUID-nya, tampil di System Status untuk NOC (Coba lagi = `queue:retry`) |
| Job hilang | Putaran harian berikutnya mengisolir yang terlewat dan membuka isolir yang sudah lunas |
| Redis | `appendonly yes` (`appendfsync everysec`), `noeviction` |

Router yang tidak terjangkau tidak membatalkan isolir: RADIUS sudah benar, dan profil baru berlaku saat pelanggan tersambung ulang.

## 11. Siaran WhatsApp bertahap (GAMAS dan pengingat tagihan)

`MessageDriver::send()` dipanggil satu pesan per penerima oleh `Helpdesk\Services\BroadcastService` (keputusan NTF-A sampai NTF-F di PROGRESS.md). Batching dan jeda tugas antrean, bukan driver (bagian 3).

| Hal | Aturan |
|---|---|
| Batch | `helpdesk.broadcast_batch_size` pesan per job `SendBroadcastBatch` (bawaan 50) |
| Jeda | Batch berikutnya diantre `helpdesk.broadcast_batch_delay` detik (bawaan 60) + acak 0..`broadcast_jitter` (bawaan 15) setelah batch selesai. Berantai, jadi jeda tetap walau worker tertinggal; worker tidak tidur |
| Anti ganda | `notification_logs.dedup_key` unik per tenant; baris diambil `pending → sending` dalam satu UPDATE yang juga memastikan siaran belum dibatalkan |
| Galat | `ConnectionFailedException` → `pending` lagi sampai `broadcast_max_attempts` (bawaan 3), lalu `failed`. `RejectedException` / nomor tidak valid → `failed`. `TimeoutException` atau galat lain saat mengirim → `uncertain`, tidak dikirim ulang |
| Pembatalan | Siaran `cancelled`; sisa `pending` → `cancelled`; pesan yang sedang dikirim tetap selesai |
| Job hilang | `helpdesk:broadcasts-resume` tiap menit: siaran yang batch-nya telat > 120 detik diantre ulang; baris `sending` > 10 menit → `uncertain`; siaran GAMAS `preparing` > 5 menit disiapkan ulang |
| Gagal permanen | Job batch dan penyiapan menerapkan `AlertsOnFailure`: peringatan NOC di System Status |

`FakeMessageDriver` mencatat waktu aplikasi (`now()`) setiap kirim di `RecordedCall::calledAt`, sehingga tes dengan `Carbon::setTestNow` bisa memeriksa jarak antar batch.
