<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalesReportRequest;
use App\Services\Reports\SalesReport;
use App\Services\Reports\SalesReportPeriod;
use App\Services\Reports\SalesReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BackOfficeReportsController extends Controller
{
    public function index(SalesReportRequest $request, SalesReportService $reports): View
    {
        $period = $request->period();

        return view('back-office.reports.index', [
            'period' => $period,
            'report' => $reports->read($period),
        ]);
    }

    public function export(SalesReportRequest $request, SalesReportService $reports): StreamedResponse
    {
        $period = $request->period();
        $report = $reports->read($period);

        abort_if($report === null, 503, 'ข้อมูลสำหรับรายงานยังไม่พร้อมใช้งาน');

        ['from' => $from, 'to' => $to] = $period->query();

        return response()->streamDownload(function () use ($from, $to, $report): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, ['วันที่เริ่มต้น', 'วันที่สิ้นสุด', 'เขตเวลา', 'ยอดขายสุทธิ (บาท)', 'รอบที่ยืนยันชำระ', 'เกณฑ์จัดอันดับเมนู'], ',', '"', '', "\r\n");
            fputcsv($output, [$from, $to, SalesReportPeriod::TIMEZONE, $report->netBaht(), $report->confirmedSessions, SalesReport::RANKING_DESCRIPTION], ',', '"', '', "\r\n");
            fputcsv($output, [], ',', '"', '', "\r\n");
            fputcsv($output, ['อันดับ', 'เมนู', 'จำนวนที่ขาย'], ',', '"', '', "\r\n");

            foreach ($report->menuItems as $index => $item) {
                // A saved menu name is text, even if spreadsheet software would parse it as a formula.
                $name = preg_match('/^[\s\p{Cf}]*[=+@\-＝＋＠－]|^[\t\r\n]/u', $item['name'])
                    ? "'".$item['name']
                    : $item['name'];

                fputcsv($output, [$index + 1, $name, $item['quantity']], ',', '"', '', "\r\n");
            }

            fclose($output);
        }, "sales-report-{$from}-{$to}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
