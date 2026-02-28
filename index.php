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
    <title>ภาพรวม – <?= htmlspecialchars($hostelName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/hostel/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-header">
            <h1>📊 ภาพรวม</h1>
            <p>ข้อมูลสรุปหอพัก ณ วันที่ <span id="today-date"></span></p>
        </div>

        <!-- Stats -->
        <div class="stats-grid" id="stats-grid">
            <div class="card stat-card" style="animation:fadeSlideIn 0.4s ease both">
                <div class="card-title">ทั้งหมด</div>
                <div class="card-value" id="s-total">–</div>
                <div class="card-sub">ห้องพักทั้งหมด</div>
                <div class="stat-icon purple"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg></div>
            </div>
            <div class="card stat-card" style="animation:fadeSlideIn 0.5s ease both">
                <div class="card-title">มีผู้เช่า</div>
                <div class="card-value" id="s-occupied">–</div>
                <div class="card-sub">ห้องที่มีผู้เช่า</div>
                <div class="stat-icon cyan"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></div>
            </div>
            <div class="card stat-card" style="animation:fadeSlideIn 0.6s ease both">
                <div class="card-title">ว่าง</div>
                <div class="card-value" id="s-available">–</div>
                <div class="card-sub">ห้องว่างพร้อมให้เช่า</div>
                <div class="stat-icon green"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
            </div>
            <div class="card stat-card" style="animation:fadeSlideIn 0.65s ease both">
                <div class="card-title">รายได้เดือนนี้</div>
                <div class="card-value" id="s-revenue" style="font-size:1.4rem;">–</div>
                <div class="card-sub">บาท (ยอดชำระแล้ว)</div>
                <div class="stat-icon purple"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
            </div>
            <div class="card stat-card" style="animation:fadeSlideIn 0.7s ease both">
                <div class="card-title">เกินกำหนดชำระ</div>
                <div class="card-value" id="s-overdue" style="color:var(--danger);">–</div>
                <div class="card-sub">รายการที่ค้างชำระ</div>
                <div class="stat-icon red"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></div>
            </div>
        </div>

        <!-- Charts + Upcoming -->
        <div class="grid-2" style="margin-bottom:1.5rem;">
            <div class="card" style="animation:fadeSlideIn 0.5s ease both">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                    <h3 style="font-size:0.95rem;">📈 รายได้ย้อนหลัง 6 เดือน</h3>
                </div>
                <!-- ต้องมี container div + min-height เพื่อให้ Chart.js แสดงผลได้ -->
                <div style="position:relative;min-height:200px;">
                    <canvas id="revenue-chart"></canvas>
                </div>
            </div>
            <div class="card" style="animation:fadeSlideIn 0.55s ease both">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                    <h3 style="font-size:0.95rem;">🏠 สถานะห้องพัก</h3>
                </div>
                <div style="display:flex;align-items:center;gap:1.5rem;flex-wrap:wrap;">
                    <div style="position:relative;width:160px;height:160px;flex-shrink:0;">
                        <canvas id="room-chart"></canvas>
                    </div>
                    <div id="room-legend" style="font-size:0.85rem;"></div>
                </div>
            </div>
        </div>

        <!-- Overdue Payments -->
        <div id="overdue-section" style="display:none;margin-bottom:1.5rem;animation:fadeSlideIn 0.6s ease both">
            <div class="card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                    <h3 style="font-size:0.95rem;color:var(--danger);">⚠️ รายการเกินกำหนดชำระ</h3>
                    <a href="/hostel/payments.php?status=overdue" class="btn btn-ghost btn-sm">ดูทั้งหมด</a>
                </div>
                <div class="table-wrap">
                    <table id="overdue-table">
                        <thead><tr>
                            <th>ผู้เช่า</th><th>ห้อง</th><th>ประเภท</th><th>จำนวน</th><th>ครบกำหนด</th><th>การดำเนินการ</th>
                        </tr></thead>
                        <tbody id="overdue-tbody"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Upcoming Payments -->
        <div class="card" style="animation:fadeSlideIn 0.65s ease both">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                <h3 style="font-size:0.95rem;">🗓️ กำหนดชำระใน 7 วันข้างหน้า</h3>
                <a href="/hostel/payments.php" class="btn btn-ghost btn-sm">จัดการทั้งหมด</a>
            </div>
            <div id="upcoming-wrap">
                <div class="loading-wrap"><div class="spinner"></div></div>
            </div>
        </div>
    </main>
</div>

<style>
@keyframes fadeSlideIn { from { opacity:0; transform:translateY(16px); } to { opacity:1; transform:translateY(0); } }
</style>
<script src="/hostel/js/app.js"></script>
<script>
// -------------------------------------------------------
// แก้บัค: parse date แบบ UTC เพื่อป้องกัน timezone offset ทำให้วันคลาดเคลื่อน
// -------------------------------------------------------
function toThaiSafe(dateStr) {
    if (!dateStr) return '-';
    // ตัดเฉพาะ YYYY-MM-DD จาก string แล้ว parse แต่ละส่วนเลย ไม่ผ่าน Date constructor
    const parts = String(dateStr).substring(0, 10).split('-');
    if (parts.length < 3) return dateStr;
    const yyyy = parseInt(parts[0]), mm = parseInt(parts[1]), dd = parseInt(parts[2]);
    const months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    return `${dd} ${months[mm-1]} ${yyyy + 543}`;
}

document.getElementById('today-date').textContent = toThaiSafe(DateUtil.today());

let revenueChart, roomChart;

async function loadDashboard() {
    const res = await API.get('dashboard');
    if (!res.success) {
        // แสดง error message แทนการ silent fail
        document.getElementById('upcoming-wrap').innerHTML =
            `<div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><h3>โหลดข้อมูลไม่สำเร็จ</h3><p>${res.error || 'กรุณาตรวจสอบการเชื่อมต่อฐานข้อมูล'}</p></div>`;
        return;
    }
    const d = res.data;

    document.getElementById('s-total').textContent = d.total_rooms || 0;
    document.getElementById('s-occupied').textContent = d.occupied || 0;
    document.getElementById('s-available').textContent = d.available || 0;
    document.getElementById('s-revenue').textContent = '฿' + formatMoney(d.revenue_month || 0);
    document.getElementById('s-overdue').textContent = d.overdue_count || 0;

    // Overdue table
    if (d.overdue_payments && d.overdue_payments.length > 0) {
        document.getElementById('overdue-section').style.display = 'block';
        const tbody = document.getElementById('overdue-tbody');
        tbody.innerHTML = d.overdue_payments.map(p => `
            <tr>
                <td><strong>${esc(p.tenant_name)}</strong></td>
                <td>ห้อง ${esc(p.room_number)}</td>
                <td>${paymentTypeBadge(p.type)}</td>
                <td style="color:var(--danger);font-weight:600;">฿${formatMoney(p.amount)}</td>
                <td style="color:var(--danger);">${toThaiSafe(p.due_date)}</td>
                <td><a href="/hostel/payments.php?status=overdue" class="btn btn-sm btn-danger">จัดการ</a></td>
            </tr>
        `).join('');
    }

    // Upcoming payments
    const upcomingWrap = document.getElementById('upcoming-wrap');
    if (d.upcoming_payments && d.upcoming_payments.length > 0) {
        upcomingWrap.innerHTML = `
            <div class="table-wrap">
                <table>
                    <thead><tr><th>ผู้เช่า</th><th>ห้อง</th><th>ประเภท</th><th>จำนวน</th><th>ครบกำหนด</th><th>สถานะ</th></tr></thead>
                    <tbody>${d.upcoming_payments.map(p => `
                        <tr>
                            <td><strong>${esc(p.tenant_name)}</strong></td>
                            <td>ห้อง ${esc(p.room_number)}</td>
                            <td>${paymentTypeBadge(p.type)}</td>
                            <td style="font-weight:600;">฿${formatMoney(p.amount)}</td>
                            <td>${toThaiSafe(p.due_date)}</td>
                            <td>${paymentBadge(p.status)}</td>
                        </tr>
                    `).join('')}</tbody>
                </table>
            </div>`;
    } else {
        upcomingWrap.innerHTML = `<div class="empty-state"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><h3>ไม่มีรายการชำระเงินที่กำลังจะถึง</h3><p>รายการที่ต้องชำระใน 7 วันข้างหน้าจะแสดงที่นี่</p></div>`;
    }

    // Revenue Chart (ต้องมี container ที่มี min-height ถึงจะ render ได้)
    const chartData = d.revenue_chart || [];
    const thMonths = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    const labels = chartData.map(r => {
        const [y, m] = r.month.split('-');
        return thMonths[parseInt(m) - 1] + ' ' + (parseInt(y) + 543);
    });
    const values = chartData.map(r => parseFloat(r.total));

    if (revenueChart) revenueChart.destroy();
    revenueChart = new Chart(document.getElementById('revenue-chart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'รายได้ (บาท)',
                data: values,
                backgroundColor: 'rgba(99,102,241,0.7)',
                borderColor: '#6366f1',
                borderRadius: 8,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,  // ต้องมี container ที่กำหนด height
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => '฿' + formatMoney(ctx.raw) } }
            },
            scales: {
                y: {
                    grid: { color: 'rgba(255,255,255,0.05)' },
                    ticks: { color: '#94a3b8', callback: v => '฿' + Number(v).toLocaleString('th-TH') },
                    beginAtZero: true
                },
                x: { grid: { display: false }, ticks: { color: '#94a3b8' } }
            }
        }
    });

    // Room Doughnut — responsive:true ให้ canvas ขยายตาม container ได้
    if (roomChart) roomChart.destroy();
    const roomData = [parseInt(d.occupied)||0, parseInt(d.available)||0, parseInt(d.maintenance)||0];
    roomChart = new Chart(document.getElementById('room-chart'), {
        type: 'doughnut',
        data: {
            labels: ['มีผู้เช่า', 'ว่าง', 'ซ่อมบำรุง'],
            datasets: [{
                data: roomData,
                backgroundColor: ['#6366f1', '#10b981', '#f59e0b'],
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            cutout: '65%'
        }
    });
    document.getElementById('room-legend').innerHTML = [
        ['#6366f1', 'มีผู้เช่า', d.occupied || 0],
        ['#10b981', 'ว่าง', d.available || 0],
        ['#f59e0b', 'ซ่อมบำรุง', d.maintenance || 0],
    ].map(([c, l, v]) =>
        `<div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.5rem;">
            <div style="width:12px;height:12px;border-radius:3px;background:${c};"></div>
            <span style="color:var(--text-muted);">${l}:</span>
            <strong>${v}</strong>
        </div>`
    ).join('');
}

function esc(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }

loadDashboard();
</script>
</body>
</html>
