# รีวิวลูกค้า

`GET /back-office/reviews` (`back-office.reviews.index`) เปิดให้ `shop`, `admin` และ `employee` ดูรีวิว `PATCH /back-office/reviews/{review}/reply` (`back-office.reviews.reply`) เปิดให้ `shop` และ `admin` บันทึกหรือแก้คำตอบหนึ่งข้อความต่อรีวิว ระบบบันทึกผู้ตอบและเวลาล่าสุด

Migration `2026_11_23_060000_create_reviews_table.php` อ้างอิง `order_items` และ `users` ที่มีอยู่ ใช้ `order_item_id` แบบ unique เพื่อให้หนึ่งรายการอาหารมีได้หนึ่งรีวิว หน้ารีวิวอ่าน `menu_item_name`, `options_snapshot`, `quantity` และ `unit_price_satang` จาก `order_items` โดยตรง

## จุดเชื่อมฝั่งลูกค้า

ข้อ 10.2 ใช้ `GuestOrderOwnership::hashFor($round)` ตรวจออเดอร์ QR กับเซสชัน guest เดิมขณะรอบเปิด ตามสัญญาใน [เอกสารออเดอร์](orders-integration.md) การดูสถานะยังไม่ผูกออเดอร์เข้าบัญชี งานข้อ 9.1 ต้องยืนยันสมาชิกจากเซสชันที่เข้าสู่ระบบ แล้วตรวจหลักฐาน guest กับออเดอร์ที่โหลดจากฐานข้อมูลก่อนผูกให้บัญชีนั้น โดยป้องกันการผูกซ้ำกับสมาชิกคนอื่น QR รอบ เลขออเดอร์ และ `orders.placed_by` ของพนักงานไม่ยืนยันเจ้าของฝั่งลูกค้า

หลังยืนยันเจ้าของและสมาชิกฝั่งเซิร์ฟเวอร์แล้วจึงส่ง `VerifiedOrderOwnership` ให้ `CustomerReviewEligibility` ใช้ `authorizeLink()` สำหรับการผูกบัญชี และ `validateSubmission()` สำหรับรีวิวอาหารในออเดอร์ของสมาชิกตามข้อ 9.2–9.3 ห้ามสร้าง `VerifiedOrderOwnership` จาก `order_id`, `order_item_id`, `user_id` หรือค่าจากฟอร์มโดยตรง งานข้อ 10.2 ไม่เปิดเส้นทางสมัคร เข้าสู่ระบบสมาชิก ผูกบัญชี หรือส่งรีวิว การผูกหรือรีวิวหลังปิดรอบ รวมถึงวิธียืนยันสิทธิ์สำหรับรายการ POS และรายการเก่า ต้องปรึกษาเติ้ลก่อนเปิดใช้
