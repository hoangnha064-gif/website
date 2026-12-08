<?php
$pageTitle = 'Lỗi 404 ';
$content = static function (): void { ?>
<div class="text-center py-5">
<h1 class="display-1 fw-bold text-primary">404</h1>
<p class="fs-4 text-muted">Không tìm thấy trang bạn yêu cầu.</p>
<a href="<?= e(base_url('')) ?>" class="btn btn-primary">Về trang chủ</a>
</div>
<?php };
require __DIR__ . '/../layouts/main.php';
