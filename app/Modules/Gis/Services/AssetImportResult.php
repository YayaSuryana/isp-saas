<?php

namespace App\Modules\Gis\Services;

final readonly class AssetImportResult
{
    public function __construct(
        public AssetKind $kind,
        public int $created,
        public int $updated,
        public int $unchanged,
    ) {}
}
