<?php

namespace App\Modules\Helpdesk\Services;

use Illuminate\Http\UploadedFile;

/**
 * One submission of the field form (S4.7).
 */
final readonly class FieldReport
{
    /**
     * @param  list<UploadedFile>  $photos
     */
    public function __construct(
        public string $submissionKey,
        public FieldStatus $status,
        public string $note,
        public bool $internal,
        public array $photos = [],
    ) {}
}
