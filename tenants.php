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
    <title>ผู้เช่า – <?= htmlspecialchars($hostelName) ?></title>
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
                <h1>👤 ผู้เช่า</h1>
                <p>จัดการข้อมูลผู้เช่าและการมอบหมายห้อง</p>
            </div>
            <div style="display:flex;gap:0.75rem;align-items:center;">
                <div class="filter-bar" style="margin:0;">
                    <select class="form-control" id="filter-status" onchange="loadTenants()">
                        <option value="">ทุกสถานะ</option>
                        <option value="active">อยู่ปัจจุบัน</option>
                        <option value="inactive">ออกแล้ว</option>
                    </select>
                </div>
                <button class="btn btn-primary" onclick="openAddTenant()">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    เพิ่มผู้เช่า
                </button>
            </div>
        </div>

        <div class="card">
            <div id="tenant-wrap">
                <div class="loading-wrap"><div class="spinner"></div></div>
            </div>
        </div>
    </main>
</div>

<!-- Tenant Modal -->
<div class="modal-overlay" id="tenant-modal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 id="tenant-modal-title">เพิ่มผู้เช่า</h3>
            <button class="modal-close" onclick="Modal.close('tenant-modal')">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="tenant-form" onsubmit="saveTenant(event)">
            <input type="hidden" id="tenant-id">
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">ชื่อ-นามสกุล <span class="req">*</span></label>
                    <input type="text" class="form-control" id="f-name" placeholder="นายสมชาย ใจดี" required>
                </div>
                <div class="form-group">
                    <label class="form-label">เบอร์โทรศัพท์</label>
                    <input type="tel" class="form-control" id="f-phone" placeholder="0812345678">
                </div>
            </div>
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">เลขบัตรประชาชน</label>
                    <input type="text" class="form-control" id="f-idcard" placeholder="1234567890123" maxlength="13">
                </div>
                <div class="form-group">
                    <label class="form-label">ห้องพัก <span class="req">*</span></label>
                    <select class="form-control" id="f-room" required>
                        <option value="">-- เลือกห้อง --</option>
                    </select>
                </div>
            </div>
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">วันที่เริ่มเช่า</label>
                    <input type="date" class="form-control" id="f-start">
                </div>
                <div class="form-group">
                    <label class="form-label">วันสิ้นสุดสัญญา</label>
                    <input type="date" class="form-control" id="f-end">
                </div>
            </div>
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">วันที่ต้องชำระทุกเดือน <span class="req">*</span></label>
                    <select class="form-control" id="f-due-day" required>
                        <?php for ($i=1; $i<=28; $i++): ?>
                        <option value="<?= $i ?>">วันที่ <?= $i ?> ของทุกเดือน</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">สถานะ</label>
                    <select class="form-control" id="f-tenant-status">
                        <option value="active">อยู่ปัจจุบัน</option>
                        <option value="inactive">ออกแล้ว</option>
                    </select>
                </div>
            </div>
            <div class="form-group" style="margin-bottom:1rem;">
                <label class="form-label">หมายเหตุ</label>
                <textarea class="form-control" id="f-notes" placeholder="บันทึกเพิ่มเติม..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="Modal.close('tenant-modal')">ยกเลิก</button>
                <button type="submit" class="btn btn-primary">บันทึก</button>
            </div>
        </form>
    </div>
</div>

<!-- Tenant Detail Modal -->
<div class="modal-overlay" id="detail-modal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3>ข้อมูลผู้เช่า</h3>
            <button class="modal-close" onclick="Modal.close('detail-modal')">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div id="detail-content"></div>
    </div>
</div>

<script src="/hostel/js/app.js"></script>
<script>
let allRooms = [];

async function loadRooms() {
    const res = await API.get('rooms');
    allRooms = res.data || [];
    const sel = document.getElementById('f-room');
    const cur = sel.value;
    sel.innerHTML = '<option value="">-- เลือกห้อง --</option>' + 
        allRooms.map(r => `<option value="${r.id}">ห้อง ${esc(r.room_number)} (${capitalize(r.type)}) – ฿${formatMoney(r.monthly_price)}/เดือน ${r.status==='occupied'?'[มีผู้เช่า]':''}</option>`).join('');
    if (cur) sel.value = cur;
}

async function loadTenants() {
    const status = document.getElementById('filter-status').value;
    const res = await API.get('tenants', status ? { status } : {});
    const wrap = document.getElementById('tenant-wrap');
    if (!res.success || !res.data.length) {
        wrap.innerHTML = `<div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg><h3>ยังไม่มีผู้เช่า</h3><p>กดปุ่ม "เพิ่มผู้เช่า" เพื่อเริ่มต้น</p></div>`;
        return;
    }
    wrap.innerHTML = `
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>ชื่อ</th><th>ห้อง</th><th>เบอร์โทร</th><th>ค่าเช่า/เดือน</th><th>ชำระวันที่</th><th>เริ่มเช่า</th><th>สถานะ</th><th>การดำเนินการ</th>
                </tr></thead>
                <tbody>${res.data.map(t => `
                    <tr>
                        <td><strong>${esc(t.name)}</strong></td>
                        <td>${t.room_number ? 'ห้อง ' + esc(t.room_number) : '<span style="color:var(--text-dim);">-</span>'}</td>
                        <td>${esc(t.phone||'-')}</td>
                        <td>${t.monthly_price ? '฿'+formatMoney(t.monthly_price) : '-'}</td>
                        <td><span class="badge badge-info">วันที่ ${t.payment_due_day}</span></td>
                        <td>${DateUtil.toThai(t.start_date)}</td>
                        <td>${tenantBadge(t.status)}</td>
                        <td>
                            <div class="td-actions">
                                <button class="btn btn-ghost btn-sm btn-icon" onclick="viewTenant(${t.id})" title="ดูรายละเอียด">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                                <button class="btn btn-ghost btn-sm btn-icon" onclick="editTenant(${t.id})" title="แก้ไข">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </button>
                                <button class="btn btn-ghost btn-sm btn-icon" onclick="deleteTenant(${t.id},'${esc(t.name)}')" title="ลบ" style="color:var(--danger);">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                `).join('')}</tbody>
            </table>
        </div>`;
}

function openAddTenant() {
    document.getElementById('tenant-modal-title').textContent = 'เพิ่มผู้เช่า';
    document.getElementById('tenant-id').value = '';
    document.getElementById('tenant-form').reset();
    document.getElementById('f-due-day').value = 1;
    document.getElementById('f-start').value = DateUtil.today();
    loadRooms();
    Modal.open('tenant-modal');
}

async function editTenant(id) {
    const res = await API.get('tenants', { id });
    if (!res.success) return Toast.error('โหลดข้อมูลล้มเหลว');
    const t = res.data;
    document.getElementById('tenant-modal-title').textContent = 'แก้ไขข้อมูล: ' + t.name;
    document.getElementById('tenant-id').value = t.id;
    document.getElementById('f-name').value = t.name;
    document.getElementById('f-phone').value = t.phone || '';
    document.getElementById('f-idcard').value = t.id_card || '';
    document.getElementById('f-start').value = t.start_date || '';
    document.getElementById('f-end').value = t.end_date || '';
    document.getElementById('f-due-day').value = t.payment_due_day;
    document.getElementById('f-tenant-status').value = t.status;
    document.getElementById('f-notes').value = t.notes || '';
    await loadRooms();
    document.getElementById('f-room').value = t.room_id || '';
    Modal.open('tenant-modal');
}

async function viewTenant(id) {
    const res = await API.get('tenants', { id });
    if (!res.success) return Toast.error('โหลดข้อมูลล้มเหลว');
    const t = res.data;
    const payRes = await API.get('payments', { tenant_id: id });
    const payments = (payRes.data || []).slice(0,5);
    
    const remainDeposit = Math.max(0, parseFloat(t.deposit_amount||0) - parseFloat(t.paid_deposit||0));
    
    document.getElementById('detail-content').innerHTML = `
        <div class="info-grid" style="margin-bottom:1.25rem;">
            <div class="info-item"><div class="info-label">ชื่อ-นามสกุล</div><div class="info-value">${esc(t.name)}</div></div>
            <div class="info-item"><div class="info-label">เบอร์โทร</div><div class="info-value">${esc(t.phone||'-')}</div></div>
            <div class="info-item"><div class="info-label">เลขบัตร ปชช.</div><div class="info-value">${esc(t.id_card||'-')}</div></div>
            <div class="info-item"><div class="info-label">ห้อง</div><div class="info-value">ห้อง ${esc(t.room_number||'-')} (${t.room_type||''})</div></div>
            <div class="info-item"><div class="info-label">ค่าเช่ารายเดือน</div><div class="info-value" style="color:var(--accent);">฿${formatMoney(t.monthly_price||0)}</div></div>
            <div class="info-item"><div class="info-label">วันชำระทุกเดือน</div><div class="info-value">วันที่ ${t.payment_due_day}</div></div>
            <div class="info-item"><div class="info-label">วันเริ่มเช่า</div><div class="info-value">${DateUtil.toThai(t.start_date)}</div></div>
            <div class="info-item"><div class="info-label">วันสิ้นสัญญา</div><div class="info-value">${DateUtil.toThai(t.end_date)}</div></div>
        </div>
        
        <div class="form-row" style="margin-bottom:1.25rem;">
            <div class="card" style="background:rgba(16,185,129,0.08);border-color:rgba(16,185,129,0.2);">
                <div class="card-title" style="color:var(--success);">ค่ามัดจำที่ชำระแล้ว</div>
                <div class="card-value" style="color:var(--success);font-size:1.5rem;">฿${formatMoney(t.paid_deposit||0)}</div>
                <div class="card-sub">จากทั้งหมด ฿${formatMoney(t.deposit_amount||0)}</div>
            </div>
            <div class="card" style="background:rgba(239,68,68,0.08);border-color:rgba(239,68,68,0.2);">
                <div class="card-title" style="color:var(--danger);">ค่ามัดจำคงค้าง</div>
                <div class="card-value" style="color:var(--danger);font-size:1.5rem;">฿${formatMoney(remainDeposit)}</div>
                <div class="card-sub">ยังค้างชำระอยู่</div>
            </div>
        </div>
        
        <h4 style="font-size:0.9rem;margin-bottom:0.75rem;color:var(--text-muted);">ประวัติการชำระล่าสุด</h4>
        ${payments.length ? `
        <div class="table-wrap">
            <table>
                <thead><tr><th>ประเภท</th><th>จำนวน</th><th>ครบกำหนด</th><th>สถานะ</th></tr></thead>
                <tbody>${payments.map(p => `<tr>
                    <td>${paymentTypeBadge(p.type)}</td>
                    <td>฿${formatMoney(p.amount)}</td>
                    <td>${DateUtil.toThai(p.due_date)}</td>
                    <td>${paymentBadge(p.status)}</td>
                </tr>`).join('')}</tbody>
            </table>
        </div>` : '<p style="color:var(--text-dim);font-size:0.875rem;">ยังไม่มีประวัติการชำระเงิน</p>'}
        <div class="modal-footer" style="padding-bottom:0;">
            <a href="/hostel/payments.php?tenant_id=${t.id}" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                ดูการชำระทั้งหมด
            </a>
        </div>
    `;
    Modal.open('detail-modal');
}

async function saveTenant(e) {
    e.preventDefault();
    const id = document.getElementById('tenant-id').value;
    const data = {
        name: document.getElementById('f-name').value,
        phone: document.getElementById('f-phone').value,
        id_card: document.getElementById('f-idcard').value,
        room_id: document.getElementById('f-room').value,
        start_date: document.getElementById('f-start').value || null,
        end_date: document.getElementById('f-end').value || null,
        payment_due_day: document.getElementById('f-due-day').value,
        status: document.getElementById('f-tenant-status').value,
        notes: document.getElementById('f-notes').value
    };
    const res = id ? await API.put('tenants', id, data) : await API.post('tenants', data);
    if (res.success) {
        Toast.success(id ? 'แก้ไขข้อมูลผู้เช่าสำเร็จ' : 'เพิ่มผู้เช่าสำเร็จ');
        Modal.close('tenant-modal');
        loadTenants();
    } else Toast.error(res.error || 'เกิดข้อผิดพลาด');
}

async function deleteTenant(id, name) {
    confirmAction(`ต้องการลบผู้เช่า "${name}" ใช่หรือไม่?`, async () => {
        const res = await API.del('tenants', id);
        if (res.success) { Toast.success('ลบผู้เช่าสำเร็จ'); loadTenants(); }
        else Toast.error(res.error || 'ลบไม่ได้');
    });
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
function capitalize(s) { return s ? s.charAt(0).toUpperCase() + s.slice(1) : ''; }

loadTenants();
</script>
</body>
</html>
