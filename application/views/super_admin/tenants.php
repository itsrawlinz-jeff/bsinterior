<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Super Admin Tenants</title>
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/bootstrap/bootstrap.min.css">
    <style>
        body { background: #f7f8fb; }
        .nav-link.active { font-weight: 600; }
        .card { border: 0; box-shadow: 0 10px 28px rgba(0, 0, 0, 0.06); }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo base_url('super-admin/dashboard'); ?>">SaaS Super Admin</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="<?php echo base_url('super-admin/dashboard'); ?>">Dashboard</a>
            <a class="nav-link active" href="<?php echo base_url('super-admin/tenants'); ?>">Tenants</a>
            <a class="nav-link" href="<?php echo base_url('super-admin/invoices'); ?>">Invoices</a>
            <a class="nav-link" href="<?php echo base_url('super-admin/plans'); ?>">Plans</a>
            <a class="nav-link" href="<?php echo base_url('super-admin/settings'); ?>">Settings</a>
            <a class="nav-link" href="<?php echo base_url('super-admin/logout'); ?>">Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4">
    <?php if ($this->session->flashdata('exception')) { ?>
        <div class="alert alert-success"><?php echo escape_output($this->session->flashdata('exception')); ?></div>
    <?php } ?>
    <?php if ($this->session->flashdata('exception_1')) { ?>
        <div class="alert alert-danger"><?php echo escape_output($this->session->flashdata('exception_1')); ?></div>
    <?php } ?>

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Tenant Billing Details</div>
                <div class="card-body">
                    <form method="post" action="<?php echo base_url('super-admin/tenants/billing'); ?>" class="row g-2">
                        <div class="col-md-12">
                            <label class="form-label">Tenant</label>
                            <select class="form-select form-select-sm" name="company_id" id="billing_tenant_select" required>
                                <option value="">Select tenant</option>
                                <?php foreach ($tenants as $tenant) { ?>
                                    <option value="<?php echo (int)$tenant->id; ?>"><?php echo escape_output($tenant->business_name); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Billing Company Name</label>
                            <input type="text" class="form-control form-control-sm" name="billing_company_name" id="billing_company_name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Billing Contact Name</label>
                            <input type="text" class="form-control form-control-sm" name="billing_contact_name" id="billing_contact_name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Billing Email</label>
                            <input type="email" class="form-control form-control-sm" name="billing_email" id="billing_email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Billing Phone</label>
                            <input type="text" class="form-control form-control-sm" name="billing_phone" id="billing_phone" placeholder="2547XXXXXXXX">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Billing SMS Phone</label>
                            <input type="text" class="form-control form-control-sm" name="billing_sms_phone" id="billing_sms_phone" placeholder="2547XXXXXXXX">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tax / PIN</label>
                            <input type="text" class="form-control form-control-sm" name="tax_number" id="tax_number">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Billing Address</label>
                            <input type="text" class="form-control form-control-sm" name="billing_address" id="billing_address">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Invoice Note</label>
                            <input type="text" class="form-control form-control-sm" name="invoice_note" id="invoice_note" placeholder="Shown in generated invoice description">
                        </div>
                        <div class="col-md-12">
                            <button class="btn btn-primary btn-sm w-100" type="submit">Save Billing Details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Onfon Bulk SMS</div>
                <div class="card-body">
                    <form method="post" action="<?php echo base_url('super-admin/sms/bulk'); ?>" class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label">Target Group</label>
                            <select class="form-select form-select-sm" name="sms_target" id="sms_target">
                                <option value="due_soon">Tenants Due Soon</option>
                                <option value="overdue">Overdue Tenants</option>
                                <option value="all">All Tenants</option>
                                <option value="selected">Selected Tenants</option>
                                <option value="custom">Custom Numbers</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Reminder Window</label>
                            <input type="text" class="form-control form-control-sm" value="<?php echo (int)$settings->notice_days; ?> days" readonly>
                        </div>

                        <div class="col-md-12" id="selected_tenants_wrap" style="display:none;">
                            <label class="form-label">Select Tenants</label>
                            <div class="border rounded p-2" style="max-height:140px; overflow:auto;">
                                <?php foreach ($tenants as $tenant) { ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="selected_company_ids[]" value="<?php echo (int)$tenant->id; ?>" id="sms_tenant_<?php echo (int)$tenant->id; ?>">
                                        <label class="form-check-label" for="sms_tenant_<?php echo (int)$tenant->id; ?>">
                                            <?php echo escape_output($tenant->business_name); ?>
                                        </label>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="col-md-12" id="custom_numbers_wrap" style="display:none;">
                            <label class="form-label">Custom Numbers</label>
                            <textarea class="form-control form-control-sm" name="custom_numbers" rows="2" placeholder="2547XXXXXXXX,2547YYYYYYYY"></textarea>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Message Template</label>
                            <textarea class="form-control form-control-sm" name="sms_message" rows="4">Dear {business_name}, your invoice {invoice_no} of {currency} {amount} is due on {due_date}. Please clear payment. Thank you.</textarea>
                            <small class="text-muted">Placeholders: {business_name}, {contact_name}, {invoice_no}, {amount}, {currency}, {due_date}, {days_left}</small>
                        </div>
                        <div class="col-md-12">
                            <button class="btn btn-dark btn-sm w-100" type="submit">Send Bulk SMS</button>
                        </div>
                    </form>

                    <?php if ($this->session->flashdata('sa_bulk_sms_summary')) { ?>
                        <div class="mt-2">
                            <small class="text-muted d-block mb-1">Bulk SMS Summary</small>
                            <pre class="border rounded p-2 mb-0" style="max-height:180px;overflow:auto;background:#f8fafc;"><?php echo escape_output($this->session->flashdata('sa_bulk_sms_summary')); ?></pre>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Create Tenant Admin</div>
                <div class="card-body">
                    <form method="post" action="<?php echo base_url('super-admin/tenants/admin/create'); ?>" class="row g-2">
                        <div class="col-md-12">
                            <label class="form-label">Tenant</label>
                            <select class="form-select form-select-sm" name="company_id" required>
                                <option value="">Select tenant</option>
                                <?php foreach ($tenants as $tenant) { ?>
                                    <option value="<?php echo (int)$tenant->id; ?>"><?php echo escape_output($tenant->business_name); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control form-control-sm" name="full_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control form-control-sm" name="phone" placeholder="2547XXXXXXXX" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control form-control-sm" name="email_address" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control form-control-sm" name="password" minlength="6" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" class="form-control form-control-sm" name="confirm_password" minlength="6" required>
                        </div>
                        <div class="col-md-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="notify_user" value="1" id="notify_tenant_admin" checked>
                                <label class="form-check-label" for="notify_tenant_admin">Send welcome email and SMS (if configured)</label>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <button class="btn btn-success btn-sm w-100" type="submit">Create Tenant Admin</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Tenant Subscription Management</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead>
                    <tr>
                        <th>Tenant</th>
                        <th>Plan</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th>Users/Outlets</th>
                        <th>Pending Invoices</th>
                        <th width="420">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tenants as $tenant) { ?>
                        <?php $days_left = $tenant->expired_date ? (int)floor((strtotime($tenant->expired_date) - strtotime(date('Y-m-d'))) / 86400) : null; ?>
                        <tr>
                            <td>
                                <strong><?php echo escape_output($tenant->business_name); ?></strong><br>
                                <small><?php echo escape_output($tenant->email); ?> | <?php echo escape_output($tenant->phone); ?></small><br>
                                <small class="text-muted">Billing: <?php echo escape_output($tenant->billing_email ?: '-'); ?> | <?php echo escape_output($tenant->billing_sms_phone ?: ($tenant->billing_phone ?: '-')); ?></small>
                            </td>
                            <td><?php echo escape_output($tenant->plan_name ?: 'N/A'); ?></td>
                            <td><?php echo escape_output($tenant->expired_date ?: 'N/A'); ?><br><small>Days left: <?php echo $days_left === null ? 'N/A' : $days_left; ?></small></td>
                            <td><?php echo escape_output($tenant->is_active); ?> / <?php echo escape_output($tenant->payment_clear); ?></td>
                            <td><?php echo (int)$tenant->total_users; ?> / <?php echo (int)$tenant->total_outlets; ?></td>
                            <td><?php echo (int)$tenant->pending_invoices; ?></td>
                            <td>
                                <form method="post" action="<?php echo base_url('super-admin/tenants/invoice/' . (int)$tenant->id); ?>" class="row g-1 mb-2">
                                    <div class="col-3"><input type="number" step="0.01" min="0" class="form-control form-control-sm" name="amount" placeholder="Amount"></div>
                                    <div class="col-3"><input type="date" class="form-control form-control-sm" name="due_date" value="<?php echo escape_output($tenant->expired_date ?: date('Y-m-d')); ?>"></div>
                                    <div class="col-2">
                                        <select name="billing_cycle" class="form-select form-select-sm">
                                            <option value="monthly">Monthly</option>
                                            <option value="yearly">Yearly</option>
                                        </select>
                                    </div>
                                    <div class="col-2"><input type="number" min="1" class="form-control form-control-sm" name="cycle_days" placeholder="Days"></div>
                                    <div class="col-2">
                                        <select name="gateway" class="form-select form-select-sm">
                                            <option value="Paystack" <?php echo (isset($settings->gateway_name) && $settings->gateway_name === 'Paystack') ? 'selected' : ''; ?>>Paystack</option>
                                            <option value="IntaSend" <?php echo (isset($settings->gateway_name) && $settings->gateway_name === 'IntaSend') ? 'selected' : ''; ?>>IntaSend</option>
                                        </select>
                                    </div>
                                    <div class="col-12 mt-1"><button class="btn btn-primary btn-sm w-100" type="submit">Create Invoice</button></div>
                                </form>

                                <form method="post" action="<?php echo base_url('super-admin/tenants/trial/' . (int)$tenant->id); ?>" class="row g-1">
                                    <div class="col-4">
                                        <select name="plan_id" class="form-select form-select-sm">
                                            <option value="0">Keep Plan</option>
                                            <?php foreach ($plans as $plan) { ?>
                                                <option value="<?php echo (int)$plan->id; ?>"><?php echo escape_output($plan->plan_name); ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-4"><input type="number" min="1" name="trial_days" class="form-control form-control-sm" placeholder="Trial days" value="14"></div>
                                    <div class="col-4"><button class="btn btn-success btn-sm w-100" type="submit">Apply Trial</button></div>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php
$tenant_billing_map = [];
foreach ($tenants as $tenant) {
    $tenant_billing_map[(int)$tenant->id] = [
        'billing_company_name' => (string)($tenant->billing_company_name ?: $tenant->business_name),
        'billing_contact_name' => (string)($tenant->billing_contact_name ?: ''),
        'billing_email' => (string)($tenant->billing_email ?: $tenant->email),
        'billing_phone' => (string)($tenant->billing_phone ?: $tenant->phone),
        'billing_sms_phone' => (string)($tenant->billing_sms_phone ?: ''),
        'billing_address' => (string)($tenant->billing_address ?: ''),
        'tax_number' => (string)($tenant->tax_number ?: ''),
        'invoice_note' => (string)($tenant->invoice_note ?: '')
    ];
}
?>
<script>
    (function () {
        var map = <?php echo json_encode($tenant_billing_map); ?>;
        var select = document.getElementById('billing_tenant_select');
        var fields = {
            billing_company_name: document.getElementById('billing_company_name'),
            billing_contact_name: document.getElementById('billing_contact_name'),
            billing_email: document.getElementById('billing_email'),
            billing_phone: document.getElementById('billing_phone'),
            billing_sms_phone: document.getElementById('billing_sms_phone'),
            billing_address: document.getElementById('billing_address'),
            tax_number: document.getElementById('tax_number'),
            invoice_note: document.getElementById('invoice_note')
        };
        if (select) {
            select.addEventListener('change', function () {
                var row = map[this.value] || {};
                Object.keys(fields).forEach(function (k) {
                    if (fields[k]) {
                        fields[k].value = row[k] || '';
                    }
                });
            });
        }

        var target = document.getElementById('sms_target');
        var selectedWrap = document.getElementById('selected_tenants_wrap');
        var customWrap = document.getElementById('custom_numbers_wrap');
        var toggle = function () {
            var val = target ? target.value : '';
            if (selectedWrap) {
                selectedWrap.style.display = val === 'selected' ? 'block' : 'none';
            }
            if (customWrap) {
                customWrap.style.display = val === 'custom' ? 'block' : 'none';
            }
        };
        if (target) {
            target.addEventListener('change', toggle);
            toggle();
        }
    })();
</script>
</body>
</html>
