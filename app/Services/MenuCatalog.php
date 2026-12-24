<?php

namespace App\Services;

use App\Enums\StockShortageMode;
use App\Models\MenuItem;
use App\Models\MenuOption;
use App\Models\ShopSetting;
use App\Services\Ordering\OrderPricesChanged;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

class MenuCatalog
{
    public const MAX_ADDONS = 20;

    public const MAX_SPICE_LEVELS = 10;

    public function __construct(private readonly InventoryService $inventory) {}

    /** @return Builder<MenuItem> */
    public function available(): Builder
    {
        $menu = MenuItem::query()->available()->with('options');

        if (ShopSetting::stockShortageMode() === StockShortageMode::PauseSales) {
            $menu->whereNotIn('id', $this->inventory->menuIdsShortOnStock());
        }

        return $menu;
    }

    /**
     * Quote current prices and selections while the calling order transaction is open.
     *
     * @return list<array{menu_item_id: int, menu_item_name: string, quantity: int, unit_price_satang: int, selected_options: list<array{id: int, type: string, name: string, price_delta_satang: int}>}>
     */
    public function quoteLines(array $lines): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Menu prices must be read inside the order transaction.');
        }

        $lines = Validator::make(['items' => $lines], [
            'items' => ['required', 'array', 'list', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.menu_item_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'between:1,99'],
            'items.*.expected_unit_price_satang' => ['sometimes', 'integer', 'min:0'],
            'items.*.option_ids' => ['sometimes', 'array', 'list', 'max:'.(self::MAX_ADDONS + 1)],
            'items.*.option_ids.*' => ['required', 'integer', 'min:1'],
        ], [
            'items.*.menu_item_id.*' => 'เลือกรายการอาหารให้ถูกต้อง',
            'items.*.quantity.*' => 'ระบุจำนวนอาหารเป็นจำนวนเต็มตั้งแต่ 1 ถึง 99',
            'items.*.option_ids.array' => 'ระบุตัวเลือกอาหารให้ถูกต้อง',
            'items.*.option_ids.list' => 'ระบุตัวเลือกอาหารให้ถูกต้อง',
            'items.*.option_ids.max' => 'จำนวนตัวเลือกเกินกำหนด',
            'items.*.option_ids.*' => 'ระบุตัวเลือกอาหารให้ถูกต้อง',
        ])->validate()['items'];

        $items = MenuItem::query()->available()
            ->whereKey(array_unique(array_column($lines, 'menu_item_id')))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $items->load(['options' => fn ($query) => $query->lockForUpdate()]);

        $snapshots = [];
        foreach ($lines as $index => $line) {
            $item = $items->get((int) $line['menu_item_id']);
            if ($item === null) {
                throw ValidationException::withMessages(["items.$index.menu_item_id" => 'เมนูนี้ไม่เปิดขายแล้ว']);
            }

            $optionIds = array_map('intval', $line['option_ids'] ?? []);
            $options = $item->options->whereInStrict('id', $optionIds);
            if ($options->count() !== count($optionIds)) {
                throw ValidationException::withMessages(["items.$index.option_ids" => 'ตัวเลือกซ้ำหรือไม่มีในเมนูนี้']);
            }

            if ($item->options->contains('type', MenuOption::SPICE) && $options->where('type', MenuOption::SPICE)->count() !== 1) {
                throw ValidationException::withMessages(["items.$index.option_ids" => 'เลือกระดับความเผ็ด 1 ระดับ']);
            }

            $snapshots[] = [
                'menu_item_id' => $item->id,
                'menu_item_name' => $item->name,
                'quantity' => (int) $line['quantity'],
                'unit_price_satang' => $item->price_satang + $options->sum('price_delta_satang'),
                'selected_options' => $options->map(fn (MenuOption $option) => $option->only([
                    'id', 'type', 'name', 'price_delta_satang',
                ]))->values()->all(),
            ];
        }

        foreach ($lines as $index => $line) {
            if (isset($line['expected_unit_price_satang']) && (int) $line['expected_unit_price_satang'] !== $snapshots[$index]['unit_price_satang']) {
                throw new OrderPricesChanged(array_column($snapshots, 'unit_price_satang'));
            }
        }

        return $snapshots;
    }
}
