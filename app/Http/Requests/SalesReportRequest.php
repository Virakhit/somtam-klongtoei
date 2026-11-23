<?php

namespace App\Http\Requests;

use App\Enums\BackOfficeRole;
use App\Services\Reports\SalesReportPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class SalesReportRequest extends FormRequest
{
    protected $redirectRoute = 'back-office.reports.index';

    protected $errorBag = 'reports';

    public function authorize(): bool
    {
        return in_array($this->user()?->back_office_role, [BackOfficeRole::Shop, BackOfficeRole::Admin], true);
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        // Earlier Bangkok dates can map to UTC year zero, which PostgreSQL cannot read.
        $calendarDate = ['nullable', 'date_format:Y-m-d', 'after:0001-01-01'];

        return [
            'from' => ['bail', 'required_with:to', ...$calendarDate],
            'to' => ['bail', 'required_with:from', ...$calendarDate, 'after_or_equal:from'],
        ];
    }

    public function messages(): array
    {
        return [
            'from.required_with' => 'กรุณาระบุวันที่เริ่มต้น',
            'to.required_with' => 'กรุณาระบุวันที่สิ้นสุด',
            '*.date_format' => 'กรุณาระบุวันที่ตามรูปแบบ ปี-เดือน-วัน (YYYY-MM-DD)',
            '*.after' => 'วันที่อยู่นอกช่วงที่รองรับ',
            'to.after_or_equal' => 'วันที่สิ้นสุดต้องตรงกับหรืออยู่หลังวันที่เริ่มต้น',
        ];
    }

    public function period(): SalesReportPeriod
    {
        $today = CarbonImmutable::today(SalesReportPeriod::TIMEZONE)->toDateString();

        return new SalesReportPeriod(
            $this->validated('from') ?? $today,
            $this->validated('to') ?? $today,
        );
    }
}
