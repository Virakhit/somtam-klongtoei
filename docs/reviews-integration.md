# รีวิวลูกค้า

`GET /back-office/reviews` (`back-office.reviews.index`) เปิดให้ `shop`, `admin` และ `employee` ดูรีวิว `PATCH /back-office/reviews/{review}/reply` (`back-office.reviews.reply`) เปิดให้ `shop` และ `admin` บันทึกหรือแก้คำตอบหนึ่งข้อความต่อรีวิว ระบบบันทึกผู้ตอบและเวลาล่าสุด

Migration `2026_11_23_060000_create_reviews_table.php` อ้างอิง `order_items` และ `users` ที่มีอยู่ ใช้ `order_item_id` แบบ unique เพื่อให้หนึ่งรายการอาหารมีได้หนึ่งรีวิว หน้ารีวิวอ่าน `menu_item_name`, `options_snapshot`, `quantity` และ `unit_price_satang` จาก `order_items` โดยตรง

## จุดเชื่อมฝั่งลูกค้า

การสมัครและเข้าสู่ระบบสมาชิกต้องยืนยันบัญชีลูกค้าใน `users` เดิม ระบบยังต้องมีหลักฐานฝั่งลูกค้าที่ผูกกับออเดอร์เฉพาะรายการและตรวจได้บนเซิร์ฟเวอร์ เช่น การบันทึกเจ้าของเมื่อสั่งด้วยบัญชีสมาชิกที่เข้าสู่ระบบ หรือรหัสรับสิทธิ์เฉพาะออเดอร์ที่ออกให้ลูกค้าตอนสั่ง QR ของรอบใช้ร่วมกัน ส่วน `orders.placed_by` บันทึกผู้ส่งจาก Mobile POS จึงใช้สองอย่างนี้ยืนยันเจ้าของออเดอร์ของลูกค้าไม่ได้

เมื่อมีตัวตรวจหลักฐานฝั่งลูกค้าแล้ว ให้ตัวตรวจนั้นส่ง `VerifiedOrderOwnership` ที่ยืนยันแล้วให้ `CustomerReviewEligibility` ใช้ `authorizeLink()` ก่อนผูกออเดอร์ และ `validateSubmission()` ก่อนสร้างรีวิวจาก `OrderItem` ที่โหลดจากฐานข้อมูล ห้ามสร้าง `VerifiedOrderOwnership` จาก `order_id`, `order_item_id`, `user_id` หรือค่าจากฟอร์มโดยตรง เมื่อยังขาดการยืนยันนี้ ระบบปิดเส้นทางผูกออเดอร์และส่งรีวิวของลูกค้าไว้
