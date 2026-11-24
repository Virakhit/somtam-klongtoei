---
name: "ร้านส้มตำจิ้มจุ่มคลองเตย"
description: "ระบบดีไซน์ร่วมสำหรับหน้าลูกค้า หลังร้าน POS และครัวของร้านส้มตำจิ้มจุ่มคลองเตย"
colors:
  primary: "#C73232"
  primary-hover: "#A61F1F"
  primary-active: "#7A1212"
  brand: "#2E8B57"
  secondary: "#1F6B43"
  accent: "#F2C94C"
  canvas-muted: "#F7F8F8"
  surface: "#FFFFFF"
  ink: "#1E1E1E"
  ink-muted: "#4B5563"
  divider: "#E5E7EB"
  active-surface: "#C6EBD1"
  on-category: "#0E4D2D"
  error-surface: "#FDECEC"
  success-surface: "#E8F7ED"
  success-ink: "#0E4D2D"
typography:
  page-heading:
    fontFamily: "Noto Sans Thai, Tahoma, sans-serif"
    fontSize: "28px"
    fontWeight: 760
    lineHeight: 1.35
  overview-heading:
    fontFamily: "Noto Sans Thai, Tahoma, sans-serif"
    fontSize: "34px"
    fontWeight: 750
    lineHeight: 1.35
  section-heading:
    fontFamily: "Noto Sans Thai, Tahoma, sans-serif"
    fontSize: "20px"
    fontWeight: 750
    lineHeight: 1.35
  mobile-heading:
    fontFamily: "Noto Sans Thai, Tahoma, sans-serif"
    fontSize: "24px"
    fontWeight: 760
    lineHeight: 1.35
  form-input:
    fontFamily: "Noto Sans Thai, Tahoma, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.55
  navigation:
    fontFamily: "Noto Sans Thai, Tahoma, sans-serif"
    fontSize: "14px"
    fontWeight: 600
    lineHeight: 1.42
  compact-navigation:
    fontFamily: "Noto Sans Thai, Tahoma, sans-serif"
    fontSize: "13px"
    fontWeight: 650
    lineHeight: 1.55
  supporting-label:
    fontFamily: "Noto Sans Thai, Tahoma, sans-serif"
    fontSize: "12px"
    fontWeight: 650
    lineHeight: 1.55
rounded:
  navigation: "8px"
  control: "12px"
  panel: "16px"
spacing:
  base: "4px"
  related: "8px"
  mobile-gutter: "16px"
  workspace-gap: "24px"
  touch-target: "44px"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.surface}"
    rounded: "{rounded.control}"
    padding: "8px 14px"
    height: "{spacing.touch-target}"
  button-secondary:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.secondary}"
    rounded: "{rounded.control}"
    height: "{spacing.touch-target}"
  navigation-current:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.surface}"
    typography: "{typography.navigation}"
    rounded: "{rounded.navigation}"
---

# Design System · ร้านส้มตำจิ้มจุ่มคลองเตย

## Overview

ทุกหน้าใช้สีและเอกลักษณ์ของร้านชุดเดียวกัน ลำดับสายตา ความหนาแน่น การใช้ภาพ และการจัดวางปรับตามงานของผู้ใช้

| กลุ่มหน้า | ลำดับความสำคัญ | เกณฑ์ตรวจ |
| --- | --- | --- |
| พนักงาน เจ้าของร้าน แอดมิน POS และครัว | **UX 70% / UI 30%** ใช้แนว Operate | จอแรกบอกสถานะและงานถัดไป ใช้ข้อความที่ชี้ว่าแต่ละคำสั่งมีผลกับโต๊ะ ออเดอร์ หรือรายการใด วางปุ่ม กรอกข้อมูล และยืนยันได้เร็ว คงข้อมูลที่กรอกเมื่อกู้คืนได้ และลดการสั่งผิดหรือส่งซ้ำ |
| หน้าที่ลูกค้าใช้ | **เน้น UI เป็นหลัก** | ให้ภาพ องค์ประกอบ ตัวอักษรไทย และรายละเอียดสื่อบรรยากาศร้าน ใช้รูปอาหารจริงของร้านเมื่อช่วยให้เลือกเมนูหรือรู้จักร้าน จัดให้เมนู ราคา และคำสั่งหลักหาได้ง่ายบนมือถือ คงพื้นที่กด คอนทราสต์ และการใช้งานด้วยคีย์บอร์ด |

`x-back-office-workspace` ใช้กับหน้าภาพรวมและโมดูลหลังร้าน ลูกค้า POS และจอครัวใช้โครงตามขั้นตอนของหน้าตัวเองภายใต้กติกาสีเดียวกัน

## Colors

| บทบาท | วิธีใช้ |
| --- | --- |
| Chili Red `#C73232` | ใช้กับคำสั่งหลักและเมนูหลังร้านที่กำลังเปิด (`aria-current`) ใช้ข้อความขาวและเพิ่มความเข้มเมื่อชี้หรือกด ใช้เฉดแดงอ่อนกับส่วนที่ต้องการเน้นในภาพรวม |
| Papaya Green `#2E8B57` | ใช้กับเอกลักษณ์ร้าน หมวดอาหาร และกราฟ แถบเมนูหลังร้านใช้ Green 900 กับข้อความขาวหรือ Green 100 และเส้นโฟกัส Lime Yellow ใช้ Green 700 กับปุ่มรองและเส้นโฟกัสบนพื้นขาว |
| Lime Yellow `#F2C94C` | ใช้แต้มโปรโมชัน ป้าย และรายการที่ต้องเน้น เช่น “รอชำระ” ใช้ข้อความ Charcoal และระบุสถานะด้วยคำ |
| สีเป็นกลาง | พื้นหลัก White `#FFFFFF` ใช้ Gray 50 `#F7F8F8` กับพื้นรอง และ Gray 200 `#E5E7EB` กับเส้นแบ่ง Gray 400 `#9CA3AF` ใช้ในงานรองตามคอนทราสต์ หัวข้อ ข้อความสำคัญ และไอคอนทั่วไปใช้ Charcoal `#1E1E1E` ใช้ Gray 600 กับข้อความรองและขอบช่องกรอก |

แดงและเขียวเป็นแกนหลักประมาณ 90% ของการใช้สีแบรนด์ เหลืองแต้มประมาณ 10% ใช้สัดส่วนนี้เป็นแนวทางในการเน้นข้อมูล ส่วนพื้นเป็นกลางและภาพอาหารอยู่นอกสัดส่วนนี้

[Design Tokens](docs/design-tokens.md) และ [design-tokens.css](resources/css/design-tokens.css) เป็นแหล่งอ้างอิงชื่อและค่าสีเดิม [back-office.css](public/css/back-office.css) อ้างชื่อโทเคนพร้อมค่า fallback สำหรับ route ที่โหลด CSS สาธารณะโดยตรง

## Typography

ใช้ Noto Sans Thai ที่อยู่ในโปรเจกต์ ร่วมกับ Tahoma และ sans-serif หัวเรื่องร่วม 28 px บนเดสก์ท็อป หน้าภาพรวมขยายได้ถึง 34 px และใช้ 24 px บนมือถือ เมนู 14 px หัวกลุ่มเมนูและป้ายบทบาท 12 px ช่องกรอกที่ใช้รูปแบบร่วมกำหนด 16 px เนื้อหาภาษาไทยเว้นบรรทัดพอให้สระและวรรณยุกต์อ่านง่าย

## Layout

- เดสก์ท็อปหลังร้านใช้แถบเมนูซ้ายกว้าง 206–252 px มองเห็นหน้าแรกและกลุ่มงาน แถบตำแหน่งและบัญชีอยู่เหนือพื้นที่ทำงาน
- ที่ความกว้างไม่เกิน 760 px ใช้ปุ่ม “เมนูหลังร้าน” แบบเปิดปิด รายการเลื่อนแยกได้ เมื่อลิงก์ถูกเลือก เมนูปิดและนำไปที่ URL จริง เมื่อกด Escape โฟกัสกลับที่ปุ่มเปิด
- เริ่มพื้นที่ทำงานห่างขอบ 16 px บนมือถือ ขยายได้ถึง 32 px และเว้น 24 px ระหว่างส่วนใหญ่ของหน้า ข้อมูลสัมพันธ์กันใช้ช่องว่าง 8–12 px
- ทางลัดจากหน้าภาพรวมมีชุด URL เดิมและเปิดดูได้จากเมนูในหน้าที่มีชุดทางลัด ให้ปุ่มย้อนกลับในงานย่อยชี้ไปยังหน้ารายการที่เกี่ยวข้อง
- หน้าลูกค้าจัดลำดับจากชื่อร้านหรือหมวดอาหารไปยังชื่อเมนู ราคา และคำสั่งหลัก ใช้รูปอาหารที่ตรงกับรายการในหน้าค้นและเลือกอาหาร หน้ายืนยัน ชำระเงิน หรือบัญชีใช้ภาพเมื่อช่วยสื่อบริบทและยังอ่านข้อมูลกับคำสั่งได้ง่าย

## Elevation & Depth

โครงหลักใช้เส้นคั่นบางเพื่อแยกพื้นที่ ใช้เงาอ่อนเมื่อเมนูมือถือหรือเมนูบัญชีลอยเหนือพื้นที่ทำงาน แผงอ่านข้อมูลทั่วไปใช้พื้นขาวและขอบบาง

## Shapes

เมนูใช้มุม 8 px ปุ่มและช่องกรอกใช้มุม 12 px แผงใช้มุม 16 px ข้อความสถานะสั้นใช้ทรงแคปซูลได้ พื้นที่กดของเมนู ปุ่มหลัก ตัวเปิดบัญชี และปุ่มไอคอนมีเป้าหมาย 44 × 44 CSS px

## Components

| รูปแบบ | ใช้งาน |
| --- | --- |
| ปุ่ม | `workspace-button` สำหรับคำสั่งหลัก เติม `workspace-button--secondary` ให้การย้อนกลับหรือคำสั่งรอง และ `workspace-button--quiet` ให้คำสั่งในเมนูบัญชี ใช้ `<a>` สำหรับการนำทางและ `<button>` สำหรับคำสั่งที่เปลี่ยนสถานะ |
| ช่องกรอก | `workspace-field` ครอบป้ายกำกับ ช่องกรอก และข้อความประกอบ ใช้ `workspace-field__hint` หรือ `workspace-field__error` และเชื่อมด้วย `aria-describedby` ระบุ `aria-invalid` ที่ช่องซึ่งมีข้อผิดพลาด เก็บค่าที่กรอกไว้ด้วย `old()` ตามบริบท |
| ผลลัพธ์และสถานะ | `workspace-feedback` สำหรับผลสำเร็จ เติม `--error` หรือ `--attention` ตามหน้าที่ ใช้ `role="status"` สำหรับผลสำเร็จหรือความคืบหน้าที่อัปเดตแบบไดนามิก และ `role="alert"` สำหรับข้อผิดพลาดที่ต้องแก้ แสดงคำอธิบายและวิธีทำต่อในบริเวณเดียวกัน |
| ระหว่างทำงาน | คงป้ายคำสั่งให้เห็นจนกว่าจะเริ่มงาน แสดง “กำลัง…” และป้องกันการส่งซ้ำระหว่างรอเมื่อเหมาะกับการทำงานนั้น ใช้ `aria-busy` ที่ส่วนกำลังโหลดและคืนสถานะเมื่อเสร็จหรือผิดพลาด |
| สถานะว่าง | บอกว่าไม่มีรายการอะไรและถ้ามีทางทำต่อ ให้แสดงคำสั่งที่เหมาะกับสิทธิ์ของผู้ใช้ |
| การนำทาง | ใช้ลิงก์จริงตาม route และแสดงตำแหน่งในแถบด้านบน ตัวเปิดเมนูแสดง `aria-expanded` ลิงก์ข้ามเนื้อหาพาผู้ใช้คีย์บอร์ดไปที่ `main` |
| โฟกัส | วงโฟกัส Green 700 หนา 2 px เว้นระยะ 2 px ทดสอบว่าเมนูลอยไม่บังตำแหน่งโฟกัส และคืนโฟกัสหลังปิดแผง |

## Do's and Don'ts

- ใช้ชื่อคำสั่งแบบกริยา เช่น “เปิดรอบโต๊ะ” และ “ยืนยันการชำระเงิน” ใช้ข้อความที่บอกชัดว่าคำสั่งมีผลกับโต๊ะหรือออเดอร์ใด
- ใช้ชื่อสถานะคู่กับสีหรือไอคอน ลดการขยับเมื่อผู้ใช้ตั้งค่า reduced motion
- หลีกเลี่ยงการวางหลายปุ่มสีหลักในพื้นที่เดียวเมื่อมีคำสั่งเด่นเพียงอย่างเดียว และหลีกเลี่ยงการเติมตรา หัวข้อซ้ำ หรือไอคอนที่เพิ่มเวลาอ่าน
- ทดสอบจาก route จริงตามบัญชีร้านค้า ผู้ดูแลระบบ และพนักงาน รวมการเปิดจาก URL โดยตรงและการกลับหน้ารายการ
