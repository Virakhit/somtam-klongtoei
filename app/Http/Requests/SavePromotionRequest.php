<?php

namespace App\Http\Requests;

use App\Enums\PromotionDiscountType;
use App\Models\Promotion;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePromotionRequest extends FormRequest
{
    private const LOCAL_DATE_FORMAT = 'Y-m-d\TH:i';

    private const DECIMAL_VALUE = 'regex:/\A[0-9]{1,9}(?:\.[0-9]{1,2})?\z/';

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date_format:'.self::LOCAL_DATE_FORMAT],
            'ends_at' => ['required', 'date_format:'.self::LOCAL_DATE_FORMAT, 'after:starts_at'],
            'minimum_subtotal' => ['required', self::DECIMAL_VALUE],
            'discount_type' => ['required', Rule::enum(PromotionDiscountType::class)],
            'discount_value' => [
                'bail', 'required', self::DECIMAL_VALUE, 'numeric', 'min:0.01',
                Rule::when($this->input('discount_type') === PromotionDiscountType::Percent->value, 'max:100'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'กรุณากรอก:attribute',
            'name.string' => 'กรุณากรอกชื่อโปรโมชันเป็นข้อความ',
            'name.max' => 'ชื่อโปรโมชันต้องมีความยาวไม่เกิน 120 ตัวอักษร',
            'date_format' => 'กรุณาระบุ:attributeให้ถูกต้อง',
            'ends_at.after' => 'เวลาสิ้นสุดต้องอยู่หลังเวลาเริ่มต้น',
            'minimum_subtotal.regex' => 'กรุณากรอกยอดซื้อขั้นต่ำเป็นตัวเลข ใช้ทศนิยมได้ไม่เกิน 2 ตำแหน่ง',
            'discount_type.enum' => 'กรุณาเลือกประเภทส่วนลด',
            'discount_value.regex' => 'กรุณากรอกส่วนลดเป็นตัวเลข ใช้ทศนิยมได้ไม่เกิน 2 ตำแหน่ง',
            'discount_value.min' => 'ส่วนลดต้องมากกว่า 0',
            'discount_value.max' => 'ส่วนลดแบบเปอร์เซ็นต์ต้องไม่เกิน 100%',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'ชื่อโปรโมชัน',
            'starts_at' => 'เวลาเริ่มต้น',
            'ends_at' => 'เวลาสิ้นสุด',
            'minimum_subtotal' => 'ยอดซื้อขั้นต่ำ',
            'discount_type' => 'ประเภทส่วนลด',
            'discount_value' => 'ส่วนลด',
        ];
    }

    public function promotionAttributes(): array
    {
        $validated = $this->validated();

        return [
            'name' => $validated['name'],
            'starts_at' => CarbonImmutable::createFromFormat('!'.self::LOCAL_DATE_FORMAT, $validated['starts_at'], Promotion::TIMEZONE)->utc(),
            'ends_at' => CarbonImmutable::createFromFormat('!'.self::LOCAL_DATE_FORMAT, $validated['ends_at'], Promotion::TIMEZONE)->utc(),
            'minimum_subtotal_satang' => $this->hundredths($validated['minimum_subtotal']),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $this->hundredths($validated['discount_value']),
        ];
    }

    private function hundredths(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
