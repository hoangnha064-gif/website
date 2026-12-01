<?php
class AdminCouponController extends AdminController
{
    public function index(): void
    {
        $coupons = Coupon::all('created_at DESC');
        $this->view('admin/coupon/index', ['pageTitle' => 'Mã giảm giá', 'coupons' => $coupons]);
    }

    public function add(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf($_POST['csrf_token'] ?? '');
            [$data, $errors] = $this->validateCoupon($_POST);
            if ($errors) {
                flash('error', implode('<br>', array_map('e', $errors)));
                $this->view('admin/coupon/form', ['pageTitle' => 'Thêm mã giảm giá', 'coupon' => $_POST]);
                return;
            }
            Coupon::insert($data);
            flash('success', 'Đã thêm mã giảm giá.');
            $this->redirect('admin/coupon');
            return;
        }
        $this->view('admin/coupon/form', ['pageTitle' => 'Thêm mã giảm giá', 'coupon' => []]);
    }

    public function edit($id = 0): void
    {
        $id = (int)$id;
        $coupon = Coupon::find($id);
        if (!$coupon) {
            $this->abort404();
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf($_POST['csrf_token'] ?? '');
            [$data, $errors] = $this->validateCoupon($_POST, $id);
            if ($errors) {
                flash('error', implode('<br>', array_map('e', $errors)));
                $this->view('admin/coupon/form', ['pageTitle' => 'Sửa mã giảm giá', 'coupon' => $_POST + ['id' => $id]]);
                return;
            }
            Coupon::update($id, $data);
            flash('success', 'Đã cập nhật mã giảm giá.');
            $this->redirect('admin/coupon');
            return;
        }
        $this->view('admin/coupon/form', ['pageTitle' => 'Sửa mã giảm giá', 'coupon' => $coupon]);
    }

    public function toggle(): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        $coupon = Coupon::find($id);
        if ($coupon) {
            $status = $coupon['status'] === 'active' ? 'inactive' : 'active';
            Coupon::update($id, ['status' => $status]);
            flash('success', 'Đã đổi trạng thái mã giảm giá.');
        }
        $this->redirect('admin/coupon');
    }

    private function validateCoupon(array $data, ?int $excludeId = null): array
    {
        $errors = [];
        $code = strtoupper(trim((string)($data['code'] ?? '')));
        if ($code === '') {
            $errors[] = 'Vui lòng nhập mã giảm giá.';
        } elseif (!preg_match('/^[A-Z0-9_-]{3,50}$/', $code)) {
            $errors[] = 'Mã chỉ được chứa chữ in hoa, số, dấu gạch ngang hoặc gạch dưới (3-50 ký tự).';
        } elseif (Coupon::codeExists($code, $excludeId)) {
            $errors[] = 'Mã giảm giá đã tồn tại.';
        }

        $type = (string)($data['type'] ?? '');
        if (!in_array($type, ['percent', 'fixed'], true)) {
            $errors[] = 'Loại giảm giá không hợp lệ.';
        }
        $value = (float)($data['value'] ?? 0);
        if ($value <= 0) {
            $errors[] = 'Giá trị giảm phải lớn hơn 0.';
        }
        if ($type === 'percent' && $value > 100) {
            $errors[] = 'Giảm theo phần trăm không được vượt quá 100%.';
        }

        $minOrder = (float)($data['min_order'] ?? 0);
        if ($minOrder < 0) {
            $errors[] = 'Đơn tối thiểu không được âm.';
        }
        $maxDiscountRaw = trim((string)($data['max_discount'] ?? ''));
        $maxDiscount = $maxDiscountRaw !== '' ? (float)$maxDiscountRaw : null;
        if ($maxDiscount !== null && $maxDiscount <= 0) {
            $errors[] = 'Mức giảm tối đa phải lớn hơn 0 hoặc để trống.';
        }

        $startDate = (string)($data['start_date'] ?? '');
        $endDate = (string)($data['end_date'] ?? '');
        $validDate = static function (string $date): bool {
            $d = DateTime::createFromFormat('Y-m-d', $date);
            return $d && $d->format('Y-m-d') === $date;
        };
        if (!$validDate($startDate) || !$validDate($endDate)) {
            $errors[] = 'Vui lòng nhập ngày bắt đầu và kết thúc hợp lệ.';
        } elseif ($startDate > $endDate) {
            $errors[] = 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.';
        }

        $usageLimit = (int)($data['usage_limit'] ?? 0);
        if ($usageLimit < 0) {
            $errors[] = 'Số lượt dùng tối đa không được âm.';
        }

        return [[
            'code' => $code,
            'type' => $type === 'fixed' ? 'fixed' : 'percent',
            'value' => $value,
            'min_order' => $minOrder,
            'max_discount' => $maxDiscount,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'usage_limit' => $usageLimit,
            'status' => ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
        ], $errors];
    }
}
