<?php

namespace Tests\Feature\Gis;

use App\Modules\Core\Rbac\SystemRole;
use App\Modules\Gis\Models\Odp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Bulk import of ODC and ODP coordinates from CSV (decision GIS-F).
 */
class AssetImportTest extends GisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->signIn($this->userWithRole(SystemRole::Noc));
    }

    private function upload(string $kind, string $csv)
    {
        return $this->from(route('network-gis.import.create'))->post(route('network-gis.import.store'), [
            'kind' => $kind,
            'file' => UploadedFile::fake()->createWithContent("{$kind}.csv", $csv),
        ]);
    }

    /**
     * @return array<string, array{name: string, ports: int, lat: float, lng: float, odc: ?string}>
     */
    private function assets(string $table): array
    {
        return DB::table($table)->where("{$table}.tenant_id", $this->tenant->id)
            ->when($table === 'odps', fn ($query) => $query->leftJoin('odcs', 'odcs.id', '=', 'odps.odc_id')->addSelect('odcs.code as odc'))
            ->addSelect(["{$table}.code", "{$table}.name", "{$table}.total_ports"])
            ->selectRaw("ST_Y({$table}.location::geometry) as lat, ST_X({$table}.location::geometry) as lng")
            ->orderBy("{$table}.code")->get()
            ->mapWithKeys(fn ($row) => [$row->code => ['name' => $row->name, 'ports' => (int) $row->total_ports, 'lat' => round((float) $row->lat, 7), 'lng' => round((float) $row->lng, 7), 'odc' => $row->odc ?? null]])
            ->all();
    }

    public function test_odc_then_odp_are_created_and_existing_codes_are_updated(): void
    {
        $this->upload('odc', "code,name,total_ports,latitude,longitude\nODC-BDG-02,ODC Antapani,96,-6.9147,107.6608\nODC-BDG-01,ODC Coblong Baru,144,-6.9100,107.6050\n")
            ->assertRedirect(route('network-gis.import.create'))
            ->assertSessionHas('status', 'Impor ODC selesai: 1 dibuat, 1 diperbarui, 0 tidak berubah.');

        $odcs = $this->assets('odcs');
        $this->assertSame(['name' => 'ODC Antapani', 'ports' => 96, 'lat' => -6.9147, 'lng' => 107.6608, 'odc' => null], $odcs['ODC-BDG-02']);
        $this->assertSame('ODC Coblong Baru', $odcs['ODC-BDG-01']['name']);

        $this->upload('odp', "\u{FEFF}code;name;odc_code;total_ports;latitude;longitude;catatan\nODP-001;ODP Antapani 1;ODC-BDG-02;16;-6,9152;107,6621;tiang 3\n\nODP-002;ODP Coblong 1;ODC-BDG-01;8;-6,9137;107,6098;\n")
            ->assertSessionHas('status', 'Impor ODP selesai: 2 dibuat, 0 diperbarui, 0 tidak berubah.');
        $this->assertSame(['name' => 'ODP Antapani 1', 'ports' => 16, 'lat' => -6.9152, 'lng' => 107.6621, 'odc' => 'ODC-BDG-02'], $this->assets('odps')['ODP-001'], 'Titik koma, koma desimal, BOM, kolom tambahan.');
        $this->assertSame(2, DB::table('audit_logs')->where('action', 'created')->where('auditable_type', (new Odp)->getMorphClass())->count());

        $this->upload('odp', "longitude,latitude,code,name,odc_code,total_ports\n107.6621,-6.9152,ODP-001,ODP Antapani 1,ODC-BDG-02,16\n107.6100,-6.9140,ODP-002,ODP Coblong 1,ODC-BDG-02,8\n")
            ->assertSessionHas('status', 'Impor ODP selesai: 0 dibuat, 1 diperbarui, 1 tidak berubah.');
        $this->assertSame(['name' => 'ODP Coblong 1', 'ports' => 8, 'lat' => -6.914, 'lng' => 107.61, 'odc' => 'ODC-BDG-02'], $this->assets('odps')['ODP-002']);
    }

    public function test_one_bad_row_rejects_the_whole_file(): void
    {
        $csv = "code,name,odc_code,total_ports,latitude,longitude\n"
            ."ODP-001,ODP Satu,ODC-BDG-01,16,-6.9152,107.6621\n"
            ."ODP-002,,ODC-BDG-01,0,-95,abc\n"
            ."ODP-001,ODP Ganda,ODC-TIDAK-ADA,8,-6.9,107.6\n";

        $this->upload('odp', $csv)->assertRedirect(route('network-gis.import.create'))
            ->assertSessionHasErrors('file')
            ->assertSessionHas('importErrors', [
                'Baris 3: name wajib diisi, maksimal 255 karakter; total_ports harus bilangan bulat 1–1024; latitude harus angka desimal -90 sampai 90, mis. -6.9147; longitude harus angka desimal -180 sampai 180, mis. 107.6098.',
                'Baris 4: kode ODP-001 sudah ada di baris 2.',
            ]);
        $this->assertSame([], $this->assets('odps'));

        $this->upload('odp', "code,name,odc_code,total_ports,latitude,longitude\nODP-009,ODP Sembilan,ODC-TIDAK-ADA,8,-6.9,107.6\n")
            ->assertSessionHas('importErrors', ['Baris 2: ODC ODC-TIDAK-ADA tidak ditemukan. Impor ODC-nya dulu.']);
        $this->upload('odp', "code,name,total_ports\nODP-1,x,8\n")
            ->assertSessionHas('importErrors', ['Kolom wajib tidak ada di baris judul: odc_code, latitude, longitude. Kolom yang diharapkan: code,name,odc_code,total_ports,latitude,longitude.']);
        $this->upload('odc', "code,name,total_ports,latitude,longitude\n")
            ->assertSessionHas('importErrors', ['Berkas tidak berisi baris data di bawah baris judul.']);
        $this->assertSame(['ODC-BDG-01'], array_keys($this->assets('odcs')));
    }

    public function test_ports_cannot_drop_below_the_ports_in_use(): void
    {
        $odp = $this->odp('ODP-001', -6.9152, 107.6621, ports: 4);
        $this->connect($odp);
        $this->connect($odp);

        $this->upload('odp', "code,name,odc_code,total_ports,latitude,longitude\nODP-001,ODP Satu,ODC-BDG-01,1,-6.9152,107.6621\n")
            ->assertSessionHas('importErrors', ['Baris 2: ODP-001 sudah dipakai 2 pelanggan, total_ports tidak boleh kurang dari itu.']);
        $this->assertSame(4, $this->assets('odps')['ODP-001']['ports']);
    }

    public function test_the_page_the_template_and_upload_rules(): void
    {
        $this->get(route('network-gis.import.create'))->assertOk()
            ->assertSeeText('Impor ODC dan ODP')->assertSeeText('code,name,odc_code,total_ports,latitude,longitude');

        $template = $this->get(route('network-gis.import.template', 'odp'))->assertOk()->assertDownload('contoh-odp.csv');
        $this->assertSame("code,name,odc_code,total_ports,latitude,longitude\nODP-BDG-001,\"ODP Antapani 1\",ODC-BDG-01,16,-6.9152,107.6621\n", $template->streamedContent());

        $this->post(route('network-gis.import.store'), ['kind' => 'pole'])->assertSessionHasErrors(['kind' => 'Pilih jenis aset.', 'file' => 'Pilih berkas CSV.']);
        $this->post(route('network-gis.import.store'), ['kind' => 'odc', 'file' => UploadedFile::fake()->create('peta.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['file' => 'Berkas harus CSV (.csv).']);
    }
}
