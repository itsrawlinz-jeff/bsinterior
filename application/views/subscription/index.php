<div class="main-content-wrapper">
    <div class="content-header mb-3">
        <h3>Subscription & Billing</h3>
        <p class="text-muted mb-0">Manage your package, renewal invoice, and billing history.</p>
    </div>

    <?php if ($this->session->flashdata('exception')) { ?>
        <div class="alert alert-success"><?php echo escape_output($this->session->flashdata('exception')); ?></div>
    <?php } ?>
    <?php if ($this->session->flashdata('exception_1')) { ?>
        <div class="alert alert-danger"><?php echo escape_output($this->session->flashdata('exception_1')); ?></div>
    <?php } ?>

    <div class="row mb-3">
        <div class="col-md-3">
            <div class="card"><div class="card-body"><small class="text-muted">Current Plan</small><h5 class="mb-0"><?php echo escape_output($tenant->plan_name ?: 'N/A'); ?></h5></div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body"><small class="text-muted">Expiry Date</small><h5 class="mb-0"><?php echo escape_output($tenant->expired_date ?: 'N/A'); ?></h5></div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body"><small class="text-muted">Payment Clear</small><h5 class="mb-0"><?php echo escape_output($tenant->payment_clear ?: 'N/A'); ?></h5></div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body"><small class="text-muted">Gateway Currency</small><h5 class="mb-0"><?php echo escape_output($gateway->currency ?: 'KES'); ?></h5></div></div>
        </div>
        <div class="col-md-3">
            <div class="card"><div class="card-body"><small class="text-muted">Active Gateway</small><h5 class="mb-0"><?php echo escape_output($gateway->gateway_name ?: 'Paystack'); ?></h5></div></div>
        </div>
    </div>

    <?php if ($latest_invoice) { ?>
        <div class="card mb-3 border-warning">
            <div class="card-header">Pending Renewal Invoice</div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h6 class="mb-1"><?php echo escape_output($latest_invoice->invoice_no); ?> (<?php echo escape_output($latest_invoice->status); ?>)</h6>
                        <div class="text-muted">Due: <?php echo escape_output($latest_invoice->due_date); ?></div>
                        <div class="fw-bold mt-1"><?php echo number_format((float)$latest_invoice->amount, 2); ?> <?php echo escape_output($latest_invoice->currency); ?></div>
                    </div>
                    <a href="<?php echo base_url('subscription/pay/' . (int)$latest_invoice->id); ?>" class="btn bg-blue-btn">Pay Now</a>
                </div>
            </div>
        </div>
    <?php } ?>

    <div class="card">
        <div class="card-header">Billing History</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead><tr><th>Invoice</th><th>Issued</th><th>Due</th><th>Amount</th><th>Status</th><th>Reference</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($invoices as $invoice) { ?>
                        <tr>
                            <td><?php echo escape_output($invoice->invoice_no); ?></td>
                            <td><?php echo escape_output($invoice->issued_date); ?></td>
                            <td><?php echo escape_output($invoice->due_date); ?></td>
                            <td><?php echo number_format((float)$invoice->amount, 2); ?> <?php echo escape_output($invoice->currency); ?></td>
                            <td><?php echo escape_output($invoice->status); ?></td>
                            <td><?php echo escape_output($invoice->gateway_reference); ?></td>
                            <td>
                                <?php if ($invoice->status !== 'Paid') { ?>
                                    <a href="<?php echo base_url('subscription/pay/' . (int)$invoice->id); ?>" class="btn btn-sm btn-primary">Pay</a>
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
