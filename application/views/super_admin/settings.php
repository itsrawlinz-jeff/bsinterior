<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Super Admin Settings</title>
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/bootstrap/bootstrap.min.css">
    <style>
        body { background: linear-gradient(180deg, #f7f8fb 0%, #eef3ff 100%); }
        .nav-link.active { font-weight: 700; }
        .card { border: 0; box-shadow: 0 10px 28px rgba(0,0,0,.06); border-radius: 14px; }
        .section-title { font-size: 14px; text-transform: uppercase; letter-spacing: .05em; color: #64748b; }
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
            <a class="nav-link" href="<?php echo base_url('super-admin/plans'); ?>">Plans</a>
            <a class="nav-link active" href="<?php echo base_url('super-admin/settings'); ?>">Settings</a>
            <a class="nav-link" href="<?php echo base_url('super-admin/logout'); ?>">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if ($this->session->flashdata('exception')) { ?>
        <div class="alert alert-success"><?php echo escape_output($this->session->flashdata('exception')); ?></div>
    <?php } ?>
    <?php if ($this->session->flashdata('exception_1')) { ?>
        <div class="alert alert-danger"><?php echo escape_output($this->session->flashdata('exception_1')); ?></div>
    <?php } ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Gateway, SMTP, and Billing Automation</h4>
            <div class="text-muted">Configure Paystack / IntaSend, SMTP reminders, and subscription automation rules.</div>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo base_url('super-admin/reminders/run'); ?>" class="btn btn-outline-primary">Run Reminders Now</a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="post" action="<?php echo base_url('super-admin/settings'); ?>">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Global Gateway</label>
                        <select name="gateway_name" class="form-select">
                            <option value="Paystack" <?php echo $settings->gateway_name === 'Paystack' ? 'selected' : ''; ?>>Paystack</option>
                            <option value="IntaSend" <?php echo $settings->gateway_name === 'IntaSend' ? 'selected' : ''; ?>>IntaSend</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Gateway Status</label>
                        <select name="status" class="form-select">
                            <option value="Enable" <?php echo $settings->status === 'Enable' ? 'selected' : ''; ?>>Enable</option>
                            <option value="Disable" <?php echo $settings->status === 'Disable' ? 'selected' : ''; ?>>Disable</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Default Currency</label>
                        <input type="text" name="currency" class="form-control" value="<?php echo escape_output($settings->currency ?: 'KES'); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Last Reminder Run</label>
                        <input type="text" class="form-control" value="<?php echo escape_output($settings->last_reminder_run_at ?: 'Never'); ?>" readonly>
                    </div>

                    <div class="col-12"><div class="section-title mt-2">Paystack</div><hr class="mt-1"></div>
                    <div class="col-md-3">
                        <label class="form-label">Paystack Status</label>
                        <select name="paystack_status" class="form-select">
                            <option value="Enable" <?php echo $settings->paystack_status === 'Enable' ? 'selected' : ''; ?>>Enable</option>
                            <option value="Disable" <?php echo $settings->paystack_status === 'Disable' ? 'selected' : ''; ?>>Disable</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Paystack Public Key</label>
                        <input type="text" name="paystack_public_key" class="form-control" value="<?php echo escape_output($settings->paystack_public_key); ?>">
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Paystack Secret Key</label>
                        <input type="text" name="paystack_secret_key" class="form-control" value="<?php echo escape_output($settings->paystack_secret_key); ?>">
                    </div>

                    <div class="col-12"><div class="section-title mt-2">IntaSend</div><hr class="mt-1"></div>
                    <div class="col-md-3">
                        <label class="form-label">IntaSend Status</label>
                        <select name="intasend_status" class="form-select">
                            <option value="Enable" <?php echo $settings->intasend_status === 'Enable' ? 'selected' : ''; ?>>Enable</option>
                            <option value="Disable" <?php echo $settings->intasend_status === 'Disable' ? 'selected' : ''; ?>>Disable</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Test Mode</label>
                        <select name="intasend_test_mode" class="form-select">
                            <option value="1" <?php echo (int)$settings->intasend_test_mode === 1 ? 'selected' : ''; ?>>Yes</option>
                            <option value="0" <?php echo (int)$settings->intasend_test_mode === 0 ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">IntaSend Base URL</label>
                        <input type="text" name="intasend_base_url" class="form-control" value="<?php echo escape_output($settings->intasend_base_url ?: 'https://api.intasend.com'); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">IntaSend Publishable API Key</label>
                        <input type="text" name="intasend_publishable_key" class="form-control" value="<?php echo escape_output($settings->intasend_publishable_key); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">IntaSend Secret API Key</label>
                        <input type="text" name="intasend_secret_key" class="form-control" value="<?php echo escape_output($settings->intasend_secret_key); ?>">
                    </div>

                    <div class="col-12"><div class="section-title mt-2">SMTP (Automated Reminder Email)</div><hr class="mt-1"></div>
                    <div class="col-md-3">
                        <label class="form-label">SMTP Status</label>
                        <select name="smtp_status" class="form-select">
                            <option value="Enable" <?php echo $settings->smtp_status === 'Enable' ? 'selected' : ''; ?>>Enable</option>
                            <option value="Disable" <?php echo $settings->smtp_status === 'Disable' ? 'selected' : ''; ?>>Disable</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SMTP Host</label>
                        <input type="text" name="smtp_host" class="form-control" value="<?php echo escape_output($settings->smtp_host); ?>" placeholder="smtp.gmail.com">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Port</label>
                        <input type="number" name="smtp_port" class="form-control" value="<?php echo (int)$settings->smtp_port; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Encryption</label>
                        <select name="smtp_encryption" class="form-select">
                            <option value="tls" <?php echo strtolower((string)$settings->smtp_encryption) === 'tls' ? 'selected' : ''; ?>>TLS</option>
                            <option value="ssl" <?php echo strtolower((string)$settings->smtp_encryption) === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                            <option value="none" <?php echo strtolower((string)$settings->smtp_encryption) === 'none' ? 'selected' : ''; ?>>None</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SMTP Username</label>
                        <input type="text" name="smtp_username" class="form-control" value="<?php echo escape_output($settings->smtp_username); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SMTP Password</label>
                        <input type="text" name="smtp_password" class="form-control" value="<?php echo escape_output($settings->smtp_password); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">From Email</label>
                        <input type="email" name="smtp_from_email" class="form-control" value="<?php echo escape_output($settings->smtp_from_email); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">From Name</label>
                        <input type="text" name="smtp_from_name" class="form-control" value="<?php echo escape_output($settings->smtp_from_name); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Reminder Day Rules</label>
                        <input type="text" name="reminder_days" class="form-control" value="<?php echo escape_output($settings->reminder_days ?: '14,7,3,1,0'); ?>" placeholder="14,7,3,1,0,-1">
                        <small class="text-muted">Comma-separated. Use negative values for overdue reminders (e.g., -1).</small>
                    </div>

                    <div class="col-12"><div class="section-title mt-2">SMS (Onfon)</div><hr class="mt-1"></div>
                    <div class="col-md-3">
                        <label class="form-label">SMS Status</label>
                        <select name="sms_status" class="form-select">
                            <option value="Enable" <?php echo strtolower((string)$settings->sms_status) === 'enable' ? 'selected' : ''; ?>>Enable</option>
                            <option value="Disable" <?php echo strtolower((string)$settings->sms_status) !== 'enable' ? 'selected' : ''; ?>>Disable</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Provider</label>
                        <input type="text" name="sms_provider" class="form-control" value="<?php echo escape_output($settings->sms_provider ?: 'Onfon'); ?>" placeholder="Onfon">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Onfon Client ID</label>
                        <input type="text" name="sms_onfon_client_id" class="form-control" value="<?php echo escape_output($settings->sms_onfon_client_id ?? ''); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Onfon Sender ID</label>
                        <input type="text" name="sms_onfon_sender_id" class="form-control" value="<?php echo escape_output($settings->sms_onfon_sender_id ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Onfon API Key</label>
                        <input type="text" name="sms_onfon_api_key" class="form-control" value="<?php echo escape_output($settings->sms_onfon_api_key ?? ''); ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Onfon Access Key</label>
                        <input type="text" name="sms_onfon_access_key" class="form-control" value="<?php echo escape_output($settings->sms_onfon_access_key ?? ''); ?>">
                    </div>

                    <div class="col-12"><div class="section-title mt-2">Subscription Automation</div><hr class="mt-1"></div>
                    <div class="col-md-3">
                        <label class="form-label">Due Notice Days</label>
                        <input type="number" min="1" name="notice_days" class="form-control" value="<?php echo (int)$settings->notice_days; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Auto Invoice Days Before Due</label>
                        <input type="number" min="1" name="auto_invoice_days" class="form-control" value="<?php echo (int)$settings->auto_invoice_days; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Grace Days</label>
                        <input type="number" min="0" name="grace_days" class="form-control" value="<?php echo (int)$settings->grace_days; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Default Trial Days</label>
                        <input type="number" min="1" name="trial_default_days" class="form-control" value="<?php echo (int)$settings->trial_default_days; ?>">
                    </div>
                </div>

                <button type="submit" name="submit" value="1" class="btn btn-primary mt-3">Save Settings</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-4">
                    <h6 class="mb-2">SMTP Test</h6>
                    <form method="post" action="<?php echo base_url('super-admin/settings/test-email'); ?>" class="row g-2 align-items-end">
                        <div class="col-12">
                            <label class="form-label">Test Email Address</label>
                            <input type="email" class="form-control" name="test_email" placeholder="name@example.com">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-outline-primary w-100" type="submit">Send Test Email</button>
                        </div>
                    </form>
                </div>
                <div class="col-md-4">
                    <h6 class="mb-2">IntaSend Test</h6>
                    <form method="post" action="<?php echo base_url('super-admin/settings/test-intasend'); ?>" class="row g-2 align-items-end">
                        <div class="col-12">
                            <label class="form-label">Test Email</label>
                            <input type="email" class="form-control" name="test_intasend_email" placeholder="name@example.com">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Amount</label>
                            <input type="number" class="form-control" name="test_intasend_amount" min="1" step="0.01" value="100">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Currency</label>
                            <input type="text" class="form-control" name="test_intasend_currency" value="<?php echo escape_output($settings->currency ?: 'KES'); ?>">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-outline-success w-100" type="submit">Run IntaSend Test</button>
                        </div>
                    </form>
                    <?php if ($this->session->flashdata('sa_intasend_test_response')) { ?>
                        <div class="mt-2">
                            <small class="text-muted d-block mb-1">IntaSend Response</small>
                            <pre class="border rounded p-2 mb-0" style="max-height:160px;overflow:auto;background:#f8fafc;"><?php echo escape_output($this->session->flashdata('sa_intasend_test_response')); ?></pre>
                        </div>
                    <?php } ?>
                </div>
                <div class="col-md-4">
                    <h6 class="mb-2">Onfon SMS Test</h6>
                    <form method="post" action="<?php echo base_url('super-admin/settings/test-sms'); ?>" class="row g-2 align-items-end">
                        <div class="col-12">
                            <label class="form-label">Phone (2547XXXXXXXX)</label>
                            <input type="text" class="form-control" name="test_sms_phone" placeholder="2547XXXXXXXX">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="test_sms_message" rows="3">This is a test SMS from super admin billing integration.</textarea>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-outline-dark w-100" type="submit">Send Test SMS</button>
                        </div>
                    </form>
                    <?php if ($this->session->flashdata('sa_sms_test_response')) { ?>
                        <div class="mt-2">
                            <small class="text-muted d-block mb-1">SMS Provider Response</small>
                            <pre class="border rounded p-2 mb-0" style="max-height:160px;overflow:auto;background:#f8fafc;"><?php echo escape_output($this->session->flashdata('sa_sms_test_response')); ?></pre>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h6 class="mb-2">My Profile</h6>
                    <form method="post" action="<?php echo base_url('super-admin/profile/update'); ?>" class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="profile_full_name" value="<?php echo escape_output($current_admin ? $current_admin->full_name : ''); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="profile_email_address" value="<?php echo escape_output($current_admin ? $current_admin->email_address : ''); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="profile_phone" value="<?php echo escape_output($current_admin ? $current_admin->phone : ''); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">New Password (optional)</label>
                            <input type="password" class="form-control" name="profile_password">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="profile_confirm_password">
                        </div>
                        <div class="col-12">
                            <button class="btn btn-outline-primary w-100" type="submit">Update My Details</button>
                        </div>
                    </form>
                </div>

                <div class="col-lg-4">
                    <h6 class="mb-2">Add Super Admin</h6>
                    <form method="post" action="<?php echo base_url('super-admin/admins/create'); ?>" class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="full_name" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email_address" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" name="phone" placeholder="2547XXXXXXXX" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" minlength="6" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" name="confirm_password" minlength="6" required>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-outline-success w-100" type="submit">Create Admin + Send Welcome</button>
                        </div>
                    </form>
                </div>

                <div class="col-lg-4">
                    <h6 class="mb-2">Current Super Admins</h6>
                    <div class="table-responsive border rounded">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Contact</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($super_admins)) { ?>
                                    <?php foreach ($super_admins as $admin_row) { ?>
                                        <tr>
                                            <td><?php echo escape_output($admin_row->full_name); ?></td>
                                            <td>
                                                <small><?php echo escape_output($admin_row->email_address); ?></small><br>
                                                <small><?php echo escape_output($admin_row->phone); ?></small>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr><td colspan="2">No super admins found.</td></tr>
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
