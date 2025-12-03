<?php

declare(strict_types=1);

namespace App\Repositories\Concerns;

use App\Models\Model;
use Closure;
use PDO;
use PDOStatement;

trait HydratesModels
{
    /**
     * @template T of Model
     *
     * @param PDOStatement $statement
     * @param class-string<T> $modelClass
     * @return list<T>
     */
    protected function hydrateMany(PDOStatement $statement, string $modelClass): array
    {
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $row) use ($modelClass): Model {
            /** @var T $model */
            $model = $modelClass::fromArray($row);
            return $model;
        }, $rows);
    }

    /**
     * @template T of Model
     *
     * @param PDOStatement $statement
     * @param class-string<T> $modelClass
     * @return T|null
     */
    protected function hydrateOne(PDOStatement $statement, string $modelClass): ?Model
    {
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        /** @var T $model */
        $model = $modelClass::fromArray($row);

        return $model;
    }

    protected function bindParams(PDOStatement $statement, array $params): void
    {
        foreach ($params as $key => $value) {
            $this->bindValue($statement, $key, $value);
        }
    }

    protected function bindValue(PDOStatement $statement, string $key, mixed $value): void
    {
        if (is_int($value)) {
            $statement->bindValue($key, $value, PDO::PARAM_INT);
            return;
        }

        if (is_bool($value)) {
            $statement->bindValue($key, $value, PDO::PARAM_BOOL);
            return;
        }

        if ($value === null) {
            $statement->bindValue($key, null, PDO::PARAM_NULL);
            return;
        }

        $statement->bindValue($key, $value);
    }

    protected function paginate(int $total, int $page, int $perPage): array
    {
        $totalPages = max((int) ceil($total / $perPage), 1);
        $page = min(max($page, 1), $totalPages);
        $hasMore = $page < $totalPages;

        return [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_more' => $hasMore,
        ];
    }

    protected function withTransaction(PDO $pdo, Closure $callback): mixed
    {
        try {
            $pdo->beginTransaction();
            $result = $callback();
            $pdo->commit();

            return $result;
        } catch (\Throwable $throwable) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $throwable;
        }
    }
}
