<?php

namespace Tests\Feature;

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
}
