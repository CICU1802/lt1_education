<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * @property-read int|null $document_id
 * @property-read string|null $title
 * @property-read string|null $file_path
 * @property-read string|null $file_name
 * @property-read int|null $class_id
 * @property-read int|null $subject_id
 * @property-read int|null $uploaded_by_id
 * @property-read DateTimeImmutable|null $uploaded_at
 */
class Document extends Model
{
}
