// =====================================================
// Hostel Manager – Shared JS Utilities
// =====================================================

// -------------------------------------------------------
// API Helper
// -------------------------------------------------------
const API = {
    async get(resource, params = {}) {
        const q = new URLSearchParams({ resource, ...params }).toString();
        const r = await fetch(`/hostel/api.php?${q}`);
        return r.json();
    },
    async post(resource, data) {
        const r = await fetch(`/hostel/api.php?resource=${resource}`, {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        return r.json();
    },
    async put(resource, id, data) {
        const r = await fetch(`/hostel/api.php?resource=${resource}&id=${id}`, {
            method: 'PUT', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        return r.json();
    },
    async del(resource, id) {
        const r = await fetch(`/hostel/api.php?resource=${resource}&id=${id}`, {
            method: 'DELETE'
        });
        return r.json();
    }
};

// -------------------------------------------------------
// Toast Notifications
// -------------------------------------------------------
const Toast = {
    container: null,
    init() {
        this.container = document.getElementById('toast-container');
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.id = 'toast-container';
            document.body.appendChild(this.container);
        }
    },
    show(msg, type = 'info', duration = 3500) {
        if (!this.container) this.init();
        const icons = {
            success: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>`,
            error: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>`,
            info: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
            warning: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>`
        };
        const el = document.createElement('div');
        el.className = `toast ${type}`;
        el.innerHTML = `${icons[type]||''}<span class="toast-msg">${msg}</span>`;
        this.container.appendChild(el);
        setTimeout(() => {
            el.classList.add('fade-out');
            setTimeout(() => el.remove(), 300);
        }, duration);
    },
    success(msg) { this.show(msg, 'success'); },
    error(msg)   { this.show(msg, 'error'); },
    info(msg)    { this.show(msg, 'info'); },
    warning(msg) { this.show(msg, 'warning'); }
};

// -------------------------------------------------------
// Modal Helpers
// -------------------------------------------------------
const Modal = {
    open(id) {
        const el = document.getElementById(id);
        if (el) { el.classList.add('open'); document.body.style.overflow = 'hidden'; }
    },
    close(id) {
        const el = document.getElementById(id);
        if (el) { el.classList.remove('open'); document.body.style.overflow = ''; }
    },
    closeAll() {
        document.querySelectorAll('.modal-overlay.open').forEach(el => {
            el.classList.remove('open');
        });
        document.body.style.overflow = '';
    }
};

// Close modal on overlay click
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-overlay')) Modal.closeAll();
});

// -------------------------------------------------------
// Sidebar (mobile)
// -------------------------------------------------------
function initSidebar() {
    const hamburger = document.getElementById('hamburger');
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    if (!hamburger || !sidebar) return;
    hamburger.addEventListener('click', () => {
        sidebar.classList.toggle('open');
        overlay && overlay.classList.toggle('open');
    });
    overlay && overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('open');
    });
}

// -------------------------------------------------------
// Date Utilities (Buddhist calendar)
// -------------------------------------------------------
const DateUtil = {
    toThai(dateStr) {
        if (!dateStr) return '-';
        const d = new Date(dateStr);
        const months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
        return `${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear() + 543}`;
    },
    today() {
        return new Date().toISOString().split('T')[0];
    },
    toISO(d) {
        if (!d) return '';
        // already ISO
        if (/^\d{4}-\d{2}-\d{2}/.test(d)) return d.split('T')[0];
        return '';
    },
    addMonths(dateStr, n) {
        const d = new Date(dateStr);
        d.setMonth(d.getMonth() + n);
        return d.toISOString().split('T')[0];
    },
    isOverdue(dateStr) {
        if (!dateStr) return false;
        return new Date(dateStr) < new Date(new Date().toDateString());
    }
};

// -------------------------------------------------------
// Number Format
// -------------------------------------------------------
function formatMoney(n) {
    return Number(n).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// -------------------------------------------------------
// Status Helpers
// -------------------------------------------------------
function paymentBadge(status) {
    const map = {
        paid: ['badge-success', 'ชำระแล้ว'],
        pending: ['badge-warning', 'รอชำระ'],
        overdue: ['badge-danger', 'เกินกำหนด'],
        partial: ['badge-info', 'ชำระบางส่วน']
    };
    const [cls, label] = map[status] || ['badge-gray', status];
    return `<span class="badge ${cls}">${label}</span>`;
}

function roomBadge(status) {
    const map = {
        available: ['badge-success', 'ว่าง'],
        occupied: ['badge-purple', 'มีผู้เช่า'],
        maintenance: ['badge-warning', 'ซ่อมบำรุง']
    };
    const [cls, label] = map[status] || ['badge-gray', status];
    return `<span class="badge ${cls}">${label}</span>`;
}

function tenantBadge(status) {
    const map = {
        active: ['badge-success', 'อยู่ปัจจุบัน'],
        inactive: ['badge-gray', 'ออกแล้ว']
    };
    const [cls, label] = map[status] || ['badge-gray', status];
    return `<span class="badge ${cls}">${label}</span>`;
}

function paymentTypeBadge(type) {
    const map = {
        deposit: ['badge-info', 'ค่ามัดจำ'],
        monthly: ['badge-purple', 'รายเดือน'],
        other: ['badge-gray', 'อื่นๆ']
    };
    const [cls, label] = map[type] || ['badge-gray', type];
    return `<span class="badge ${cls}">${label}</span>`;
}

// -------------------------------------------------------
// PromptPay QR Generator (Thai EMVCo Standard)
// -------------------------------------------------------
const PromptPay = {
    // Format phone number for PromptPay
    formatPhone(phone) {
        const digits = phone.replace(/\D/g, '');
        if (digits.startsWith('0')) return '0066' + digits.slice(1);
        if (digits.startsWith('66')) return '00' + digits;
        return '0066' + digits;
    },
    
    // CRC-16 CCITT
    crc16(str) {
        let crc = 0xFFFF;
        for (let i = 0; i < str.length; i++) {
            crc ^= str.charCodeAt(i) << 8;
            for (let j = 0; j < 8; j++) {
                crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) : (crc << 1);
            }
        }
        return (crc & 0xFFFF).toString(16).toUpperCase().padStart(4, '0');
    },
    
    // EMVCo TLV helper
    tlv(tag, value) {
        return tag + value.length.toString().padStart(2, '0') + value;
    },
    
    // Generate PromptPay payload
    generatePayload(phone, amount) {
        const formatted = this.formatPhone(phone);
        const aid = this.tlv('00', 'A000000677010111');
        const mobile = this.tlv('01', formatted);
        const merchantInfo = this.tlv('29', aid + mobile);
        
        let payload = '';
        payload += this.tlv('00', '01');           // Payload format indicator
        payload += this.tlv('01', '12');           // Point of initiation (12 = static, 11 = dynamic)
        payload += merchantInfo;
        payload += this.tlv('53', '764');          // Currency (764 = THB)
        
        if (amount && amount > 0) {
            const amtStr = parseFloat(amount).toFixed(2);
            payload += this.tlv('54', amtStr);    // Amount
        }
        
        payload += this.tlv('58', 'TH');           // Country code
        payload += this.tlv('59', 'N/A');          // Merchant name
        payload += this.tlv('60', 'Bangkok');       // City
        payload += '6304';                          // CRC placeholder
        payload += this.crc16(payload);
        return payload;
    },
    
    // Render QR into element
    renderQR(containerId, phone, amount, ref = '') {
        const container = document.getElementById(containerId);
        if (!container) return;
        container.innerHTML = '';
        
        if (!phone) {
            container.innerHTML = '<p style="color:var(--text-dim);font-size:0.85rem;">ไม่ได้ตั้งค่าเบอร์ PromptPay</p>';
            return;
        }
        
        const payload = this.generatePayload(phone, amount);
        try {
            new QRCode(container, {
                text: payload,
                width: 200, height: 200,
                colorDark: '#1a1a2e',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        } catch(e) {
            container.innerHTML = `<p style="color:var(--danger);font-size:0.8rem;">ไม่สามารถสร้าง QR Code ได้</p>`;
        }
    }
};

// -------------------------------------------------------
// Confirm Dialog
// -------------------------------------------------------
function confirmAction(msg, onConfirm) {
    const overlay = document.getElementById('confirm-modal');
    const msgEl = document.getElementById('confirm-msg');
    const okBtn = document.getElementById('confirm-ok');
    if (!overlay) return onConfirm();
    msgEl.textContent = msg;
    Modal.open('confirm-modal');
    const newOk = okBtn.cloneNode(true);
    okBtn.parentNode.replaceChild(newOk, okBtn);
    document.getElementById('confirm-ok').addEventListener('click', () => {
        Modal.close('confirm-modal');
        onConfirm();
    });
}

// -------------------------------------------------------
// Init
// -------------------------------------------------------
document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    Toast.init();
});
