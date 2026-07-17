<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Super Admin Dashboard</title>
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/bootstrap/bootstrap.min.css">
    <style>
        body { background: linear-gradient(180deg, #f7f8fb 0%, #eef3ff 100%); }
        .nav-link.active { font-weight: 700; }
        .card { border: 0; box-shadow: 0 10px 28px rgba(0,0,0,.06); border-radius: 14px; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?php echo base_url('super-admin/dashboard'); ?>">SaaS Super Admin</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link active" href="<?php echo base_url('super-admin/dashboard'); ?>">Dashboard</a>
            <a class="nav-link" href="<?php echo base_url('super-admin/tenants'); ?>">Tenants</a>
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

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Billing Command Center</h4>
            <div class="text-muted">Gateway: <strong><?php echo escape_output($settings->gateway_name); ?></strong> | SMTP: <strong><?php echo escape_output($settings->smtp_status); ?></strong> | Reminder cadence: <strong><?php echo escape_output($settings->reminder_days); ?></strong></div>
        </div>
        <div>
            <a class="btn btn-outline-primary" href="<?php echo base_url('super-admin/reminders/run'); ?>">Run Reminders Now</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-2"><div class="card"><div class="card-body"><h6 class="text-muted">Tenants</h6><h3><?php echo (int)$stats['total_tenants']; ?></h3></div></div></div>
        <div class="col-md-2"><div class="card"><div class="card-body"><h6 class="text-muted">Due Soon</h6><h3><?php echo (int)$stats['due_soon']; ?></h3></div></div></div>
        <div class="col-md-2"><div class="card"><div class="card-body"><h6 class="text-muted">Expired</h6><h3><?php echo (int)$stats['expired']; ?></h3></div></div></div>
        <div class="col-md-2"><div class="card"><div class="card-body"><h6 class="text-muted">Pending</h6><h3><?php echo (int)$stats['pending_invoices']; ?></h3></div></div></div>
        <div class="col-md-2"><div class="card"><div class="card-body"><h6 class="text-muted">Reminders Today</h6><h3><?php echo (int)$stats['reminder_sent_today']; ?></h3></div></div></div>
        <div class="col-md-2"><div class="card"><div class="card-body"><h6 class="text-muted">Reminder Errors</h6><h3><?php echo (int)$stats['failed_reminders']; ?></h3></div></div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">Tenants Near Renewal (<?php echo (int)$settings->notice_days; ?> days)</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th>Tenant</th><th>Plan</th><th>Expiry</th><th>Days Left</th><th>Pending</th></tr></thead>
                            <tbody>
                            <?php foreach ($tenants as $tenant) { ?>
                                <?php
                                $days_left = 9999;
                                if ($tenant->expired_date) {
                                    $days_left = (int)floor((strtotime($tenant->expired_date) - strtotime(date('Y-m-d'))) / 86400);
                                }
                                if ($days_left > (int)$settings->notice_days) {
                                    continue;
                                }
                                ?>
                                <tr>
                                    <td><?php echo escape_output($tenant->business_name); ?></td>
                                    <td><?php echo escape_output($tenant->plan_name ?: 'N/A'); ?></td>
                                    <td><?php echo escape_output($tenant->expired_date ?: 'N/A'); ?></td>
                                    <td><?php echo $days_left; ?></td>
                                    <td><?php echo (int)$tenant->pending_invoices; ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Recent Invoices</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>#</th><th>Gateway</th><th>Amount</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($recent_invoices as $invoice) { ?>
                                <tr>
                                    <td><?php echo escape_output($invoice->invoice_no); ?><br><small class="text-muted"><?php echo escape_output($invoice->business_name); ?></small></td>
                                    <td><?php echo escape_output($invoice->gateway); ?></td>
                                    <td><?php echo number_format((float)$invoice->amount, 2); ?> <?php echo escape_output($invoice->currency); ?></td>
                                    <td><?php echo escape_output($invoice->status); ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Recent Reminder Logs</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead><tr><th>Sent At</th><th>Tenant</th><th>Invoice</th><th>Rule</th><th>Status</th><th>Response</th></tr></thead>
                    <tbody>
                    <?php foreach ($reminder_logs as $log) { ?>
                        <tr>
                            <td><?php echo escape_output($log->sent_at); ?></td>
                            <td><?php echo escape_output($log->business_name); ?></td>
                            <td><?php echo escape_output($log->invoice_no); ?></td>
                            <td><?php echo escape_output($log->reminder_key); ?></td>
                            <td><?php echo escape_output($log->status); ?></td>
                            <td><?php echo escape_output($log->response); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
