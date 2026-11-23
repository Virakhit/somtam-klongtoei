# การเชื่อมหน้าคิดเงิน

- หลังร้านเปิด `back-office.payments.index` ที่ `/back-office/payments` โดย `shop`, `admin` และ `employee` ยืนยันยอดที่ร้านตรวจสอบแล้วได้
- หน้า QR สั่งอาหารสามารถลิงก์ `route('ordering.payments.show', ['token' => $token])` ด้วย token จาก URL ของรอบปัจจุบัน หน้าชำระเงินตรวจ token ซ้ำด้วย `TableSessionService::resolveToken()` และใช้รอบที่ service คืนมาเสมอ การเลือกโปรโมชันใช้ token เดียวกันและตรวจรอบซ้ำหลังล็อก
- ตั้ง `PAYMENT_QR_IMAGE_PATH=images/shop-payment-qr.png` ใน environment หลังวางไฟล์ QR รับเงินจริงของร้านใน `public/images/` รองรับ PNG, JPEG และ WebP หากค่าเว้นว่างหรือไฟล์ไม่มี หน้าชำระจะแสดงข้อความให้สอบถามพนักงาน
- โปรโมชันที่ลูกค้าเลือกเก็บตาม `table_session_id` และใช้ได้ทีละรายการ ยอดโปรโมชันคำนวณใหม่จากออเดอร์ที่คิดเงินได้ หากหมดอายุ ถูกปิด หรือยอดไม่ถึงขั้นต่ำ ระบบแสดงยอดปัจจุบันและให้พนักงานตรวจอีกครั้งก่อนยืนยัน
- `payments` เก็บ `table_session_id` แบบไม่ซ้ำ `net_satang`, `discount_satang`, `confirmed_by` และ `confirmed_at` ใน UTC หน้าหลังร้านแสดงเวลา Asia/Bangkok การยืนยันกับการปิดรอบใช้ transaction เดียวกัน และสถานะโต๊ะว่างอ้างอิงจากการไม่มี `Table::activeSession()`
