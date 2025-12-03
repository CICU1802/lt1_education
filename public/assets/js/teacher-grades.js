/**
 * Teacher Grades Management
 */
document.addEventListener("DOMContentLoaded", () => {
    const modal = document.getElementById("grade-column-modal");
    if (!modal) {
        return;
    }

    const body = document.body;
    const form = modal.querySelector("#grade-column-form");
    const submitButton = modal.querySelector("[data-submit-label]");
    const titleEl = modal.querySelector("[data-modal-title]");

    const errorFields = new Map();
    modal.querySelectorAll("[data-error-for]").forEach((element) => {
        errorFields.set(element.getAttribute("data-error-for"), element);
    });

    const fieldElements = new Map();
    form.querySelectorAll("[data-field]").forEach((element) => {
        fieldElements.set(element.getAttribute("data-field"), element);
    });

    const createAction = form.getAttribute("data-create-action");
    const updateAction = form.getAttribute("data-update-action");

    let activeMode = "create";
    let lastFocusedElement = null;

    const setAria = (element, shouldOpen) => {
        element.setAttribute("aria-hidden", shouldOpen ? "false" : "true");
        element.classList.toggle("is-visible", shouldOpen);
        element.classList.toggle("is-open", shouldOpen);
    };

    const focusFirstInput = () => {
        const firstInput = form.querySelector("input:not([type=hidden]):not([disabled]), select:not([disabled])");
        if (firstInput instanceof HTMLElement) {
            firstInput.focus();
        }
    };

    const applyErrors = (errors = {}) => {
        errorFields.forEach((element, field) => {
            const message = errors[field] || "";
            element.textContent = message;
            if (message) {
                element.classList.add("is-visible");
            } else {
                element.classList.remove("is-visible");
            }
        });
    };

    const setFieldValue = (name, value) => {
        const element = fieldElements.get(name);
        if (!element) {
            return;
        }
        if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
            element.value = value != null ? String(value) : "";
        } else if (element instanceof HTMLSelectElement) {
            element.value = value != null ? String(value) : "";
        }
    };

    const clearForm = () => {
        fieldElements.forEach((element, name) => {
            if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
                if (element.type === "hidden") {
                    return;
                }
                element.value = "";
            } else if (element instanceof HTMLSelectElement) {
                element.selectedIndex = 0;
            }
        });
        applyErrors();
    };

    const setMode = (mode) => {
        activeMode = mode === "edit" ? "edit" : "create";
        form.setAttribute("action", activeMode === "edit" ? updateAction : createAction);
        form.toggleAttribute("data-mode-edit", activeMode === "edit");
        if (submitButton) {
            submitButton.textContent = activeMode === "edit" ? "Lưu thay đổi" : "Tạo cột điểm";
        }
        if (titleEl) {
            titleEl.textContent = activeMode === "edit" ? "Chỉnh sửa cột điểm" : "Thêm cột điểm mới";
        }
    };

    const openModal = (mode, data = {}, errors = {}) => {
        setMode(mode);
        applyErrors(errors);
        clearForm();
        if (mode === "edit") {
            setFieldValue("column_id", data.column_id || data.id || "");
        } else {
            setFieldValue("column_id", "");
        }
        setFieldValue("subject_id", data.subject_id || "");
        setFieldValue("column_name", data.column_name || data.name || "");
        setFieldValue("weight", data.weight || "1");
        lastFocusedElement = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        setAria(modal, true);
        body.classList.add("has-open-modal");
        focusFirstInput();
    };

    const closeModal = () => {
        setAria(modal, false);
        body.classList.remove("has-open-modal");
        if (lastFocusedElement && lastFocusedElement instanceof HTMLElement) {
            lastFocusedElement.focus();
        }
    };

    modal.querySelectorAll("[data-modal-close]").forEach((button) => {
        button.addEventListener("click", closeModal);
    });

    modal.addEventListener("click", (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    modal.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            closeModal();
        }
    });

    document.querySelectorAll("[data-modal-target=grade-column-modal]").forEach((trigger) => {
        trigger.addEventListener("click", () => {
            const mode = trigger.getAttribute("data-modal-mode") === "edit" ? "edit" : "create";
            let columnData = {};
            const dataAttr = trigger.getAttribute("data-column");
            if (dataAttr) {
                try {
                    const parsed = JSON.parse(dataAttr);
                    columnData = parsed || {};
                } catch (error) {
                    console.warn("Error parsing column data:", error);
                }
            }
            openModal(mode, columnData);
        });
    });

    const context = window.GRADE_COLUMN_MODAL_CONTEXT || {};
    if (context.shouldOpen && context.old) {
        const mode = context.old.column_id ? "edit" : "create";
        openModal(mode, context.old, context.errors || {});
    }
});
