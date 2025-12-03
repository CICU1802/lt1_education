<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Comment;
use App\Repositories\Concerns\HydratesModels;
use PDO;
use RuntimeException;

class CommentRepository
{
    use HydratesModels;

    private PDO $pdo;

    public function __construct(Database $database)
    {
        $pdo = $database->pdo();
        if ($pdo === null) {
            throw new RuntimeException('Database connection is not available.');
        }

        $this->pdo = $pdo;
    }

    /**
     * @return list<Comment>
     */
    public function getAll(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT c.*, s.full_name AS student_name, s.email AS student_email,
                       t.full_name AS teacher_name, cl.class_name, sub.subject_name
                FROM comments c
                INNER JOIN users s ON c.student_id = s.user_id
                INNER JOIN users t ON c.teacher_id = t.user_id
                INNER JOIN classes cl ON c.class_id = cl.class_id
                LEFT JOIN subjects sub ON c.subject_id = sub.subject_id
                WHERE 1 = 1';

        $params = [];
        $sql .= $this->applyFilters($filters, $params);
        $sql .= ' ORDER BY c.comment_date DESC, c.created_at DESC
                  LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<Comment> $comments */
        $comments = $this->hydrateMany($stmt, Comment::class);

        return $comments;
    }

    public function count(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*)
                FROM comments c
                WHERE 1 = 1';

        $params = [];
        $sql .= $this->applyFilters($filters, $params);

        $stmt = $this->pdo->prepare($sql);
        $this->bindParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function getById(int $commentId): ?Comment
    {
        $sql = 'SELECT c.*, s.full_name AS student_name, s.email AS student_email,
                       t.full_name AS teacher_name, cl.class_name, sub.subject_name
                FROM comments c
                INNER JOIN users s ON c.student_id = s.user_id
                INNER JOIN users t ON c.teacher_id = t.user_id
                INNER JOIN classes cl ON c.class_id = cl.class_id
                LEFT JOIN subjects sub ON c.subject_id = sub.subject_id
                WHERE c.comment_id = :comment_id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':comment_id', $commentId, PDO::PARAM_INT);
        $stmt->execute();

        /** @var Comment|null $comment */
        $comment = $this->hydrateOne($stmt, Comment::class);

        return $comment;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO comments (student_id, teacher_id, class_id, subject_id, comment_type, comment_text, comment_date)
                VALUES (:student_id, :teacher_id, :class_id, :subject_id, :comment_type, :comment_text, :comment_date)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':student_id', $data['student_id'], PDO::PARAM_INT);
        $stmt->bindValue(':teacher_id', $data['teacher_id'], PDO::PARAM_INT);
        $stmt->bindValue(':class_id', $data['class_id'], PDO::PARAM_INT);
        $stmt->bindValue(':subject_id', $data['subject_id'] ?? null, $data['subject_id'] !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':comment_type', $data['comment_type']);
        $stmt->bindValue(':comment_text', $data['comment_text']);
        $stmt->bindValue(':comment_date', $data['comment_date']);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $commentId, array $data): bool
    {
        $sql = 'UPDATE comments
                SET student_id = :student_id,
                    class_id = :class_id,
                    subject_id = :subject_id,
                    comment_type = :comment_type,
                    comment_text = :comment_text,
                    comment_date = :comment_date
                WHERE comment_id = :comment_id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':comment_id', $commentId, PDO::PARAM_INT);
        $stmt->bindValue(':student_id', $data['student_id'], PDO::PARAM_INT);
        $stmt->bindValue(':class_id', $data['class_id'], PDO::PARAM_INT);
        $stmt->bindValue(':subject_id', $data['subject_id'] ?? null, $data['subject_id'] !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':comment_type', $data['comment_type']);
        $stmt->bindValue(':comment_text', $data['comment_text']);
        $stmt->bindValue(':comment_date', $data['comment_date']);

        return $stmt->execute();
    }

    public function delete(int $commentId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM comments WHERE comment_id = :comment_id');
        $stmt->bindValue(':comment_id', $commentId, PDO::PARAM_INT);

        return $stmt->execute();
    }

    /**
     * @return list<Comment>
     */
    public function getRecentForStudent(int $studentId, int $limit = 5): array
    {
        return $this->getAll(['student_id' => $studentId], $limit, 0);
    }

    /**
     * @return list<Comment>
     */
    public function getRecentCommentsForStudent(int $studentId, int $days = 30): array
    {
        $sql = 'SELECT c.*, t.full_name AS teacher_name, cl.class_name, sub.subject_name
                FROM comments c
                INNER JOIN users t ON c.teacher_id = t.user_id
                INNER JOIN classes cl ON c.class_id = cl.class_id
                LEFT JOIN subjects sub ON c.subject_id = sub.subject_id
                WHERE c.student_id = :student_id
                  AND c.created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                ORDER BY c.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<Comment> $comments */
        $comments = $this->hydrateMany($stmt, Comment::class);

        return $comments;
    }

    public function teacherOwnsComment(int $commentId, int $teacherId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM comments WHERE comment_id = :comment_id AND teacher_id = :teacher_id');
        $stmt->bindValue(':comment_id', $commentId, PDO::PARAM_INT);
        $stmt->bindValue(':teacher_id', $teacherId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    public function studentOwnsComment(int $commentId, int $studentId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM comments WHERE comment_id = :comment_id AND student_id = :student_id');
        $stmt->bindValue(':comment_id', $commentId, PDO::PARAM_INT);
        $stmt->bindValue(':student_id', $studentId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    public function getCommentTypes(): array
    {
        return [
            'general' => 'Nhận xét chung',
            'academic' => 'Học tập',
            'behavior' => 'Hạnh kiểm',
            'attendance' => 'Chuyên cần',
        ];
    }

    private function applyFilters(array $filters, array &$params): string
    {
        $conditions = '';

        $map = [
            'student_id' => 'c.student_id',
            'teacher_id' => 'c.teacher_id',
            'class_id' => 'c.class_id',
            'subject_id' => 'c.subject_id',
            'comment_type' => 'c.comment_type',
        ];

        foreach ($map as $key => $column) {
            if (!empty($filters[$key])) {
                $paramKey = ':' . $key;
                $conditions .= " AND {$column} = {$paramKey}";
                $params[$paramKey] = $filters[$key];
            }
        }

        if (!empty($filters['start_date'])) {
            $conditions .= ' AND c.comment_date >= :start_date';
            $params[':start_date'] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $conditions .= ' AND c.comment_date <= :end_date';
            $params[':end_date'] = $filters['end_date'];
        }

        return $conditions;
    }
}
