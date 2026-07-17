<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Super Admin Plans</title>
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
            <a class="nav-link" href="<?php echo base_url('super-admin/invoices'); ?>">Invoices</a>
            <a class="nav-link active" href="<?php echo base_url('super-admin/plans'); ?>">Plans</a>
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

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Create / Update Plan</div>
                <div class="card-body">
                    <form method="post" action="<?php echo base_url('super-admin/plans'); ?>">
                        <div class="mb-2">
                            <label class="form-label">Existing Plan (optional)</label>
                            <select class="form-select" name="plan_id">
                                <option value="0">Create New</option>
                                <?php foreach ($plans as $plan) { ?>
                                    <option value="<?php echo (int)$plan->id; ?>"><?php echo escape_output($plan->plan_name); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label">Plan Name</label><input class="form-control" name="plan_name" required></div>
                        <div class="mb-2"><label class="form-label">Plan Cost</label><input type="number" step="0.01" min="0" class="form-control" name="plan_cost" required></div>
                        <div class="mb-2">
                            <label class="form-label">Free Trial Status</label>
                            <select name="free_trial_status" class="form-select">
                                <option value="Free">Free</option>
                                <option value="Paid">Paid</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Price Interval</label>
                            <select name="price_interval" class="form-select">
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly</option>
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label">Trial Days</label><input type="number" min="0" class="form-control" name="trail_days" value="14"></div>
                        <div class="mb-2"><label class="form-label">Max Users</label><input class="form-control" name="number_of_maximum_users" value="5"></div>
                        <div class="mb-2"><label class="form-label">Max Outlets</label><input class="form-control" name="number_of_maximum_outlets" value="1"></div>
                        <div class="mb-2"><label class="form-label">Max Invoices</label><input class="form-control" name="number_of_maximum_invoices" value="1000"></div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
                        <button class="btn btn-primary" type="submit" name="submit_plan" value="1">Save Plan</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">Current Plans</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-striped mb-0">
                            <thead><tr><th>ID</th><th>Name</th><th>Cost</th><th>Interval</th><th>Trial</th><th>Users</th><th>Outlets</th><th>Invoices</th></tr></thead>
                            <tbody>
                            <?php foreach ($plans as $plan) { ?>
                                <tr>
                                    <td><?php echo (int)$plan->id; ?></td>
                                    <td><?php echo escape_output($plan->plan_name); ?></td>
                                    <td><?php echo number_format((float)$plan->plan_cost, 2); ?></td>
                                    <td><?php echo escape_output($plan->price_interval); ?></td>
                                    <td><?php echo escape_output($plan->trail_days); ?> days (<?php echo escape_output($plan->free_trial_status); ?>)</td>
                                    <td><?php echo escape_output($plan->number_of_maximum_users); ?></td>
                                    <td><?php echo escape_output($plan->number_of_maximum_outlets); ?></td>
                                    <td><?php echo escape_output($plan->number_of_maximum_invoices); ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
