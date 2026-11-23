# เมนูอาหารสำหรับ Mobile POS และออเดอร์ QR

โมดูลเมนูเป็นเจ้าของ `menu_items` และ `menu_options` ใช้ `App\Models\MenuItem` และ `App\Models\MenuOption` โดย `MenuItem::options()` มีตัวเลือก `addon` (เลือกได้หลายรายการ) และ `spice` (เลือกหนึ่งระดับถ้าเมนูกำหนดไว้) รหัสตัวเลือกเป็นรหัสจริงจากฐานข้อมูล ราคาในฐานข้อมูลและสัญญา PHP เป็นจำนวนเต็มหน่วยสตางค์

```php
use App\Services\MenuCatalog;

$catalog = app(MenuCatalog::class);
$menu = $catalog->available()->orderBy('name')->get();
```

`available()` คืน Eloquent query ที่โหลด `options` ไว้แล้ว และกรองทั้งเมนูปิดขายและเมนูที่เก็บออกจากการขาย สำหรับแสดงหน้าสั่งอาหารให้อ่าน `id`, `name`, `description`, `price_satang` จากเมนู และ `id`, `type`, `name`, `price_delta_satang` จากตัวเลือก

ตอนบันทึกออเดอร์ ให้ล็อกและตรวจ `TableSession` ตามสัญญาของโมดูลโต๊ะใน transaction ก่อนเรียกเมธอดด้านล่าง และบันทึก snapshot ที่ได้ใน transaction เดียวกัน

```php
$snapshots = $catalog->quoteLines([
    ['menu_item_id' => $menuItemId, 'quantity' => 2, 'option_ids' => [$spiceId, $addonId]],
]);
```

`option_ids` เป็นรายการ ID (ส่ง `[]` หรือเว้นได้สำหรับเมนูที่ไม่มีตัวเลือกบังคับ) `quoteLines()` ใช้ราคาจากฐานข้อมูลและล็อกเมนูจน transaction จบ หากเมนูปิดขาย ถูกเก็บ หรือเลือกตัวเลือกไม่ถูกต้อง จะโยน `Illuminate\Validation\ValidationException` โดยระบุฟิลด์ `items.<index>.*` ข้อมูลราคาและชื่อตัวเลือกที่ client ส่งมาจะไม่ถูกนำมาคำนวณ

ผลลัพธ์เรียงตามรายการที่ส่งมา แต่ละรายการมี `menu_item_id`, `menu_item_name`, `quantity`, `unit_price_satang` (ราคาต่อหน่วยรวมตัวเลือก) และ `selected_options` (รายการ snapshot ที่มี `id`, `type`, `name`, `price_delta_satang`) `OrderService` เก็บ `selected_options` ใน `order_items.options_snapshot` ให้ออเดอร์เก่าอ่านชื่อ ตัวเลือก และราคาจาก snapshot ของออเดอร์เอง เมนูที่เก็บออกจากการขายยังคงอยู่ใน `menu_items` สำหรับ FK ของออเดอร์

ไฟล์ `routes/back-office/menu.php` ประกาศ path และชื่อแบบสัมพัทธ์สำหรับกลุ่ม `/back-office` ชื่อ `back-office.` ในตัวรวม routes กลาง
