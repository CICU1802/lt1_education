<?php

/** @var array $subjects */
/** @var array $schedule */
/** @var array $documents */
/** @var array $classInfo */
/** @var int|null $selectedSubjectId */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */
/** @var array $documentStats */
/** @var string|null $searchTerm */
/** @var string|null $currentDayLabel */
/** @var array $learningTools */
/** @var array $pagination */

$pageTitle = $pageTitle ?? 'Góc học tập';
$success = $success ?? null;
$errors = $errors ?? [];
$subjects = $subjects ?? [];
$schedule = $schedule ?? [];
$documents = $documents ?? [];
$classInfo = $classInfo ?? [];
$selectedSubjectId = $selectedSubjectId ?? null;
$searchTerm = $searchTerm ?? null;
$documentStats = $documentStats ?? ['total' => 0, 'subjects' => []];
$currentDayLabel = $currentDayLabel ?? null;
$learningTools = $learningTools ?? [];
$pagination = $pagination ?? [
    'total' => count($documents),
    'perPage' => count($documents),
    'page' => 1,
    'totalPages' => 1,
    'from' => count($documents) ? 1 : 0,
    'to' => count($documents),
    'hasPrevious' => false,
    'hasNext' => false,
];
$hasFlash = $success || !empty($errors);

$formatDate = static function (?string $value): string {
    if (!$value) {
        return '—';
    }
    $timestamp = strtotime($value);
    return $timestamp ? date('d/m/Y H:i', $timestamp) : $value;
};

$buildPageUrl = static function (int $page) use ($selectedSubjectId, $searchTerm) {
    $params = ['page' => $page];
    if ($selectedSubjectId) {
        $params['subject_id'] = $selectedSubjectId;
    }
    if ($searchTerm) {
        $params['search'] = $searchTerm;
    }

    $query = http_build_query($params);
    $baseUrl = url_for('student/learning-hub');

    return $query ? $baseUrl . '?' . $query : $baseUrl;
};

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Góc học tập</h2>
            <p class="card__meta">Xem thời khóa biểu theo tuần và truy cập tài liệu do giáo viên cung cấp.</p>
            <p class="card__meta">
                <?php if (!empty($classInfo['name'])): ?>Lớp <?= htmlspecialchars($classInfo['name']) ?><?php endif; ?>
                <?php if (!empty($classInfo['grade_level'])): ?> · Khối <?= htmlspecialchars($classInfo['grade_level']) ?><?php endif; ?>
                <?php if (!empty($classInfo['homeroom_teacher'])): ?> · GVCN: <?= htmlspecialchars($classInfo['homeroom_teacher']) ?><?php endif; ?>
            </p>
        </div>
        <form class="horizontal-form" method="get" action="<?= htmlspecialchars(url_for('student/learning-hub')) ?>">
            <label class="form-control">
                <span class="form-control__label">Lọc theo môn</span>
                <select name="subject_id">
                    <option value="">Tất cả môn học</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?= htmlspecialchars((string)$subject['id']) ?>" <?= !empty($subject['selected']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($subject['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-control form-control--grow">
                <span class="form-control__label">Tìm kiếm tài liệu</span>
                <input type="search" name="search" value="<?= htmlspecialchars((string)$searchTerm) ?>" placeholder="Nhập tên tài liệu hoặc môn học...">
            </label>
            <button class="btn btn-secondary" type="submit">Áp dụng</button>
        </form>
    </div>
</section>

<?php if ($hasFlash): ?>
    <div class="flash-stack">
        <?php include __DIR__ . '/../components/flash.php'; ?>
    </div>
<?php endif; ?>

<div class="dashboard-panels">
    <div class="panel-stack">
        <section class="card">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Thời khóa biểu trong tuần</h3>
                    <p class="card__meta">Sắp xếp theo thứ tự thứ trong tuần. Chúc bạn học tập hiệu quả!</p>
                </div>
            </div>
            <?php if (!empty($schedule)): ?>
                <div class="schedule-grid">
                    <?php foreach ($schedule as $dayLabel => $sessions): ?>
                        <?php $dayClasses = 'schedule-day' . ($currentDayLabel && $dayLabel === $currentDayLabel ? ' schedule-day--today' : ''); ?>
                        <article class="<?= $dayClasses ?>">
                            <h4 class="schedule-day__title"><?= htmlspecialchars($dayLabel) ?></h4>
                            <?php if (!empty($sessions)): ?>
                                <ul class="list-block">
                                    <?php foreach ($sessions as $session): ?>
                                        <?php $itemClasses = !empty($session['is_today']) ? 'list-block__item list-block__item--active' : 'list-block__item'; ?>
                                        <li class="<?= $itemClasses ?>">
                                            <strong><?= htmlspecialchars($session['subject_name']) ?></strong>
                                            <span class="card__meta">
                                                <?= htmlspecialchars($session['time_range']) ?>
                                                <?php if (!empty($session['teacher_name'])): ?> · <?= htmlspecialchars($session['teacher_name']) ?><?php endif; ?>
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="card__meta">Không có tiết học.</p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="card__meta">Chưa có thời khóa biểu nào được phân công cho lớp bạn.</p>
            <?php endif; ?>
        </section>
    </div>

    <div class="panel-stack">
        <section class="card" id="learning-documents">
            <div class="card__header">
                <div>
                    <h3 class="card__title">Tài liệu học tập</h3>
                    <p class="card__meta">
                        <?= $selectedSubjectId ? 'Chỉ hiển thị tài liệu thuộc môn đã chọn.' : 'Danh sách tài liệu mới nhất từ giáo viên.' ?>
                        <?php if ($searchTerm): ?> · Từ khóa: “<?= htmlspecialchars($searchTerm) ?>”<?php endif; ?>
                    </p>
                </div>
                <div class="badge-group" aria-label="Thống kê tài liệu">
                    <span class="badge badge--muted">Tổng: <?= (int)$documentStats['total'] ?></span>
                    <?php foreach (array_slice($documentStats['subjects'], 0, 3) as $subjectStat): ?>
                        <span class="badge badge--muted"><?= htmlspecialchars($subjectStat['subject']) ?> · <?= (int)$subjectStat['count'] ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (!empty($documents)): ?>
                <ul class="list-block">
                    <?php foreach ($documents as $document): ?>
                        <li class="list-block__item">
                            <div class="list-block__title">
                                <span class="list-block__icon" aria-hidden="true"><?= get_icon($document['file_icon']); ?></span>
                                <strong><?= htmlspecialchars($document['title']) ?></strong>
                            </div>
                            <span class="card__meta">
                                <?= htmlspecialchars($document['subject_name'] ?? '') ?> · <?= htmlspecialchars($formatDate($document['uploaded_at'] ?? null)) ?>
                                <?php if (!empty($document['author'])): ?> · <?= htmlspecialchars($document['author']) ?><?php endif; ?>
                                <?php if (!empty($document['file_extension'])): ?> · <?= strtoupper(htmlspecialchars($document['file_extension'])) ?><?php endif; ?>
                            </span>
                            <?php if (!empty($document['file_path'])): ?>
                                <div class="card__actions">
                                    <a class="btn btn-ghost" href="<?= htmlspecialchars($document['file_path']) ?>" target="_blank" rel="noopener">Tải xuống</a>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (($pagination['total'] ?? 0) > ($pagination['perPage'] ?? 0)): ?>
                    <?php
                    $currentPage = (int)($pagination['page'] ?? 1);
                    $totalPages = (int)($pagination['totalPages'] ?? 1);
                    $window = 2;
                    $startPage = max(1, $currentPage - $window);
                    $endPage = min($totalPages, $currentPage + $window);
                    if ($endPage - $startPage < $window * 2) {
                        $startPage = max(1, $endPage - $window * 2);
                        $endPage = min($totalPages, $startPage + $window * 2);
                    }
                    ?>
                    <nav class="pagination" aria-label="Phân trang tài liệu">
                        <p class="pagination__summary">
                            Hiển thị <?= htmlspecialchars((string)$pagination['from']) ?>–<?= htmlspecialchars((string)$pagination['to']) ?> trong tổng số <?= htmlspecialchars((string)$pagination['total']) ?> tài liệu.
                        </p>
                        <ul class="pagination__list">
                            <li>
                                <?php if (!empty($pagination['hasPrevious'])): ?>
                                    <a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl($currentPage - 1)) ?>" rel="prev">Trước</a>
                                <?php else: ?>
                                    <span class="pagination__link pagination__link--disabled">Trước</span>
                                <?php endif; ?>
                            </li>
                            <?php if ($startPage > 1): ?>
                                <li><a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl(1)) ?>">1</a></li>
                                <?php if ($startPage > 2): ?>
                                    <li><span class="pagination__ellipsis">…</span></li>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php for ($page = $startPage; $page <= $endPage; $page++): ?>
                                <li>
                                    <?php if ($page === $currentPage): ?>
                                        <span class="pagination__link pagination__link--active" aria-current="page"><?= htmlspecialchars((string)$page) ?></span>
                                    <?php else: ?>
                                        <a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl($page)) ?>"><?= htmlspecialchars((string)$page) ?></a>
                                    <?php endif; ?>
                                </li>
                            <?php endfor; ?>
                            <?php if ($endPage < $totalPages): ?>
                                <?php if ($endPage < $totalPages - 1): ?>
                                    <li><span class="pagination__ellipsis">…</span></li>
                                <?php endif; ?>
                                <li><a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl($totalPages)) ?>"><?= htmlspecialchars((string)$totalPages) ?></a></li>
                            <?php endif; ?>
                            <li>
                                <?php if (!empty($pagination['hasNext'])): ?>
                                    <a class="pagination__link" href="<?= htmlspecialchars($buildPageUrl($currentPage + 1)) ?>" rel="next">Sau</a>
                                <?php else: ?>
                                    <span class="pagination__link pagination__link--disabled">Sau</span>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h4>Chưa có tài liệu phù hợp</h4>
                    <p>Hãy kiểm tra lại sau hoặc chọn môn học khác.</p>
                    <?php if ($searchTerm): ?>
                        <p class="card__meta">Gợi ý: thử tìm với từ khóa khác hoặc xóa bộ lọc.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php if (!empty($learningTools)): ?>
            <section class="card">
                <div class="card__header">
                    <div>
                        <h3 class="card__title">Công cụ hỗ trợ học tập</h3>
                        <p class="card__meta">Khám phá các nền tảng giúp bạn ôn luyện hiệu quả hơn.</p>
                    </div>
                </div>
                <ul class="list-block">
                    <?php foreach ($learningTools as $tool): ?>
                        <li class="list-block__item">
                            <div class="list-block__title">
                                <span class="list-block__icon" aria-hidden="true"><?= get_icon($tool['icon']); ?></span>
                                <strong><?= htmlspecialchars($tool['name']) ?></strong>
                            </div>
                            <span class="card__meta"><?= htmlspecialchars($tool['description']) ?></span>
                            <div class="card__actions">
                                <a class="btn btn-ghost" href="<?= htmlspecialchars($tool['url']) ?>" target="_blank" rel="noopener">Mở trang</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/main.php';
?>
