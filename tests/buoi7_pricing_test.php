<?php
function format_vnd($n) { return number_format((float)$n, 0, ',', '.') . ' đ'; }
class Coupon {
    public static array $rows = [];
    public static function findByCode(string $code): ?array { return self::$rows[strtoupper(trim($code))] ?? null; }
}
require __DIR__ . '/../app/services/PricingService.php';
$future='2026-12-31';
Coupon::$rows = [
 'SALE10'=>['code'=>'SALE10','type'=>'percent','value'=>10,'min_order'=>200000,'max_discount'=>50000,'start_date'=>'2026-01-01','end_date'=>$future,'usage_limit'=>0,'used_count'=>0,'status'=>'active'],
 'GIAM50K'=>['code'=>'GIAM50K','type'=>'fixed','value'=>50000,'min_order'=>300000,'max_discount'=>null,'start_date'=>'2026-01-01','end_date'=>$future,'usage_limit'=>100,'used_count'=>0,'status'=>'active'],
 'HETHAN2025'=>['code'=>'HETHAN2025','type'=>'percent','value'=>20,'min_order'=>0,'max_discount'=>null,'start_date'=>'2025-01-01','end_date'=>'2025-12-31','usage_limit'=>0,'used_count'=>0,'status'=>'active'],
 'HETLUOT'=>['code'=>'HETLUOT','type'=>'fixed','value'=>20000,'min_order'=>0,'max_discount'=>null,'start_date'=>'2026-01-01','end_date'=>$future,'usage_limit'=>5,'used_count'=>5,'status'=>'active'],
 'TAMNGUNG'=>['code'=>'TAMNGUNG','type'=>'fixed','value'=>10000,'min_order'=>0,'max_discount'=>null,'start_date'=>'2026-01-01','end_date'=>$future,'usage_limit'=>0,'used_count'=>0,'status'=>'inactive'],
];
$tests = [];
$tests[] = ['SALE10 trần 50k', PricingService::calculate([['line_total'=>1000000]],'SALE10','standard')['discount'] === 50000.0];
$tests[] = ['GIAM50K', PricingService::calculate([['line_total'=>500000]],'GIAM50K','standard')['discount'] === 50000.0];
$r=PricingService::calculate([['line_total'=>100000]],'GIAM50K','standard');
$tests[] = ['chưa đủ tối thiểu', $r['discount']===0.0 && count($r['errors'])>0];
$r=PricingService::calculate([['line_total'=>100000]],'HETHAN2025','standard');
$tests[] = ['hết hạn', $r['discount']===0.0 && count($r['errors'])>0];
$r=PricingService::calculate([['line_total'=>100000]],'HETLUOT','standard');
$tests[] = ['hết lượt', $r['discount']===0.0 && count($r['errors'])>0];
$r=PricingService::calculate([['line_total'=>100000]],'TAMNGUNG','standard');
$tests[] = ['mã tạm ngưng', $r['discount']===0.0 && count($r['errors'])>0];
$r=PricingService::calculate([['line_total'=>10000]],'GIAM50K','standard');
$tests[] = ['đơn dưới min_order thì không áp mã', $r['discount']===0.0];
Coupon::$rows['FIXED50']=['code'=>'FIXED50','type'=>'fixed','value'=>50000,'min_order'=>0,'max_discount'=>null,'start_date'=>'2026-01-01','end_date'=>$future,'usage_limit'=>0,'used_count'=>0,'status'=>'active'];
$r=PricingService::calculate([['line_total'=>10000]],'FIXED50','standard');
$tests[] = ['fixed discount capped', $r['discount']===10000.0 && $r['total']>=0];
$r=PricingService::calculate([['line_total'=>600000]],null,'standard');
$tests[] = ['free shipping threshold', $r['shipping_fee']===0];
$r=PricingService::calculate([['line_total'=>200000]],null,'express');
$tests[] = ['express shipping', $r['shipping_fee']===50000];
$r=PricingService::calculate([['line_total'=>100000]],'KHONGCO123','standard');
$tests[] = ['unknown coupon', $r['discount']===0.0 && count($r['errors'])>0];
foreach($tests as [$name,$ok]) echo ($ok?'PASS':'FAIL')." - $name\n";
exit(count(array_filter($tests,fn($t)=>!$t[1])) ? 1 : 0);
