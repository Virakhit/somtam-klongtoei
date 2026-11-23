<?php

namespace App\Http\Requests;

use App\Models\Ingredient;
use App\Models\MenuOption;
use App\Services\MenuCatalog;
use App\Support\InventoryRecipeInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->hasRecipeFields() || $this->user()->can('manage', Ingredient::class);
    }

    public function rules(): array
    {
        $price = ['bail', 'required', 'regex:/\A[0-9]{1,5}(?:\.[0-9]{1,2})?\z/'];
        $existingId = ['nullable', 'integer', 'min:1', 'distinct', Rule::prohibitedIf($this->isMethod('post'))];
        $recipeRules = $this->hasRecipeFields() ? InventoryRecipeInput::rules() : [];

        if ($recipeRules !== [] && $this->isMethod('post')) {
            $recipeRules['recipe_version'][] = 'max:0';
        }

        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['sometimes', 'nullable', 'string', 'max:60'],
            'price' => $price,
            'image' => ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'addons' => ['sometimes', 'array', 'list', 'max:'.MenuCatalog::MAX_ADDONS],
            'addons.*' => ['required', 'array:id,name,price'],
            'addons.*.id' => $existingId,
            'addons.*.name' => ['required', 'string', 'max:80', 'distinct:ignore_case'],
            'addons.*.price' => $price,
            'spice_levels' => ['sometimes', 'array', 'list', 'max:'.MenuCatalog::MAX_SPICE_LEVELS],
            'spice_levels.*' => ['required', 'array:id,name,price'],
            'spice_levels.*.id' => $existingId,
            'spice_levels.*.name' => ['required', 'string', 'max:80', 'distinct:ignore_case'],
            'spice_levels.*.price' => $price,
            ...$recipeRules,
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'กรุณากรอก :attribute',
            'string' => ':attribute ต้องเป็นข้อความ',
            'name.max' => 'ชื่อเมนูต้องยาวไม่เกิน 120 ตัวอักษร',
            'description.max' => 'รายละเอียดต้องยาวไม่เกิน 1,000 ตัวอักษร',
            'category.max' => 'ชื่อหมวดต้องยาวไม่เกิน 60 ตัวอักษร',
            'image.image' => 'กรุณาเลือกไฟล์รูป JPG, PNG หรือ WebP',
            'image.mimes' => 'กรุณาเลือกไฟล์รูป JPG, PNG หรือ WebP',
            'image.max' => 'รูปเมนูต้องมีขนาดไม่เกิน 2 MB',
            'image.uploaded' => 'อัปโหลดรูปไม่สำเร็จ กรุณาเลือกไฟล์ขนาดไม่เกิน 2 MB แล้วลองอีกครั้ง',
            'addons.max' => 'เพิ่มตัวเลือกได้ไม่เกิน :max รายการ',
            'spice_levels.max' => 'เพิ่มระดับความเผ็ดได้ไม่เกิน :max ระดับ',
            'addons.*.name.max' => 'ชื่อตัวเลือกต้องยาวไม่เกิน 80 ตัวอักษร',
            'spice_levels.*.name.max' => 'ชื่อระดับความเผ็ดต้องยาวไม่เกิน 80 ตัวอักษร',
            'regex' => ':attribute ต้องอยู่ระหว่าง 0 ถึง 99,999.99 บาท และมีทศนิยมไม่เกิน 2 ตำแหน่ง',
            'distinct' => ':attribute ซ้ำกัน',
            'array' => ':attribute มีรูปแบบไม่ถูกต้อง',
            'list' => ':attribute มีรูปแบบไม่ถูกต้อง',
            'integer' => ':attribute มีรูปแบบไม่ถูกต้อง',
            'min' => ':attribute มีรูปแบบไม่ถูกต้อง',
            'prohibited' => 'เพิ่มเมนูด้วยตัวเลือกใหม่เท่านั้น',
            ...InventoryRecipeInput::messages(),
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'ชื่อเมนู',
            'description' => 'รายละเอียด',
            'category' => 'หมวดอาหาร',
            'price' => 'ราคาขาย',
            'addons' => 'ตัวเลือกเพิ่มเติม',
            'addons.*' => 'ตัวเลือกเพิ่มเติม',
            'addons.*.id' => 'รหัสตัวเลือก',
            'addons.*.name' => 'ชื่อตัวเลือก',
            'addons.*.price' => 'ราคาเพิ่มของตัวเลือก',
            'spice_levels' => 'ระดับความเผ็ด',
            'spice_levels.*' => 'ระดับความเผ็ด',
            'spice_levels.*.id' => 'รหัสระดับความเผ็ด',
            'spice_levels.*.name' => 'ชื่อระดับความเผ็ด',
            'spice_levels.*.price' => 'ราคาเพิ่มของระดับความเผ็ด',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $validator->errors()->has('price') && $this->satang((string) $this->input('price')) === 0) {
                $validator->errors()->add('price', 'ราคาขายต้องมากกว่า 0 บาท');
            }
        }];
    }

    public function itemAttributes(): array
    {
        return [
            'name' => $this->validated('name'),
            'description' => $this->validated('description'),
            'price_satang' => $this->satang((string) $this->validated('price')),
            ...$this->safe()->only('category'),
        ];
    }

    public function optionAttributes(): array
    {
        $options = [];
        foreach (['addons' => MenuOption::ADDON, 'spice_levels' => MenuOption::SPICE] as $field => $type) {
            foreach ($this->validated($field, []) as $position => $option) {
                $options["$field.$position.id"] = [
                    'id' => isset($option['id']) ? (int) $option['id'] : null,
                    'type' => $type,
                    'name' => $option['name'],
                    'price_delta_satang' => $this->satang((string) $option['price']),
                    'position' => $position,
                ];
            }
        }

        return $options;
    }

    private function hasRecipeFields(): bool
    {
        return $this->hasAny(['recipe_version', 'lines']);
    }

    private function satang(string $baht): int
    {
        [$whole, $fraction] = array_pad(explode('.', $baht, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
