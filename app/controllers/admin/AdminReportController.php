<?php 
// app/controllers/admin/AdminReportController.php 
class AdminReportController extends AdminController 
{ 
 public function dashboard(): void 
 { 
 $from = date('Y-m-d', strtotime('-13 days')); 
 $to = date('Y-m-d'); 
 $rows = array_column(ReportService::revenueByDay($from, $to), null, 'day');
 $daily = [];
 for ($day = $from; $day <= $to; $day = date('Y-m-d', strtotime($day . ' +1 day'))) {
     $daily[] = $rows[$day] ?? ['day' => $day, 'revenue' => 0, 'order_count' => 0];
 }
 $this->view('admin/report/dashboard', [ 
 'pageTitle' => 'Báo cáo & thống kê', 
 'revenueByDay' => $daily,  'ordersByStatus' => ReportService::ordersByStatus(),  'topProducts' => ReportService::topSellingProducts(5),  'lowStock' => ReportService::lowStockProducts(5),  ]); 
 } 
 public function imageAudit(): void
 { 
 $this->view('admin/report/imageAudit', [ 
 'pageTitle' => 'Rà soát ảnh sản phẩm', 
 'audit' => ReportService::imageAudit(), 
 ]); 
 } 
}
