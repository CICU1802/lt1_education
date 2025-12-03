<?php

declare(strict_types=1);

namespace App\Core;

abstract class ApiController extends Controller
{
    public function __construct()
    {
        parent::__construct();
        header('Content-Type: application/json; charset=utf-8');
    }

    protected function success(mixed $data = null, string $message = '', int $statusCode = 200): void
    {
        http_response_code($statusCode);
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    protected function error(string $message, int $statusCode = 400, mixed $errors = null): void
    {
        http_response_code($statusCode);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    protected function getJsonInput(): ?array
    {
        $input = file_get_contents('php://input');
        if ($input === false) {
            return null;
        }

        return json_decode($input, true);
    }

    protected function isMethod(string $method): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === strtoupper($method);
    }

    protected function requireMethod(string $method): void
    {
        if (!$this->isMethod($method)) {
            $this->error("Method {$method} required", 405);
        }
    }

    protected function validateRequired(array $data, array $requiredFields): bool
    {
        $missing = [];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                $missing[] = $field;
            }
        }

        if ($missing !== []) {
            $this->error('Thiếu thông tin bắt buộc', 400, ['missing_fields' => $missing]);
            return false;
        }

        return true;
    }

    protected function sanitize(mixed $data): mixed
    {
        if (is_array($data)) {
            return array_map([$this, 'sanitize'], $data);
        }

        if (is_string($data)) {
            return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
        }

        return $data;
    }
}
