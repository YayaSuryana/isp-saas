<?php

namespace Tests\Feature\Schema;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Base class for the per-group schema tests (docs/schema.md).
 *
 * RefreshDatabase runs migrate:fresh once per test run, so every group test
 * also proves that the full migration set runs from an empty database.
 */
abstract class SchemaTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $tables
     */
    protected function assertTablesExist(array $tables): void
    {
        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabel {$table} belum dibuat.");
        }
    }

    /**
     * @param  list<class-string<Model>>  $models
     */
    protected function assertFactoriesCreateRows(array $models): void
    {
        foreach ($models as $model) {
            $this->assertModelExists($model::factory()->create());
        }
    }

    /**
     * Run the statement inside a savepoint so a rejected query does not abort
     * the RefreshDatabase transaction.
     */
    protected function assertQueryRejected(Closure $statement, string $expectedMessage): void
    {
        try {
            DB::transaction($statement);
        } catch (QueryException $exception) {
            $this->assertStringContainsString($expectedMessage, $exception->getMessage());

            return;
        }

        $this->fail("Query seharusnya ditolak database ({$expectedMessage}).");
    }
}
