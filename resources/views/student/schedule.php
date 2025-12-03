<?php
/** @var array $classInfo */
/** @var array $scheduleByDay */
/** @var int $currentDay */
/** @var array $dayLabels */
/** @var array $errors */
/** @var string|null $success */
/** @var array $currentUser */

$pageTitle = $pageTitle ?? 'Thời khóa biểu';
$classInfo = $classInfo ?? [];
$scheduleByDay = $scheduleByDay ?? [];
$currentDay = $currentDay ?? 1;
$dayLabels = $dayLabels ?? [];
$errors = $errors ?? [];
$success = $success ?? null;
$hasFlash = $success || !empty($errors);

$periodLabels = [
    1 => 'Tiết 1 (7:00 - 7:45)',
    2 => 'Tiết 2 (7:50 - 8:35)',
    3 => 'Tiết 3 (8:40 - 9:25)',
    4 => 'Tiết 4 (9:30 - 10:15)',
    5 => 'Tiết 5 (10:20 - 11:05)',
    6 => 'Giải lao trưa',
    7 => 'Tiết 6 (13:30 - 14:15)',
    8 => 'Tiết 7 (14:20 - 15:05)',
    9 => 'Tiết 8 (15:10 - 15:55)',
    10 => 'Tiết 9 (16:00 - 16:45)',
];

ob_start();
?>
<section class="card">
    <div class="card__header">
        <div>
            <h2 class="card__title">📅 Thời khóa biểu</h2>
            <p class="card__meta">
                Lớp: <strong><?= htmlspecialchars($classInfo['class_name'] ?? '—') ?></strong>
                <?php if (!empty($classInfo['grade_level'])): ?>
                    · Khối <?= htmlspecialchars($classInfo['grade_level']) ?>
                <?php endif; ?>
            </p>
            <?php if (!empty($classInfo['homeroom_teacher'])): ?>
                <p class="card__meta">GVCN: <?= htmlspecialchars($classInfo['homeroom_teacher']) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($hasFlash): ?>
        <div class="flash-stack">
            <?php include __DIR__ . '/../components/flash.php'; ?>
        </div>
    <?php endif; ?>

    <div class="card__body">
        <!-- Schedule Grid -->
        <div class="schedule-grid">
            <?php for ($day = 1; $day <= 6; $day++): // Monday to Saturday ?>
                <?php 
                $isToday = ($day === $currentDay);
                $dayClasses = $scheduleByDay[$day] ?? [];
                ?>
                <div class="schedule-day <?= $isToday ? 'schedule-day--today' : '' ?>">
                    <div class="schedule-day__header">
                        <h3 class="schedule-day__title">
                            <?= htmlspecialchars($dayLabels[$day] ?? "Ngày $day") ?>
                            <?php if ($isToday): ?>
                                <span class="badge badge--primary">Hôm nay</span>
                            <?php endif; ?>
                        </h3>
                    </div>

                    <div class="schedule-day__body">
                        <?php if (!empty($dayClasses)): ?>
                            <?php foreach ($dayClasses as $class): ?>
                                <div class="schedule-item">
                                    <div class="schedule-item__period">
                                        <?= htmlspecialchars($periodLabels[$class['period']] ?? "Tiết {$class['period']}") ?>
                                    </div>
                                    <div class="schedule-item__subject">
                                        <?= htmlspecialchars($class['subject_name'] ?? '—') ?>
                                    </div>
                                    <?php if (!empty($class['teacher_name'])): ?>
                                        <div class="schedule-item__teacher">
                                            👨‍🏫 <?= htmlspecialchars($class['teacher_name']) ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($class['room'])): ?>
                                        <div class="schedule-item__room">
                                            📍 Phòng <?= htmlspecialchars($class['room']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="schedule-empty">
                                <p>Không có tiết học</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endfor; ?>
        </div>

        <!-- Legend -->
        <div class="schedule-legend">
            <h4>📖 Ghi chú:</h4>
            <ul>
                <li>Tiết 1-5: Buổi sáng (7:00 - 11:05)</li>
                <li>Tiết 6-9: Buổi chiều (13:30 - 16:45)</li>
                <li>Giờ ra chơi: Sau tiết 3 và tiết 5</li>
            </ul>
        </div>
    </div>
</section>

<style>
.schedule-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.schedule-day {
    background: var(--bg-secondary, #f8f9fa);
    border-radius: 12px;
    overflow: hidden;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.schedule-day:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.schedule-day--today {
    border-color: var(--primary-color, #4A4CE6);
    background: linear-gradient(135deg, #f0f0ff 0%, #ffffff 100%);
}

.schedule-day__header {
    background: var(--bg-primary, #fff);
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--border-color, #e0e0e0);
}

.schedule-day--today .schedule-day__header {
    background: linear-gradient(135deg, var(--primary-color, #4A4CE6) 0%, #667eea 100%);
    color: white;
}

.schedule-day__title {
    margin: 0;
    font-size: 1.125rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.badge {
    display: inline-block;
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    border-radius: 6px;
}

.badge--primary {
    background: rgba(255, 255, 255, 0.3);
    color: white;
}

.schedule-day__body {
    padding: 1rem;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.schedule-item {
    background: var(--bg-primary, #fff);
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    transition: transform 0.2s ease;
}

.schedule-item:hover {
    transform: translateX(4px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.schedule-item__period {
    font-size: 0.875rem;
    color: var(--primary-color, #4A4CE6);
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.schedule-item__subject {
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-primary, #222);
    margin-bottom: 0.5rem;
}

.schedule-item__teacher,
.schedule-item__room {
    font-size: 0.875rem;
    color: var(--text-muted, #666);
    margin-top: 0.25rem;
}

.schedule-empty {
    padding: 2rem 1rem;
    text-align: center;
    color: var(--text-muted, #666);
}

.schedule-legend {
    background: var(--bg-secondary, #f8f9fa);
    border-radius: 12px;
    padding: 1.5rem;
    margin-top: 2rem;
}

.schedule-legend h4 {
    margin-top: 0;
    margin-bottom: 1rem;
    color: var(--text-primary, #222);
}

.schedule-legend ul {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.schedule-legend li {
    color: var(--text-muted, #666);
    padding-left: 1.5rem;
    position: relative;
}

.schedule-legend li::before {
    content: '•';
    position: absolute;
    left: 0;
    color: var(--primary-color, #4A4CE6);
    font-weight: bold;
}

@media (max-width: 768px) {
    .schedule-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layouts/main.php';
?>
