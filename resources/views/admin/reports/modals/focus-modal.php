<div class="modal-backdrop" id="report-focus-modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal">
        <header class="modal__header">
            <h2 class="modal__title" data-focus-modal-title tabindex="-1">Bản ghi nổi bật</h2>
            <button class="modal__close" type="button" data-modal-close aria-label="Đóng">
                <?= get_icon('x', ['aria-hidden' => 'true']); ?>
            </button>
        </header>
        <section class="modal__body">
            <p class="modal__meta" data-focus-modal-meta>—</p>
            <p data-focus-modal-description>Không có dữ liệu hiển thị.</p>
        </section>
        <footer class="modal__footer">
            <button class="btn btn-ghost" type="button" data-modal-close>Đóng</button>
            <a class="btn btn-primary" href="#" target="_blank" rel="noreferrer" data-focus-modal-link>Xem chi tiết</a>
        </footer>
    </div>
</div>
