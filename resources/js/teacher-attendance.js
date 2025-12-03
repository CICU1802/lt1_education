(function () {
    const form = document.querySelector('#attendance-form');
    if (!form) {
        return;
    }

    const bootstrap = window.ATTENDANCE_BOOTSTRAP || {};
    const statusSelects = Array.from(form.querySelectorAll('[data-status-select]'));
    const summaryRoot = document.querySelector('[data-summary]');
    const unsavedOn = summaryRoot ? summaryRoot.querySelector('[data-unsaved-on]') : null;
    const unsavedOff = summaryRoot ? summaryRoot.querySelector('[data-unsaved-off]') : null;
    const flashContainer = document.getElementById('attendance-flash');

    const statusCounters = new Map();
    if (summaryRoot) {
        Array.from(summaryRoot.querySelectorAll('[data-status]')).forEach((node) => {
            const key = node.getAttribute('data-status');
            const valueNode = node.querySelector('.attendance-summary__value');
            if (key && valueNode) {
                statusCounters.set(key, valueNode);
            }
        });
    }

    const toggleUnsaved = (hasChanges) => {
        if (!unsavedOn || !unsavedOff) {
            return;
        }
        if (hasChanges) {
            unsavedOn.hidden = false;
            unsavedOff.hidden = true;
        } else {
            unsavedOn.hidden = true;
            unsavedOff.hidden = false;
        }
    };

    const renderFlash = (type, message) => {
        if (!flashContainer) {
            return;
        }

        const className = type === 'success' ? 'alert alert--success' : 'alert alert--danger';
        flashContainer.innerHTML = `
            <div class="${className}" role="alert">
                <p class="alert__message">${message}</p>
            </div>
        `;
    };

    const countStatuses = () => {
        const totals = {};
        statusCounters.forEach((_, key) => {
            totals[key] = 0;
        });

        statusSelects.forEach((select) => {
            const value = select.value;
            if (typeof totals[value] === 'number') {
                totals[value] += 1;
            }
        });

        statusCounters.forEach((node, key) => {
            node.textContent = typeof totals[key] === 'number' ? totals[key] : '0';
        });

        return totals;
    };

    const updateFromSheet = (sheet) => {
        if (!sheet || !Array.isArray(sheet.records)) {
            return;
        }

        const summary = sheet.summary || {};

        statusSelects.forEach((select) => {
            const row = select.closest('tr');
            const studentId = row ? row.getAttribute('data-student-row') : null;
            if (!studentId) {
                return;
            }

            const record = sheet.records.find((item) => String(item.student_id) === String(studentId));
            if (record) {
                select.value = record.status;
                select.setAttribute('data-default-value', record.status);
            }
        });

        statusCounters.forEach((node, key) => {
            node.textContent = typeof summary[key] === 'number' ? summary[key] : '0';
        });

        toggleUnsaved(false);
    };

    const hasChanges = () => {
        return statusSelects.some((select) => select.getAttribute('data-default-value') !== select.value);
    };

    const serializePayload = () => {
        const payload = {
            class_id: form.querySelector('input[name="class_id"]').value,
            subject_id: form.querySelector('input[name="subject_id"]').value,
            date: form.querySelector('input[name="date"]').value,
            records: [],
        };

        statusSelects.forEach((select) => {
            const row = select.closest('tr');
            const studentId = row ? row.getAttribute('data-student-row') : null;
            if (!studentId) {
                return;
            }

            payload.records.push({
                student_id: Number(studentId),
                status: select.value,
            });
        });

        return payload;
    };

    statusSelects.forEach((select) => {
        select.addEventListener('change', () => {
            countStatuses();
            toggleUnsaved(hasChanges());
        });
    });

    countStatuses();
    toggleUnsaved(false);

    form.addEventListener('submit', async (event) => {
        if (!window.fetch) {
            return;
        }

        event.preventDefault();
        const payload = serializePayload();

        try {
            const response = await fetch(bootstrap.saveUrl || form.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
                credentials: 'same-origin',
            });

            const data = await response.json();
            if (!response.ok || !data.success) {
                const message = data && data.message ? data.message : 'Không thể lưu điểm danh.';
                renderFlash('error', message);
                return;
            }

            renderFlash('success', data.message || 'Đã lưu điểm danh.');
            updateFromSheet(data.sheet);
        } catch (error) {
            renderFlash('error', 'Có lỗi xảy ra khi lưu điểm danh. Vui lòng thử lại.');
            console.error(error);
        }
    });
})();
