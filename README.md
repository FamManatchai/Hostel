# 🏠 Hostel Manager

ระบบจัดการหอพักรายเดือน สำหรับ Admin ใช้งานคนเดียว

## Features

- 📊 **Dashboard** – ภาพรวมสถิติ, กราฟรายได้, รายการใกล้ครบกำหนด
- 🏠 **ห้องพัก** – เพิ่ม/แก้ไข/ลบห้อง พร้อมสถานะ (ว่าง/มีผู้เช่า/ซ่อมบำรุง)
- 👤 **ผู้เช่า** – จัดการข้อมูลผู้เช่า กำหนดวันชำระรายเดือน ดูยอดมัดจำ
- 💳 **ชำระเงิน** – ติดตามค่ามัดจำ/รายเดือน แสดง QR PromptPay สแกนจ่ายได้เลย
- ⚙️ **ตั้งค่า** – ชื่อหอพัก, เบอร์ PromptPay, เปลี่ยนรหัสผ่าน

## Tech Stack

- **Backend**: PHP 7.4+ (PDO)
- **Database**: MySQL (XAMPP)
- **Frontend**: HTML5, Vanilla CSS, Vanilla JS
- **Charts**: Chart.js
- **Payment QR**: PromptPay EMVCo Standard (generated in browser)

## การติดตั้ง

### 1. Requirements
- XAMPP (Apache + MySQL + PHP)
- Git

### 2. Clone repo
```bash
git clone https://github.com/FamManatchai/hostel.git
cd hostel
```

### 3. ย้ายไปที่ XAMPP
วาง folder `hostel` ไว้ใน `C:\xampp\htdocs\`

### 4. Import Database
1. เปิด XAMPP → Start Apache + MySQL
2. เปิด http://localhost/phpmyadmin
3. Import ไฟล์ `hostel_db.sql`

### 5. ตั้งค่า Database
แก้ไข `config.php` ถ้า MySQL password ไม่ใช่ค่า default:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // ใส่รหัส MySQL ของคุณ
define('DB_NAME', 'hostel_db');
```

### 6. Reset Password (ครั้งแรก)
เปิด http://localhost/hostel/setup.php เพื่อตั้งรหัสผ่าน admin

### 7. เข้าใช้งาน
เปิด http://localhost/hostel/login.php
- Username: `admin`
- Password: `admin123` (หรือที่ตั้งไว้ใน setup.php)

## Screenshot

> Admin Dashboard พร้อม Dark Mode Glassmorphism Design

## License

MIT License
