<?php

namespace Tests\Feature\Teknisi;

use App\Modules\Helpdesk\Models\Ticket;
use App\Modules\Helpdesk\Models\TicketAttachment;
use App\Modules\Helpdesk\Models\TicketReply;
use App\Modules\Helpdesk\Services\FieldWork;
use App\Shared\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Http\Testing\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Field form (S4.7, teknisi-form.png): field status drives the ticket
 * status, the note becomes a reply, photos are stored privately, a form
 * sent twice is recorded once, and everything is in the audit trail.
 */
class FieldReportTest extends FieldTestCase
{
    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(TicketAttachment::DISK);
        $this->ticket = $this->ticket();
    }

    /**
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return [
            'submission_key' => (string) Str::uuid(),
            'field_status' => 'working',
            'note' => 'Kabel drop putus di tiang depan rumah, sedang disambung ulang.',
            'is_internal' => '0',
            ...$overrides,
        ];
    }

    /**
     * The container has no GD, so the photo is built by hand: a JPEG header
     * (SOI, JFIF, SOF0 with the size, EOI) is enough for the server, which
     * checks the type and reads the size but never decodes the pixels.
     */
    private function jpeg(string $name, int $width, int $height): File
    {
        $bytes = "\xFF\xD8\xFF\xE0".pack('n', 16)."JFIF\0\x01\x01\x00".pack('nn', 1, 1)."\0\0"
            ."\xFF\xC0".pack('n', 17)."\x08".pack('nn', $height, $width)."\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01"
            ."\xFF\xD9";

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    private function png(string $name, int $width, int $height): File
    {
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $rows = str_repeat("\0".str_repeat("\0", $width * 3), $height);
        $bytes = "\x89PNG\r\n\x1A\n".$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0)).$chunk('IDAT', (string) gzcompress($rows)).$chunk('IEND', '');

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    private function fresh(): Ticket
    {
        return app(TenantContext::class)->run($this->tenant->id, fn () => Ticket::query()->findOrFail($this->ticket->id));
    }

    public function test_the_form_shows_the_ticket_and_the_four_field_statuses(): void
    {
        $this->signIn($this->teknisi);

        $this->get(route('teknisi.reports.create', $this->ticket->code))->assertOk()
            ->assertSeeText('Tindakan lapangan')->assertSeeText('Budi Santoso · CUST-00112')
            ->assertSeeTextInOrder(['Berangkat', 'Tiba di lokasi', 'Mengerjakan', 'Selesai'])
            ->assertSee('name="submission_key"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertDontSee('isp-bottom-nav', false);
    }

    public function test_field_status_moves_the_ticket_and_the_note_becomes_a_reply(): void
    {
        $this->signIn($this->teknisi);

        $this->post(route('teknisi.reports.store', $this->ticket->code), $this->form(['field_status' => 'en_route', 'note' => 'Berangkat dari kantor cabang, estimasi 20 menit.']))
            ->assertRedirect(route('teknisi.tickets.show', $this->ticket->code))
            ->assertSessionHas('status', 'Tindakan tersimpan. Status lapangan: Berangkat.');
        $this->assertSame(['in_progress', 'en_route', null], [$this->fresh()->status, $this->fresh()->field_status, $this->fresh()->resolved_at]);

        $this->post(route('teknisi.reports.store', $this->ticket->code), $this->form(['field_status' => 'done', 'is_internal' => '1']))->assertRedirect();
        $ticket = $this->fresh();
        $this->assertSame(['resolved', 'done', '2026-12-14 01:00:00'], [$ticket->status, $ticket->field_status, $ticket->resolved_at->utc()->format('Y-m-d H:i:s')]);

        $replies = DB::table('ticket_replies')->where('ticket_id', $this->ticket->id)->orderBy('id')->get();
        $this->assertSame([false, true], $replies->pluck('is_internal')->all());
        $this->assertSame([$this->teknisi->id, $this->teknisi->id], $replies->pluck('user_id')->all());

        $audit = $this->lastAudit(FieldWork::REPORTED, (new TicketReply)->getMorphClass());
        $this->assertEquals(['ticket_id' => $this->ticket->id, 'field_status' => 'done', 'is_internal' => true, 'photos' => 0], $audit['new']);
        $this->assertSame($this->teknisi->id, $audit['user_id']);
        $this->assertEquals(['status' => 'resolved', 'field_status' => 'done'], array_intersect_key($this->lastAudit('updated', $this->ticket->getMorphClass())['new'], ['status' => 1, 'field_status' => 1]));

        $this->get(route('teknisi.index', ['status' => 'resolved']))->assertSeeText($this->ticket->code)->assertSeeText('Selesai');
    }

    public function test_the_same_form_sent_twice_is_recorded_once(): void
    {
        $this->signIn($this->teknisi);
        $form = $this->form(['photos' => [$this->jpeg('opm.jpg', 1600, 1200)]]);

        $this->postJson(route('teknisi.reports.store', $this->ticket->code), $form)->assertCreated()
            ->assertJson(['replayed' => false, 'redirect' => route('teknisi.tickets.show', $this->ticket->code)]);
        $this->postJson(route('teknisi.reports.store', $this->ticket->code), $form)->assertOk()
            ->assertJson(['replayed' => true, 'message' => 'Tindakan ini sudah tersimpan sebelumnya; tidak dicatat dua kali.']);
        $this->post(route('teknisi.reports.store', $this->ticket->code), $form)->assertRedirect()
            ->assertSessionHas('status', 'Tindakan ini sudah tersimpan sebelumnya; tidak dicatat dua kali.');

        $this->assertSame(1, DB::table('ticket_replies')->where('ticket_id', $this->ticket->id)->count());
        $this->assertSame(1, DB::table('ticket_attachments')->where('ticket_id', $this->ticket->id)->count());
        $this->assertCount(1, Storage::disk(TicketAttachment::DISK)->allFiles());
        $this->assertSame(1, DB::table('audit_logs')->where('action', FieldWork::REPORTED)->count());

        $this->post(route('teknisi.reports.store', $this->ticket->code), $this->form())->assertRedirect();
        $this->assertSame(2, DB::table('ticket_replies')->where('ticket_id', $this->ticket->id)->count(), 'Formulir baru (kunci baru) tercatat lagi.');
    }

    public function test_photos_are_stored_privately_and_served_to_the_ticket_holder_only(): void
    {
        $this->signIn($this->teknisi);

        $this->post(route('teknisi.reports.store', $this->ticket->code), $this->form([
            'photos' => [$this->jpeg('opm.jpg', 1600, 1200), $this->png('odp.png', 800, 600)],
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $photos = DB::table('ticket_attachments')->where('ticket_id', $this->ticket->id)->orderBy('id')->get();
        $this->assertSame([[1600, 1200, 'image/jpeg'], [800, 600, 'image/png']], $photos->map(fn ($row) => [$row->width, $row->height, $row->mime])->all());
        $this->assertStringStartsWith("ticket-attachments/{$this->tenant->id}/{$this->ticket->id}/", $photos[0]->path);
        Storage::disk(TicketAttachment::DISK)->assertExists($photos->pluck('path')->all());
        $this->assertSame(2, $this->lastAudit(FieldWork::REPORTED, (new TicketReply)->getMorphClass())['new']['photos']);

        $this->get(route('teknisi.tickets.photo', [$this->ticket->code, $photos[0]->id]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('teknisi.tickets.show', $this->ticket->code))->assertSee(route('teknisi.tickets.photo', [$this->ticket->code, $photos[1]->id]), false);

        $this->signIn($this->otherTeknisi);
        $this->get(route('teknisi.tickets.photo', [$this->ticket->code, $photos[0]->id]))->assertNotFound();
    }

    public function test_validation_writes_nothing(): void
    {
        $this->signIn($this->teknisi);
        $url = route('teknisi.reports.store', $this->ticket->code);

        $this->post($url, $this->form(['note' => 'Sudah dicek.']))->assertSessionHasErrors(['note' => 'Laporan minimal 15 karakter.']);
        $this->post($url, $this->form(['field_status' => 'resolved']))->assertSessionHasErrors(['field_status' => 'Pilih status lapangan yang tersedia.']);
        $this->post($url, $this->form(['field_status' => '']))->assertSessionHasErrors(['field_status' => 'Pilih status lapangan.']);
        $this->post($url, $this->form(['submission_key' => 'bukan-uuid']))->assertSessionHasErrors(['submission_key']);
        $this->post($url, $this->form(['photos' => [UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf')]]))
            ->assertSessionHasErrors(['photos.0' => 'Foto harus JPG, PNG, atau WebP.']);
        $this->post($url, $this->form(['photos' => [$this->jpeg('besar.jpg', 4000, 3000)->size(4000)]]))
            ->assertSessionHasErrors(['photos.0' => 'Ukuran foto paling besar 3 MB.']);
        $this->post($url, $this->form(['photos' => array_map(fn (int $i) => $this->jpeg("f{$i}.jpg", 800, 600), range(1, 5))]))
            ->assertSessionHasErrors(['photos' => 'Paling banyak 4 foto sekali simpan.']);
        $this->postJson($url, $this->form(['note' => '']))->assertUnprocessable()->assertJsonValidationErrors(['note' => 'Tulis laporan penanganan.']);

        $this->assertSame(0, DB::table('ticket_replies')->count());
        $this->assertSame(['open', null], [$this->fresh()->status, $this->fresh()->field_status]);
        $this->assertSame([], Storage::disk(TicketAttachment::DISK)->allFiles());
    }

    public function test_a_failed_save_leaves_no_photo_behind(): void
    {
        $this->signIn($this->teknisi);
        DB::statement('alter table ticket_attachments add constraint fail_on_insert check (size < 0)');

        $this->withoutExceptionHandling();

        try {
            $this->post(route('teknisi.reports.store', $this->ticket->code), $this->form(['photos' => [$this->jpeg('opm.jpg', 800, 600)]]));
            $this->fail('Simpan seharusnya gagal.');
        } catch (QueryException) {
            // expected
        }

        $this->assertSame(0, DB::table('ticket_replies')->count());
        $this->assertSame(['open', null], [$this->fresh()->status, $this->fresh()->field_status]);
        $this->assertSame([], Storage::disk(TicketAttachment::DISK)->allFiles(), 'Berkas yang sempat tersimpan dihapus lagi.');
    }
}
