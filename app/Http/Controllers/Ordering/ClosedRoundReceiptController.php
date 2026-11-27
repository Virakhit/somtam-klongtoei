<?php

namespace App\Http\Controllers\Ordering;

use App\Http\Controllers\Controller;
use App\Services\Payments\ClosedRoundReceipt;
use App\Services\TableSessionService;
use Symfony\Component\HttpFoundation\Response;

class ClosedRoundReceiptController extends Controller
{
    private const EXPIRED_MESSAGE = 'เปิดดูและบันทึกรูปได้ภายใน 24 ชั่วโมงหลังปิดรอบโต๊ะ รูปที่บันทึกไว้ยังเปิดดูได้';

    public function __construct(
        private TableSessionService $sessions,
        private ClosedRoundReceipt $receipts,
    ) {}

    public function show(string $token): Response
    {
        return $this->respond($token, export: false);
    }

    public function export(string $token): Response
    {
        return $this->respond($token, export: true);
    }

    private function respond(string $token, bool $export): Response
    {
        $round = $this->sessions->resolveRoundForReview($token);
        if ($round === null) {
            return $this->unavailable($export, 404, 'ไม่พบรอบโต๊ะ', 'สแกน QR ที่ได้รับจากร้านเพื่อเปิดบิลของรอบโต๊ะนั้น');
        }

        $thanks = route('ordering.orders.thanks', $token);
        if ($round->closed_at !== null && ! $round->isWithinClosedRoundWindow()) {
            return $this->unavailable($export, 410, 'หมดเวลาดูบิลแล้ว', self::EXPIRED_MESSAGE, $thanks);
        }

        $payment = $this->receipts->confirmedPayment($round);
        if ($payment === null) {
            if ($round->closed_at === null) {
                return $this->unavailable($export, 409, 'รอบโต๊ะยังเปิดอยู่', 'ดูบิลได้หลังร้านยืนยันยอด', route('ordering.orders.create', $token), 'กลับเมนูอาหาร');
            }

            return $this->unavailable($export, 404, 'ยังไม่พบยอดที่ยืนยัน', 'รอบโต๊ะนี้ไม่มีรายการชำระที่ยืนยันแล้ว กรุณาตรวจสอบกับพนักงาน', $thanks);
        }

        $receipt = $this->receipts->document($round, $payment, $export);
        if ($round->closed_at !== null && ! $round->isWithinClosedRoundWindow()) {
            return $this->unavailable($export, 410, 'หมดเวลาดูบิลแล้ว', self::EXPIRED_MESSAGE, $thanks);
        }

        if ($receipt === null) {
            return response()->json(['message' => 'บิลยาวเกินขนาดภาพที่รองรับ ใช้เมนูพิมพ์ของเบราว์เซอร์เพื่อเก็บบิลทุกหน้าได้'], 413);
        }

        return $export ? response()->json($receipt) : response()->view('ordering.receipt', ['receipt' => $receipt, 'token' => $token]);
    }

    private function unavailable(bool $export, int $status, string $heading, string $message, ?string $back = null, string $backLabel = 'กลับหน้าขอบคุณ'): Response
    {
        return $export
            ? response()->json(['message' => $heading.' '.$message], $status)
            : response()->view('ordering.receipt-unavailable', compact('heading', 'message', 'back', 'backLabel'), $status);
    }
}
