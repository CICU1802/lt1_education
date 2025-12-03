<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Repositories\Interfaces\AnnouncementRepositoryInterface;
use DateTimeImmutable;

class AnnouncementService
{
    private const TARGET_ROLES = ['ALL', 'TEACHER', 'STUDENT'];

    public function __construct(private AnnouncementRepositoryInterface $repository)
    {
    }

    public function listAnnouncements(int $page = 1, int $perPage = 10): array
    {
        $perPage = $this->clamp($perPage, 5, 50);
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $total = $this->repository->countAll();
        $totalPages = (int) max(1, ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $rows = $this->repository->paginate($perPage, $offset);

        $items = array_map([$this, 'transformRow'], $rows);

        return [
            'items' => array_values(array_filter($items, static fn ($item) => $item !== null)),
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $totalPages,
            ],
        ];
    }

    public function createAnnouncement(int $authorId, array $input): array
    {
        if ($authorId <= 0) {
            return ['success' => false, 'errors' => ['author' => 'Phiên làm việc không hợp lệ.']];
        }

        $payload = $this->sanitize($input);
        $validation = $this->validate($payload);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }

        $id = $this->repository->create([
            'title' => $payload['title'],
            'content' => $payload['content'],
            'target_role' => $payload['target_role'],
            'author_id' => $authorId,
        ]);

        $announcement = $this->repository->find($id);
        if ($announcement === null) {
            return ['success' => false, 'errors' => ['announcement' => 'Không thể tải thông báo sau khi tạo.']];
        }

        return ['success' => true, 'announcement' => $this->transformRow($announcement)];
    }

    public function updateAnnouncement(int $id, array $input): array
    {
        $existing = $this->repository->find($id);
        if ($existing === null) {
            return ['success' => false, 'errors' => ['announcement' => 'Thông báo không tồn tại.']];
        }

        $payload = $this->sanitize($input);
        $validation = $this->validate($payload);
        if (!$validation['valid']) {
            return ['success' => false, 'errors' => $validation['errors']];
        }

        $updated = $this->repository->update($id, [
            'title' => $payload['title'],
            'content' => $payload['content'],
            'target_role' => $payload['target_role'],
        ]);

        if (!$updated) {
            return ['success' => false, 'errors' => ['announcement' => 'Không thể cập nhật thông báo.']];
        }

        $announcement = $this->repository->find($id);
        if ($announcement === null) {
            return ['success' => false, 'errors' => ['announcement' => 'Không thể tải thông báo sau khi cập nhật.']];
        }

        return ['success' => true, 'announcement' => $this->transformRow($announcement)];
    }

    public function deleteAnnouncement(int $id): array
    {
        $existing = $this->repository->find($id);
        if ($existing === null) {
            return ['success' => false, 'errors' => ['announcement' => 'Thông báo không tồn tại.']];
        }

        $deleted = $this->repository->delete($id);

        return ['success' => (bool) $deleted];
    }

    private function sanitize(array $input): array
    {
        return [
            'title' => trim((string) ($input['title'] ?? '')),
            'content' => trim((string) ($input['content'] ?? '')),
            'target_role' => strtoupper(trim((string) ($input['target_role'] ?? 'ALL'))),
        ];
    }

    private function validate(array $payload): array
    {
        $errors = [];

        if ($payload['title'] === '') {
            $errors['title'] = 'Vui lòng nhập tiêu đề thông báo.';
        } elseif (mb_strlen($payload['title']) > 255) {
            $errors['title'] = 'Tiêu đề không được vượt quá 255 ký tự.';
        }

        if ($payload['content'] === '') {
            $errors['content'] = 'Nội dung không được để trống.';
        }

        if (!in_array($payload['target_role'], self::TARGET_ROLES, true)) {
            $errors['target_role'] = 'Đối tượng nhận thông báo không hợp lệ.';
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, mixed>|null $row
     */
    private function transformRow(?array $row): ?array
    {
        if ($row === null) {
            return null;
        }

        $createdAt = $row['created_at'] ?? null;

        return [
            'id' => (int) ($row['announcement_id'] ?? 0),
            'title' => (string) ($row['title'] ?? ''),
            'content' => (string) ($row['content'] ?? ''),
            'target_role' => (string) ($row['target_role'] ?? 'ALL'),
            'target_label' => $this->labelForRole((string) ($row['target_role'] ?? 'ALL')),
            'author_id' => (int) ($row['author_id'] ?? 0),
            'author_name' => (string) ($row['full_name'] ?? ''),
            'created_at' => $createdAt,
            'created_at_label' => $this->formatDate($createdAt),
        ];
    }

    private function labelForRole(string $role): string
    {
        return match ($role) {
            'TEACHER' => 'Giáo viên',
            'STUDENT' => 'Học sinh',
            default => 'Toàn trường',
        };
    }

    private function formatDate(?string $value): string
    {
        if (!$value) {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value) ?: new DateTimeImmutable($value);

        return $date->format('d/m/Y H:i');
    }

    private function clamp(int $value, int $min, int $max): int
    {
        return max($min, min($max, $value));
    }
}
