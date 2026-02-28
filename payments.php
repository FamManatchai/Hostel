<?php
require_once 'config.php';
requireLogin();
$hostelName = getHostelName();
$promptPayNumber = getPromptPayNumber();
$tenantId = (int)($_GET['tenant_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>การชำระเงิน – <?= htmlspecialchars($hostelName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/hostel/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <main class="main-content">
        <div class="page-header-row page-header">
            <div>
                <h1>💳 การชำระเงิน</h1>
                <p>ค่ามัดจำ รายเดือน และ QR PromptPay</p>
            </div>
            <button class="btn btn-primary" onclick="openAddPayment()">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                สร้างรายการชำระ
            </button>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar" style="margin-bottom:1.25rem;">
            <select class="form-control" id="f-type-filter" onchange="loadPayments()">
                <option value="">ทุกประเภท</option>
                <option value="deposit">ค่ามัดจำ</option>
                <option value="monthly">รายเดือน</option>
                <option value="other">อื่นๆ</option>
            </select>
            <select class="form-control" id="f-status-filter" onchange="loadPayments()">
                <option value="">ทุกสถานะ</option>
                <option value="pending" <?= ($_GET['status']??'')==='pending'?'selected':'' ?>>รอชำระ</option>
                <option value="paid">ชำระแล้ว</option>
                <option value="overdue" <?= ($_GET['status']??'')==='overdue'?'selected':'' ?>>เกินกำหนด</option>
                <option value="partial">ชำระบางส่วน</option>
            </select>
            <input type="month" class="form-control" id="f-month-filter" onchange="loadPayments()" style="width:auto;">
            <button class="btn btn-ghost btn-sm" onclick="clearFilters()">ล้างตัวกรอง</button>
        </div>

        <div class="card" style="padding:0;">
            <div id="payment-wrap">
                <div class="loading-wrap"><div class="spinner"></div></div>
            </div>
        </div>
    </main>
</div>

<!-- Add Payment Modal -->
<div class="modal-overlay" id="payment-modal">
    <div class="modal modal-lg">
        <div class="modal-header">
            <h3 id="payment-modal-title">สร้างรายการชำระเงิน</h3>
            <button class="modal-close" onclick="Modal.close('payment-modal')">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="payment-form" onsubmit="savePayment(event)">
            <input type="hidden" id="pay-id">
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">ผู้เช่า <span class="req">*</span></label>
                    <select class="form-control" id="pay-tenant" required onchange="onTenantChange()">
                        <option value="">-- เลือกผู้เช่า --</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">ประเภท <span class="req">*</span></label>
                    <select class="form-control" id="pay-type" onchange="onTypeChange()">
                        <option value="monthly">รายเดือน</option>
                        <option value="deposit">ค่ามัดจำ</option>
                        <option value="other">อื่นๆ</option>
                    </select>
                </div>
            </div>
            <div class="form-row" style="margin-bottom:1rem;">
                <div class="form-group">
                    <label class="form-label">จำนวนเงิน (บาท) <span class="req">*</span></label>
                    <input type="number" class="form-control" id="pay-amount" min="1" step="0.01" placeholder="3500" required>
                </div>
                <div class="form-group">
                    <label class="form-label">วันที่ครบกำหนด <span class="req">*</span></label>
                    <input type="date" class="form-control" id="pay-due-date" required>
                </div>
            </div>
            <div id="tenant-info-box" style="display:none;background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:1rem;margin-bottom:1rem;">
                <div class="info-grid">
                    <div class="info-item"><div class="info-label">ห้อง</div><div class="info-value" id="tib-room">-</div></div>
                    <div class="info-item"><div class="info-label">ค่าเช่า/เดือน</div><div class="info-value" id="tib-rent">-</div></div>
                    <div class="info-item"><div class="info-label">วันชำระประจำ</div><div class="info-value" id="tib-due">-</div></div>
                    <div class="info-item"><div class="info-label">ค่ามัดจำคงค้าง</div><div class="info-value" id="tib-dep" style="color:var(--warning);">-</div></div>
                </div>
            </div>
            <div class="form-group" style="margin-bottom:1rem;">
                <label class="form-label">หมายเหตุ</label>
                <input type="text" class="form-control" id="pay-note" placeholder="เดือน มีนาคม 2568 ...">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="Modal.close('payment-modal')">ยกเลิก</button>
                <button type="submit" class="btn btn-primary">บันทึก</button>
            </div>
        </form>
    </div>
</div>

<!-- QR Payment Modal -->
<div class="modal-overlay" id="qr-modal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h3>สแกนจ่าย PromptPay</h3>
            <button class="modal-close" onclick="Modal.close('qr-modal')">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="qr-section">
            <div id="qrcode"></div>
            <div class="qr-amount" id="qr-amount-display">฿0.00</div>
            <div class="qr-label" id="qr-label-display">–</div>
            <div class="promptpay-info">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                PromptPay: <strong id="qr-phone-display">–</strong>
            </div>
            <div class="qr-ref" id="qr-ref-display"></div>
        </div>
        <div class="divider"></div>
        <div id="qr-payment-info" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:1rem;"></div>
        <div style="display:flex;gap:0.75rem;">
            <button class="btn btn-success" style="flex:1;" onclick="markPaidFromQR()" id="qr-mark-paid-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                บันทึกว่าชำระแล้ว
            </button>
            <button class="btn btn-ghost" onclick="Modal.close('qr-modal')">ปิด</button>
        </div>
    </div>
</div>

<!-- Mark Paid Modal -->
<div class="modal-overlay" id="mark-paid-modal">
    <div class="modal modal-sm">
        <div class="modal-header">
            <h3>บันทึกการชำระเงิน</h3>
            <button class="modal-close" onclick="Modal.close('mark-paid-modal')">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <input type="hidden" id="mp-pay-id">
        <div class="form-group" style="margin-bottom:1.25rem;">
            <label class="form-label">วันที่ชำระจริง</label>
            <input type="date" class="form-control" id="mp-paid-date">
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="Modal.close('mark-paid-modal')">ยกเลิก</button>
            <button class="btn btn-success" onclick="confirmMarkPaid()">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                ยืนยันชำระแล้ว
            </button>
        </div>
    </div>
</div>

<script src="/hostel/js/app.js"></script>
<script>
const PROMPTPAY_NUMBER = '<?= addslashes($promptPayNumber) ?>';
let allTenants = [], currentQrPayId = null;

// Pre-fill tenant_id from URL
const urlTenantId = new URLSearchParams(location.search).get('tenant_id');

async function loadTenantList() {
    const res = await API.get('tenants', { status: 'active' });
    allTenants = res.data || [];
    const sel = document.getElementById('pay-tenant');
    const cur = sel.value;
    sel.innerHTML = '<option value="">-- เลือกผู้เช่า --</option>' + 
        allTenants.map(t => `<option value="${t.id}" data-room="${esc(t.room_number||'')}" data-price="${t.monthly_price||0}" data-due="${t.payment_due_day}" data-room-id="${t.room_id||''}" data-deposit="${t.deposit_amount||0}">${esc(t.name)} – ห้อง ${esc(t.room_number||'-')}</option>`).join('');
    if (cur) sel.value = cur;
}

async function onTenantChange() {
    const sel = document.getElementById('pay-tenant');
    const opt = sel.options[sel.selectedIndex];
    const box = document.getElementById('tenant-info-box');
    if (!sel.value) { box.style.display='none'; return; }
    
    const price = opt.dataset.price;
    const dueDay = opt.dataset.due;
    const depositTotal = opt.dataset.deposit;
    const tenantId = sel.value;
    
    // Calc dust amount
    const depRes = await API.get('payments', { tenant_id: tenantId, type: 'deposit' });
    const paidDeposit = (depRes.data||[]).filter(p=>p.status==='paid').reduce((a,p)=>a+parseFloat(p.amount),0);
    const remainDeposit = Math.max(0, parseFloat(depositTotal) - paidDeposit);
    
    document.getElementById('tib-room').textContent = 'ห้อง ' + (opt.dataset.room||'-');
    document.getElementById('tib-rent').textContent = '฿' + formatMoney(price);
    document.getElementById('tib-due').textContent = 'วันที่ ' + dueDay + ' ของทุกเดือน';
    document.getElementById('tib-dep').textContent = remainDeposit > 0 ? '฿'+formatMoney(remainDeposit)+' (ยังค้าง)' : 'ชำระครบแล้ว';
    box.style.display = 'block';
    
    // Auto-fill amount based on type
    onTypeChange();
    
    // Auto-fill due date
    const today = new Date();
    const day = parseInt(dueDay);
    let dueDate = new Date(today.getFullYear(), today.getMonth(), day);
    if (dueDate <= today) dueDate = new Date(today.getFullYear(), today.getMonth()+1, day);
    document.getElementById('pay-due-date').value = dueDate.toISOString().split('T')[0];
}

function onTypeChange() {
    const type = document.getElementById('pay-type').value;
    const sel = document.getElementById('pay-tenant');
    const opt = sel.options[sel.selectedIndex];
    if (!sel.value) return;
    if (type === 'monthly') document.getElementById('pay-amount').value = opt.dataset.price;
    else if (type === 'deposit') document.getElementById('pay-amount').value = opt.dataset.deposit;
}

async function loadPayments() {
    const params = {};
    const t = document.getElementById('f-type-filter').value;
    const s = document.getElementById('f-status-filter').value;
    const m = document.getElementById('f-month-filter').value;
    if (t) params.type = t;
    if (s) params.status = s;
    if (m) params.month = m;
    if (urlTenantId && !params.tenant_id) params.tenant_id = urlTenantId;
    
    // Auto-mark overdue
    const res = await API.get('payments', params);
    const wrap = document.getElementById('payment-wrap');
    if (!res.success || !res.data.length) {
        wrap.innerHTML = `<div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg><h3>ไม่พบรายการชำระเงิน</h3><p>สร้างรายการใหม่ด้วยปุ่มด้านบน</p></div>`;
        return;
    }
    
    const totalAmount = res.data.reduce((a,p)=>a+(p.status==='paid'?parseFloat(p.amount):0),0);
    const pendingCount = res.data.filter(p=>['pending','overdue','partial'].includes(p.status)).length;
    
    wrap.innerHTML = `
        <div style="display:flex;gap:1rem;padding:1rem 1.25rem;border-bottom:1px solid var(--border);flex-wrap:wrap;">
            <div style="font-size:0.85rem;color:var(--text-muted);">รายการทั้งหมด: <strong style="color:var(--text);">${res.data.length}</strong></div>
            <div style="font-size:0.85rem;color:var(--text-muted);">ยอดชำระแล้ว: <strong style="color:var(--success);">฿${formatMoney(totalAmount)}</strong></div>
            ${pendingCount > 0 ? `<div style="font-size:0.85rem;color:var(--text-muted);">รอชำระ/เกินกำหนด: <strong style="color:var(--danger);">${pendingCount} รายการ</strong></div>` : ''}
        </div>
        <div class="table-wrap" style="border:none;border-radius:0;">
            <table>
                <thead><tr>
                    <th>ผู้เช่า</th><th>ห้อง</th><th>ประเภท</th><th>จำนวน</th><th>ครบกำหนด</th><th>ชำระเมื่อ</th><th>สถานะ</th><th>การดำเนินการ</th>
                </tr></thead>
                <tbody>${res.data.map(p => {
                    const isOverdue = p.status !== 'paid' && new Date(p.due_date) < new Date();
                    const displayStatus = (p.status === 'pending' && isOverdue) ? 'overdue' : p.status;
                    return `<tr>
                        <td><strong>${esc(p.tenant_name)}</strong></td>
                        <td>ห้อง ${esc(p.room_number)}</td>
                        <td>${paymentTypeBadge(p.type)}</td>
                        <td style="font-weight:700;${displayStatus==='overdue'?'color:var(--danger);':''}">฿${formatMoney(p.amount)}</td>
                        <td style="${displayStatus==='overdue'?'color:var(--danger);':''}">${DateUtil.toThai(p.due_date)}</td>
                        <td>${p.paid_date ? DateUtil.toThai(p.paid_date) : '<span style="color:var(--text-dim);">–</span>'}</td>
                        <td>${paymentBadge(displayStatus)}</td>
                        <td>
                            <div class="td-actions">
                                <button class="btn btn-sm" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;" onclick="showQR(${p.id})" title="แสดง QR Code">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 3.5c0 2.485-2.015 4.5-4.5 4.5S11 17.985 11 15.5 13.015 11 15.5 11s4.5 2.015 4.5 4.5z"/></svg>
                                    QR
                                </button>
                                ${p.status !== 'paid' ? `
                                <button class="btn btn-success btn-sm" onclick="openMarkPaid(${p.id})" title="บันทึกชำระ">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                </button>` : ''}
                                <button class="btn btn-ghost btn-sm btn-icon" onclick="deletePayment(${p.id})" title="ลบ" style="color:var(--danger);">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="14" height="14"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>`;
                }).join('')}</tbody>
            </table>
        </div>`;
}

async function showQR(id) {
    const res = await API.get('payments', { id });
    if (!res.success) return Toast.error('โหลดข้อมูลล้มเหลว');
    const p = res.data;
    currentQrPayId = id;
    
    document.getElementById('qr-amount-display').textContent = '฿' + formatMoney(p.amount);
    document.getElementById('qr-label-display').textContent = `${p.tenant_name} • ห้อง ${p.room_number}`;
    document.getElementById('qr-phone-display').textContent = PROMPTPAY_NUMBER || '(ยังไม่ตั้งค่า)';
    document.getElementById('qr-ref-display').textContent = p.qr_ref ? 'Ref: ' + p.qr_ref : '';
    
    const typeMap = { deposit:'ค่ามัดจำ', monthly:'ค่าเช่ารายเดือน', other:'อื่นๆ' };
    document.getElementById('qr-payment-info').innerHTML = `
        <div style="display:flex;flex-direction:column;gap:0.4rem;">
            <div style="display:flex;justify-content:space-between;"><span>ประเภท:</span><strong>${typeMap[p.type]||p.type}</strong></div>
            <div style="display:flex;justify-content:space-between;"><span>ผู้เช่า:</span><strong>${esc(p.tenant_name)}</strong></div>
            <div style="display:flex;justify-content:space-between;"><span>ครบกำหนด:</span><strong>${DateUtil.toThai(p.due_date)}</strong></div>
        </div>`;
    
    const markBtn = document.getElementById('qr-mark-paid-btn');
    markBtn.style.display = p.status === 'paid' ? 'none' : 'flex';
    
    Modal.open('qr-modal');
    PromptPay.renderQR('qrcode', PROMPTPAY_NUMBER, p.amount, p.qr_ref);
}

function markPaidFromQR() {
    Modal.close('qr-modal');
    if (currentQrPayId) openMarkPaid(currentQrPayId);
}

function openMarkPaid(id) {
    document.getElementById('mp-pay-id').value = id;
    document.getElementById('mp-paid-date').value = DateUtil.today();
    Modal.open('mark-paid-modal');
}

async function confirmMarkPaid() {
    const id = document.getElementById('mp-pay-id').value;
    const paidDate = document.getElementById('mp-paid-date').value;
    const res = await API.put('payments', id, { action: 'mark_paid', paid_date: paidDate });
    if (res.success) {
        Toast.success('บันทึกการชำระเงินสำเร็จ');
        Modal.close('mark-paid-modal');
        loadPayments();
    } else Toast.error(res.error || 'เกิดข้อผิดพลาด');
}

async function openAddPayment() {
    document.getElementById('payment-modal-title').textContent = 'สร้างรายการชำระเงิน';
    document.getElementById('pay-id').value = '';
    document.getElementById('payment-form').reset();
    document.getElementById('tenant-info-box').style.display = 'none';
    document.getElementById('pay-due-date').value = DateUtil.today();
    await loadTenantList();
    if (urlTenantId) {
        document.getElementById('pay-tenant').value = urlTenantId;
        await onTenantChange();
    }
    Modal.open('payment-modal');
}

async function savePayment(e) {
    e.preventDefault();
    const tenantSel = document.getElementById('pay-tenant');
    const opt = tenantSel.options[tenantSel.selectedIndex];
    const data = {
        tenant_id: tenantSel.value,
        room_id: opt.dataset.roomId,
        type: document.getElementById('pay-type').value,
        amount: document.getElementById('pay-amount').value,
        due_date: document.getElementById('pay-due-date').value,
        note: document.getElementById('pay-note').value
    };
    const res = await API.post('payments', data);
    if (res.success) {
        Toast.success('สร้างรายการชำระเงินสำเร็จ');
        Modal.close('payment-modal');
        loadPayments();
    } else Toast.error(res.error || 'เกิดข้อผิดพลาด');
}

async function deletePayment(id) {
    confirmAction('ต้องการลบรายการนี้ใช่หรือไม่?', async () => {
        const res = await API.del('payments', id);
        if (res.success) { Toast.success('ลบสำเร็จ'); loadPayments(); }
        else Toast.error(res.error || 'ลบไม่ได้');
    });
}

function clearFilters() {
    document.getElementById('f-type-filter').value = '';
    document.getElementById('f-status-filter').value = '';
    document.getElementById('f-month-filter').value = '';
    loadPayments();
}

function esc(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }

loadPayments();
</script>
</body>
</html>
