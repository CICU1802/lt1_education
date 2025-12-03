<?php
/** @var array $schedules */
/** @var array $classOptions */
/** @var array $dayOptions */
/** @var array $filters */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Quản lý thời khóa biểu';
$schedules = $schedules ?? [];
$classOptions = $classOptions ?? [];
$dayOptions = $dayOptions ?? [];
$filters = $filters ?? ['class' => null, 'day' => null, 'search' => null];
$errors = $errors ?? [];
$success = $success ?? null;
$currentUser = $currentUser ?? (Session::get('user') ?? []);
$formState = is_array($formState ?? null) ? $formState : [];
$modalMode = $formState['mode'] ?? null;
$modalOld = array_key_exists('old', $formState) ? $formState['old'] : null;
$modalOldData = is_array($modalOld) ? $modalOld : [];
$modalErrors = $formState['errors'] ?? [];
$modalSubjectOptions = isset($formState['subjectOptions']) && is_array($formState['subjectOptions']) ? $formState['subjectOptions'] : [];
$modalTeacherOptions = isset($formState['teacherOptions']) && is_array($formState['teacherOptions']) ? $formState['teacherOptions'] : [];
$shouldOpenModal = in_array($modalMode, ['create', 'edit'], true) && ($modalOld !== null || !empty($modalErrors));

$dayTabs = ['all' => 'Tất cả'];
foreach ($dayOptions as $value => $label) {
    $dayTabs[$value] = $label;
}

$activeDay = $filters['day'] ?? 'all';
if (!array_key_exists($activeDay, $dayTabs)) {
    $activeDay = 'all';
}

$activeClass = $filters['class'] ?? null;
$searchTerm = $filters['search'] ?? null;

$buildDayUrl = function (string $day) use ($activeClass, $searchTerm) {
    $query = [];
    if ($day !== 'all') {
        $query['day'] = $day;
    }
    if ($activeClass) {
        $query['class'] = $activeClass;
    }
    if ($searchTerm) {
        $query['search'] = $searchTerm;
    }

    $path = url_for('admin/schedules');
    if (!empty($query)) {
        $path .= '?' . http_build_query($query);
    }
    return $path;
};

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">Danh sách lịch học</h2>
            <p class="card__meta">Theo dõi và điều phối môn học, giáo viên theo từng lớp và khung giờ.</p>
        </div>
        <div class="card__actions">
            <button class="btn btn-primary" type="button" data-modal-target="schedule-modal" data-modal-mode="create">
                + Thêm lịch học
            </button>
        </div>
    </div>

    <div class="flash-stack">
        <?php include __DIR__ . '/../../components/flash.php'; ?>
    </div>

    <div class="toolbar">
        <div class="filter-tabs" role="tablist" aria-label="Lọc theo thứ">
            <?php foreach ($dayTabs as $day => $label):
                $isActive = $day === $activeDay;
                ?>
                <a class="filter-tab<?= $isActive ? ' is-active' : '' ?>" href="<?= htmlspecialchars($buildDayUrl($day)) ?>"
                    role="tab" aria-selected="<?= $isActive ? 'true' : 'false' ?>">
                    <?= htmlspecialchars($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <form class="search-form" method="get" action="<?= htmlspecialchars(url_for('admin/schedules')) ?>">
            <input type="hidden" name="day" value="<?= htmlspecialchars($activeDay) ?>">
            <div class="input-group">
                <label class="sr-only" for="filterClass">Lọc theo lớp</label>
                <select class="form-control" id="filterClass" name="class">
                    <option value="">Tất cả lớp học</option>
                    <?php foreach ($classOptions as $class): ?>
                        <option value="<?= htmlspecialchars((string) $class['id']) ?>"
                            <?= (string) $activeClass === (string) $class['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($class['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input class="form-input" type="search" name="search"
                    value="<?= htmlspecialchars((string) $searchTerm) ?>"
                    placeholder="Tìm theo môn học hoặc giáo viên..." aria-label="Tìm kiếm lịch học">
                <button class="btn btn-secondary" type="submit">Lọc</button>
            </div>
        </form>
    </div>

    <?php if (!empty($schedules)): ?>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Lớp học</th>
                        <th scope="col">Môn học</th>
                        <th scope="col">Giáo viên</th>
                        <th scope="col">Thứ</th>
                        <th scope="col">Thời gian</th>
                        <th scope="col" class="text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedules as $schedule):
                        $dataset = json_encode([
                            'id' => $schedule['id'],
                            'class_id' => $schedule['class_id'],
                            'subject_id' => $schedule['subject_id'],
                            'teacher_id' => $schedule['teacher_id'],
                            'day_of_week' => $schedule['day'],
                            'start_time' => $schedule['start_time'],
                            'end_time' => $schedule['end_time'],
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

                        $deleteLabelParts = [
                            $schedule['class_name'] ?? '',
                            $schedule['subject_name'] ?? '',
                        ];

                        if (!empty($schedule['day_label']) && !empty($schedule['time_range'])) {
                            $deleteLabelParts[] = $schedule['day_label'] . ' ' . $schedule['time_range'];
                        }

                        $deleteLabel = implode(' · ', array_filter($deleteLabelParts));
                        $redirectClassValue = $activeClass !== null ? (string) $activeClass : '';
                        $redirectDayValue = $activeDay !== 'all' ? $activeDay : '';
                        ?>
                        <tr>
                            <td>
                                <div class="table-user">
                                    <span class="table-user__name"><?= htmlspecialchars($schedule['class_name']) ?></span>
                                    <span class="table-user__meta">Khối
                                        <?= htmlspecialchars((string) $schedule['class_grade']) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="table-user__account">
                                    <span><?= htmlspecialchars($schedule['subject_name']) ?></span>
                                    <span
                                        class="table-user__meta">#<?= htmlspecialchars((string) $schedule['subject_id']) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="table-user__account">
                                    <span><?= htmlspecialchars($schedule['teacher_name']) ?></span>
                                    <span
                                        class="table-user__meta">#<?= htmlspecialchars((string) $schedule['teacher_id']) ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="tag"><?= htmlspecialchars($schedule['day_label']) ?></span>
                            </td>
                            <td>
                                <span class="table-user__meta"><?= htmlspecialchars($schedule['time_range']) ?></span>
                            </td>
                            <td class="table-actions">
                                <button class="btn btn-ghost btn-sm" type="button" data-modal-target="schedule-modal"
                                    data-modal-mode="edit"
                                    data-schedule='<?= htmlspecialchars($dataset, ENT_QUOTES, 'UTF-8') ?>'>
                                    Chỉnh sửa
                                </button>
                                <form class="inline-form" method="post"
                                    action="<?= htmlspecialchars(url_for('admin/schedules/delete')) ?>">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars((string) $schedule['id']) ?>">
                                    <input type="hidden" name="redirect_class"
                                        value="<?= htmlspecialchars($redirectClassValue) ?>">
                                    <input type="hidden" name="redirect_day" value="<?= htmlspecialchars($redirectDayValue) ?>">
                                    <input type="hidden" name="redirect_search"
                                        value="<?= htmlspecialchars((string) $searchTerm) ?>">
                                    <button class="btn btn-danger btn-sm" type="submit"
                                        data-confirm-target="schedule-delete-modal"
                                        data-schedule-label="<?= htmlspecialchars($deleteLabel) ?>">
                                        Xóa
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Chưa có lịch học phù hợp</h3>
            <p>Hãy thêm lịch mới hoặc điều chỉnh bộ lọc tìm kiếm.</p>
            <div class="empty-state__actions">
                <a class="btn btn-primary" href="<?= htmlspecialchars(url_for('admin/schedules/create')) ?>">Thêm lịch
                    học</a>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php
$scriptContext = [
    'filters' => [
        'class' => $filters['class'] ?? null,
        'day' => $filters['day'] ?? null,
        'search' => $filters['search'] ?? null,
    ],
    'modal' => [
        'shouldOpen' => $shouldOpenModal,
        'mode' => $modalMode,
        'old' => $modalOldData,
        'errors' => $modalErrors,
        'options' => [
            'subjects' => array_values($modalSubjectOptions),
            'teachers' => array_values($modalTeacherOptions),
        ],
    ],
    'options' => [
        'subjects' => array_values($modalSubjectOptions),
        'teachers' => array_values($modalTeacherOptions),
    ],
    'routes' => [
        'create' => url_for('admin/schedules'),
        'update' => url_for('admin/schedules/update'),
        'delete' => url_for('admin/schedules/delete'),
        'options' => url_for('admin/schedules/options'),
    ],
];

include __DIR__ . '/partials/schedule-modal.php';
?>

<script>
    window.ADMIN_SCHEDULES_CONTEXT = <?= json_encode($scriptContext, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>
<script src="<?= htmlspecialchars(asset_url('js/admin-schedules.js')) ?>" defer></script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>