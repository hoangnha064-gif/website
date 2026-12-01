<?php
class HomeController extends Controller
{
    public function index(): void
    {
        $featured = $this->fetchProducts("p.is_featured = 1 AND p.status = 'active'", 8);
        $newest = $this->fetchProducts("p.status = 'active'", 8);
        $coupons = Coupon::activeList();

        $this->view('home/index', [
            'pageTitle' => 'Trang chủ',
            'featured' => $featured,
            'newest' => $newest,
            'coupons' => $coupons,
        ]);
    }

    private function fetchProducts(string $where, int $limit): array
    {
        $sql = "SELECT p.*, COALESCE(pi.file_name, CONCAT(p.sku, '.jpg')) AS image
                FROM products p
                LEFT JOIN product_images pi
                    ON pi.product_id = p.id AND pi.is_primary = 1
                WHERE {$where}
                ORDER BY p.created_at DESC, p.id DESC
                LIMIT {$limit}";
        $products = Database::getInstance()->query($sql)->fetchAll();

        // Du phong anh theo ten san pham neu database chua co ban ghi product_images.
        // Cac file anh mau duoc dat san trong public/uploads/products/.
        $imageByName = [
            'Điện thoại Smart X10' => 'SP0001.jpg',
            'Điện thoại Smart X10 Pro' => 'SP0002.jpg',
            'Máy tính bảng TabOne 10' => 'SP0003.jpg',
            'Điện thoại Mini S' => 'SP0004.jpg',
            'Máy tính bảng TabOne Lite' => 'SP0005.jpg',
            'Áo sơ mi nam dài tay' => 'SP0006.jpg',
            'Quần tây nam công sở' => 'SP0007.jpg',
            'Áo thun nam cổ tròn' => 'SP0008.jpg',
            'Áo khoác nam chống nước' => 'SP0009.jpg',
            'Váy liền thân nữ' => 'SP0010.jpg',
            'Áo kiểu nữ tay phồng' => 'SP0011.jpg',
            'Chân váy xếp ly' => 'SP0012.jpg',
            'Áo len nữ cổ lọ' => 'SP0013.jpg',
            'Giày sneaker thể thao nam' => 'SP0014.jpg',
            'Giày cao gót nữ 7cm' => 'SP0015.jpg',
            'Dép sandal nam quai ngang' => 'SP0016.jpg',
            'Giày thể thao nữ dệt lưới' => 'SP0017.jpg',
            'Nồi cơm điện 1.8L' => 'SP0018.jpg',
            'Máy xay sinh tố đa năng' => 'SP0019.jpg',
            'Bộ nồi inox 5 món' => 'SP0020.jpg',
        ];

        foreach ($products as &$product) {
            if (empty($product['image'])) {
                $fallback = $imageByName[trim((string)$product['name'])] ?? null;
                if ($fallback !== null) {
                    $imagePath = __DIR__ . '/../../public/uploads/products/thumbs/' . $fallback;
                    if (is_file($imagePath)) {
                        $product['image'] = $fallback;
                    }
                }
            }
        }
        unset($product);

        return $products;
    }
}
