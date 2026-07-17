<?php
$company_id = (int)$this->session->userdata('company_id');
$outlet_id = (int)$this->session->userdata('outlet_id');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
    <style>
        :root{--ink:#0f172a;--muted:#475569;--line:#dbe3ee;--bg:#f8fafc;--brand:#0ea5a3;--brand2:#0f766e;--chip:#eef2ff}
        body{margin:0;background:var(--bg);font-family:Manrope,Segoe UI,Tahoma,sans-serif;color:var(--ink)}
        .wrap{max-width:1480px;margin:0 auto;padding:20px 14px 28px}
        .head{background:#fff;border:1px solid var(--line);border-radius:14px;padding:16px;box-shadow:0 6px 14px rgba(15,23,42,.05);margin-bottom:12px}
        .head h1{font-size:1.45rem;margin:0;font-weight:800}.head p{margin:6px 0 0;color:var(--muted)}
        .kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:12px}
        .kpi{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px}.kpi .v{font-size:1.3rem;font-weight:800}.kpi .l{font-size:.82rem;color:var(--muted)}
        .layout{display:grid;grid-template-columns:1.7fr .9fr;gap:12px}
        .panel{background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px;box-shadow:0 5px 12px rgba(15,23,42,.04)}
        .title{font-size:1rem;font-weight:800;margin:0 0 10px}
        .filters{display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto auto;gap:8px;align-items:end}
        .form-control,.form-select{border-color:#d4ddec;border-radius:9px}
        .btn-main{background:var(--brand);border-color:var(--brand);color:#fff;border-radius:9px;font-weight:700}
        .btn-main:hover{background:var(--brand2);border-color:var(--brand2);color:#fff}
        .table-wrap{overflow:auto;max-height:620px}
        table{width:100%;border-collapse:collapse}
        th,td{padding:9px;border-bottom:1px solid #eef2f7;font-size:.86rem;vertical-align:top}
        th{position:sticky;top:0;background:#f8fafc;font-weight:800;z-index:1}
        .chip{display:inline-flex;padding:2px 8px;border-radius:999px;font-size:.74rem;background:var(--chip)}
        .chip.booked{background:#dcfce7;color:#166534}.chip.waiting{background:#fef9c3;color:#854d0e}.chip.completed{background:#dbeafe;color:#1d4ed8}.chip.cancelled{background:#fee2e2;color:#991b1b}
        .actions{display:flex;gap:6px}
        #booking-calendar{border:1px solid #e1e8f1;border-radius:10px;padding:8px;min-height:420px}
        .toast-area{min-height:22px;font-size:.88rem}
        @media (max-width:1200px){.layout{grid-template-columns:1fr}.kpis{grid-template-columns:repeat(2,1fr)}.filters{grid-template-columns:1fr 1fr}}
    </style>
</head>
<body>
<div class="wrap">
    <section class="head">
        <h1>Booking Management</h1>
        <p>Track appointments, update status, and manage customer bookings from one place.</p>
    </section>

    <section class="kpis">
        <div class="kpi"><div class="v" id="kpi-total">0</div><div class="l">Total Bookings</div></div>
        <div class="kpi"><div class="v" id="kpi-today">0</div><div class="l">Today</div></div>
        <div class="kpi"><div class="v" id="kpi-pending">0</div><div class="l">Pending Payments</div></div>
        <div class="kpi"><div class="v" id="kpi-completed">0</div><div class="l">Completed Bookings</div></div>
    </section>

    <section class="layout">
        <div class="panel">
            <h2 class="title">Bookings</h2>
            <div class="filters mb-2">
                <div>
                    <label class="form-label mb-1">Search</label>
                    <input type="text" id="f-search" class="form-control" placeholder="Name, phone, email, reference">
                </div>
                <div>
                    <label class="form-label mb-1">Status</label>
                    <select id="f-status" class="form-select">
                        <option value="">All</option><option>Booked</option><option>Waiting</option><option>Completed</option><option>Cancelled</option>
                    </select>
                </div>
                <div>
                    <label class="form-label mb-1">Payment</label>
                    <select id="f-paystatus" class="form-select">
                        <option value="">All</option><option value="pending">Pending</option><option value="completed">Completed</option><option value="failed">Failed</option><option value="cancelled">Cancelled</option>
                    </select>
                </div>
                <div><label class="form-label mb-1">From</label><input type="date" id="f-from" class="form-control"></div>
                <div><label class="form-label mb-1">To</label><input type="date" id="f-to" class="form-control"></div>
                <button id="btn-filter" class="btn btn-main">Apply</button>
                <button id="btn-reset" class="btn btn-outline-secondary">Reset</button>
            </div>
            <div id="table-msg" class="toast-area text-secondary"></div>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>#</th><th>Customer</th><th>Schedule</th><th>Services</th><th>Amount</th><th>Status</th><th>Payment</th><th>Actions</th>
                    </tr>
                    </thead>
                    <tbody id="rows"><tr><td colspan="8" class="text-center text-secondary">Loading...</td></tr></tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <h2 class="title">Calendar</h2>
            <div id="booking-calendar"></div>
        </div>
    </section>
</div>

<div class="modal fade" id="bookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="m-loading" class="text-secondary">Loading...</div>
                <div id="m-body" style="display:none">
                    <input type="hidden" id="m-id">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Customer</label><input id="m-customer" class="form-control" disabled></div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input id="m-phone" class="form-control" disabled></div>
                        <div class="col-md-6"><label class="form-label">Status</label><select id="m-status" class="form-select"><option>Booked</option><option>Waiting</option><option>Completed</option><option>Cancelled</option></select></div>
                        <div class="col-md-6"><label class="form-label">Payment Status</label><select id="m-paystatus" class="form-select"><option value="pending">Pending</option><option value="completed">Completed</option><option value="failed">Failed</option><option value="cancelled">Cancelled</option></select></div>
                        <div class="col-md-12"><label class="form-label">Note</label><textarea id="m-note" class="form-control" rows="2"></textarea></div>
                        <div class="col-md-12">
                            <label class="form-label">Items</label>
                            <div id="m-items" class="small text-secondary"></div>
                        </div>
                    </div>
                    <div id="m-msg" class="small mt-2"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button id="m-save" class="btn btn-main">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
(function() {
    const BASE_URL = "<?php echo base_url(); ?>";
    const COMPANY_ID = <?php echo $company_id > 0 ? $company_id : 1; ?>;
    const OUTLET_ID = <?php echo $outlet_id > 0 ? $outlet_id : 0; ?>;
    let calendarRef = null;

    function chip(value) {
        const v = (value || '').toString().toLowerCase();
        return '<span class="chip ' + v + '">' + (value || '-') + '</span>';
    }
    function msg(text, isError) {
        const t = document.getElementById('table-msg');
        t.className = 'toast-area ' + (isError ? 'text-danger' : 'text-secondary');
        t.textContent = text || '';
    }
    function filters() {
        return {
            search: document.getElementById('f-search').value.trim(),
            status: document.getElementById('f-status').value,
            payment_status: document.getElementById('f-paystatus').value,
            date_from: document.getElementById('f-from').value,
            date_to: document.getElementById('f-to').value
        };
    }
    function updateKpi(rows) {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('kpi-total').textContent = rows.length;
        document.getElementById('kpi-today').textContent = rows.filter(r => (r.start_date || '').slice(0,10) === today).length;
        document.getElementById('kpi-pending').textContent = rows.filter(r => (r.payment_status || '').toLowerCase() === 'pending').length;
        document.getElementById('kpi-completed').textContent = rows.filter(r => (r.status || '').toLowerCase() === 'completed').length;
    }
    function renderRows(rows) {
        const body = document.getElementById('rows');
        if (!rows.length) {
            body.innerHTML = '<tr><td colspan="8" class="text-center text-secondary py-4">No bookings found.</td></tr>';
            updateKpi([]);
            return;
        }
        body.innerHTML = rows.map(r => (
            '<tr>' +
                '<td>#' + r.id + '</td>' +
                '<td><strong>' + (r.customer_name || '-') + '</strong><br><small>' + (r.customer_phone || '-') + '</small></td>' +
                '<td>' + ((r.start_date || '').replace('T',' ').substring(0,16) || '-') + '<br><small>' + (r.time_slot || '-') + '</small></td>' +
                '<td><small>' + (r.items_summary || '-') + '</small></td>' +
                '<td>KES ' + Number(r.total_amount || 0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}) + '</td>' +
                '<td>' + chip(r.status) + '</td>' +
                '<td>' + chip(r.payment_status) + '</td>' +
                '<td><div class="actions">' +
                    '<button class="btn btn-sm btn-outline-primary act-view" data-id="' + r.id + '"><i class="bi bi-eye"></i></button>' +
                    '<button class="btn btn-sm btn-outline-danger act-del" data-id="' + r.id + '"><i class="bi bi-trash"></i></button>' +
                '</div></td>' +
            '</tr>'
        )).join('');
        updateKpi(rows);
    }
    function loadList() {
        msg('Loading bookings...');
        $.ajax({
            url: BASE_URL + 'Booking/adminBookingList',
            method: 'GET',
            dataType: 'json',
            data: filters(),
            success: function(resp) {
                if (resp && resp.status === 'success' && Array.isArray(resp.rows)) {
                    renderRows(resp.rows);
                    msg('Loaded ' + resp.rows.length + ' booking(s).');
                } else {
                    renderRows([]);
                    msg('Failed to load bookings.', true);
                }
            },
            error: function() {
                renderRows([]);
                msg('Failed to load bookings.', true);
            }
        });
    }
    function refreshCalendar() {
        if (calendarRef) {
            calendarRef.refetchEvents();
        }
    }
    function openBookingModal(id) {
        const modal = new bootstrap.Modal(document.getElementById('bookingModal'));
        document.getElementById('m-loading').style.display = 'block';
        document.getElementById('m-body').style.display = 'none';
        document.getElementById('m-msg').textContent = '';
        modal.show();
        $.ajax({
            url: BASE_URL + 'Booking/adminBookingDetails',
            method: 'POST',
            dataType: 'json',
            data: { booking_id: id },
            success: function(resp) {
                if (!(resp && resp.status === 'success' && resp.booking)) {
                    document.getElementById('m-loading').textContent = 'Booking not found.';
                    return;
                }
                const b = resp.booking;
                const items = Array.isArray(resp.items) ? resp.items : [];
                document.getElementById('m-id').value = b.id;
                document.getElementById('m-customer').value = b.customer_name || '';
                document.getElementById('m-phone').value = b.customer_phone || '';
                document.getElementById('m-status').value = b.status || 'Booked';
                document.getElementById('m-paystatus').value = (b.payment_status || 'pending').toLowerCase();
                document.getElementById('m-note').value = b.note || '';
                document.getElementById('m-items').innerHTML = items.length ? items.map(i => (i.item_name || 'Item') + ' x' + (i.quantity || 1) + ' - KES ' + Number(i.price || 0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2})).join('<br>') : 'No items';
                document.getElementById('m-loading').style.display = 'none';
                document.getElementById('m-body').style.display = 'block';
            },
            error: function() {
                document.getElementById('m-loading').textContent = 'Unable to load booking.';
            }
        });
    }
    function saveModal() {
        const id = document.getElementById('m-id').value;
        const msgEl = document.getElementById('m-msg');
        msgEl.className = 'small mt-2 text-secondary';
        msgEl.textContent = 'Saving...';
        $.ajax({
            url: BASE_URL + 'Booking/adminUpdateBooking',
            method: 'POST',
            dataType: 'json',
            data: {
                booking_id: id,
                status: document.getElementById('m-status').value,
                payment_status: document.getElementById('m-paystatus').value,
                note: document.getElementById('m-note').value
            },
            success: function(resp) {
                if (resp && resp.status === 'success') {
                    msgEl.className = 'small mt-2 text-success';
                    msgEl.textContent = resp.message || 'Saved.';
                    loadList();
                    refreshCalendar();
                } else {
                    msgEl.className = 'small mt-2 text-danger';
                    msgEl.textContent = (resp && resp.message) ? resp.message : 'Save failed.';
                }
            },
            error: function() {
                msgEl.className = 'small mt-2 text-danger';
                msgEl.textContent = 'Save failed.';
            }
        });
    }
    function deleteBooking(id) {
        if (!confirm('Delete this booking?')) return;
        $.ajax({
            url: BASE_URL + 'Booking/deleteBooking',
            method: 'POST',
            dataType: 'json',
            data: { book_id: id },
            success: function(resp) {
                if (resp && resp.status === 'success') {
                    loadList();
                    refreshCalendar();
                } else {
                    msg('Delete failed.', true);
                }
            },
            error: function() { msg('Delete failed.', true); }
        });
    }
    function initCalendar() {
        calendarRef = new FullCalendar.Calendar(document.getElementById('booking-calendar'), {
            initialView: 'dayGridMonth',
            height: 470,
            headerToolbar: { left: 'prev,next', center: 'title', right: 'today' },
            events: function(info, success, failure) {
                $.ajax({
                    url: BASE_URL + 'Booking/bookingData',
                    method: 'GET',
                    dataType: 'json',
                    data: { company_id: COMPANY_ID, outlet_id: OUTLET_ID },
                    success: function(resp) { success(resp && resp.status === 'success' ? (resp.message || []) : []); },
                    error: function() { failure(); }
                });
            }
        });
        calendarRef.render();
    }

    document.getElementById('btn-filter').addEventListener('click', loadList);
    document.getElementById('btn-reset').addEventListener('click', function() {
        ['f-search','f-status','f-paystatus','f-from','f-to'].forEach(id => document.getElementById(id).value = '');
        loadList();
    });
    document.getElementById('rows').addEventListener('click', function(e) {
        const viewBtn = e.target.closest('.act-view');
        const delBtn = e.target.closest('.act-del');
        if (viewBtn) openBookingModal(viewBtn.dataset.id);
        if (delBtn) deleteBooking(delBtn.dataset.id);
    });
    document.getElementById('m-save').addEventListener('click', saveModal);

    initCalendar();
    loadList();
})();
</script>
</body>
</html>
