<?php

namespace Tests\Feature\Gis;

use App\Modules\Core\Rbac\SystemRole;

/**
 * Network GIS screen: stats, markers per visible area with branch scope,
 * the prospective-customer search with and without JavaScript, access.
 */
class MapScreensTest extends GisTestCase
{
    private const BBOX = '107.5,-7.0,107.7,-6.8';

    public function test_the_map_page_shows_counts_and_the_search_works_without_javascript(): void
    {
        $a = $this->odp('ODP-A', -6.9137, 107.6098, ports: 2);
        $this->connect($this->odp('ODP-FULL', -6.9145, 107.6099, ports: 1));
        $this->connect($a);
        $this->signIn($this->userWithRole(SystemRole::Noc));

        $this->get(route('network-gis.index'))->assertOk()
            ->assertSeeText('Network GIS')->assertSeeText('Cek calon pelanggan')
            ->assertSeeInOrder(['ODC', '1', 'ODP', '2', '1 penuh', 'Port ODP kosong', '1'])
            ->assertSee('data-gis-map', false)
            ->assertSee('tile.openstreetmap.org', false);

        $this->get(route('network-gis.index', ['lat' => self::LAT, 'lng' => self::LNG]))->assertOk()
            ->assertSeeTextInOrder(['ODP-A', '1 dari 2 port kosong', '111 m'])
            ->assertDontSeeText('ODP-FULL');

        $this->get(route('network-gis.index', ['lat' => '95', 'lng' => 'abc']))->assertOk()
            ->assertSeeText('Latitude harus di antara -90 dan 90.')->assertSeeText('Longitude harus angka desimal');
    }

    public function test_markers_inside_the_visible_area_with_branch_scope_for_customers(): void
    {
        $a = $this->odp('ODP-A', -6.9137, 107.6098, ports: 2);
        $this->odp('ODP-JAUH', -6.2000, 106.8000);
        $budi = $this->connect($a, attributes: ['name' => 'Budi Santoso']);
        $otherBranch = $this->branch();
        $other = $this->connect(null, 'pending', -6.9150, 107.6100, ['name' => 'Siti Lain', 'branch_id' => $otherBranch->id]);

        $this->signIn($this->userWithRole(SystemRole::Noc));
        $features = $this->getJson(route('network-gis.features', ['bbox' => self::BBOX]))->assertOk()->json();

        $this->assertSame(['ODC-BDG-01'], array_column($features['odcs'], 'code'));
        $this->assertSame(2, $features['odcs'][0]['odpCount'], 'ODP-A dan ODP-JAUH sama-sama di ODC ini.');
        $this->assertSame([['ODP-A', 1, 2]], array_map(fn ($odp) => [$odp['code'], $odp['freePorts'], $odp['totalPorts']], $features['odps']));
        $this->assertEqualsWithDelta(-6.9137, $features['odps'][0]['lat'], 1e-7);
        $this->assertSame([[$budi->id, 'active', 'ODP-A'], [$other->id, 'pending', null]], array_map(fn ($customer) => [$customer['id'], $customer['status'], $customer['odp']], $features['customers']));
        $this->assertFalse($features['truncated']);

        $this->signIn($this->userWithRole(SystemRole::AdminCabang, branch: $this->branchA));
        $scoped = $this->getJson(route('network-gis.features', ['bbox' => self::BBOX]))->json();
        $this->assertSame([$budi->id], array_column($scoped['customers'], 'id'), 'Pelanggan cabang lain tidak tampil.');
        $this->assertSame(['ODP-A'], array_column($scoped['odps'], 'code'), 'ODP berlaku untuk seluruh tenant.');

        $this->getJson(route('network-gis.features', ['bbox' => '1,2,3']))->assertUnprocessable();
    }

    public function test_the_nearest_endpoint_returns_the_list_and_the_points_to_draw(): void
    {
        $this->odp('ODP-A', -6.9137, 107.6098);
        $this->signIn($this->userWithRole(SystemRole::Helpdesk));

        $response = $this->getJson(route('network-gis.nearest', ['lat' => self::LAT, 'lng' => self::LNG]))->assertOk();

        $this->assertSame('ODP-A', $response->json('results.0.code'));
        $this->assertEqualsWithDelta(111.2, $response->json('results.0.distance'), 1.0);
        $this->assertStringContainsString('16 dari 16 port kosong', $response->json('html'));
        $this->assertStringNotContainsString('type="radio"', $response->json('html'));

        $selectable = $this->getJson(route('network-gis.nearest', ['lat' => self::LAT, 'lng' => self::LNG, 'selectable' => 1]))->json('html');
        $this->assertStringContainsString('name="odp_id"', $selectable);

        $this->getJson(route('network-gis.nearest', ['lat' => -6.0, 'lng' => 120.0]))->assertOk()
            ->assertJsonPath('results', [])->assertJsonPath('html', fn (string $html) => str_contains($html, 'Tidak ada ODP dengan port kosong dalam radius 500 m'));
        $this->getJson(route('network-gis.nearest', ['lat' => 'x']))->assertUnprocessable()->assertJsonValidationErrors(['lat', 'lng']);
    }

    public function test_access_per_role(): void
    {
        $this->signIn($this->userWithRole(SystemRole::Reseller));
        $this->get(route('network-gis.index'))->assertForbidden();
        $this->getJson(route('network-gis.features', ['bbox' => self::BBOX]))->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Helpdesk));
        $this->get(route('network-gis.index'))->assertOk()->assertDontSeeText('Impor CSV');
        $this->get(route('network-gis.import.create'))->assertForbidden();

        $this->signIn($this->userWithRole(SystemRole::Teknisi));
        $this->get(route('network-gis.index'))->assertOk()->assertSeeText('Impor CSV');
        $this->get(route('network-gis.import.create'))->assertOk();
    }
}
