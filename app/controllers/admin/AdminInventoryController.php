<?php
class AdminInventoryController extends AdminController
{
    private const LOW_STOCK_THRESHOLD = 5;
    public function index(): void
    {
        $lowStockOnly = isset($_GET['low_stock']);
        $sql = "SELECT p.*, pi.file_name AS image FROM products p LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 WHERE p.status='active'";
        if ($lowStockOnly) $sql .= ' AND p.stock < ' . self::LOW_STOCK_THRESHOLD;
        $products = Database::getInstance()->query($sql . ' ORDER BY p.stock ASC')->fetchAll();
        $this->view('admin/inventory/index', ['pageTitle'=>'Quản lý tồn kho','products'=>$products,'lowStockOnly'=>$lowStockOnly,'threshold'=>self::LOW_STOCK_THRESHOLD]);
    }
    public function update(): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        $qty = filter_var($_POST['add_quantity'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        if ($qty === false || $id <= 0) {
            flash('error','Số lượng nhập phải là số nguyên lớn hơn 0.');
        } else {
            $stmt = Database::getInstance()->prepare("UPDATE products SET stock=stock+:qty WHERE id=:id AND status='active'");
            $stmt->execute(['qty'=>$qty,'id'=>$id]);
            if ($stmt->rowCount() === 1) flash('success','Đã nhập thêm ' . $qty . ' sản phẩm vào kho.');
            else flash('error','Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
        }
        $this->redirect('admin/inventory');
    }
}
