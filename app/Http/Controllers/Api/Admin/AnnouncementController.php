<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Core\ApiController;
use App\Core\Session;
use App\Repositories\Admin\AnnouncementRepository;
use App\Services\Admin\AnnouncementService;
use RuntimeException;

class AnnouncementController extends ApiController
{
    private AnnouncementService $service;

    public function __construct(?AnnouncementService $service = null)
    {
        parent::__construct();

        if (!function_exists('requireAdminAccess')) {
            throw new RuntimeException('Authorization helper không khả dụng.');
        }

        \requireAdminAccess();

        if ($service !== null) {
            $this->service = $service;
            return;
        }

        $repository = new AnnouncementRepository($this->db);
        $this->service = new AnnouncementService($repository);
    }

    public function index(): void
    {
        $this->requireMethod('GET');

        $page = $this->positiveInt($_GET['page'] ?? '1', 1);
        $limit = $this->positiveInt($_GET['limit'] ?? '10', 10);

        $result = $this->service->listAnnouncements($page, $limit);

        $this->success([
            'announcements' => $result['items'],
            'pagination' => $result['pagination'],
        ]);
    }

    public function store(): void
    {
        $this->requireMethod('POST');

        $payload = $this->getJsonInput() ?? [];

        $currentUser = Session::get('user');
        $authorId = (int) ($currentUser['user_id'] ?? 0);
        if ($authorId <= 0) {
            $this->error('Phiên làm việc không hợp lệ.', 401);
        }

        $result = $this->service->createAnnouncement($authorId, $payload);
        if (!$result['success']) {
            $this->error('Không thể tạo thông báo.', 422, $result['errors'] ?? []);
        }

        $this->success([
            'announcement' => $result['announcement'],
        ], 'Đã tạo thông báo mới.', 201);
    }

    public function update(?string $id = null): void
    {
        $this->requireMethod('PUT');

        $payload = $this->getJsonInput() ?? [];

        $announcementId = $this->resolveIdentifier($id, $payload['id'] ?? ($_GET['id'] ?? null));
        if ($announcementId <= 0) {
            $this->error('ID thông báo không hợp lệ.', 400);
        }

        $result = $this->service->updateAnnouncement($announcementId, $payload);
        if (!$result['success']) {
            $this->error('Không thể cập nhật thông báo.', 422, $result['errors'] ?? []);
        }

        $this->success([
            'announcement' => $result['announcement'],
        ], 'Đã cập nhật thông báo.');
    }

    public function destroy(?string $id = null): void
    {
        $this->requireMethod('DELETE');

        $payload = $this->getJsonInput() ?? [];
        $announcementId = $this->resolveIdentifier($id, $payload['id'] ?? ($_GET['id'] ?? null));
        if ($announcementId <= 0) {
            $this->error('ID thông báo không hợp lệ.', 400);
        }

        $result = $this->service->deleteAnnouncement($announcementId);
        if (!$result['success']) {
            $this->error('Không thể xoá thông báo.', 422, $result['errors'] ?? []);
        }

        $this->success([
            'deleted_id' => $announcementId,
        ], 'Đã xoá thông báo.');
    }

    private function resolveIdentifier(mixed $primary, mixed $fallback): int
    {
        if (is_numeric($primary) && (int) $primary > 0) {
            return (int) $primary;
        }

        if (is_numeric($fallback) && (int) $fallback > 0) {
            return (int) $fallback;
        }

        return 0;
    }

    private function positiveInt(mixed $value, int $default = 1): int
    {
        $intValue = (int) $value;
        return $intValue > 0 ? $intValue : $default;
    }
}
