<?php

namespace App\Modules\Gis\Services;

use RuntimeException;

/**
 * The file was rejected as a whole; nothing was saved.
 */
class AssetImportException extends RuntimeException
{
    /**
     * @param  list<string>  $errors  one message per problem, e.g. "Baris 4: …"
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct($errors[0] ?? 'Berkas tidak dapat diimpor.');
    }
}
