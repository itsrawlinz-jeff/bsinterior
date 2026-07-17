<?php
$tenant_context = isset($tenant_context) && is_array($tenant_context) ? $tenant_context : [];
$tenant_company_id = isset($tenant_context['company_id']) ? (int)$tenant_context['company_id'] : 1;
$tenant_outlet_id = isset($tenant_context['outlet_id']) ? (int)$tenant_context['outlet_id'] : 1;

$payment_settings = isset($tenant_payment) && is_object($tenant_payment) ? $tenant_payment : getCompanyPaymentMethod();
$payment_settings = is_object($payment_settings) ? $payment_settings : (object)[];
$paystack_public_key = isset($payment_settings->paystack_public_key) ? trim((string)$payment_settings->paystack_public_key) : '';
$paystack_currency = isset($payment_settings->paystack_currency) ? strtoupper(trim((string)$payment_settings->paystack_currency)) : 'KES';
$paystack_currency = $paystack_currency !== '' ? $paystack_currency : 'KES';
$paystack_status = 'Disable';
if (isset($payment_settings->paystack_status) && trim((string)$payment_settings->paystack_status) === 'Enable') {
    $paystack_status = 'Enable';
} elseif (isset($payment_settings->action_type_paystack) && trim((string)$payment_settings->action_type_paystack) === 'Enable') {
    $paystack_status = 'Enable';
}
$enable_paystack = ($paystack_status === 'Enable' && $paystack_public_key !== '');
$booking_items = isset($items) && is_array($items) ? $items : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Appointment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
    <style>
        :root{--ink:#0f172a;--muted:#475569;--line:#dbe3ee;--bg:#f8fafc;--brand:#0ea5a3;--brand2:#0f766e;--warn:#dc2626}
        body{margin:0;font-family:Manrope,Segoe UI,Tahoma,sans-serif;background:radial-gradient(circle at 5% 5%,rgba(14,165,163,.14),transparent 35%),radial-gradient(circle at 95% 10%,rgba(249,115,22,.11),transparent 35%),var(--bg);color:var(--ink)}
        .wrap{max-width:1280px;margin:0 auto;padding:24px 14px 34px}
        .hero{background:#fff;border:1px solid var(--line);border-radius:16px;padding:20px;margin-bottom:16px;box-shadow:0 8px 22px rgba(15,23,42,.08)}
        .hero h1{margin:0;font-size:1.7rem;font-weight:800}.hero p{margin:8px 0 0;color:var(--muted)}
        .layout{display:grid;grid-template-columns:1.3fr .9fr;gap:14px}.stack{display:grid;gap:14px}
        .panel{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;box-shadow:0 5px 14px rgba(15,23,42,.06)}
        .panel h2{margin:0 0 10px;font-size:1rem;font-weight:800;display:flex;gap:8px;align-items:center}
        .step{display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:999px;background:var(--brand);color:#fff;font-size:.82rem}
        #booking-calendar{border:1px solid #e1e8f1;border-radius:12px;padding:10px;min-height:320px}
        .date-row{margin-top:10px;padding:10px;border-radius:10px;background:#f1f5f9}
        .slot-grid{margin-top:10px;display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:8px}
        .slot{border:1px solid #d2dcea;border-radius:9px;background:#fff;padding:8px;font-size:.86rem}.slot.active{background:rgba(14,165,163,.12);border-color:var(--brand);font-weight:700}
        .slot:disabled{background:#f1f5f9;color:#94a3b8;border-color:#e2e8f0}
        .form-label{font-weight:700;margin-bottom:5px}.form-control{border-radius:9px;border-color:#d5ddeb}
        .form-control:focus{border-color:var(--brand);box-shadow:0 0 0 .2rem rgba(14,165,163,.14)}
        .services{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:9px}
        .svc{border:1px solid var(--line);border-radius:11px;padding:10px}
        .svc-title{display:flex;justify-content:space-between;gap:7px}.svc-title strong{font-size:.92rem}
        .svc small{color:#64748b}.svc .price{font-weight:800;color:var(--brand2)}
        .summary{position:sticky;top:10px}.sum-list{border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;padding:9px;max-height:220px;overflow:auto}
        .sum-item{display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px dashed #d8e1ea;font-size:.88rem}.sum-item:last-child{border-bottom:0}
        .pay-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}.pay{border:1px solid #d7e1ed;border-radius:10px;padding:8px;text-align:center;cursor:pointer}
        .pay-radio:checked+.pay{border-color:var(--brand);background:rgba(14,165,163,.12);font-weight:700}
        .btn-main{background:var(--brand);border-color:var(--brand);color:#fff;font-weight:800;border-radius:10px;min-height:44px}
        .btn-main:hover{background:var(--brand2);border-color:var(--brand2);color:#fff}
        .status{min-height:21px;margin-top:8px;font-size:.9rem}.text-danger{color:var(--warn)!important}
        .is-invalid{border-color:var(--warn)!important}
        @media (max-width:992px){.layout{grid-template-columns:1fr}.summary{position:static}}
    </style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <h1>Book Your Appointment in Minutes</h1>
        <p>Select date and slot, fill customer details, then confirm payment.</p>
    </div>
    <div class="layout">
        <div class="stack">
            <section class="panel">
                <h2><span class="step">1</span>Select Date and Slot</h2>
                <div id="booking-calendar"></div>
                <div class="date-row">
                    <strong>Date:</strong> <span id="selected-date">Not selected</span>
                </div>
                <div id="slot-grid" class="slot-grid"></div>
            </section>
            <section class="panel">
                <h2><span class="step">2</span>Customer Details</h2>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Full Name *</label><input id="customer_name" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Phone *</label><input id="customer_phone" class="form-control" placeholder="2547XXXXXXXX"></div>
                    <div class="col-md-6"><label class="form-label">Email</label><input id="customer_email" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Location *</label><input id="customer_location" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">House / Unit</label><input id="house_number" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Note</label><input id="note" class="form-control"></div>
                </div>
            </section>
            <section class="panel">
                <h2><span class="step">3</span>Choose Services</h2>
                <div id="services" class="services">
                    <?php if (!empty($booking_items)): ?>
                        <?php foreach ($booking_items as $item):
                            $id = isset($item['id']) ? (int)$item['id'] : 0;
                            $name = isset($item['name']) ? (string)$item['name'] : 'Service';
                            $type = isset($item['type']) ? (string)$item['type'] : 'Service_Product';
                            $price = isset($item['sale_price']) ? (float)$item['sale_price'] : 0.0;
                        ?>
                        <article class="svc">
                            <div class="svc-title"><strong><?php echo escape_output($name); ?></strong><span class="price">KES <?php echo number_format($price,2); ?></span></div>
                            <small><?php echo escape_output($type); ?></small>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div class="form-check m-0">
                                    <input class="form-check-input svc-check" type="checkbox" id="svc_<?php echo $id; ?>"
                                           data-id="<?php echo $id; ?>" data-name="<?php echo escape_output($name); ?>"
                                           data-type="<?php echo escape_output($type); ?>" data-price="<?php echo number_format($price,2,'.',''); ?>">
                                    <label class="form-check-label" for="svc_<?php echo $id; ?>">Add</label>
                                </div>
                                <input type="number" min="1" value="1" class="form-control form-control-sm svc-qty" data-id="<?php echo $id; ?>" style="width:86px" disabled>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <article class="svc">
                            <div class="svc-title"><strong>Standard Appointment</strong><span class="price">KES 2,500.00</span></div>
                            <small>Default booking item</small>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div class="form-check m-0">
                                    <input class="form-check-input svc-check" type="checkbox" id="svc_default" checked data-id="0" data-name="Standard Appointment" data-type="Service_Product" data-price="2500">
                                    <label class="form-check-label" for="svc_default">Add</label>
                                </div>
                                <input type="number" min="1" value="1" class="form-control form-control-sm svc-qty" data-id="0" style="width:86px">
                            </div>
                        </article>
                    <?php endif; ?>
                </div>
            </section>
        </div>
        <aside class="panel summary">
            <h2><span class="step">4</span>Confirm Booking</h2>
            <div class="small mb-2"><strong>Date:</strong> <span id="sum-date">-</span> | <strong>Time:</strong> <span id="sum-slot">-</span></div>
            <div id="sum-list" class="sum-list"><div class="text-secondary small">No service selected.</div></div>
            <div class="d-flex justify-content-between mt-2 mb-2"><strong>Total</strong><strong id="sum-total">KES 0.00</strong></div>
            <div class="fw-semibold mb-1">Payment Method</div>
            <div class="pay-grid mb-2">
                <?php if ($enable_paystack): ?>
                <label><input class="pay-radio d-none" type="radio" name="pay_method" value="paystack" checked><div class="pay"><i class="bi bi-credit-card"></i> Paystack</div></label>
                <?php endif; ?>
                <label><input class="pay-radio d-none" type="radio" name="pay_method" value="cash" <?php echo $enable_paystack ? '' : 'checked'; ?>><div class="pay"><i class="bi bi-cash"></i> Cash</div></label>
            </div>
            <div class="small text-secondary mb-2">Customer SMS confirmation is sent automatically after booking.</div>
            <button id="submit-booking" class="btn btn-main w-100"><i class="bi bi-check2-circle"></i> Confirm Booking</button>
            <div id="status" class="status"></div>
        </aside>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
(function() {
    const BASE_URL = "<?php echo base_url(); ?>";
    const PAYSTACK_KEY = "<?php echo escape_output($paystack_public_key); ?>";
    const PAYSTACK_CURRENCY = "<?php echo escape_output($paystack_currency); ?>";
    const TENANT_COMPANY_ID = <?php echo (int)$tenant_company_id; ?>;
    const TENANT_OUTLET_ID = <?php echo (int)$tenant_outlet_id; ?>;
    const PAYSTACK_ENABLED = <?php echo $enable_paystack ? 'true' : 'false'; ?>;
    const slots = ['09:00 AM','09:30 AM','10:00 AM','10:30 AM','11:00 AM','11:30 AM','12:00 PM','12:30 PM','01:00 PM','01:30 PM','02:00 PM','02:30 PM','03:00 PM','03:30 PM','04:00 PM','04:30 PM','05:00 PM','05:30 PM'];
    const state = { date: '', slot: '', booked: [] };
    const slotGrid = document.getElementById('slot-grid');
    const statusEl = document.getElementById('status');
    const sumDate = document.getElementById('sum-date');
    const sumSlot = document.getElementById('sum-slot');

    function status(msg, type) {
        statusEl.className = 'status';
        if (!msg) { statusEl.textContent = ''; return; }
        statusEl.classList.add(type === 'error' ? 'text-danger' : type === 'success' ? 'text-success' : 'text-secondary');
        statusEl.textContent = msg;
    }
    function normalize(v) { return (v || '').toString().trim().toUpperCase(); }
    function total(items) { return items.reduce((s, i) => s + (Number(i.price) * Number(i.quantity)), 0); }
    function selectedItems() {
        const out = [];
        document.querySelectorAll('.svc-check').forEach(function(c) {
            if (!c.checked) return;
            const id = c.dataset.id;
            const qtyInput = document.querySelector('.svc-qty[data-id="' + id + '"]');
            const q = qtyInput ? Math.max(1, parseInt(qtyInput.value || '1', 10)) : 1;
            out.push({ id: id, type: c.dataset.type || 'Service_Product', name: c.dataset.name || 'Service', quantity: q, price: parseFloat(c.dataset.price || '0') });
        });
        return out;
    }
    function updateSummary() {
        const items = selectedItems();
        const list = document.getElementById('sum-list');
        if (!items.length) list.innerHTML = '<div class="text-secondary small">No service selected.</div>';
        else list.innerHTML = items.map(i => '<div class="sum-item"><span>' + i.name + ' x' + i.quantity + '</span><strong>KES ' + (i.price * i.quantity).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) + '</strong></div>').join('');
        document.getElementById('sum-total').textContent = 'KES ' + total(items).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2});
    }
    function renderSlots() {
        const blocked = new Set(state.booked.map(normalize));
        slotGrid.innerHTML = '';
        slots.forEach(function(t) {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'slot'; b.textContent = t;
            b.disabled = blocked.has(normalize(t));
            if (state.slot === t) b.classList.add('active');
            b.onclick = function() { state.slot = t; sumSlot.textContent = t; renderSlots(); };
            slotGrid.appendChild(b);
        });
    }
    function setDate(dateStr) {
        state.date = dateStr; state.slot = '';
        document.getElementById('selected-date').textContent = new Date(dateStr + 'T00:00:00').toLocaleDateString();
        sumDate.textContent = new Date(dateStr + 'T00:00:00').toLocaleDateString();
        sumSlot.textContent = '-';
    }
    function loadBooked(dateStr) {
        $.ajax({
            url: BASE_URL + 'Booking/get_booked_slots',
            method: 'GET',
            dataType: 'json',
            data: { date: dateStr, company_id: TENANT_COMPANY_ID, outlet_id: TENANT_OUTLET_ID },
            success: function(r) { state.booked = (r && r.status === 'success' && Array.isArray(r.data)) ? r.data.map(x => x.time_slot || '') : []; renderSlots(); },
            error: function() { state.booked = []; renderSlots(); }
        });
    }
    function valid() {
        let ok = true;
        ['customer_name','customer_phone','customer_location'].forEach(function(id) {
            const el = document.getElementById(id);
            if (!el.value.trim()) { el.classList.add('is-invalid'); ok = false; } else el.classList.remove('is-invalid');
        });
        if (!state.date) { status('Please choose a date.', 'error'); ok = false; }
        if (!state.slot) { status('Please choose a time slot.', 'error'); ok = false; }
        if (!selectedItems().length) { status('Select at least one service.', 'error'); ok = false; }
        const method = (document.querySelector('input[name="pay_method"]:checked') || {}).value || 'cash';
        const email = document.getElementById('customer_email').value.trim();
        if (method === 'paystack' && !email) { document.getElementById('customer_email').classList.add('is-invalid'); status('Email is required for Paystack.', 'error'); ok = false; }
        return ok;
    }
    function payload() {
        const items = selectedItems();
        const method = (document.querySelector('input[name="pay_method"]:checked') || {}).value || 'cash';
        return {
            customer_name: document.getElementById('customer_name').value.trim(),
            customer_phone: document.getElementById('customer_phone').value.trim(),
            customer_email: document.getElementById('customer_email').value.trim(),
            customer_location: document.getElementById('customer_location').value.trim(),
            house_number: document.getElementById('house_number').value.trim(),
            note: document.getElementById('note').value.trim(),
            booking_date: state.date,
            time_slot: state.slot,
            payment_method: method,
            payment_status: method === 'paystack' ? 'completed' : 'pending',
            payment_reference: '',
            total: total(items),
            items: items,
            booking_items: items,
            company_id: TENANT_COMPANY_ID,
            outlet_id: TENANT_OUTLET_ID,
            is_sent_invoice: 1
        };
    }
    function setLoading(v) {
        const btn = document.getElementById('submit-booking');
        btn.disabled = v;
        btn.innerHTML = v ? '<span class="spinner-border spinner-border-sm me-1"></span>Processing...' : '<i class="bi bi-check2-circle"></i> Confirm Booking';
    }
    function submitServer(p) {
        setLoading(true);
        const fd = new FormData();
        Object.keys(p).forEach(function(k) { fd.append(k, (k === 'items' || k === 'booking_items') ? JSON.stringify(p[k]) : p[k]); });
        $.ajax({
            url: BASE_URL + 'Booking/addBooking',
            method: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            dataType: 'json',
            success: function(r) { status(r && r.success ? ('Booking created. Ref BK' + r.booking_id) : ((r && r.message) || 'Booking failed.'), r && r.success ? 'success' : 'error'); },
            error: function(x) { status((x.responseJSON && x.responseJSON.message) ? x.responseJSON.message : 'Booking failed.', 'error'); },
            complete: function() { setLoading(false); }
        });
    }
    function openPaystack(p) {
        if (!PAYSTACK_ENABLED || !PAYSTACK_KEY) { status('Paystack is not enabled for this tenant.', 'error'); return; }
        if (typeof PaystackPop === 'undefined') { status('Paystack failed to load.', 'error'); return; }
        PaystackPop.setup({
            key: PAYSTACK_KEY,
            email: p.customer_email,
            amount: Math.round(Number(p.total || 0) * 100),
            currency: PAYSTACK_CURRENCY,
            ref: 'BK' + Date.now(),
            callback: function(resp) {
                $.ajax({
                    url: BASE_URL + 'Booking/verifyPaystackPayment',
                    method: 'POST',
                    dataType: 'json',
                    data: { reference: resp.reference, company_id: TENANT_COMPANY_ID, outlet_id: TENANT_OUTLET_ID },
                    success: function(v) {
                        if (v && v.status === 'success' && v.verified) { p.payment_status = 'completed'; p.payment_reference = resp.reference; submitServer(p); }
                        else status((v && v.message) ? v.message : 'Paystack verification failed.', 'error');
                    },
                    error: function() { status('Unable to verify Paystack payment.', 'error'); }
                });
            },
            onClose: function() { status('Payment popup closed.', 'info'); }
        }).openIframe();
    }

    document.querySelectorAll('.svc-check').forEach(function(c) {
        c.addEventListener('change', function() {
            const q = document.querySelector('.svc-qty[data-id="' + c.dataset.id + '"]');
            if (q) { q.disabled = !c.checked; if (!c.checked) q.value = 1; }
            updateSummary();
        });
    });
    document.querySelectorAll('.svc-qty').forEach(function(q) { q.addEventListener('input', function() { if (parseInt(q.value || '0', 10) < 1) q.value = 1; updateSummary(); }); });
    document.getElementById('submit-booking').addEventListener('click', function() {
        status('', 'info');
        if (!valid()) return;
        const p = payload();
        if (p.payment_method === 'paystack') {
            if (typeof PaystackPop === 'undefined') {
                const s = document.createElement('script');
                s.src = 'https://js.paystack.co/v1/inline.js';
                s.onload = function() { openPaystack(p); };
                s.onerror = function() { status('Paystack script failed to load.', 'error'); };
                document.head.appendChild(s);
                return;
            }
            openPaystack(p);
            return;
        }
        submitServer(p);
    });

    const cal = new FullCalendar.Calendar(document.getElementById('booking-calendar'), {
        initialView: 'dayGridMonth',
        height: 380,
        headerToolbar: { left: 'prev,next', center: 'title', right: 'today' },
        dateClick: function(i) { setDate(i.dateStr); loadBooked(i.dateStr); }
    });
    cal.render();
    const today = new Date().toISOString().split('T')[0];
    setDate(today);
    loadBooked(today);
    updateSummary();
})();
</script>
</body>
</html>
