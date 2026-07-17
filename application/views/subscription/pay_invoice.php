<div class="main-content-wrapper">
    <?php
    $active_gateway = trim((string)$gateway->gateway_name);
    if ($active_gateway === '') {
        $active_gateway = trim((string)$invoice->gateway);
    }
    if ($active_gateway === '') {
        $active_gateway = 'Paystack';
    }
    $is_paystack = strtolower($active_gateway) === 'paystack';
    ?>
    <div class="content-header mb-3">
        <h3>Pay Subscription Invoice</h3>
        <p class="text-muted mb-0">Complete payment to keep your account active without interruption.</p>
    </div>

    <?php if ($this->session->flashdata('exception')) { ?>
        <div class="alert alert-success"><?php echo escape_output($this->session->flashdata('exception')); ?></div>
    <?php } ?>
    <?php if ($this->session->flashdata('exception_1')) { ?>
        <div class="alert alert-danger"><?php echo escape_output($this->session->flashdata('exception_1')); ?></div>
    <?php } ?>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <h5 class="mb-1"><?php echo escape_output($invoice->invoice_no); ?></h5>
                    <div class="text-muted mb-2"><?php echo escape_output($invoice->description); ?></div>
                    <div>Status: <strong><?php echo escape_output($invoice->status); ?></strong></div>
                    <div>Gateway: <strong><?php echo escape_output($active_gateway); ?></strong></div>
                    <div>Due Date: <strong><?php echo escape_output($invoice->due_date); ?></strong></div>
                    <div>Tenant: <strong><?php echo escape_output($invoice->business_name); ?></strong></div>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="fs-4 fw-bold"><?php echo number_format((float)$invoice->amount, 2); ?> <?php echo escape_output($invoice->currency); ?></div>
                    <button id="startGatewayPayment" class="btn bg-blue-btn mt-3" type="button">Pay With <?php echo escape_output($active_gateway); ?></button>
                    <a href="<?php echo base_url('subscription'); ?>" class="btn btn-outline-secondary mt-3">Back</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h6>Payment Notes</h6>
            <ul>
                <li>Payment confirmation is automatic after gateway verification.</li>
                <li>Once paid, subscription dates update immediately.</li>
                <li>If payment is debited but pending, retry verify after 1 minute.</li>
            </ul>
            <div id="paymentStatus" class="small text-muted"></div>
        </div>
    </div>
</div>

<?php if ($is_paystack) { ?>
<script src="https://js.paystack.co/v1/inline.js"></script>
<?php } ?>
<script>
(function () {
    var invoiceId = <?php echo (int)$invoice->id; ?>;
    var btn = document.getElementById('startGatewayPayment');
    var statusBox = document.getElementById('paymentStatus');

    function setStatus(msg, type) {
        statusBox.className = type === 'error' ? 'small text-danger' : 'small text-success';
        statusBox.textContent = msg;
    }

    function verifyPayment(reference) {
        $.post('<?php echo base_url('subscription/pay/verify'); ?>', {
            invoice_id: invoiceId,
            reference: reference
        }).done(function (res) {
            var data = typeof res === 'string' ? JSON.parse(res) : res;
            if (data.status === 'success') {
                setStatus('Payment verified successfully. Redirecting...', 'success');
                setTimeout(function () { window.location.href = '<?php echo base_url('subscription'); ?>'; }, 800);
                return;
            }
            btn.disabled = false;
            setStatus(data.message || 'Verification failed.', 'error');
        }).fail(function () {
            btn.disabled = false;
            setStatus('Verification request failed. Check server logs.', 'error');
        });
    }

    btn.addEventListener('click', function () {
        btn.disabled = true;
        setStatus('Initializing payment...', 'success');

        $.post('<?php echo base_url('subscription/pay/init'); ?>', {
            invoice_id: invoiceId
        }).done(function (res) {
            var data = typeof res === 'string' ? JSON.parse(res) : res;
            if (data.status !== 'success') {
                btn.disabled = false;
                setStatus(data.message || 'Payment initialization failed.', 'error');
                return;
            }

            if (data.gateway && data.gateway.toLowerCase() === 'intasend') {
                window.location.href = data.authorization_url;
                return;
            }

            if (!window.PaystackPop || !data.public_key) {
                window.location.href = data.authorization_url;
                return;
            }

            var handler = window.PaystackPop.setup({
                key: data.public_key,
                email: data.email,
                amount: Math.round(parseFloat(data.amount) * 100),
                currency: data.currency,
                ref: data.reference,
                callback: function (response) {
                    setStatus('Payment callback received. Verifying...', 'success');
                    verifyPayment(response.reference || data.reference);
                },
                onClose: function () {
                    btn.disabled = false;
                    setStatus('Payment popup closed.', 'error');
                }
            });
            handler.openIframe();
        }).fail(function () {
            btn.disabled = false;
            setStatus('Could not initialize payment. Check connectivity and keys.', 'error');
        });
    });
})();
</script>
