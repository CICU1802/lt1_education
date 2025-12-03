<?php

declare(strict_types=1);

namespace App\Repositories\Teacher;

use App\Core\Database;
use App\Repositories\Interfaces\TeacherGradeRepositoryInterface;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

class TeacherGradeRepository implements TeacherGradeRepositoryInterface
{
    private PDO $pdo;

    public function __construct(Database $database)
    {
        $pdo = $database->pdo();
        if ($pdo === null) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    public function listGradeColumns(int $teacherId, int $classId): array
    {
        $sql = 'SELECT gc.column_id, gc.column_name, gc.weight, gc.subject_id, sub.subject_name,
                       (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = gc.class_id) AS student_count,
                       (SELECT COUNT(*) FROM grades g WHERE g.column_id = gc.column_id) AS graded_count,
                       (SELECT AVG(g.score) FROM grades g WHERE g.column_id = gc.column_id) AS average_score
                FROM grade_columns gc
                INNER JOIN subjects sub ON sub.subject_id = gc.subject_id
                INNER JOIN assignments a ON a.class_id = gc.class_id AND a.subject_id = gc.subject_id AND a.teacher_id = :teacher_id
                WHERE gc.class_id = :class_id
                ORDER BY gc.column_id DESC';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function findGradeColumn(int $teacherId, int $columnId): ?array
    {
        $sql = 'SELECT gc.column_id, gc.class_id, gc.subject_id, gc.column_name, gc.weight,
                       sub.subject_name, c.class_name, c.grade_level,
                       (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = gc.class_id) AS student_count,
                       (SELECT COUNT(*) FROM grades g WHERE g.column_id = gc.column_id) AS graded_count,
                       (SELECT AVG(g.score) FROM grades g WHERE g.column_id = gc.column_id) AS average_score
                FROM grade_columns gc
                INNER JOIN assignments a ON a.class_id = gc.class_id AND a.subject_id = gc.subject_id AND a.teacher_id = :teacher_id
                INNER JOIN subjects sub ON sub.subject_id = gc.subject_id
                INNER JOIN classes c ON c.class_id = gc.class_id
                WHERE gc.column_id = :column_id
                LIMIT 1';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':column_id' => $columnId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $row ?: null;
    }

    public function createGradeColumn(int $teacherId, array $data): int
    {
        $sql = 'INSERT INTO grade_columns (class_id, subject_id, column_name, weight)
                SELECT :class_id, :subject_id, :column_name, :weight
                WHERE EXISTS (
                    SELECT 1 FROM assignments a
                    WHERE a.class_id = :class_id
                      AND a.subject_id = :subject_id
                      AND a.teacher_id = :teacher_id
                )';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':class_id' => $data['class_id'],
            ':subject_id' => $data['subject_id'],
            ':column_name' => $data['column_name'],
            ':weight' => $data['weight'],
            ':teacher_id' => $teacherId,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateGradeColumn(int $teacherId, int $columnId, array $data): bool
    {
        $sql = 'UPDATE grade_columns gc
                INNER JOIN assignments a ON a.class_id = gc.class_id AND a.subject_id = gc.subject_id AND a.teacher_id = :teacher_id
                SET gc.column_name = :column_name, gc.weight = :weight
                WHERE gc.column_id = :column_id';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':teacher_id' => $teacherId,
            ':column_name' => $data['column_name'],
            ':weight' => $data['weight'],
            ':column_id' => $columnId,
        ]);
    }

    public function deleteGradeColumn(int $teacherId, int $columnId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $deleteGrades = $this->pdo->prepare('DELETE g FROM grades g
                INNER JOIN grade_columns gc ON gc.column_id = g.column_id
                INNER JOIN assignments a ON a.class_id = gc.class_id AND a.subject_id = gc.subject_id AND a.teacher_id = :teacher_id
                WHERE g.column_id = :column_id');
            $deleteGrades->execute([
                ':teacher_id' => $teacherId,
                ':column_id' => $columnId,
            ]);

            $deleteColumn = $this->pdo->prepare('DELETE gc FROM grade_columns gc
                INNER JOIN assignments a ON a.class_id = gc.class_id AND a.subject_id = gc.subject_id AND a.teacher_id = :teacher_id
                WHERE gc.column_id = :column_id');
            $deleteColumn->execute([
                ':teacher_id' => $teacherId,
                ':column_id' => $columnId,
            ]);

            $this->pdo->commit();
            return true;
        } catch (PDOException) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function listStudentsForClass(int $classId): array
    {
        $sql = 'SELECT e.student_id, u.full_name, u.email
                FROM enrollments e
                INNER JOIN users u ON u.user_id = e.student_id
                WHERE e.class_id = :class_id
                ORDER BY u.full_name ASC';

        $stmt = $this->prepareAndExecute($sql, [
            ':class_id' => $classId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getGradesForColumn(int $columnId): array
    {
        $sql = 'SELECT g.grade_id, g.student_id, g.score, g.grade_date
                FROM grades g
                WHERE g.column_id = :column_id';

        $stmt = $this->prepareAndExecute($sql, [
            ':column_id' => $columnId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<int, array{student_id: int, score: float|null, grade_date: string|null}> $grades
     */
    public function upsertGrades(int $columnId, array $grades): void
    {
        $deleteStmt = $this->pdo->prepare('DELETE FROM grades WHERE column_id = :column_id AND student_id = :student_id');
        $insertStmt = $this->pdo->prepare('INSERT INTO grades (student_id, column_id, score, grade_date)
                VALUES (:student_id, :column_id, :score, :grade_date)');

        foreach ($grades as $grade) {
            $deleteStmt->execute([
                ':column_id' => $columnId,
                ':student_id' => $grade['student_id'],
            ]);

            if ($grade['score'] === null) {
                continue;
            }

            $insertStmt->execute([
                ':student_id' => $grade['student_id'],
                ':column_id' => $columnId,
                ':score' => $grade['score'],
                ':grade_date' => $grade['grade_date'] ?? date('Y-m-d'),
            ]);
        }
    }

    public function createSingleGrade(int $columnId, int $studentId, float $score, string $gradeDate): int
    {
        $sql = 'INSERT INTO grades (student_id, column_id, score, grade_date)
                VALUES (:student_id, :column_id, :score, :grade_date)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':student_id' => $studentId,
            ':column_id' => $columnId,
            ':score' => $score,
            ':grade_date' => $gradeDate,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateSingleGrade(int $gradeId, float $score, string $gradeDate): bool
    {
        $sql = 'UPDATE grades SET score = :score, grade_date = :grade_date WHERE grade_id = :grade_id';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':score' => $score,
            ':grade_date' => $gradeDate,
            ':grade_id' => $gradeId,
        ]);
    }

    public function deleteGrade(int $teacherId, int $columnId, int $gradeId): bool
    {
        $sql = 'DELETE g FROM grades g
                INNER JOIN grade_columns gc ON gc.column_id = g.column_id
                INNER JOIN assignments a ON a.class_id = gc.class_id AND a.subject_id = gc.subject_id AND a.teacher_id = :teacher_id
                WHERE g.grade_id = :grade_id AND g.column_id = :column_id';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':teacher_id' => $teacherId,
            ':grade_id' => $gradeId,
            ':column_id' => $columnId,
        ]);
    }

    public function deleteSingleGrade(int $gradeId): bool
    {
        $sql = 'DELETE FROM grades WHERE grade_id = :grade_id';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([':grade_id' => $gradeId]);
    }

    public function relevantSubjectsForClass(int $teacherId, int $classId): array
    {
        $sql = 'SELECT sub.subject_id, sub.subject_name
                FROM assignments a
                INNER JOIN subjects sub ON sub.subject_id = a.subject_id
                WHERE a.teacher_id = :teacher_id AND a.class_id = :class_id
                ORDER BY sub.subject_name ASC';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getClassContext(int $teacherId, int $classId): ?array
    {
        $sql = 'SELECT c.class_id, c.class_name, c.grade_level, COUNT(DISTINCT e.student_id) AS student_count
                FROM assignments a
                INNER JOIN classes c ON c.class_id = a.class_id
                LEFT JOIN enrollments e ON e.class_id = c.class_id
                WHERE a.teacher_id = :teacher_id AND a.class_id = :class_id
                GROUP BY c.class_id, c.class_name, c.grade_level
                LIMIT 1';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':class_id' => $classId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $row ?: null;
    }

    public function verifyTeacherOwnsColumn(int $teacherId, int $columnId): bool
    {
        $sql = 'SELECT COUNT(*)
                FROM grade_columns gc
                INNER JOIN assignments a ON a.class_id = gc.class_id AND a.subject_id = gc.subject_id AND a.teacher_id = :teacher_id
                WHERE gc.column_id = :column_id';

        $stmt = $this->prepareAndExecute($sql, [
            ':teacher_id' => $teacherId,
            ':column_id' => $columnId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function getGradeForStudent(int $columnId, int $studentId): ?array
    {
        $sql = 'SELECT g.grade_id, g.column_id, g.student_id, g.score, g.grade_date
                FROM grades g
                WHERE g.column_id = :column_id AND g.student_id = :student_id
                LIMIT 1';

        $stmt = $this->prepareAndExecute($sql, [
            ':column_id' => $columnId,
            ':student_id' => $studentId,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $row ?: null;
    }

    private function prepareAndExecute(string $sql, array $params): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }
}
