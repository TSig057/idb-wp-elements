# IDB WP Elements — คู่มือการใช้งาน (Usage Guide)

เอกสารนี้อธิบายการใช้งาน **WordPress Plugin: IDB WP Elements** อย่างละเอียด  
สำหรับเว็บไซต์ที่ต้องการ Website Elements ที่ใช้งานบ่อยและจำเป็น โดยไม่ต้องพึ่งพา Elementor หรือ Page Builder ภายนอก

---

## 1. ภาพรวม

IDB WP Elements รวม Website Elements ที่ใช้งานจริงไว้ในปลั๊กอินเดียว (18 Elements)
ทุก Element สามารถนำกลับมาใช้ซ้ำได้หลายหน้าผ่าน **Shortcode** โหลด Asset (CSS/JS) เฉพาะหน้าที่มีการใช้งานจริงเท่านั้น รองรับ Responsive Design (Desktop, Tablet, Mobile)

| รายการ | รายละเอียด |
|--------|-------------|
| **ชื่อปลั๊กอิน** | IDB WP Elements |
| **ไฟล์หลัก** | `idb-wp-elements.php` |
| **เวอร์ชัน** | 2.3.0 |
| **Text Domain** | `idb-wp-elements` |
| **CSS Prefix** | `idb-wpe-` (ทุก Element ใหม่) |
| **Post Grid เดิม (legacy)** | ถูกลบออกตามความประสงค์ของผู้ใช้แล้ว (สำรองข้อมูลไว้ภายนอก) — ใช้ Post Grid ใหม่ในหัวข้อ 4.16 แทน |

---

## 2. การติดตั้ง / เปิดใช้งาน

1. วางโฟลเดอร์ `IDB WP Elements/` ไว้ที่ `wp-content/plugins/`
2. ไปที่ **Plugins → Activate “IDB WP Elements”**
3. ใส่ shortcode ตัวอย่างในหน้า/บทความ หรือในไฟล์ theme ผ่าน `do_shortcode()`
4. (แนะนำ) ไปที่เมนู **IDB WP Elements** ใน WordPress Admin เพื่อเปิด/ปิดการใช้งานแต่ละ Element ตั้งค่า Git Update และสร้าง Shortcode (แบ่งเป็น 3 แท็บ)

> CSS/JS จะโหลด **เฉพาะหน้าที่ใช้ shortcode ของ Element นั้น** เท่านั้น (Conditional Asset Loading) ไม่โหลดทุกหน้า

---

## 3. รายการ Elements ทั้งหมดและ Shortcode

| # | Element | Shortcode | ประเภท | คุณสมบัติหลัก |
|---|---------|-----------|--------|----------------|
| 1 | Icon Box | `[idb_wpe_icon_box]` | Pure CSS | ไอคอน + หัวข้อ + คำอธิบาย + ลิงก์, ปรับสี/ขนาด/จัดแนว |
| 2 | Image Box | `[idb_wpe_image_box]` | Pure CSS | รูปภาพ + หัวข้อ + คำอธิบาย + ลิงก์, รองรับ URL / attachment ID |
| 3 | Button | `[idb_wpe_button]` | Pure CSS | ปุ่มกดหลายรูปแบบ (primary/secondary/outline/ghost/link), ขนาด, รูปทรง |
| 4 | Logo Grid | `[idb_wpe_logo_grid]` | Pure CSS | โลโก้หลายอันเรียงเป็นกริด, กรองสี, เอฟเฟกต์เมื่อชี้ |
| 5 | Pricing Table | `[idb_wpe_pricing_table]` | Pure CSS | ตารางราคาหลายแผน, แผนแนะนำ, ปุ่มเลือกแผน |
| 6 | Statistics | `[idb_wpe_statistics]` | Pure CSS | สถิติแสดงตัวเลขใหญ่ + คำอธิบาย |
| 7 | Related Posts | `[idb_wpe_related_posts]` | WP_Query | บทความที่เกี่ยวข้องจากหมวดหมู่เดียวกับโพสต์ปัจจุบัน |
| 8 | Breadcrumb | `[idb_wpe_breadcrumb]` | WordPress Structure | breadcrumb นำทางจากโครงสร้างหน้า/หมวดหมู่ |
| 9 | Table of Contents | `[idb_wpe_toc]` | Content Parsing | สารบัญจากหัวข้อ H2-H4 ในเนื้อหา, สร้าง anchor link อัตโนมัติ |
| 10 | Tabs | `[idb_wpe_tabs]` | Vanilla JS | สลับเนื้อหาเป็นแท็บ, รองรับแป้นพิมพ์ + ARIA |
| 11 | Modal Popup | `[idb_wpe_modal_popup]` | Vanilla JS | หน้าต่างโพลอัปแบบโต้ตอบ, ปิดเมื่อกด Esc / คลิกนอกกรอบ |
| 12 | Copy to Clipboard | `[idb_wpe_copy_to_clipboard]` | Vanilla JS | ปุ่มคัดลอกข้อความไปคลิปบอร์ดผ่าน Clipboard API |
| 13 | Image Slider | `[idb_wpe_image_slider]` | Vanilla JS | คารูเซลรูปภาพ, autoplay, จุดนำทาง, ปุ่มก่อน/ถัดไป, สัมผัสบนมือถือ |
| 14 | Icon | `[idb_wpe_icon]` | Pure CSS | ไอคอนเดี่ยวแบบเบา ไม่โหลด Font Library |
| 15 | Post Grid | `[idb_wpe_post_grid]` / `[idb_post_grid]` | WP_Query | Grid/Masonry บทความ พร้อมรูปสัดส่วน 4:3 |
| 16 | Image Grid | `[idb_wpe_image_grid]` | Attachment IDs | แกลเลอรีรูปภาพ Grid/Masonry |
| 17 | Card Box Grid | `[idb_wpe_card_grid]` + `[idb_wpe_card_item]` | Nested Shortcode | การ์ดเนื้อหาที่กำหนดเอง Grid/Masonry |
| 18 | Hero Section | `[idb_wpe_hero]` | Pure CSS | Hero 3 รูปแบบ (split/center/minimal), Badge, ปุ่ม, Overlay, ปรับสี/ความสูง |

---

## 4. คู่มือการใช้งานแต่ละ Element

### 4.1 Icon Box — `[idb_wpe_icon_box]`

กล่องไอคอน + หัวข้อ + คำอธิบาย (Pure CSS)

```
[idb_wpe_icon_box icon="star" title="บริการ" text="คำอธิบายสั้น ๆ" link="https://example.com" link_text="อ่านต่อ" color="#0073aa" align="center" size="md"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `icon` | ชื่อไอคอน / ข้อความ / Custom SVG | `star` | ไอคอนที่แสดง (ดูรายชื่อในหัวข้อ 4.15) |
| `title` | ข้อความ | `''` | หัวข้อ |
| `text` | ข้อความ | `''` | คำอธิบาย |
| `link` | URL | `''` | ลิงก์ของหัวข้อ/ปุ่ม |
| `link_text` | ข้อความ | `''` | ข้อความลิงก์ (ถ้าเว้นว่าง หัวข้อจะเป็นลิงก์) |
| `color` | hex color | `''` | สีไอคอนและชื่อหัวข้อ |
| `size` | `sm`, `md`, `lg` | `md` | ขนาดกล่อง |
| `align` | `left`, `center`, `right` | `left` | การจัดแนว |

---

### 4.3 Image Box — `[idb_wpe_image_box]`

กล่องรูปภาพ + หัวข้อ + คำอธิบาย + ลิงก์

```
[idb_wpe_image_box image="img.jpg" title="หัวข้อ" link="https://example.com" size="md"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `image` | URL หรือ attachment ID | `''` | รูปภาพ |
| `title` | ข้อความ | `''` | หัวข้อ |
| `text` | ข้อความ | `''` | คำอธิบาย (ตัวเลือก) |
| `link` | URL | `''` | ลิงก์ที่รูปภาพ (แสดงเฉพาะเมื่อมีรูป) |
| `size` | `sm`, `md`, `lg` | `md` | ขนาดกล่อง |

---

### 4.4 Button — `[idb_wpe_button]`

ปุ่มกดหลายรูปแบบ (Pure CSS)

```
[idb_wpe_button text="อ่านต่อ" link="https://example.com" style="primary" size="lg" shape="pill"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `text` | ข้อความ | `อ่านต่อ →` | ข้อความบนปุ่ม |
| `link` | URL | `#` | ลิงก์ปลายทาง |
| `style` | `primary`, `secondary`, `outline`, `ghost`, `link` | `primary` | รูปแบบปุ่ม |
| `size` | `xs`, `sm`, `md`, `lg`, `xl` | `md` | ขนาดปุ่ม |
| `shape` | `rect`, `pill`, `square`, `circle` | `rect` | รูปทรงปุ่ม |
| `block` | `yes`, `no` | `no` | ขยายเต็มความกว้าง |

---

### 4.5 Logo Grid — `[idb_wpe_logo_grid]`

โลโก้หลายอันเรียงเป็นกริด (Pure CSS)

```
[idb_wpe_logo_grid logos="a.png|แบรนด์A|https://a.com;b.png|แบรนด์B|https://b.com" cols="4" filter="grayscale" hover="color"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `logos` | `ไฟล์|ชื่อ|ลิงก์;ไฟล์|ชื่อ|ลิงก์` | `''` | รายการโลโก้ คั่นด้วย `;` และ `|` |
| `cols` | 2–6 | `4` | จำนวนคอลัมน์ |
| `filter` | `none`, `grayscale`, `invert`, `sepia` | `grayscale` | ตัวกรองสีโลโก้ |
| `hover` | `none`, `color`, `scale`, `opacity` | `color` | เอฟเฟกต์เมื่อชี้เมาส์ |

---

### 4.6 Pricing Table — `[idb_wpe_pricing_table]`

ตารางราคาหลายแผน (Pure CSS)

```
[idb_wpe_pricing_table plans="เบสิก|99|คำอธิบาย|เลือก|https://a.com;โปร|199|คำอธิบาย|เลือก|https://b.com" highlight="โปร" cols="3"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `plans` | `ชื่อ|ราคา|คำอธิบาย|ข้อความปุ่ม|ลิงก์;...` | `''` | รายการแผนราคา คั่นด้วย `;` และ `|` |
| `highlight` | ชื่อแผน | `''` | แผนที่แนะนำ (เน้นพิเศษ) |
| `cols` | 2–4 | `3` | จำนวนคอลัมน์ |

---

### 4.7 Statistics — `[idb_wpe_statistics]`

สถิติแสดงตัวเลขใหญ่ + คำอธิบาย (Pure CSS)

```
[idb_wpe_statistics stats="10|ปีประสบการณ์|500|โครงการ|99|ลูกค้าพึงพอใจ" cols="4"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `stats` | `ตัวเลข|คำอธิบาย;ตัวเลข|คำอธิบาย;...` | `''` | รายการสถิติ คั่นด้วย `;` และ `|` |
| `cols` | 2–6 | `4` | จำนวนคอลัมน์ |

> รองรับทั้งรูปแบบคั่นด้วย `;` และรูปแบบเขียนต่อกันด้วย `|` อย่างเดียว เช่น `10|ปีประสบการณ์|500|โครงการ|99|ลูกค้าพึงพอใจ`

---

### 4.8 Related Posts — `[idb_wpe_related_posts]`

บทความที่เกี่ยวข้องจากหมวดหมู่เดียวกับโพสต์ปัจจุบัน (WP_Query)

```
[idb_wpe_related_posts count="4" cols="4" excerpt_length="20"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `count` | 1–12 | `3` | จำนวนรายการ |
| `cols` | 2–4 | `3` | จำนวนคอลัมน์ |
| `excerpt_length` | 1–100 | `18` | จำนวนคำของคำโปรย (รองรับภาษาไทย) |

---

### 4.9 Breadcrumb — `[idb_wpe_breadcrumb]`

breadcrumb นำทางจากโครงสร้างหน้า/หมวดหมู่

```
[idb_wpe_breadcrumb separator="›" show_home="yes" max_depth="5"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `separator` | ตัวคั่น | `›` | สัญลักษณ์คั่นระดับ |
| `show_home` | `yes`, `no` | `yes` | แสดงหน้าแรกหรือไม่ |
| `max_depth` | 1–10 | `5` | ความลึกสูงสุดของลำดับหน้า |

---

### 4.10 Table of Contents — `[idb_wpe_toc]`

สารบัญจากหัวข้อ H2-H4 ในเนื้อหา สร้าง anchor link อัตโนมัติ

```
[idb_wpe_toc levels="2,3" min_headings="2" title="สารบัญ" collapsible="yes"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `levels` | `2`, `3`, `4` หรือรวมเช่น `2,3` | `2,3,4` | ระดับหัวข้อที่ดึง |
| `min_headings` | 1–20 | `2` | จำนวนหัวข้อขั้นต่ำถึงจะแสดง |
| `title` | ข้อความ | `สารบัญ` | หัวข้อสารบัญ |
| `collapsible` | `yes`, `no` | `yes` | ซ่อน/แสดงได้ |

> ปลั๊กอินจะเติม `id` ให้หัวข้อ H2–H4 ในเนื้อหาอัตโนมัติ เพื่อให้ลิงก์ในสารบัญใช้งานได้จริง (หากหัวข้อมี `id` อยู่แล้วจะใช้ค่าเดิม)

---

### 4.11 Tabs — `[idb_wpe_tabs]`

สลับเนื้อหาเป็นแท็บ (Vanilla JS + ARIA)

```
[idb_wpe_tabs tabs="แท็บที่ 1|เนื้อหา 1;แท็บที่ 2|เนื้อหา 2" active="1" type="default"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `tabs` | `หัวข้อ|เนื้อหา;หัวข้อ|เนื้อหา` | `แท็บที่ 1|เนื้อหาแท็บที่ 1;...` | รายการแท็บ คั่นด้วย `;` และ `|` |
| `active` | 1-based index | `1` | แท็บเริ่มต้นที่เปิด |
| `type` | `default`, `minimal`, `filled` | `default` | รูปแบบแท็บ |

---

### 4.12 Modal Popup — `[idb_wpe_modal_popup]`

หน้าต่างโพลอัปแบบโต้ตอบ (Vanilla JS)

```
[idb_wpe_modal_popup trigger="เปิดโพลอัป" title="หัวข้อ" content="เนื้อหา" size="md"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `trigger` | ข้อความปุ่ม | `เปิดโพลอัป` | ข้อความบนปุ่มเปิด |
| `title` | ข้อความ | `''` | หัวข้อโพลอัป |
| `content` | HTML / ข้อความ | `''` | เนื้อหาในโพลอัป |
| `size` | `sm`, `md`, `lg` | `md` | ขนาดโพลอัป |
| `overlay` | `yes`, `no` | `yes` | แสดงพื้นหลังทึบหรือไม่ |
| `close_esc` | `yes`, `no` | `yes` | ปิดเมื่อกด Esc |
| `close_backdrop` | `yes`, `no` | `yes` | ปิดเมื่อคลิกนอกกรอบ |
| `button_style` | `primary`, `secondary`, `outline`, `ghost`, `link` | `primary` | รูปแบบปุ่มเปิด |
| `button_size` | `xs`, `sm`, `md`, `lg`, `xl` | `md` | ขนาดปุ่มเปิด |
| `button_shape` | `rect`, `pill`, `square`, `circle` | `rect` | รูปทรงปุ่มเปิด |

---

### 4.13 Copy to Clipboard — `[idb_wpe_copy_to_clipboard]`

ปุ่มคัดลอกข้อความไปคลิปบอร์ด (Vanilla JS + Clipboard API)

```
[idb_wpe_copy_to_clipboard text="ข้อความที่ต้องการคัดลอก" button_text="คัดลอก"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `text` | ข้อความ | `''` | ข้อความที่ต้องการคัดลอก (ถ้าเว้นว่างสามารถใส่เป็นเนื้อหาคั่นกลาง shortcode ได้) |
| `button_text` | ข้อความ | `คัดลอก` | ข้อความบนปุ่ม |
| `copied_text` | ข้อความ | `คัดลอกแล้ว` | ข้อความเมื่อคัดลอกสำเร็จ |
| `size` | `xs`, `sm`, `md`, `lg`, `xl` | `md` | ขนาดปุ่ม |
| `shape` | `rect`, `pill`, `square`, `circle` | `rect` | รูปทรงปุ่ม |
| `style` | `primary`, `secondary`, `outline`, `ghost`, `link` | `outline` | รูปแบบปุ่ม |

ตัวอย่างการใช้เนื้อหาคั่นกลาง:

```
[idb_wpe_copy_to_clipboard button_text="คัดลอก"]ข้อความที่ต้องการคัดลอก[/idb_wpe_copy_to_clipboard]
```

---

### 4.14 Image Slider — `[idb_wpe_image_slider]`

คารูเซลรูปภาพ (Vanilla JS)

```
[idb_wpe_image_slider images="img1.jpg|คำอธิบาย1;img2.jpg|คำอธิบาย2" autoplay="yes" interval="5000"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `images` | `ไฟล์|คำอธิบาย;ไฟล์|คำอธิบาย` | `''` | รายการรูปภาพ คั่นด้วย `;` และ `|` |
| `autoplay` | `yes`, `no` | `no` | เล่นอัตโนมัติหรือไม่ |
| `interval` | ตัวเลข (มิลลิวินาที) | `5000` | ระยะเวลาเปลี่ยนรูปอัตโนมัติ |
| `show_dots` | `yes`, `no` | `yes` | แสดงจุดนำทาง |
| `show_arrows` | `yes`, `no` | `yes` | แสดงปุ่มก่อน/ถัดไป |
| `loop` | `yes`, `no` | `yes` | วนกลับเมื่อถึงรูปสุดท้าย |

---

### 4.15 Icon — `[idb_wpe_icon]`

ไอคอนเดี่ยวแบบเบา รองรับ 3 รูปแบบ:

1. **ชื่อไอคอนจาก Library** เช่น `icon="home"` → แสดงเป็น Inline SVG
2. **ข้อความ / อักขระ / Emoji** เช่น `icon="★"` → แสดงเป็นข้อความ
3. **Custom SVG** ที่ผ่านการ Sanitize เช่น `icon='<svg viewBox="0 0 24 24">...</svg>'`

```
[idb_wpe_icon icon="star" size="lg" color="#0073aa" link="https://example.com" label="ไปหน้าบริการ"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `icon` | ชื่อไอคอน / ข้อความ / Custom SVG | `star` | ไอคอนที่แสดง |
| `size` | `sm`, `md`, `lg`, `xl` | `md` | ขนาดไอคอน |
| `color` | hex color | `''` | สีไอคอน (ใช้ `currentColor`) |
| `link` | URL | `''` | ห่อไอคอนด้วยลิงก์ |
| `label` | ข้อความ | `''` | `aria-label` สำหรับ Screen Reader |

#### รายชื่อไอคอนทั้งหมด (55 ไอคอน)

**UI & Navigation**

```
home, search, menu, close, check, check-circle, plus, minus, arrow-right, arrow-left,
chevron-down, chevron-right, external-link, link, copy, download, upload, share, filter, settings
```

**Contact & Social**

```
phone, mail, map-pin, clock, calendar, globe, message-circle, send, user, users
```

**Business & Features**

```
star, heart, shield-check, award, zap, sparkles, thumbs-up, rocket, target,
trending-up, briefcase, layers, grid
```

**Commerce & Content**

```
shopping-cart, shopping-bag, tag, credit-card, gift, image, video,
file-text, book-open, help-circle, info, alert-circle
```

> ไอคอนทั้งหมดเป็น Inline SVG `viewBox="0 0 24 24"` และใช้ `stroke="currentColor"` จึงเปลี่ยนสีตาม `color` ของ Shortcode ได้  
> Custom SVG จะถูกกรอง tag/attribute ที่ไม่อนุญาตออกก่อนแสดงผล

---

### 4.16 Post Grid — `[idb_wpe_post_grid]` / `[idb_post_grid]`

แสดงรายการบทความด้วย `WP_Query` รองรับ Grid และ Masonry พร้อมกรอบรูปสัดส่วนมาตรฐาน

```
[idb_wpe_post_grid layout="grid" columns="3" posts_per_page="6" category="news" aspect_ratio="4-3" show_image="yes" show_date="yes" show_excerpt="yes" read_more_text="อ่านต่อ"]
```

หรือใช้ Shortcode เดิม:

```
[idb_post_grid layout="masonry" columns="3" posts_per_page="8" aspect_ratio="auto"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `layout` | `grid`, `masonry` | `grid` | รูปแบบการจัดวาง |
| `columns` | 1–4 | `3` | จำนวนคอลัมน์ |
| `posts_per_page` | 1–24 | `6` | จำนวนบทความ |
| `category` | slug หรือ ID | `''` | กรองตามหมวดหมู่ |
| `orderby` | `date`, `title`, `rand` | `date` | ลำดับการเรียง |
| `order` | `ASC`, `DESC` | `DESC` | ทิศทางการเรียง |
| `show_image` | `yes`, `no` | `yes` | แสดงรูปเด่น |
| `show_date` | `yes`, `no` | `yes` | แสดงวันที่ |
| `show_excerpt` | `yes`, `no` | `yes` | แสดงคำโปรย |
| `excerpt_length` | 1–100 | `18` | จำนวนคำของคำโปรย |
| `read_more_text` | ข้อความ | `อ่านต่อ` | ข้อความลิงก์อ่านต่อ (เว้นว่างเพื่อซ่อน) |
| `aspect_ratio` | `4-3`, `16-9`, `1-1`, `auto` | `4-3` | สัดส่วนกรอบรูป |

> ใช้ `aspect_ratio="auto"` คู่กับ `layout="masonry"` เมื่อต้องการให้รูปแสดงความสูงตามธรรมชาติ
> ค่าเริ่มต้น `4-3` ใช้ขนาดภาพ `idb_wpe_4x3` (800×600 px)

---

### 4.17 Image Grid — `[idb_wpe_image_grid]`

แกลเลอรีรูปภาพจาก Attachment IDs รองรับ Grid / Masonry และการลิงก์รูป

```
[idb_wpe_image_grid ids="1,2,3,4" layout="grid" columns="3" size="medium_large" link="none" aspect_ratio="4-3"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `ids` | Attachment IDs คั่นด้วย comma/space | `''` | รายการรูปภาพ |
| `layout` | `grid`, `masonry` | `grid` | รูปแบบการจัดวาง |
| `columns` | 1–6 | `3` | จำนวนคอลัมน์ |
| `size` | `thumbnail`, `medium`, `medium_large`, `large`, `full`, `idb_wpe_4x3`, `idb_wpe_16x9`, `idb_wpe_1x1` | `medium_large` | ขนาดรูป |
| `link` | `none`, `file`, `attachment` | `none` | ลิงก์ไปไฟล์จริงหรือหน้า Attachment |
| `aspect_ratio` | `4-3`, `16-9`, `1-1`, `auto` | `4-3` | สัดส่วนกรอบรูป |

---

### 4.18 Card Box Grid — `[idb_wpe_card_grid]` + `[idb_wpe_card_item]`

การ์ดเนื้อหาที่กำหนดรูป/ไอคอน/หัวข้อ/คำอธิบาย/ลิงก์เอง ใช้ Shortcode ซ้อนกัน

```
[idb_wpe_card_grid layout="grid" columns="3" aspect_ratio="4-3"]
[idb_wpe_card_item image="1" icon="star" title="ชื่อการ์ด" text="คำอธิบายการ์ด" link="https://example.com" link_text="อ่านต่อ"]
[idb_wpe_card_item image="2" icon="◆" title="การ์ดที่ 2" text="คำอธิบายการ์ดที่ 2" link="https://example.com" link_text="ดูรายละเอียด"]
[/idb_wpe_card_grid]
```

**Parent — `[idb_wpe_card_grid]`**

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `layout` | `grid`, `masonry` | `grid` | รูปแบบการจัดวาง |
| `columns` | 1–6 | `3` | จำนวนคอลัมน์ |
| `aspect_ratio` | `4-3`, `16-9`, `1-1`, `auto` | `4-3` | สัดส่วนกรอบรูปของการ์ด |

**Child — `[idb_wpe_card_item]`**

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `image` | URL หรือ Attachment ID | `''` | รูปการ์ด |
| `image_size` | ชื่อขนาดภาพ WordPress | `medium_large` | ขนาดรูปการ์ด |
| `icon` | ข้อความ / อักขระ | `''` | ไอคอนเหนือหัวข้อ |
| `title` | ข้อความ | `''` | หัวข้อการ์ด |
| `text` | ข้อความ | `''` | คำอธิบาย |
| `link` | URL | `''` | ลิงก์ของการ์ด |
| `link_text` | ข้อความ | `อ่านต่อ` | ข้อความลิงก์ (เว้นว่างเพื่อให้หัวข้อเป็นลิงก์) |

> ต้องวาง `[idb_wpe_card_item]` ไว้ภายใน `[idb_wpe_card_grid]...[/idb_wpe_card_grid]` เท่านั้น
> รองรับ `layout="masonry"` และ `aspect_ratio="auto"`

---

### 4.19 ขนาดภาพแนะนำ (Image Sizes)

ปลั๊กอินลงทะเบียนขนาดภาพต่อไปนี้ให้อัตโนมัติเมื่อเปิดใช้งาน:

| สัดส่วน | Attribute | ขนาดที่ลงทะเบียน | ขนาดไฟล์ต้นฉบับแนะนำ |
|---------|-----------|------------------|------------------------|
| 4:3 | `aspect_ratio="4-3"` | `idb_wpe_4x3` = 800×600 px (crop) | 800×600 px หรือ 1200×900 px |
| 16:9 | `aspect_ratio="16-9"` | `idb_wpe_16x9` = 1280×720 px (crop) | 1280×720 px ขึ้นไป |
| 1:1 | `aspect_ratio="1-1"` | `idb_wpe_1x1` = 800×800 px (crop) | 800×800 px ขึ้นไป |
| auto | `aspect_ratio="auto"` | ใช้ขนาด `large` / ภาพต้นฉบับ | ความสูงตามธรรมชาติ |

> หากเว็บไซต์มีรูปภาพอัปโหลดอยู่ก่อนติดตั้ง/อัปเดตปลั๊กอิน ควร Regenerate Thumbnails เพื่อให้มีไฟล์ขนาดใหม่
> กรอบรูปใช้ `aspect-ratio` + `overflow: hidden` และ `<img>` ใช้ `width:100%; height:100%; object-fit:cover; display:block` เพื่อกันภาพบิด/ล้นกรอบ

---

### 4.20 Hero Section — `[idb_wpe_hero]`

Hero Section แบบ Pure CSS (ไม่ใช้ JS) รองรับ 3 Layout และโหลด `hero.css` เฉพาะหน้าที่มี Shortcode นี้

```
[idb_wpe_hero layout="split" badge="โปรโมชั่น" title="หัวข้อหลัก" title_tag="h1" subtitle="คำโปรยสั้น ๆ" image="12" btn_text="อ่านต่อ" btn_url="https://example.com" btn2_text="ติดต่อเรา" btn2_url="https://example.com/contact" overlay="0.5" min_height="420px"]
```

| Attribute | ค่าที่รับ | Default | หมายเหตุ |
|-----------|-----------|---------|----------|
| `layout` | `split`, `center`, `minimal` | `split` | รูปแบบการจัดวาง |
| `badge` | ข้อความ | `''` | ป้ายเล็กเหนือหัวข้อ |
| `title` | ข้อความ | `''` | หัวข้อหลัก |
| `title_tag` | `h1`–`h6` | `h1` | Tag ของหัวข้อ |
| `subtitle` | ข้อความ | `''` | คำโปรย |
| `image` | Attachment ID หรือ URL | `''` | รูปภาพ (split = รูปด้านขวา, center = พื้นหลังเต็ม) |
| `btn_text` | ข้อความ | `''` | ข้อความปุ่มหลัก (แสดงเมื่อมีทั้งข้อความและ URL) |
| `btn_url` | URL | `''` | ลิงก์ปุ่มหลัก |
| `btn2_text` | ข้อความ | `''` | ข้อความปุ่มรอง |
| `btn2_url` | URL | `''` | ลิงก์ปุ่มรอง |
| `overlay` | `0`–`1` | `0.5` | ความเข้ม Overlay ของ layout `center` (ใช้เมื่อมีรูป) |
| `min_height` | CSS length เช่น `420px`, `60vh`, `30rem` | `420px` | ความสูงขั้นต่ำ (`minimal` ใช้ padding กระชับ และใช้ค่านี้เมื่อระบุเท่านั้น) |
| `bg_color` | hex color | `''` | สีพื้นหลัง (ถ้าเว้นว่างจะใช้ค่าเริ่มต้นของแต่ละ Layout) |
| `text_color` | hex color | `''` | สีข้อความ |

**Layout ที่รองรับ**

| Layout | ลักษณะ |
|--------|--------|
| `split` | ข้อความและปุ่มอยู่ซ้าย รูปอยู่ขวา และพับเป็นคอลัมน์เดียวบนมือถือ |
| `center` | รูปเป็นพื้นหลังเต็มพื้นที่ พร้อม Overlay ปรับความเข้มได้ และข้อความ/ปุ่มจัดกึ่งกลาง |
| `minimal` | แบนเนอร์หัวหน้าเพจกระชับ พื้นหลังเรียบ/ไล่เฉด พร้อม Badge + หัวข้อ + คำโปรย |

> `minimal` ไม่แสดงรูปและปุ่ม (ตามรูปแบบแบนเนอร์กระชับ) — ใช้ `badge`, `title`, `subtitle`, `bg_color`, `text_color`
> `image` รองรับทั้ง Attachment ID (แนะนำ เพื่อให้ได้ `srcset`) และ URL ตรง
> CSS ทั้งหมดอยู่ภายใต้คลาส `idb-wpe-hero*` และโหลดเฉพาะหน้าที่มี `[idb_wpe_hero]`

---

## 5. การใช้ในไฟล์ Theme (do_shortcode)

```php
<?php echo do_shortcode( '[idb_wpe_icon_box icon="star" title="บริการ" text="คำอธิบาย" align="center"]' ); ?>
```

- กรณีเรียกผ่าน `do_shortcode()` ในไฟล์ theme / widget ที่ไม่มี shortcode ใน `post_content`  
  ให้แน่ใจว่าได้เรียกฟังก์ชัน `*_ensure_assets()` ของ Element นั้นก่อน หรือวาง shortcode ก่อน `wp_head()`
- ตัวอย่าง (สำหรับ Tabs):
```php
<?php
if ( function_exists( 'idb_wpe_tabs_ensure_assets' ) ) {
    idb_wpe_tabs_ensure_assets();
}
echo do_shortcode( '[idb_wpe_tabs tabs="แท็บที่ 1|เนื้อหา 1;แท็บที่ 2|เนื้อหา 2"]' );
?>
```

---

## 6. การตั้งค่าใน WordPress Admin

เมนู **IDB WP Elements** (ระดับบนในแถบเมนูด้านซ้าย) แบ่งการทำงานเป็น **3 แท็บ** ด้วย Pure CSS/JS ขนาดเบา (ไม่ใช้ Framework):

### 6.1 แท็บ "Shortcode Generator" (แท็บเริ่มต้น)
- เลือก Element แล้วกรอกค่า ระบบสร้าง Shortcode สด ๆ ด้วย Vanilla JS (ไม่มีการส่ง AJAX)
- รองรับ **Post Grid**, **Image Slider** และ **Hero Section** รวมถึง Icon, Icon Box, Image Grid และ Card Box Grid
- มีปุ่ม **Copy** และ **Reset**
- แสดงขนาดภาพแนะนำ: 4:3 = 800×600 px (หรือ 1200×900 px), 16:9 = 1280×720 px, 1:1 = 800×800 px
- CSS/JS ของ Generator โหลดเฉพาะหน้า Admin ของปลั๊กอินนี้เท่านั้น

### 6.2 แท็บ "Elements" (เปิด/ปิดการใช้งาน)
- ตารางแสดง Element ทั้ง 18 ตัว (รวม **Hero Section**) พร้อม checkbox เปิด/ปิด
- ถ้าปิด Element ใด จะไม่โหลด CSS/JS ของ Element นั้น และ shortcode จะไม่แสดงผลบนหน้าเว็บ
- ค่าเริ่มต้น: เปิดใช้งานทุก Element
- ปรับ UI ตารางให้มี padding พอดี อ่านง่าย และไม่เบียดขอบ/เส้นตาราง

### 6.3 แท็บ "Git Update"
ระบุข้อมูล Git Repository ของปลั๊กอินเพื่อรับการแจ้งเตือนเวอร์ชันใหม่และอัปเดตผ่านหน้า Plugins ของ WordPress ได้โดยตรง

| ฟิลด์ | หมายเหตุ |
|-------|----------|
| เจ้าของ repository (GitHub Owner) | ชื่อผู้ใช้หรือองค์กรบน GitHub |
| ชื่อ repository | ชื่อ repository ที่โฮสต์ปลั๊กอิน (เช่น `idb-wp-elements`) |
| Access Token | สำหรับ Private Repo ให้สร้าง Personal Access Token และวางไว้ที่นี่ (Public Repo เว้นว่างได้) |

หลังบันทึก ปลั๊กอินจะเช็กเวอร์ชันจาก GitHub Releases API และแจ้งอัปเดตในหน้า Plugins อัตโนมัติ  
หากเพิ่งมี Release ใหม่แต่ยังไม่เห็นอัปเดต ให้กดปุ่ม **“ล้างแคชและตรวจหาอัปเดตใหม่”** ในแท็บนี้ (ระบบจะล้าง transient และพาไปหน้า Plugins พร้อมตรวจใหม่ทันที)

> ไม่มีส่วนรายการ Shortcode ตัวอย่างแยกหรือ Popup แล้ว เนื่องจากแท็บ Generator และตารางเปิด/ปิด Elements ครอบคลุมการใช้งานทั้งหมด

---

## 7. ข้อควรระวังและกฎการพัฒนา

- **โฟลเดอร์เก่า (`legacy-post-grid/`)** ถูกลบออกตามความประสงค์ของผู้ใช้แล้ว (สำรองข้อมูลไว้ภายนอก)
- **CSS Prefix** Elements ใหม่ทั้งหมดต้องใช้ Prefix `idb-wpe-` เท่านั้น (เช่น `.idb-wpe-tabs`, `.idb-wpe-btn`)
- **ห้ามทับ HTML Tag โดยตรง** ห้ามเขียน style ทับ `body`, `h1`, `button`, `img`, `a` และห้ามใช้ Global CSS Reset
- **จำกัดขอบเขต CSS** ให้อยู่ภายใต้ root class ของแต่ละ Element (เช่น `.idb-wpe-tabs`) หรือ `.idb-wpe-wrap` ถ้ามี wrapper
- **Conditional Asset Loading** ใช้ `wp_register_style()` ลงทะเบียนล่วงหน้า แล้ว `wp_enqueue_*` เฉพาะตอนที่ shortcode ถูก Render
- **สั่งทีละ Element** ตาม spec: สั่งงานทีละ 1 Phase หรือ 1 Element เท่านั้น
- **Git Commit ทีละชิ้น** เมื่อทำเสร็จ 1 Element และทดสอบผ่าน ให้ Commit ทันทีก่อนเริ่ม Element ถัดไป

---

## 8. ตัวอย่างรวม (Recipes)

### 8.1 หน้าบริการ แบบ Icon Box เรียงกลาง

```
[idb_wpe_icon_box icon="star" title="ออกแบบเว็บไซต์" text="เว็บไซต์สวย ทันสมัย รองรับมือถือ" color="#1a73e8" align="center" size="lg"]
[idb_wpe_icon_box icon="⚡" title="ความเร็วสูง" text="โหลดหน้าเว็บเร็ว ติดอันดับ SEO" color="#ff9800" align="center" size="lg"]
[idb_wpe_icon_box icon="🛡️" title="ปลอดภัย" text="ระบบรักษาความปลอดภัยมาตรฐานสากล" color="#4caf50" align="center" size="lg"]
```

### 8.2 ปุ่มเรียกร้องการกระทำ (CTA)

```
[idb_wpe_button text="สมัครใช้งานฟรี" link="https://example.com/signup" style="primary" size="lg" shape="pill"]
[idb_wpe_button text="ดูรายละเอียด" link="https://example.com/about" style="outline" size="md"]
```

### 8.3 สถิติน่าสนใจบนหน้าเกี่ยวกับเรา

```
[idb_wpe_statistics stats="10|ปีประสบการณ์|500|โครงการ|99|ลูกค้าพึงพอใจ|50|ทีมงาน" cols="4"]
```

### 8.4 สารบัญในบทความยาว

```
[idb_wpe_toc levels="2,3" min_headings="3" title="สารบัญเนื้อหา" collapsible="yes"]
```

---

## 9. โครงสร้างไฟล์ปลั๊กอิน (ย่อ)

```
IDB WP Elements/
├── idb-wp-elements.php              ← ไฟล์หลัก (Plugin Name: IDB WP Elements)
├── IDB WP Elements.md               ← Spec Document (ต้นฉบับ)
├── IDB-WP-Elements-USAGE.md         ← คู่มือการใช้งาน (เอกสารนี้)
├── IDB-WP-Elements-handoff.md       ← เอกสารส่งต่อสถาปัตยกรรมสำหรับนักพัฒนา
├── PROJECT-UPDATE.md                ← สรุปความคืบหน้าของโครงการ
├── core/
│   ├── core-loader.php              ← Core Loader (จัดการ Shortcode + Conditional Asset Loading)
│   ├── icons.php                    ← คลังไอคอน Inline SVG กลาง (55 ไอคอน)
│   ├── admin.php                    ← หน้าเมนู IDB WP Elements (3 Tabs: Generator / Elements / Git Update)
│   ├── updater.php                  ← Git Updater (เช็กเวอร์ชันจาก GitHub Releases API)
│   ├── assets/
│   │   ├── admin.css                ← Admin UI (Tabs / ตาราง / Generator) โหลดเฉพาะหน้าปลั๊กอิน
│   │   ├── admin-generator.js       ← Shortcode Generator + Tabs (โหลดเฉพาะหน้า Admin)
│   │   └── index.php                ← Security
│   └── index.php                    ← Security
├── elements/
│   ├── index.php                    ← Security
│   ├── assets/
│   │   ├── idb-wpe-base.css         ← Shared Base CSS (ตัวแปร CSS, box-sizing, responsive base)
│   │   └── index.php                ← Security
│   ├── hero/                        ← Hero Section (Pure CSS)
│   │   ├── hero.php
│   │   └── assets/hero.css
│   ├── icon/                        ← ไอคอนเดี่ยว
│   ├── icon-box/                    ← Phase 1
│   ├── image-box/                   ← Phase 1
│   ├── button/                      ← Phase 1
│   ├── logo-grid/                   ← Phase 1
│   ├── pricing-table/               ← Phase 1
│   ├── statistics/                  ← Phase 1
│   ├── post-grid/                   ← Post Grid / Masonry
│   ├── card-grid/                   ← Card Box Grid / Masonry
│   ├── image-grid/                  ← Image Grid / Masonry
│   ├── related-posts/               ← Phase 2
│   ├── breadcrumb/                  ← Phase 2
│   ├── table-of-contents/           ← Phase 2
│   ├── tabs/                        ← Phase 3
│   ├── modal-popup/                 ← Phase 3
│   ├── copy-to-clipboard/           ← Phase 3
│   └── image-slider/                ← Phase 3
```

---

**Author:** TSignature | t.signature89@gmail.com
