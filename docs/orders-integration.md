# สัญญาออเดอร์สำหรับคิดเงินและรายงาน

## แชท 04 คิดเงิน

ใน transaction เดียวกัน ให้ล็อกแถว `table_sessions` ด้วย `lockForUpdate()` แล้วตรวจสถานะรอบและรายการชำระที่ยืนยันอีกครั้ง จากนั้นอ่านยอดก่อนส่วนลดด้วย `App\Services\OrderService::subtotalSatang($sessionId)` ผ่าน container และบันทึกการยืนยันพร้อมปิดรอบใน transaction เดียวกัน ทุกเส้นทางเพิ่มและยกเลิกออเดอร์ล็อกแถวรอบเดียวกันก่อนเปลี่ยนยอด ยอดนี้เป็นจำนวนเต็มหน่วยสตางค์

```php
$subtotalSatang = app(\App\Services\OrderService::class)->subtotalSatang($session->id);
```

วิธีอ่านแถวออเดอร์ที่คิดเงินได้คือ `Order::query()->billable()->where('table_session_id', $sessionId)->with('items')` ยอดอยู่ที่ `orders.total_satang` ออเดอร์ที่ยกเลิกมีสถานะ `cancelled` และยังคง snapshot เดิมไว้เพื่อให้ตรวจย้อนหลังได้

## แชท 06 รายงาน

ยอดขายอ้างอิงยอดสุทธิจากรายการชำระที่ยืนยันแล้ว เมนูขายดีเชื่อม `payments.table_session_id = orders.table_session_id` และ `order_items.order_id = orders.id` กรอง `payments.confirmed_at` ตามช่วงวันที่ Asia/Bangkok และ `orders.status <> 'cancelled'` ชื่อย้อนหลังอยู่ที่ `menu_item_name` และใช้ `order_items.menu_item_id` เมื่อต้องการรวมยอดเมนูเดียวกันข้ามการเปลี่ยนชื่อ จำนวนอยู่ที่ `quantity` และมูลค่าก่อนส่วนลดอยู่ที่ `line_total_satang` ซึ่งรวมตัวเลือกแล้ว

## การส่งออเดอร์ QR

ตัวแกะ token ของโมดูลโต๊ะส่งต่อไปที่ `ordering.orders.create` (`GET /order/{token}/menu`) หน้านี้ส่ง `POST /order/{token}/orders` ด้วย session cookie และ CSRF ของ Laravel หรือใช้ปลายทางเดียวกันใน integration tests ด้วย `Accept: application/json` ส่ง `request_id` (UUID ประจำตะกร้า) และ `items` แต่ละรายการมี `menu_item_id`, `quantity` และ `option_ids` เมื่อมีตัวเลือก

เมื่อบันทึกสำเร็จจะได้ HTTP 201 พร้อม `id`, `total_satang` และ `replayed: false` การส่งข้อมูลชุดเดิมและ UUID เดิมในรอบที่ยังเปิดจะได้ HTTP 200 กับ ID และยอดเดิม ส่ง UUID เดิมโดยเปลี่ยนรายการจะได้ HTTP 409 และ token ของรอบที่ปิดแล้วจะได้ HTTP 404 หน้าสั่งอาหารใช้ JavaScript เพื่อจัดตะกร้าและส่งออเดอร์ ผ่าน QR ได้โดยไม่ต้องมีบัญชีลูกค้า หากคำตอบการส่งขาดหาย หน้าจะเก็บ UUID และรายการเดิมใน sessionStorage ของรอบนั้นไว้สำหรับตรวจผล แม้รีเฟรชหน้าในแท็บเดิม

`GET /order/{token}/orders` เป็นส่วนแสดงรายการและสถานะล่าสุดของออเดอร์ในรอบโต๊ะที่ยังเปิด แสดงข้อมูลที่บันทึกตอนสั่งจากทั้ง QR และพนักงาน หน้าออเดอร์โหลดซ้ำทุก 8 วินาทีเมื่อเปิดดู ส่วนปุ่มชำระเงินลิงก์ไปที่ขั้นตอนเดิม

ช่องหมวดอาหารในหน้าจัดการเมนูเป็นข้อมูลไม่บังคับ ให้รัน migration และ `npm run build` ก่อนใช้งานหน้าใหม่ เมนูที่ยังไม่มีหมวดใช้กลุ่ม “อื่น ๆ” ถ้าร้านยังไม่ได้ตั้งหมวดเลย หน้า QR จะแสดงเมนูทั้งหมดทันที
