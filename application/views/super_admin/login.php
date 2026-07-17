<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Super Admin Login</title>
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/bootstrap/bootstrap.min.css">
    <style>
        body { background: #f4f6fb; }
        .card { border: 0; box-shadow: 0 14px 35px rgba(22, 34, 51, 0.08); }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card mt-5">
                <div class="card-body p-4">
                    <h4 class="mb-3">Super Admin SaaS Console</h4>
                    <p class="text-muted mb-4">Manage tenants, subscription invoices, trials, and billing automation.</p>

                    <?php if ($this->session->flashdata('exception_1')) { ?>
                        <div class="alert alert-danger"><?php echo escape_output($this->session->flashdata('exception_1')); ?></div>
                    <?php } ?>

                    <form method="post" action="<?php echo base_url('super-admin/login'); ?>">
                        <div class="mb-3">
                            <label class="form-label">Username / Email / Phone</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <button type="submit" name="submit" value="1" class="btn btn-primary w-100">Login</button>
                    </form>

                    <div class="text-muted small mt-3">This panel is isolated from tenant dashboard access.</div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
