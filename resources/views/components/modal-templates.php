<?php
?>
<div class="modal-backdrop" data-modal="confirm" role="dialog" aria-modal="true" aria-hidden="true">
	<div class="modal">
		<header class="modal__header">
			<h2 class="modal__title">Xác nhận hành động</h2>
			<button class="modal__close" type="button" data-modal-close>
				<?= get_icon('x', ['aria-hidden' => 'true']); ?>
			</button>
		</header>
		<section class="modal__body">
			<p>Bạn có chắc chắn muốn thực hiện hành động này?</p>
		</section>
		<footer class="modal__footer">
			<button class="btn btn-ghost" type="button" data-modal-close>Huỷ</button>
			<button class="btn btn-danger" type="button">Xác nhận</button>
		</footer>
	</div>
</div>

