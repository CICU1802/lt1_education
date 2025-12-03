<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * @property-read int|null $attendance_id
 * @property-read int|null $class_id
 * @property-read int|null $student_id
 * @property-read DateTimeImmutable|null $attendance_date
 * @property-read string|null $status
 * @property-read string|null $notes
 */
class AttendanceRecord extends Model
{
}
