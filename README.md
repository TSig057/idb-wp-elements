# IDB WP Elements

**IDB WP Elements** คือ WordPress Plugin น้ำหนักเบาสำหรับรวม Website Elements ที่ใช้งานบ่อยไว้ในปลั๊กอินเดียว ใช้งานผ่าน **Shortcode** โดยไม่ต้องพึ่งพา Elementor, Page Builder หรือ Library ภายนอก

ออกแบบด้วย PHP + Pure CSS + Vanilla JS เพื่อให้โหลดเร็ว แยก Asset เฉพาะหน้าที่ใช้งานจริง รองรับ Responsive Design และไม่ชนกับ Theme

**เวอร์ชันปัจจุบัน:** 2.3.0

---

## คุณสมบัติเด่น

- **18 Elements** ครบสำหรับการสร้างหน้าเว็บทั่วไป
- **Icon Library** — Inline SVG 55 ไอคอน พร้อม Icon Picker ในหน้า Admin
- **Shortcode-based** — วางในหน้า/บทความ หรือเรียกผ่าน `do_shortcode()` ใน Theme
- **Conditional Asset Loading** — โหลด CSS/JS เฉพาะหน้าที่มี Shortcode ของ Element นั้น
- **ไม่ใช้ jQuery / Framework ภายนอก** — Vanilla JS ขนาดเล็ก
- **Responsive** — รองรับ Desktop, Tablet และ Mobile
- **Accessibility** — ARIA, Keyboard Navigation และ `prefers-reduced-motion`
- **Admin Settings** — 3 แท็บ: Shortcode Generator / Elements / Git Update
- **Hero Section** — Hero 3 รูปแบบ (split/center/minimal) แบบ Pure CSS
- **Git Update** — ตรวจสอบเวอร์ชันใหม่จาก GitHub Releases และอัปเดตผ่านหน้า Plugins ของ WordPress

---

## รายการ Elements

| # | Element | Shortcode | รายละเอียด |
|---|---------|-----------|------------|
| 1 | Related Posts | `[idb_wpe_related_posts]` | บทความที่เกี่ยวข้องจากหมวดหมู่เดียวกัน |
| 2 | Icon Box | `[idb_wpe_icon_box]` | กล่องไอคอน + หัวข้อ + คำอธิบาย |
| 3 | Image Box | `[idb_wpe_image_box]` | กล่องรูปภาพ + หัวข้อ + คำอธิบาย + ลิงก์ |
| 4 | Tabs | `[idb_wpe_tabs]` | สลับเนื้อหาเป็นแท็บ รองรับ Keyboard + ARIA |
| 5 | Breadcrumb | `[idb_wpe_breadcrumb]` | นำทางจากโครงสร้างหน้า/หมวดหมู่ |
| 6 | Table of Contents | `[idb_wpe_toc]` | สารบัญจากหัวข้อ H2–H4 พร้อม Anchor อัตโนมัติ |
| 7 | Image Slider | `[idb_wpe_image_slider]` | คารูเซลรูปภาพ รองรับ Autoplay / Loop / Touch |
| 8 | Logo Grid | `[idb_wpe_logo_grid]` | โลโก้หลายอันเรียงเป็นกริด พร้อม Filter/Hover |
| 9 | Button | `[idb_wpe_button]` | ปุ่มหลายรูปแบบ ขนาด และรูปทรง |
| 10 | Modal Popup | `[idb_wpe_modal_popup]` | หน้าต่างโพลอัป รองรับ Esc / Backdrop / Focus Trap |
| 11 | Copy to Clipboard | `[idb_wpe_copy_to_clipboard]` | คัดลอกข้อความไปคลิปบอร์ด |
| 12 | Pricing Table | `[idb_wpe_pricing_table]` | ตารางราคาหลายแผน พร้อมแผนแนะนำ |
| 13 | Statistics | `[idb_wpe_statistics]` | แสดงตัวเลขสถิติพร้อมคำอธิบาย |
| 14 | Icon | `[idb_wpe_icon]` | ไอคอนเดี่ยวจาก Inline SVG Library |
| 15 | Post Grid | `[idb_wpe_post_grid]` / `[idb_post_grid]` | Grid/Masonry บทความ พร้อมรูป 4:3 |
| 16 | Image Grid | `[idb_wpe_image_grid]` | แกลเลอรีรูปจาก Attachment IDs |
| 17 | Card Box Grid | `[idb_wpe_card_grid]` + `[idb_wpe_card_item]` | การ์ดเนื้อหาที่กำหนดเอง |
| 18 | Hero Section | `[idb_wpe_hero]` | Hero 3 รูปแบบ (split/center/minimal) พร้อม Badge / Overlay / ปุ่ม |

---

## ความต้องการของระบบ

- WordPress 5.0 ขึ้นไป
- PHP 7.0 ขึ้นไป
- PHP Intl extension (ไม่บังคับ) — ช่วยตัด Excerpt ภาษาไทยได้แม่นยำขึ้น

---

## การติดตั้ง

1. คัดลอกโฟลเดอร์ปลั๊กอินไปยัง `wp-content/plugins/` (หรือติดตั้งผ่านไฟล์ ZIP)
2. ไปที่ **Plugins → Activate “IDB WP Elements”**
3. ไปที่เมนู **IDB WP Elements** ใน WordPress Admin เพื่อสร้าง Shortcode, เปิด/ปิด Element และตั้งค่า Git Update (3 แท็บ)
4. วาง Shortcode ในหน้า/บทความที่ต้องการ

> CSS/JS จะโหลดเฉพาะหน้าที่มีการใช้ Shortcode ของ Element นั้นเท่านั้น

---

## วิธีใช้งานเบื้องต้น

### Icon

```
[idb_wpe_icon icon="star" size="lg" color="#0073aa"]
```

> `icon` รองรับชื่อไอคอนจาก Inline SVG Library 55 ไอคอน, ข้อความ/Emoji หรือ Custom SVG ที่ผ่านการ sanitize  
> ดูรายชื่อทั้งหมดได้ใน `IDB-WP-Elements-USAGE.md` หัวข้อ 4.15

### Icon Box

```
[idb_wpe_icon_box icon="star" title="บริการ" text="คำอธิบาย" color="#0073aa" align="center" size="md"]
```

### Button

```
[idb_wpe_button text="อ่านต่อ" link="https://example.com" style="primary" size="lg" shape="pill"]
```

### Tabs

```
[idb_wpe_tabs tabs="แท็บที่ 1|เนื้อหา 1;แท็บที่ 2|เนื้อหา 2" active="1" type="default"]
```

### Modal Popup

```
[idb_wpe_modal_popup trigger="เปิดโพลอัป" title="หัวข้อ" content="เนื้อหา" size="md"]
```

### Copy to Clipboard

```
[idb_wpe_copy_to_clipboard text="ข้อความที่ต้องการคัดลอก" button_text="คัดลอก"]
```

### Image Slider

```
[idb_wpe_image_slider images="img1.jpg|คำอธิบาย1;img2.jpg|คำอธิบาย2" autoplay="yes" interval="5000"]
```

### Hero Section

```
[idb_wpe_hero layout="split" badge="โปรโมชั่น" title="หัวข้อหลัก" subtitle="คำโปรยสั้น ๆ" image="12" btn_text="อ่านต่อ" btn_url="https://example.com" overlay="0.5" min_height="420px"]
```

> Layout: `split` (ข้อความซ้าย/รูปขวา), `center` (พื้นหลังเต็ม + Overlay), `minimal` (แบนเนอร์กระชับ)<br>
> `image` รองรับทั้ง Attachment ID และ URL — ดู Attribute ทั้งหมดใน `IDB-WP-Elements-USAGE.md` หัวข้อ 4.20

### Related Posts

```
[idb_wpe_related_posts count="4" cols="3" excerpt_length="18"]
```

### Table of Contents

```
[idb_wpe_toc levels="2,3,4" min_headings="2" title="สารบัญ" collapsible="yes"]
```

### Statistics

```
[idb_wpe_statistics stats="10|ปีประสบการณ์|500|โครงการ|99|ลูกค้าพึงพอใจ" cols="4"]
```

> คู่มือ Attribute ทั้งหมดดูได้ที่ [`IDB-WP-Elements-USAGE.md`](IDB-WP-Elements-USAGE.md)

---

## การใช้งานใน Theme

```php
<?php
echo do_shortcode( '[idb_wpe_icon_box icon="star" title="บริการ" text="คำอธิบาย" align="center"]' );
?>
```

หากเรียกผ่าน `do_shortcode()` ในไฟล์ Theme หรือ Widget ควรเรียกฟังก์ชัน `*_ensure_assets()` ของ Element นั้นก่อน หรือวางโค้ดก่อน `wp_head()` เพื่อให้ CSS/JS ถูกโหลดอย่างถูกต้อง

---

## Admin Settings

เมนู **IDB WP Elements** แบ่งเป็น 3 แท็บ (Pure CSS/JS):

- **Shortcode Generator** (แท็บเริ่มต้น) — สร้าง Shortcode สด ๆ ด้วย Vanilla JS พร้อมปุ่ม Copy / Reset รองรับ Post Grid, Image Slider, Hero Section และ Element อื่น ๆ
- **Elements** — เปิด/ปิด Element ทั้ง 18 ตัว (Element ที่ปิดจะไม่โหลด CSS/JS และ Shortcode จะไม่แสดงผล)
- **Git Update** — ระบุ GitHub Owner, Repository และ Access Token (สำหรับ Private Repo) พร้อมปุ่มล้างแคชและตรวจหาอัปเดตใหม่

---

## Git Update

ปลั๊กอินรองรับการตรวจสอบเวอร์ชันใหม่จาก GitHub Releases API:

1. ไปที่ **IDB WP Elements → การตั้งค่าอัปเดตผ่าน Git Repository**
2. ใส่ Owner, Repository และ Access Token (ถ้าเป็น Private Repo)
3. สร้าง GitHub Release โดยใช้ Tag รูปแบบ `v2.3.0` (หรือใหม่กว่า)
4. WordPress จะแจ้งเตือนอัปเดตในหน้า **Plugins**

หาก Release ไม่มีไฟล์ ZIP แนบ ระบบจะใช้ ZIP ของ Tag นั้นโดยอัตโนมัติ

---

## โครงสร้างไฟล์

```
idb-wp-elements/
├── idb-wp-elements.php          ← ไฟล์หลักของปลั๊กอิน
├── README.md
├── IDB-WP-Elements-USAGE.md     ← คู่มือการใช้งาน
├── core/
│   ├── core-loader.php          ← Core Loader / Shared Assets / Image Sizes
│   ├── icons.php                ← คลังไอคอน Inline SVG 55 ไอคอน
│   ├── admin.php                ← หน้า Settings 3 Tabs + Shortcode Generator
│   ├── updater.php              ← Git Update (GitHub Releases)
│   └── assets/
│       ├── admin.css            ← Admin UI (โหลดเฉพาะหน้าปลั๊กอิน)
│       └── admin-generator.js   ← Generator + Tabs JS (โหลดเฉพาะหน้า Admin)
└── elements/
    ├── assets/idb-wpe-base.css  ← Shared Base CSS
    ├── hero/                    ← Hero Section (Pure CSS)
    ├── icon/
    ├── icon-box/
    ├── image-box/
    ├── button/
    ├── logo-grid/
    ├── pricing-table/
    ├── statistics/
    ├── post-grid/
    ├── image-grid/
    ├── card-grid/
    ├── related-posts/
    ├── breadcrumb/
    ├── table-of-contents/
    ├── tabs/
    ├── modal-popup/
    ├── copy-to-clipboard/
    └── image-slider/
```

---

## การพัฒนา

- CSS ทุกไฟล์ใช้ Prefix `idb-wpe-`
- ไม่เขียน Style ทับ HTML Tag โดยตรง และไม่ใช้ Global CSS Reset
- Asset ของแต่ละ Element ถูก Register/Enqueue เฉพาะเมื่อมีการใช้ Shortcode
- JS เป็น Vanilla JS ไม่พึ่ง jQuery หรือ Library ภายนอก

---

**Copyright:** © 2026 idbthai.com. All rights reserved.
**Developer / Creator:** TSignature
**Contact:** t.signature89@gmail.com
