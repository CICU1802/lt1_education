<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use RuntimeException;

class DocumentRepository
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

    public function getAll(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT d.*,
                       u.full_name AS uploader_name,
                       c.class_name,
                       s.subject_name
                FROM documents d
                LEFT JOIN users u ON d.uploaded_by_id = u.user_id
                LEFT JOIN classes c ON d.class_id = c.class_id
                LEFT JOIN subjects s ON d.subject_id = s.subject_id
                WHERE 1 = 1';

        $params = [];

        if (!empty($filters['class_id'])) {
            $sql .= ' AND d.class_id = :class_id';
            $params[':class_id'] = (int) $filters['class_id'];
        }

        if (!empty($filters['subject_id'])) {
            $sql .= ' AND d.subject_id = :subject_id';
            $params[':subject_id'] = (int) $filters['subject_id'];
        }

        if (!empty($filters['uploaded_by_id'])) {
            $sql .= ' AND d.uploaded_by_id = :uploaded_by_id';
            $params[':uploaded_by_id'] = (int) $filters['uploaded_by_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (d.title LIKE :search OR d.file_type LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= ' ORDER BY d.uploaded_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function count(array $filters = []): int
    {
        $sql = 'SELECT COUNT(*) FROM documents d WHERE 1 = 1';
        $params = [];

        if (!empty($filters['class_id'])) {
            $sql .= ' AND d.class_id = :class_id';
            $params[':class_id'] = (int) $filters['class_id'];
        }

        if (!empty($filters['subject_id'])) {
            $sql .= ' AND d.subject_id = :subject_id';
            $params[':subject_id'] = (int) $filters['subject_id'];
        }

        if (!empty($filters['uploaded_by_id'])) {
            $sql .= ' AND d.uploaded_by_id = :uploaded_by_id';
            $params[':uploaded_by_id'] = (int) $filters['uploaded_by_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (d.title LIKE :search OR d.file_type LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getById(int $documentId): ?array
    {
        $sql = 'SELECT d.*,
                       u.full_name AS uploader_name,
                       c.class_name,
                       s.subject_name
                FROM documents d
                LEFT JOIN users u ON d.uploaded_by_id = u.user_id
                LEFT JOIN classes c ON d.class_id = c.class_id
                LEFT JOIN subjects s ON d.subject_id = s.subject_id
                WHERE d.document_id = :document_id
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':document_id', $documentId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $result ?: null;
    }

    public function create(array $data): int|false
    {
        $sql = 'INSERT INTO documents (title, file_path, file_type, uploaded_by_id, class_id, subject_id)
                VALUES (:title, :file_path, :file_type, :uploaded_by_id, :class_id, :subject_id)';

        $stmt = $this->pdo->prepare($sql);
        $success = $stmt->execute([
            ':title' => $data['title'],
            ':file_path' => $data['file_path'],
            ':file_type' => $data['file_type'],
            ':uploaded_by_id' => $data['uploaded_by_id'],
            ':class_id' => $data['class_id'],
            ':subject_id' => $data['subject_id'],
        ]);

        return $success ? (int) $this->pdo->lastInsertId() : false;
    }

    public function update(int $documentId, array $data): bool
    {
        $sql = 'UPDATE documents
                SET title = :title,
                    class_id = :class_id,
                    subject_id = :subject_id
                WHERE document_id = :document_id';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':title' => $data['title'],
            ':class_id' => $data['class_id'],
            ':subject_id' => $data['subject_id'],
            ':document_id' => $documentId,
        ]);
    }

    public function delete(int $documentId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM documents WHERE document_id = :document_id');
        return $stmt->execute([':document_id' => $documentId]);
    }

    public function getByStudentEnrollment(int $studentId, array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT d.*,
                       u.full_name AS uploader_name,
                       c.class_name,
                       s.subject_name
                FROM documents d
                INNER JOIN enrollments e ON d.class_id = e.class_id
                LEFT JOIN users u ON d.uploaded_by_id = u.user_id
                LEFT JOIN classes c ON d.class_id = c.class_id
                LEFT JOIN subjects s ON d.subject_id = s.subject_id
                WHERE e.student_id = :student_id';

        $params = [':student_id' => $studentId];

        if (!empty($filters['subject_id'])) {
            $sql .= ' AND d.subject_id = :subject_id';
            $params[':subject_id'] = (int) $filters['subject_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (d.title LIKE :search OR d.file_type LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= ' ORDER BY d.uploaded_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function countByStudentEnrollment(int $studentId, array $filters = []): int
    {
        $sql = 'SELECT COUNT(*)
                FROM documents d
                INNER JOIN enrollments e ON d.class_id = e.class_id
                WHERE e.student_id = :student_id';

        $params = [':student_id' => $studentId];

        if (!empty($filters['subject_id'])) {
            $sql .= ' AND d.subject_id = :subject_id';
            $params[':subject_id'] = (int) $filters['subject_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (d.title LIKE :search OR d.file_type LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getByTeacherAssignment(int $teacherId, array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT d.*,
                       u.full_name AS uploader_name,
                       c.class_name,
                       s.subject_name
                FROM documents d
                INNER JOIN assignments a ON d.class_id = a.class_id AND d.subject_id = a.subject_id
                LEFT JOIN users u ON d.uploaded_by_id = u.user_id
                LEFT JOIN classes c ON d.class_id = c.class_id
                LEFT JOIN subjects s ON d.subject_id = s.subject_id
                WHERE a.teacher_id = :teacher_id';

        $params = [':teacher_id' => $teacherId];

        if (!empty($filters['class_id'])) {
            $sql .= ' AND d.class_id = :class_id';
            $params[':class_id'] = (int) $filters['class_id'];
        }

        if (!empty($filters['subject_id'])) {
            $sql .= ' AND d.subject_id = :subject_id';
            $params[':subject_id'] = (int) $filters['subject_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (d.title LIKE :search OR d.file_type LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= ' ORDER BY d.uploaded_at DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function countByTeacherAssignment(int $teacherId, array $filters = []): int
    {
        $sql = 'SELECT COUNT(*)
                FROM documents d
                INNER JOIN assignments a ON d.class_id = a.class_id AND d.subject_id = a.subject_id
                WHERE a.teacher_id = :teacher_id';

        $params = [':teacher_id' => $teacherId];

        if (!empty($filters['class_id'])) {
            $sql .= ' AND d.class_id = :class_id';
            $params[':class_id'] = (int) $filters['class_id'];
        }

        if (!empty($filters['subject_id'])) {
            $sql .= ' AND d.subject_id = :subject_id';
            $params[':subject_id'] = (int) $filters['subject_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (d.title LIKE :search OR d.file_type LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function getFilePath(int $documentId): ?string
    {
        $stmt = $this->pdo->prepare('SELECT file_path FROM documents WHERE document_id = :document_id');
        $stmt->bindValue(':document_id', $documentId, PDO::PARAM_INT);
        $stmt->execute();

        $result = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        return $result ? (string) $result['file_path'] : null;
    }

    public function canTeacherAccess(int $documentId, int $teacherId): bool
    {
        $sql = 'SELECT COUNT(*)
                FROM documents d
                INNER JOIN assignments a ON d.class_id = a.class_id AND d.subject_id = a.subject_id
                WHERE d.document_id = :document_id AND a.teacher_id = :teacher_id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':document_id' => $documentId,
            ':teacher_id' => $teacherId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function canStudentAccess(int $documentId, int $studentId): bool
    {
        $sql = 'SELECT COUNT(*)
                FROM documents d
                INNER JOIN enrollments e ON d.class_id = e.class_id
                WHERE d.document_id = :document_id AND e.student_id = :student_id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':document_id' => $documentId,
            ':student_id' => $studentId,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
