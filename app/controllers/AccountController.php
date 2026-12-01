<?php
// app/controllers/AccountController.php
// Ho so ca nhan: xem va cap nhat thong tin, doi mat khau (can dang nhap)
class AccountController extends Controller
{
    public function index(): void
    {
        $this->redirect('account/profile');
    }

    public function profile(): void
    {
        Auth::requireLogin();

        $userRow = User::find(Auth::id());
        if (!$userRow) {
            // Tai khoan da bi xoa trong khi phien van con
            Auth::logout();
            $this->redirect('auth/login');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleProfile($userRow);
            return;
        }

        $this->view('account/profile', [
            'pageTitle' => 'Hồ sơ cá nhân',
            'userRow'   => $userRow,
        ]);
    }

    protected function handleProfile(array $userRow): void
    {
        verify_csrf($_POST['csrf_token'] ?? '');

        $fullName    = trim($_POST['full_name'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $address     = trim($_POST['address'] ?? '');
        $newPassword = (string) ($_POST['new_password'] ?? '');

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) > 150) {
            $errors[] = 'Họ tên không được để trống và tối đa 150 ký tự.';
        }
        if ($phone !== '' && !preg_match('/^[0-9]{10,11}$/', $phone)) {
            $errors[] = 'Số điện thoại phải gồm 10 hoặc 11 chữ số.';
        }
        if (mb_strlen($address) > 255) {
            $errors[] = 'Địa chỉ tối đa 255 ký tự.';
        }
        if ($newPassword !== '' && strlen($newPassword) < 6) {
            $errors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        }

        if ($errors) {
            flash('error', implode('<br>', array_map('e', $errors)));
            $this->redirect('account/profile');
            return;
        }

        $data = [
            'full_name' => $fullName,
            'phone'     => $phone !== '' ? $phone : null,
            'address'   => $address !== '' ? $address : null,
        ];
        if ($newPassword !== '') {
            $data['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        User::update((int) $userRow['id'], $data);

        // Cap nhat ten hien thi trong session
        $_SESSION['user']['full_name'] = $fullName;

        flash('success', 'Đã cập nhật hồ sơ cá nhân.');
        $this->redirect('account/profile');
    }
}
