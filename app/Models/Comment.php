<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * @property-read int|null $comment_id
 * @property-read int|null $student_id
 * @property-read int|null $teacher_id
 * @property-read int|null $class_id
 * @property-read int|null $subject_id
 * @property-read string|null $comment_type
 * @property-read string|null $comment_text
 * @property-read string|null $comment_date
 * @property-read DateTimeImmutable|null $created_at
 * @property-read string|null $student_name
 * @property-read string|null $teacher_name
 * @property-read string|null $class_name
 * @property-read string|null $subject_name
 */
class Comment extends Model
{
}
