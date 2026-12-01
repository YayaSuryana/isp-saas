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
}
