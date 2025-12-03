<?php

declare(strict_types=1);

namespace App\Models\Reports;

use App\Models\Model;

class GradeDistributionBucket extends Model
{
    public function label(): string
    {
        return (string) ($this->get('grade_range') ?? '');
    }

    public function count(): int
    {
        return (int) ($this->get('count') ?? 0);
    }
}
