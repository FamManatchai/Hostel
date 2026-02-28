<?php
require_once 'config.php';
requireLogin();
$hostelName = getHostelName();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าระบบ – <?= htmlspecialchars($hostelName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/hostel/css/style.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <div class="page-header">
            <h1>⚙️ ตั้งค่าระบบ</h1>
            <p>กำหนดชื่อหอพัก PromptPay และรหัสผ่านผู้ดูแล</p>
        </div>

        <div style="max-width:640px;">
            <div class="card" style="margin-bottom:1.5rem;animation:fadeSlideIn 0.4s ease both;">
                <h3 style="font-size:1rem;margin-bottom:1.25rem;">🏠 ข้อมูลหอพัก</h3>
                <form id="form-hostel" onsubmit="saveSettings(event,'hostel')">
                    <div class="form-group" style="margin-bottom:1rem;">
                        <label class="form-label">ชื่อหอพัก</label>
                        <input type="text" class="form-control" id="s-hostel-name" placeholder="หอพักสุขสันต์">
                    </div>
                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="form-label">ค่าปรับต่อวัน (บาท) สำหรับชำระช้า</label>
                        <input type="number" class="form-control" id="s-late-fee" min="0" placeholder="50">
                    </div>
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                </form>
            </div>

            <div class="card" style="margin-bottom:1.5rem;animation:fadeSlideIn 0.5s ease both;">
                <h3 style="font-size:1rem;margin-bottom:0.5rem;">📱 PromptPay</h3>
                <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:1.25rem;">เบอร์โทรที่ผู้เช่าจะสแกนจ่าย เมื่อแสดง QR Code</p>
                <form id="form-promptpay" onsubmit="saveSettings(event,'promptpay')">
                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="form-label">เบอร์ PromptPay</label>
                        <input type="tel" class="form-control" id="s-promptpay" placeholder="0812345678" maxlength="10">
                        <small style="color:var(--text-dim);font-size:0.775rem;">ใส่เบอร์มือถือ 10 หลัก ที่ผูก PromptPay</small>
                    </div>
                    <div id="qr-preview-section" style="text-align:center;margin-bottom:1.25rem;display:none;">
                        <div style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.75rem;">ตัวอย่าง QR (ยอด ฿1.00)</div>
                        <div id="qr-preview" style="display:inline-block;background:#fff;padding:0.75rem;border-radius:12px;"></div>
                    </div>
                    <div style="display:flex;gap:0.75rem;">
                        <button type="submit" class="btn btn-primary">บันทึก</button>
                        <button type="button" class="btn btn-ghost" onclick="previewQR()">ทดสอบ QR</button>
                    </div>
                </form>
            </div>

            <div class="card" style="animation:fadeSlideIn 0.6s ease both;">
                <h3 style="font-size:1rem;margin-bottom:1.25rem;">🔐 เปลี่ยนรหัสผ่าน Admin</h3>
                <form id="form-password" onsubmit="savePassword(event)">
                    <div class="form-group" style="margin-bottom:1rem;">
                        <label class="form-label">รหัสผ่านใหม่</label>
                        <input type="password" class="form-control" id="s-new-pass" placeholder="อย่างน้อย 6 ตัวอักษร" minlength="6">
                    </div>
                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="form-label">ยืนยันรหัสผ่านใหม่</label>
                        <input type="password" class="form-control" id="s-confirm-pass" placeholder="พิมพ์รหัสอีกครั้ง">
                    </div>
                    <button type="submit" class="btn btn-primary">เปลี่ยนรหัสผ่าน</button>
                </form>
            </div>
        </div>
    </main>
</div>

<style>
@keyframes fadeSlideIn { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="/hostel/js/app.js"></script>
<script>
async function loadSettings() {
    const res = await API.get('settings');
    if (!res.success) return;
    const d = res.data;
    document.getElementById('s-hostel-name').value = d.hostel_name || '';
    document.getElementById('s-late-fee').value = d.late_fee_per_day || 50;
    document.getElementById('s-promptpay').value = d.promptpay_number || '';
}

async function saveSettings(e, group) {
    e.preventDefault();
    let data = {};
    if (group === 'hostel') {
        data = {
            hostel_name: document.getElementById('s-hostel-name').value,
            late_fee_per_day: document.getElementById('s-late-fee').value,
        };
    } else if (group === 'promptpay') {
        data = { promptpay_number: document.getElementById('s-promptpay').value };
    }
    const res = await API.put('settings', '', data);
    if (res.success) Toast.success('บันทึกการตั้งค่าสำเร็จ');
    else Toast.error('บันทึกไม่สำเร็จ');
}

async function savePassword(e) {
    e.preventDefault();
    const np = document.getElementById('s-new-pass').value;
    const cp = document.getElementById('s-confirm-pass').value;
    if (np !== cp) return Toast.error('รหัสผ่านไม่ตรงกัน');
    if (np.length < 6) return Toast.error('รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
    const res = await API.put('settings', '', { admin_password: np });
    if (res.success) {
        Toast.success('เปลี่ยนรหัสผ่านสำเร็จ');
        document.getElementById('form-password').reset();
    } else Toast.error('บันทึกไม่สำเร็จ');
}

function previewQR() {
    const phone = document.getElementById('s-promptpay').value;
    if (!phone) return Toast.warning('กรุณากรอกเบอร์ PromptPay ก่อน');
    const sec = document.getElementById('qr-preview-section');
    sec.style.display = 'block';
    document.getElementById('qr-preview').innerHTML = '';
    PromptPay.renderQR('qr-preview', phone, 1);
}

loadSettings();
</script>
</body>
</html>
