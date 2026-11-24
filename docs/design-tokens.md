# Design Tokens · ร้านส้มตำจิ้มจุ่มคลองเตย

โทเคนชุดนี้เป็นชุดสีหลักของทุกหน้า ตั้งแต่เมนู QR บัญชีและการชำระเงินของลูกค้า ไปจนถึงหลังร้าน POS และครัว ใช้แดงพริกกับคำสั่งหลักและส่วนสำคัญ เขียวมะละกอกับเอกลักษณ์ร้าน หมวดอาหาร และการนำทาง ทั้งสองสีรวมกันเป็นแกนหลักประมาณ 90% ของการใช้สีแบรนด์ ใช้เหลืองประมาณ 10% กับโปรโมชัน ป้าย หรือตัวบอกสถานะที่ต้องเน้น พื้นขาว เทา และภาพอาหารอยู่นอกสัดส่วนนี้ ดูน้ำหนัก UX/UI และแนวทางจัดลำดับข้อมูลของแต่ละกลุ่มหน้าใน [DESIGN.md](../DESIGN.md)

## ชุดสีจากภาพอ้างอิง

| ชุดสี | 50 | 100 | 300 | 500 | 700 | 900 |
| --- | --- | --- | --- | --- | --- | --- |
| Chili Red | `#FDECEC` | `#F9C6C6` | `#F28D8D` | `#C73232` | `#A61F1F` | `#7A1212` |
| Papaya Green | `#E8F7ED` | `#C6EBD1` | `#7ED39D` | `#2E8B57` | `#1F6B43` | `#0E4D2D` |

| สี | ค่าจากภาพ | โทเคนต้นทาง |
| --- | --- | --- |
| Lime Yellow | `#F2C94C` | `--palette-lime-yellow` |
| White | `#FFFFFF` | `--palette-white` |
| Gray 50 | `#F7F8F8` | `--palette-gray-50` |
| Gray 200 | `#E5E7EB` | `--palette-gray-200` |
| Gray 400 | `#9CA3AF` | `--palette-gray-400` |
| Charcoal | `#1E1E1E` | `--palette-charcoal` |

เพิ่ม Gray 600 `#4B5563` สำหรับคำอธิบายอาหาร เส้นขอบช่องกรอก และป้ายของปุ่มที่ปิดใช้งาน

## โทเคนตามการใช้งาน

ตั้งชื่อสีใน Blade ตามหน้าที่ เช่น `bg-primary` และ `text-on-primary` ส่วน CSS ใช้ `var(--color-primary)` อ้างอิงจาก [design-tokens.css](../resources/css/design-tokens.css) ซึ่งโหลดผ่าน `app.css`

| ส่วนของระบบ | โทเคนสี | วิธีใช้ |
| --- | --- | --- |
| พื้นหลังและการ์ด | `canvas`, `surface`, `surface-muted`, `divider` | ใช้พื้นขาวกับหน้าและการ์ด เทาอ่อนกับส่วนสรุปออเดอร์ และ `divider` กับเส้นแบ่งรายการ |
| ข้อความ | `ink`, `ink-muted`, `price` | ชื่ออาหารใช้ Charcoal คำอธิบายใช้ Gray 600 และราคาใช้ Red 700 |
| ปุ่มหลักและส่วนสำคัญ | `primary`, `on-primary`, `primary-hover`, `primary-active` | ใช้ข้อความขาวบน Red 500/700/900 ตามสถานะปกติ ชี้ และกด |
| สีแบรนด์และปุ่มรอง | `brand`, `secondary`, `secondary-hover` | ใช้ Green 500 กับกราฟิกแบรนด์ ปุ่มสแกน QR ใช้ข้อความและเส้นขอบ Green 700 บนพื้นขาว และเข้มเป็น Green 900 เมื่อชี้ |
| หมวดอาหารและการนำทาง | `category`, `category-selected`, `on-category`, `secondary` | ใช้ข้อความ Green 900 บนพื้น Green 50 ใช้ Green 100 พร้อมเส้นขอบ Green 700 เมื่อเลือก ระบุ `aria-pressed` ที่ปุ่มตัวกรองหรือ `aria-current` ที่ลิงก์หน้าปัจจุบัน |
| โปรโมชันและตะกร้า | `accent`, `on-accent` | ใช้ Lime Yellow กับป้ายโปรโมชัน ตัวเลขในตะกร้า หรือเส้นใต้เมนูปัจจุบัน ข้อความบนเหลืองใช้ Charcoal |
| ช่องกรอกและโฟกัส | `border-control`, `focus`, `focus-offset` | ใช้ Gray 600 กับขอบช่องกรอก ใช้วงโฟกัสเขียว 2 px เว้นขอบขาว 2 px เพื่อให้เห็นบนปุ่มสีแดงและพื้นสว่าง |
| ปุ่มที่ปิดใช้งาน | `disabled`, `on-disabled` | ใช้พื้น Gray 200 ข้อความ Gray 600 และแอตทริบิวต์ `disabled` กับปุ่ม |
| สถานะออเดอร์ | `success-surface`, `success-ink`, `error-surface`, `error-ink` | ใช้เขียวกับข้อความยืนยัน เช่น “ส่งออเดอร์แล้ว” และแดงกับข้อผิดพลาด เช่น “ส่งออเดอร์ไม่สำเร็จ” แสดงชื่อสถานะควบคู่กับสี |

## ตัวอักษรและขนาด

ใช้ `font-menu` กับหน้าเมนูและตะกร้า โดยใช้ Instrument Sans ที่โปรเจกต์มีอยู่แล้ว และกำหนดฟอนต์สำรองสำหรับภาษาไทย ขนาดในตารางคิดจาก `1rem = 16px`

| Tailwind utility | ขนาด / line-height | ใช้กับ |
| --- | --- | --- |
| `text-menu-caption` | 12 px / 1.5 | ข้อความประกอบและป้ายขนาดเล็ก |
| `text-menu-label` | 14 px / 1.5 | หมวดอาหาร ปุ่มขนาดกะทัดรัด และคำอธิบายสั้น |
| `text-menu-body` | 16 px / 1.5 | ข้อความทั่วไปและปุ่มสั่งอาหาร |
| `text-menu-heading` | 20 px / 1.4 | ชื่อหมวดและยอดรวม |
| `text-menu-display` | 32 px / 1.35 | หัวเรื่องหน้าเมนู |

ใช้น้ำหนัก 400 สำหรับเนื้อหา 600 สำหรับป้ายและปุ่ม และ 700 สำหรับหัวเรื่องกับราคา

| กลุ่ม | ค่าใช้งาน |
| --- | --- |
| ระยะห่าง | ใช้หน่วยฐาน 4 px ของ Tailwind เช่น `gap-2` สำหรับ 8 px ใช้ `p-card-inset` สำหรับขอบในการ์ด 12 px, `px-page-gutter` สำหรับขอบหน้าจอ 16 px และ `gap-section-gap` สำหรับระยะระหว่างส่วน 24 px |
| พื้นที่กด | ใช้ `min-h-tap-target` และ `min-w-tap-target` สำหรับปุ่มหลักและปุ่มไอคอน เพื่อให้พื้นที่กดมีขนาดอย่างน้อย 44 × 44 px ที่ขนาดตัวอักษรฐาน |
| มุมโค้ง | ใช้ `rounded-control` 12 px สำหรับปุ่มและช่องกรอก, `rounded-card` 16 px สำหรับการ์ด และ `rounded-pill` สำหรับหมวดกับป้าย |
| เงา | ใช้ `shadow-card` กับการ์ดเมนู และ `shadow-panel` กับแผงตะกร้าหรือกล่องโต้ตอบ |
| การเคลื่อนไหว | ใช้ `--motion-duration-feedback` ที่ 150 ms เมื่อสีปุ่มเปลี่ยน และใช้ `motion-reduce:transition-none` เพื่อลดการเคลื่อนไหวตามการตั้งค่าของผู้ใช้ |

## ตัวอย่างปุ่มเพิ่มอาหารใน Blade

```html
<button type="button"
    class="inline-flex min-h-tap-target min-w-tap-target items-center justify-center rounded-control
           bg-primary px-4 font-menu text-menu-body font-semibold text-on-primary
           transition-colors duration-(--motion-duration-feedback) motion-reduce:transition-none
           enabled:hover:bg-primary-hover enabled:active:bg-primary-active
           focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-focus-offset
           disabled:bg-disabled disabled:text-on-disabled">
    เพิ่มลงตะกร้า
</button>
```

## คอนทราสต์ของคู่สีหลัก

| ข้อความ / พื้นหลัง | อัตราส่วน |
| --- | --- |
| ขาว / Red 500 | 5.34:1 |
| Green 700 / ขาว | 6.48:1 |
| Green 900 / Green 50 | 8.95:1 |
| Green 900 / Green 100 | 7.65:1 |
| Charcoal / Lime Yellow | 10.51:1 |
| Gray 600 / ขาว | 7.56:1 |

ใช้ Green 700 กับข้อความปุ่มรองบนพื้นขาว เพราะ Green 500 กับขาวได้ประมาณ 4.25:1 ส่วนเกณฑ์ WCAG ระดับ AA สำหรับข้อความขนาดปกติอยู่ที่ 4.5:1 [W3C · Contrast (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)
