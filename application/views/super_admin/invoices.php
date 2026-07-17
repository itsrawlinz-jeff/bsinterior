<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Super Admin Invoices</title>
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
            <a class="nav-link" href="<?php echo base_url('super-admin/tenants'); ?>">Tenants</a>
            <a class="nav-link active" href="<?php echo base_url('super-admin/invoices'); ?>">Invoices</a>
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

    <div class="card mb-3">
        <div class="card-body">
            <form method="get" action="<?php echo base_url('super-admin/invoices'); ?>" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Filter Tenant</label>
                    <select name="company_id" class="form-select">
                        <option value="0">All Tenants</option>
                        <?php foreach ($tenants as $tenant) { ?>
                            <option value="<?php echo (int)$tenant->id; ?>" <?php echo (int)$selected_company_id === (int)$tenant->id ? 'selected' : ''; ?>><?php echo escape_output($tenant->business_name); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary">Filter</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">SaaS Billing Invoices</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-sm mb-0">
                    <thead>
                    <tr>
                        <th>Invoice No</th>
                        <th>Tenant</th>
                        <th>Issued</th>
                        <th>Due</th>
                        <th>Amount</th>
                        <th>Gateway</th>
                        <th>Status</th>
                        <th>Reference</th>
                        <th width="120">Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($invoices as $invoice) { ?>
                        <tr>
                            <td><?php echo escape_output($invoice->invoice_no); ?></td>
                            <td><?php echo escape_output($invoice->business_name); ?></td>
                            <td><?php echo escape_output($invoice->issued_date); ?></td>
                            <td><?php echo escape_output($invoice->due_date); ?></td>
                            <td><?php echo number_format((float)$invoice->amount, 2); ?> <?php echo escape_output($invoice->currency); ?></td>
                            <td><?php echo escape_output($invoice->gateway); ?></td>
                            <td><?php echo escape_output($invoice->status); ?></td>
                            <td><?php echo escape_output($invoice->gateway_reference); ?></td>
                            <td>
                                <?php if ($invoice->status !== 'Paid') { ?>
                                    <a class="btn btn-success btn-sm" href="<?php echo base_url('super-admin/invoices/mark-paid/' . (int)$invoice->id); ?>" onclick="return confirm('Mark this invoice as paid and extend subscription?');">Mark Paid</a>
                                <?php } ?>
                            </td>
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
