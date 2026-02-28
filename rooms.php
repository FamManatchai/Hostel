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
    <title>จัดการห้องพัก – <?= htmlspecialchars($hostelName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/hostel/css/style.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <div class="page-header-row page-header">
            <div>
                <h1>🏠 จัดการห้องพัก</h1>
                <p>เพิ่ม แก้ไข และดูสถานะห้องพักทั้งหมด</p>
            </div>
            <div style="display:flex;gap:0.75rem;align-items:center;">
                <div class="filter-bar" style="margin:0;">
                    <select class="form-control" id="filter-status" onchange="loadRooms()">
                        <option value="">ทุกสถานะ</option>
                        <option value="available">ว่าง</option>
                        <option value="occupied">มีผู้เช่า</option>
                        <option value="maintenance">ซ่อมบำรุง</option>
                    </select>
                </div>
                <button class="btn btn-primary" onclick="openAddRoom()">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    เพิ่มห้องพัก
                </button>
            </div>
        </div>

        <div id="room-grid-wrap">
            <div class="loading-wrap"><div class="spinner"></div></div>
        </div>
    </main>
</div>

<!-- Room Modal -->
<div class="modal-overlay" id="room-modal">
    <div class="modal">
        <div class="modal-header">
            <h3 id="room-modal-title">เพิ่มห้องพัก</h3>
            <button class="modal-close" onclick="Modal.close('room-modal')">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="room-form" onsubmit="saveRoom(event)">
            <input type="hidden" id="room-id">
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">เลขห้อง <span class="req">*</span></label>
                    <input type="text" class="form-control" id="f-room-number" placeholder="101" required>
                </div>
                <div class="form-group">
                    <label class="form-label">ชั้น <span class="req">*</span></label>
                    <input type="number" class="form-control" id="f-floor" min="1" max="99" value="1" required>
                </div>
            </div>
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">ประเภทห้อง</label>
                    <select class="form-control" id="f-type">
                        <option value="standard">Standard – มาตรฐาน</option>
                        <option value="deluxe">Deluxe – ดีลักซ์</option>
                        <option value="suite">Suite – สวีท</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">สถานะ</label>
                    <select class="form-control" id="f-status">
                        <option value="available">ว่าง</option>
                        <option value="occupied">มีผู้เช่า</option>
                        <option value="maintenance">ซ่อมบำรุง</option>
                    </select>
                </div>
            </div>
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">ราคาเช่า/เดือน (บาท) <span class="req">*</span></label>
                    <input type="number" class="form-control" id="f-price" min="0" step="0.01" placeholder="3500" required>
                </div>
                <div class="form-group">
                    <label class="form-label">ค่ามัดจำ (บาท)</label>
                    <input type="number" class="form-control" id="f-deposit" min="0" step="0.01" placeholder="7000">
                </div>
            </div>
            <div class="form-group" style="margin-bottom:1rem;">
                <label class="form-label">รายละเอียด</label>
                <textarea class="form-control" id="f-desc" placeholder="เฟอร์นิเจอร์ครบ, แอร์, ..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="Modal.close('room-modal')">ยกเลิก</button>
                <button type="submit" class="btn btn-primary">บันทึก</button>
            </div>
        </form>
    </div>
</div>

<script src="/hostel/js/app.js"></script>
<script>
const typeLabels = { standard:'Standard', deluxe:'Deluxe', suite:'Suite' };

async function loadRooms() {
    const status = document.getElementById('filter-status').value;
    const res = await API.get('rooms', status ? { status } : {});
    const wrap = document.getElementById('room-grid-wrap');
    if (!res.success || !res.data.length) {
        wrap.innerHTML = `<div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg><h3>ยังไม่มีห้องพัก</h3><p>กดปุ่ม "เพิ่มห้องพัก" เพื่อเริ่มต้น</p></div>`;
        return;
    }
    wrap.innerHTML = `<div class="room-grid">${res.data.map(r => `
        <div class="room-card ${r.status}">
            <div class="room-card-header">
                <div>
                    <div class="room-number">ห้อง ${esc(r.room_number)}</div>
                    <div class="room-type">${typeLabels[r.type]||r.type} • ชั้น ${r.floor}</div>
                </div>
                ${roomBadge(r.status)}
            </div>
            <div class="room-price">฿${formatMoney(r.monthly_price)}<span style="font-size:0.8rem;font-weight:400;color:var(--text-dim);">/เดือน</span></div>
            <div class="room-deposit">มัดจำ: ฿${formatMoney(r.deposit_amount)}</div>
            ${r.description ? `<div style="font-size:0.8rem;color:var(--text-dim);margin-top:0.5rem;">${esc(r.description)}</div>` : ''}
            <div style="display:flex;gap:0.5rem;margin-top:1rem;">
                <button class="btn btn-ghost btn-sm" onclick="editRoom(${r.id})" style="flex:1;">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    แก้ไข
                </button>
                <button class="btn btn-ghost btn-sm btn-icon" onclick="deleteRoom(${r.id},'${esc(r.room_number)}')" style="color:var(--danger);">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </div>
        </div>
    `).join('')}</div>`;
}

function openAddRoom() {
    document.getElementById('room-modal-title').textContent = 'เพิ่มห้องพัก';
    document.getElementById('room-id').value = '';
    document.getElementById('room-form').reset();
    document.getElementById('f-floor').value = 1;
    Modal.open('room-modal');
}

async function editRoom(id) {
    const res = await API.get('rooms', { id });
    if (!res.success) return Toast.error('โหลดข้อมูลล้มเหลว');
    const r = res.data;
    document.getElementById('room-modal-title').textContent = 'แก้ไขห้อง ' + r.room_number;
    document.getElementById('room-id').value = r.id;
    document.getElementById('f-room-number').value = r.room_number;
    document.getElementById('f-floor').value = r.floor;
    document.getElementById('f-type').value = r.type;
    document.getElementById('f-status').value = r.status;
    document.getElementById('f-price').value = r.monthly_price;
    document.getElementById('f-deposit').value = r.deposit_amount;
    document.getElementById('f-desc').value = r.description || '';
    Modal.open('room-modal');
}

async function saveRoom(e) {
    e.preventDefault();
    const id = document.getElementById('room-id').value;
    const data = {
        room_number: document.getElementById('f-room-number').value,
        floor: document.getElementById('f-floor').value,
        type: document.getElementById('f-type').value,
        status: document.getElementById('f-status').value,
        monthly_price: document.getElementById('f-price').value,
        deposit_amount: document.getElementById('f-deposit').value || 0,
        description: document.getElementById('f-desc').value
    };
    const res = id ? await API.put('rooms', id, data) : await API.post('rooms', data);
    if (res.success) {
        Toast.success(id ? 'แก้ไขห้องพักสำเร็จ' : 'เพิ่มห้องพักสำเร็จ');
        Modal.close('room-modal');
        loadRooms();
    } else {
        Toast.error(res.error || 'เกิดข้อผิดพลาด');
    }
}

async function deleteRoom(id, num) {
    confirmAction(`ต้องการลบห้อง ${num} ใช่หรือไม่?`, async () => {
        const res = await API.del('rooms', id);
        if (res.success) { Toast.success('ลบห้องสำเร็จ'); loadRooms(); }
        else Toast.error(res.error || 'ลบไม่ได้');
    });
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

loadRooms();
</script>
</body>
</html>
