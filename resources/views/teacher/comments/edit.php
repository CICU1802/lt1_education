<?php
/** @var array $currentUser */
/** @var array $comment */
/** @var array $formData */
/** @var array $classes */
/** @var array $subjects */
/** @var array $commentTypes */
/** @var array $students */
/** @var array $errors */

$pageTitle = $pageTitle ?? 'Chỉnh sửa Nhận xét';

ob_start();
?>
<section class="card">
    <div class="card__header">
        <h2 class="card__title">Chỉnh sửa Nhận xét</h2>
        <div class="card__actions">
            <a href="<?= url_for('teacher/comments') ?>" class="btn btn-ghost"><?= get_icon('arrow-left') ?> Quay lại</a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?= get_icon('alert-circle') ?>
            <ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <div class="card__body">
        <form method="POST" action="<?= url_for('teacher/comments/' . $comment['comment_id'] . '/update') ?>" class="comment-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="class_id">Lớp học <span class="required">*</span></label>
                    <select name="class_id" id="class_id" class="form-control" required>
                        <option value="">-- Chọn lớp học --</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= $class['class_id'] ?>" <?= (string)$formData['class_id'] === (string)$class['class_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($class['class_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="student_id">Học sinh <span class="required">*</span></label>
                    <select name="student_id" id="student_id" class="form-control" required <?= empty($students) ? 'disabled' : '' ?>>
                        <?php if (!empty($students)): ?>
                            <option value="">-- Chọn học sinh --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= $student['user_id'] ?>" <?= (string)$formData['student_id'] === (string)$student['user_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($student['full_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php elseif (!empty($formData['class_id'])): ?>
                            <option value="">-- Không có học sinh --</option>
                        <?php else: ?>
                            <option value="">-- Chọn lớp trước --</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="subject_id">Môn học</label>
                    <select name="subject_id" id="subject_id" class="form-control">
                        <option value="">-- Nhận xét chung (không chọn môn) --</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?= $subject['subject_id'] ?>" <?= (string)$formData['subject_id'] === (string)$subject['subject_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subject['subject_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="comment_date">Ngày nhận xét <span class="required">*</span></label>
                    <input type="date" name="comment_date" id="comment_date" class="form-control" value="<?= htmlspecialchars($formData['comment_date']) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Loại nhận xét <span class="required">*</span></label>
                <div class="radio-group">
                    <?php foreach ($commentTypes as $key => $label): ?>
                        <label class="radio-label">
                            <input type="radio" name="comment_type" value="<?= $key ?>" <?= (string)$formData['comment_type'] === (string)$key ? 'checked' : '' ?> required>
                            <span><?= htmlspecialchars($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="comment_text">Nội dung nhận xét <span class="required">*</span></label>
                <textarea name="comment_text" id="comment_text" class="form-control" rows="8" required minlength="10" maxlength="5000" placeholder="Nhập nội dung nhận xét cho học sinh..."><?= htmlspecialchars($formData['comment_text']) ?></textarea>
                <small class="form-hint">Từ 10 đến 5000 ký tự</small>
            </div>

            <div class="form-group">
                <small class="text-muted">
                    <?= get_icon('clock') ?> Tạo lúc: <?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?>
                    <?php if ($comment['updated_at']): ?> • Cập nhật: <?= date('d/m/Y H:i', strtotime($comment['updated_at'])) ?><?php endif; ?>
                </small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= get_icon('save') ?> Cập Nhật</button>
                <a href="<?= url_for('teacher/comments') ?>" class="btn btn-ghost"><?= get_icon('x') ?> Hủy bỏ</a>
            </div>
        </form>
    </div>
</section>

<style>
.comment-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
    margin-bottom: 1.5rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: var(--color-text, #333);
}

.required {
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 0.625rem 0.875rem;
    border: 1px solid var(--color-border, #ddd);
    border-radius: 4px;
    font-size: 1rem;
    transition: border-color 0.2s;
}

.form-control:focus {
    outline: none;
    border-color: var(--color-primary, #4CAF50);
    box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
}

.form-control:disabled {
    background-color: #f5f5f5;
    cursor: not-allowed;
}

.form-hint {
    display: block;
    margin-top: 0.25rem;
    font-size: 0.875rem;
    color: var(--color-text-secondary, #666);
}

.radio-group {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
}

.radio-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    cursor: pointer;
    font-weight: normal;
}

.radio-label input[type="radio"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.text-muted {
    color: var(--color-text-secondary, #666);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-actions {
    display: flex;
    gap: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--color-border, #e0e0e0);
}

@media (max-width: 768px) {
    .comment-form .form-row {
        grid-template-columns: 1fr;
    }
    
    .radio-group {
        flex-direction: column;
        gap: 0.75rem;
    }
}
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../layouts/main.php';
?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const classSelect = document.getElementById('class_id');
    const studentSelect = document.getElementById('student_id');

    const escapeHtml = (value) => String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const setPlaceholder = (message, disabled = true) => {
        studentSelect.innerHTML = `<option value="">${message}</option>`;
        studentSelect.disabled = disabled;
    };

    const loadStudents = (classId, selectedStudentId = undefined) => {
        if (!classId) {
            setPlaceholder('-- Chọn lớp trước --');
            return;
        }

        const desiredSelection = selectedStudentId === undefined ? studentSelect.value : selectedStudentId;
        setPlaceholder('Đang tải...');

        fetch('<?= url_for('teacher/comments/students') ?>?class_id=' + encodeURIComponent(classId))
            .then(response => response.json())
            .then(data => {
                if (data.success && Array.isArray(data.students)) {
                    if (data.students.length === 0) {
                        setPlaceholder('-- Không có học sinh --');
                        return;
                    }

                    const options = ['<option value="">-- Chọn học sinh --</option>'];
                    data.students.forEach(student => {
                        const value = String(student.user_id);
                        const selected = value === String(desiredSelection) ? ' selected' : '';
                        options.push(`<option value="${value}"${selected}>${escapeHtml(student.full_name)}</option>`);
                    });
                    studentSelect.innerHTML = options.join('');
                    studentSelect.disabled = false;
                } else {
                    setPlaceholder('-- Không có học sinh --');
                }
            })
            .catch(() => {
                setPlaceholder('-- Lỗi tải dữ liệu --');
            });
    };

    classSelect.addEventListener('change', () => {
        loadStudents(classSelect.value, '');
    });
});
</script>