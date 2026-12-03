<div class="btn-group mb-3">
    <a href="<?= e(base_url('admin/inventory')) ?>" class="btn btn-outline-secondary <?= !$lowStockOnly ? 'active' : '' ?>">Tất cả</a>
    <a href="<?= e(base_url('admin/inventory?low_stock=1')) ?>" class="btn btn-outline-danger <?= $lowStockOnly ? 'active' : '' ?>">Sắp hết hàng (dưới <?= (int)$threshold ?>)</a>
</div>
<div class="table-responsive"><table class="table table-bordered bg-white align-middle">
<thead class="table-light"><tr><th>Ảnh</th><th>Sản phẩm</th><th>SKU</th><th>Tồn kho hiện tại</th><th>Nhập thêm hàng</th></tr></thead>
<tbody>
<?php foreach ($products as $p): ?>
<tr class="<?= (int)$p['stock'] < $threshold ? 'table-danger' : '' ?>">
<td><img src="<?= e(product_image_url($p['image'],'thumb')) ?>" alt="<?= e($p['name']) ?>" width="48" height="48" style="object-fit:cover" class="rounded border"></td>
<td><?= e($p['name']) ?></td><td><?= e($p['sku']) ?></td>
<td><strong><?= (int)$p['stock'] ?></strong> <?php if ((int)$p['stock'] < $threshold): ?><span class="badge bg-danger">Sắp hết</span><?php endif; ?></td>
<td><form method="POST" action="<?= e(base_url('admin/inventory/update')) ?>" class="d-flex gap-2">
<?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
<input type="number" name="add_quantity" min="1" required class="form-control form-control-sm" placeholder="Số lượng nhập" style="max-width:150px"><button class="btn btn-sm btn-outline-primary">Nhập thêm</button>
</form></td></tr>
<?php endforeach; ?>
<?php if (!$products): ?><tr><td colspan="5" class="text-center text-muted">Không có sản phẩm phù hợp.</td></tr><?php endif; ?>
</tbody></table></div>
