<?php

namespace App\Http\Controllers\BackOffice;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMenuItemRequest;
use App\Models\MenuItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MenuItemController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');
        $items = MenuItem::query()->with('options')->orderBy('name')->orderBy('id');

        match ($status) {
            'available' => $items->available(),
            'unavailable' => $items->where('is_available', false),
            'archived' => $items->onlyTrashed(),
            default => null,
        };

        return view('back-office.menu.index', [
            'items' => $items->paginate(20)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('back-office.menu.form', ['menuItem' => new MenuItem]);
    }

    public function store(SaveMenuItemRequest $request): RedirectResponse
    {
        $this->saveItem($request);

        return to_route('back-office.menu.index')->with('menu_status', 'เพิ่มเมนูแล้ว');
    }

    public function edit(MenuItem $menuItem): View
    {
        return view('back-office.menu.form', ['menuItem' => $menuItem->load('options')]);
    }

    public function update(SaveMenuItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $this->saveItem($request, $menuItem);

        return to_route('back-office.menu.index')->with('menu_status', 'บันทึกเมนูแล้ว');
    }

    public function availability(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $data = $request->validate(['is_available' => ['required', 'boolean']], [
            'is_available.required' => 'กรุณาระบุสถานะการขาย',
            'is_available.boolean' => 'สถานะการขายไม่ถูกต้อง',
        ]);

        DB::transaction(function () use ($menuItem, $data) {
            $item = $this->lockItem($menuItem);
            $item->update($data);
        }, 3);

        return back()->with('menu_status', $data['is_available'] ? 'เปิดขายเมนูแล้ว' : 'ปิดขายเมนูแล้ว');
    }

    public function destroy(MenuItem $menuItem): RedirectResponse
    {
        DB::transaction(function () use ($menuItem) {
            $item = $this->lockItem($menuItem);
            $item->update(['is_available' => false]);
            $item->delete();
        }, 3);

        return to_route('back-office.menu.index', ['status' => 'archived'])->with('menu_status', 'เก็บเมนูแล้ว');
    }

    private function saveItem(SaveMenuItemRequest $request, ?MenuItem $menuItem = null): void
    {
        $imagePath = $request->file('image')?->store('menu-images', 'local');
        if ($imagePath === false) {
            throw ValidationException::withMessages(['image' => 'บันทึกรูปเมนูไม่สำเร็จ กรุณาลองอีกครั้ง']);
        }

        try {
            $previousImagePath = DB::transaction(function () use ($request, $menuItem, $imagePath) {
                $item = $menuItem === null ? new MenuItem : $this->lockItem($menuItem);
                $previousImagePath = $item->image_path;
                $item->fill($request->itemAttributes());
                if ($imagePath !== null) {
                    $item->image_path = $imagePath;
                }
                $item->save();
                $this->saveOptions($item, $request->optionAttributes());

                return $previousImagePath;
            }, 3);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('local')->delete($imagePath);
            }

            throw $exception;
        }

        if ($imagePath !== null && $previousImagePath !== null) {
            Storage::disk('local')->delete($previousImagePath);
        }
    }

    private function lockItem(MenuItem $menuItem): MenuItem
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite serializes writers and ignores SELECT FOR UPDATE.
            DB::table('menu_items')->where('id', $menuItem->id)->update(['id' => DB::raw('id')]);
        }

        return MenuItem::query()->lockForUpdate()->findOrFail($menuItem->id);
    }

    private function saveOptions(MenuItem $item, array $options): void
    {
        $remaining = $item->options()->lockForUpdate()->get()->keyBy('id');

        foreach ($options as $field => $attributes) {
            $id = $attributes['id'];
            unset($attributes['id']);
            if ($id === null) {
                $item->options()->create($attributes);

                continue;
            }

            $option = $remaining->pull($id);
            if ($option === null || $option->type !== $attributes['type']) {
                throw ValidationException::withMessages([$field => 'ตัวเลือกนี้เปลี่ยนแปลงแล้ว กรุณาเปิดหน้าแก้ไขใหม่']);
            }

            $option->update($attributes);
        }

        if ($remaining->isNotEmpty()) {
            $item->options()->whereKey($remaining->modelKeys())->delete();
        }
    }
}
