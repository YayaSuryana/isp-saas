<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class ArchitectureTest extends TestCase
{
    public function test_modules_only_depend_on_other_modules_through_their_services(): void
    {
        $result = Process::path(base_path())
            ->timeout(120)
            ->run([PHP_BINARY, 'vendor/bin/deptrac', 'analyse', '--no-progress', '--no-cache']);

        $this->assertSame(0, $result->exitCode(), "Deptrac menemukan pelanggaran batas modul:\n".$result->output().$result->errorOutput());
    }

    /**
     * Removing a global scope bypasses tenant isolation without a record.
     * Cross-tenant reads must go through TenantContext::withoutTenantScope().
     */
    public function test_global_scopes_are_only_removed_inside_shared_tenancy(): void
    {
        $offenders = [];

        foreach (File::allFiles(app_path()) as $file) {
            if (str_starts_with($file->getPathname(), app_path('Shared/Tenancy'))) {
                continue;
            }

            if (preg_match('/withoutGlobalScopes?\s*\(/', $file->getContents())) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offenders, 'Pakai TenantContext::withoutTenantScope(), bukan withoutGlobalScope(s).');
    }
}
