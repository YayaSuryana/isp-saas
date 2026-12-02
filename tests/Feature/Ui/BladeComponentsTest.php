<?php

namespace Tests\Feature\Ui;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

/**
 * Reusable admin components from docs/ui/design-tokens.md, section 4.
 */
class BladeComponentsTest extends TestCase
{
    public function test_stat_card_without_value_shows_empty_text_instead_of_a_number(): void
    {
        $this->blade('<x-isp.stat-card label="Saldo Mengendap Reseller" icon="payments" />')
            ->assertSeeText('Saldo Mengendap Reseller')
            ->assertSeeText('Belum ada data')
            ->assertDontSee('isp-stat-card__value', false);
    }

    public function test_stat_card_alert_variant_shows_value_and_badge(): void
    {
        $this->blade('<x-isp.stat-card label="Tagihan" value="Rp 48.350.000" badge="PENTING" hint="142 invoice belum lunas" :alert="true" />')
            ->assertSee('isp-stat-card isp-stat-card--alert', false)
            ->assertSeeText('Rp 48.350.000')
            ->assertSee('isp-badge isp-badge--danger', false)
            ->assertSeeText('142 invoice belum lunas');
    }

    public function test_badge_variants(): void
    {
        $this->blade('<x-isp.badge status="success" :dot="true">Berhasil</x-isp.badge>')
            ->assertSee('isp-badge isp-badge--success', false)
            ->assertSee('isp-badge__dot', false)
            ->assertSeeText('Berhasil');

        $this->blade('<x-isp.badge status="method">QRIS</x-isp.badge>')
            ->assertSee('isp-badge--method', false);
    }

    public function test_table_with_rows_shows_summary_and_pagination(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 5), 23, 5, 2, ['path' => '/billing']);

        $this->blade(
            '<x-isp.table title="Transaksi" :paginator="$paginator"><x-slot:head><th>Invoice</th></x-slot:head> @foreach ($paginator as $row)<tr><td>INV-{{ $row }}</td></tr>@endforeach</x-isp.table>',
            ['paginator' => $paginator],
        )
            ->assertSee('<h2 class="isp-panel__title">Transaksi</h2>', false)
            ->assertSeeText('INV-3')
            ->assertSeeText('Menampilkan 6–10 dari 23')
            ->assertSee('class="pagination"', false)
            ->assertSee('/billing?page=3', false);
    }

    public function test_empty_table_shows_empty_state_without_body(): void
    {
        $paginator = new LengthAwarePaginator([], 0, 10, 1);

        $this->blade(
            '<x-isp.table :paginator="$paginator" empty-title="Belum ada pembayaran"><x-slot:head><th>Invoice</th></x-slot:head></x-isp.table>',
            ['paginator' => $paginator],
        )
            ->assertSeeText('Belum ada pembayaran')
            ->assertDontSee('<tbody>', false)
            ->assertDontSee('Menampilkan', false);
    }

    public function test_modal_is_labelled_by_its_title(): void
    {
        $this->blade('<x-isp.modal id="kasir" title="Kasir Pembayaran" subtitle="INV/2024/09/0421" icon="payments">Isi<x-slot:footer><button type="button">Batal</button></x-slot:footer></x-isp.modal>')
            ->assertSee('id="kasir"', false)
            ->assertSee('aria-labelledby="kasir-title"', false)
            ->assertSee('<h2 class="modal-title" id="kasir-title">Kasir Pembayaran</h2>', false)
            ->assertSee('aria-label="Tutup"', false)
            ->assertSee('class="modal-footer"', false);
    }

    public function test_page_header_renders_actions_slot(): void
    {
        $this->blade('<x-isp.page-header title="Billing" description="Tagihan pelanggan"><x-slot:actions><a href="/x" class="btn btn-primary">Buat</a></x-slot:actions></x-isp.page-header>')
            ->assertSee('<h1 class="isp-page-header__title">Billing</h1>', false)
            ->assertSee('isp-page-header__actions', false);
    }

    public function test_form_input_links_help_and_error_to_the_field(): void
    {
        $this->withViewErrors(['code' => 'Kode cabang sudah dipakai.'])
            ->blade('<x-isp.form.input name="code" label="Kode cabang" value="BDG-01" help="Unik di ISP ini." required />')
            ->assertSee('<label for="field-code">Kode cabang', false)
            ->assertSee('value="BDG-01"', false)
            ->assertSee('class="form-control is-invalid"', false)
            ->assertSee('aria-describedby="field-code-help field-code-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('<div class="invalid-feedback" id="field-code-error">Kode cabang sudah dipakai.</div>', false);
    }

    public function test_password_input_never_echoes_a_value(): void
    {
        $this->blade('<x-isp.form.input name="password" type="password" label="Password" value="rahasia" />')
            ->assertDontSee('rahasia');
    }

    public function test_form_select_marks_the_current_value(): void
    {
        $html = (string) $this->blade('<x-isp.form.select name="type" label="Tipe" :options="[\'string\' => \'Teks\', \'integer\' => \'Bilangan bulat\']" value="integer" placeholder="Pilih" />');

        $this->assertStringContainsString('<option value="">Pilih</option>', $html);
        $this->assertMatchesRegularExpression('/<option value="integer"\s+selected\s*>Bilangan bulat<\/option>/', $html);
        $this->assertMatchesRegularExpression('/<option value="string"\s*>Teks<\/option>/', $html);
    }

    public function test_confirm_delete_posts_a_delete_form_from_its_modal(): void
    {
        $this->blade('<x-isp.confirm-delete id="hapus-1" name="Cabang Garut" action="/settings/branches/1" />')
            ->assertSee('data-target="#hapus-1"', false)
            ->assertSee('id="hapus-1"', false)
            ->assertSee('action="/settings/branches/1"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSeeText('Cabang Garut');
    }

    public function test_stat_card_tone_colours_the_icon_tile(): void
    {
        $this->blade('<x-isp.stat-card label="Tagihan" icon="warning" tone="danger" />')
            ->assertSee('isp-tile isp-tile--danger', false);

        $this->blade('<x-isp.stat-card label="Pendapatan" icon="payments" />')
            ->assertSee('class="isp-tile"', false);
    }

    public function test_icon_link_has_a_text_label(): void
    {
        $this->blade('<x-isp.icon-link href="/settings/branches/1/edit" icon="edit" label="Ubah Cabang Garut" />')
            ->assertSee('href="/settings/branches/1/edit"', false)
            ->assertSee('title="Ubah Cabang Garut"', false)
            ->assertSee('<span class="sr-only">Ubah Cabang Garut</span>', false);
    }

    public function test_shortcut_links_to_its_screen_with_the_figure(): void
    {
        $this->blade('<x-isp.shortcut href="/settings/areas" label="Area layanan" value="12" icon="location_on" tone="warning" />')
            ->assertSee('href="/settings/areas"', false)
            ->assertSee('isp-tile--warning', false)
            ->assertSeeText('Area layanan')
            ->assertSeeText('12');
    }
}
