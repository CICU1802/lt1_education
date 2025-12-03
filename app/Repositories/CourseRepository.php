<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use RuntimeException;

class CourseRepository
{
    private PDO $pdo;

    public function __construct(Database|\Database $database)
    {
        $pdo = $database->pdo();

        if (!$pdo instanceof PDO) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function getAllCoursesGrouped(): array
    {
        $sql = 'SELECT 
                    s.subject_id,
                    s.subject_name,
                    GROUP_CONCAT(DISTINCT CONCAT(c.grade_level, ":", c.class_name) SEPARATOR "|") AS classes,
                    GROUP_CONCAT(DISTINCT CONCAT(u.full_name, " (", sub_t.subject_name, ")") SEPARATOR "|") AS teachers,
                    MIN(CASE 
                        WHEN c.grade_level IN (6, 7, 8) THEN 600000
                        WHEN c.grade_level IN (9, 10, 11) THEN 700000
                        WHEN c.grade_level = 12 AND s.subject_name = "Toán" THEN 800000
                        WHEN c.grade_level = 12 THEN 700000
                        ELSE 600000
                    END) AS base_price,
                    MIN(c.grade_level) AS min_grade,
                    MAX(c.grade_level) AS max_grade,
                    COUNT(DISTINCT c.class_id) AS total_classes
                FROM subjects s
                LEFT JOIN assignments a ON s.subject_id = a.subject_id
                LEFT JOIN classes c ON a.class_id = c.class_id
                LEFT JOIN users u ON a.teacher_id = u.user_id
                LEFT JOIN subjects sub_t ON a.subject_id = sub_t.subject_id
                GROUP BY s.subject_id, s.subject_name
                ORDER BY MIN(c.grade_level) ASC, s.subject_name ASC';

        $stmt = $this->pdo->query($sql);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];
        foreach ($results as $row) {
            $gradeLevel = (int) ($row['min_grade'] ?? 0);
            $grouped[$gradeLevel][] = $row;
        }

        ksort($grouped);

        return $grouped;
    }

    public function getAllCourses(): array
    {
        $sql = 'SELECT 
                    s.subject_id,
                    s.subject_name,
                    c.grade_level,
                    c.class_name,
                    u.full_name AS teacher_name,
                    CASE 
                        WHEN c.grade_level IN (6, 7, 8) THEN 600000
                        WHEN c.grade_level IN (9, 10, 11) THEN 700000
                        WHEN c.grade_level = 12 AND s.subject_name = "Toán" THEN 800000
                        WHEN c.grade_level = 12 THEN 700000
                        ELSE 600000
                    END AS price
                FROM subjects s
                INNER JOIN assignments a ON s.subject_id = a.subject_id
                INNER JOIN classes c ON a.class_id = c.class_id
                INNER JOIN users u ON a.teacher_id = u.user_id
                ORDER BY c.grade_level ASC, s.subject_name ASC';

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCoursesByGradeLevel(int $gradeLevel): array
    {
        $sql = 'SELECT 
                    s.subject_id,
                    s.subject_name,
                    c.grade_level,
                    c.class_name,
                    u.full_name AS teacher_name,
                    CASE 
                        WHEN c.grade_level IN (6, 7, 8) THEN 600000
                        WHEN c.grade_level IN (9, 10, 11) THEN 700000
                        WHEN c.grade_level = 12 AND s.subject_name = "Toán" THEN 800000
                        WHEN c.grade_level = 12 THEN 700000
                        ELSE 600000
                    END AS price
                FROM subjects s
                INNER JOIN assignments a ON s.subject_id = a.subject_id
                INNER JOIN classes c ON a.class_id = c.class_id
                INNER JOIN users u ON a.teacher_id = u.user_id
                WHERE c.grade_level = :grade_level
                ORDER BY s.subject_name ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':grade_level' => $gradeLevel]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCourseById(int $courseId): ?array
    {
        $sql = 'SELECT 
                    s.subject_id,
                    s.subject_name,
                    GROUP_CONCAT(DISTINCT CONCAT(c.class_name, " (Lớp ", c.grade_level, ")") SEPARATOR ", ") AS classes,
                    GROUP_CONCAT(DISTINCT u.full_name SEPARATOR ", ") AS teachers
                FROM subjects s
                LEFT JOIN assignments a ON s.subject_id = a.subject_id
                LEFT JOIN classes c ON a.class_id = c.class_id
                LEFT JOIN users u ON a.teacher_id = u.user_id
                WHERE s.subject_id = :subject_id
                GROUP BY s.subject_id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':subject_id' => $courseId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }
}
