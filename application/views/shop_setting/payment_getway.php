<?php 
// Ensure $payment_getway is always an object
if(!isset($payment_getway) || !is_object($payment_getway)){
    $payment_getway = new stdClass();
}

// Decode register_content safely
$register_content = '{}';
if(isset($payment_getway->register_content) && !empty($payment_getway->register_content)){
    $register_content = $payment_getway->register_content;
}
$register_content = json_decode($register_content) ?: new stdClass();

// Initialize all expected properties to avoid undefined property warnings
$fields = [
    'action_type_stripe','stripe_api_key','stripe_publishable_key',
    'action_type_paypal','paypal_user_name','paypal_password','paypal_signature',
    'paystack_status','paystack_public_key','paystack_secret_key','paystack_currency',
    'bank_transfer_status','bank_name','account_name','account_number','bank_code',
    'mpesa_status','mpesa_paybill','mpesa_account_reference','mpesa_consumer_key','mpesa_consumer_secret','mpesa_passkey'
];

foreach($fields as $field){
    if(!isset($payment_getway->$field)){
        $payment_getway->$field = '';
    }
}
if($payment_getway->paystack_currency === ''){
    $payment_getway->paystack_currency = 'KES';
}
?>
<div class="main-content-wrapper">
    <?php
    if ($this->session->flashdata('exception')) {
        echo '<section class="alert-wrapper"><div class="alert alert-success alert-dismissible fade show"> 
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-hidden="true"></button>
        <div class="alert-body"><i class="icon fa fa-check me-2"></i>';
        echo escape_output($this->session->flashdata('exception'));unset($_SESSION['exception']);
        echo '</div></div></section>';
    }
    ?>
    
    <section class="content-header">
        <div class="row justify-content-between">
            <div class="col-6 p-0">
                <h3 class="top-left-header mt-2"><?php echo lang('payment_getway'); ?></h3>
            </div>
            <?php $this->view('updater/breadcrumb', ['firstSection'=> lang('payment_getway'), 'secondSection'=> lang('payment_getway')])?>
        </div>
    </section>

    <div class="box-wrapper">
        <div class="table-box">
            <?php
            $attributes = array('id' => 'payment_getway');
            echo form_open_multipart(base_url('Payment_getway/paymentGetway'),$attributes); ?>
            <div class="box-body">
                <!-- Stripe Settings -->
                <div class="row">
                    <div class="col-12">
                        <h5><?php echo lang('Stripe'); ?></h5>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('stripe_status'); ?> <span class="required_star">*</span></label>
                            <select class="form-control select2" name="action_type_stripe" id="action_type_stripe">
                                <option <?php echo escape_output($payment_getway->action_type_stripe) == 'Enable' ? 'selected' : '';?> value="Enable"><?php echo lang('enable'); ?></option>
                                <option <?php echo escape_output($payment_getway->action_type_stripe) == 'Disable' ? 'selected' : '';?> value="Disable"><?php echo lang('disable'); ?></option>
                            </select>
                        </div>
                        <?php if (form_error('action_type_stripe')) { ?>
                        <div class="callout callout-danger my-2">
                            <?php echo form_error('action_type_stripe'); ?>
                        </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('stripe_secret_key'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="stripe_api_key" name="stripe_api_key"
                            class="form-control" placeholder="<?php echo lang('stripe_secret_key'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'sk_test_xxxxxxxxxxxxxxxx' : $payment_getway->stripe_api_key); ?>">
                        </div>
                        <?php if (form_error('stripe_api_key')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('stripe_api_key'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('stripe_publishable_key'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="stripe_publishable_key" name="stripe_publishable_key"
                            class="form-control" placeholder="<?php echo lang('stripe_publishable_key'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'pk_test_xxxxxxxxxxxxxxxx' : $payment_getway->stripe_publishable_key); ?>">
                        </div>
                        <?php if (form_error('stripe_publishable_key')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('stripe_publishable_key'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <!-- PayPal Settings -->
                <div class="row">
                    <div class="col-12">
                        <h5><?php echo lang('Paypal'); ?></h5>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('paypal_status'); ?> <span class="required_star">*</span></label>
                            <select class="form-control select2" name="action_type_paypal" id="action_type_paypal">
                                <option <?php echo escape_output($payment_getway->action_type_paypal) == 'Enable' ? 'selected' : '';?> value="Enable"><?php echo lang('enable'); ?></option>
                                <option <?php echo escape_output($payment_getway->action_type_paypal) == 'Disable' ? 'selected' : '';?> value="Disable"><?php echo lang('disable'); ?></option>
                            </select>
                        </div>
                        <?php if (form_error('action_type_paypal')) { ?>
                        <div class="callout callout-danger my-2">
                            <?php echo form_error('action_type_paypal'); ?>
                        </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('paypal_user_name'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="paypal_user_name" name="paypal_user_name"
                            class="form-control" placeholder="<?php echo lang('paypal_user_name'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'XXXXXXXXXXXXXXXXXXXX' : $payment_getway->paypal_user_name); ?>">
                        </div>
                        <?php if (form_error('paypal_user_name')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('paypal_user_name'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('paypal_password'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="paypal_password" name="paypal_password"
                            class="form-control" placeholder="<?php echo lang('paypal_password'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'XXXXXXXXXXXXXXXXXXXX' : $payment_getway->paypal_password); ?>">
                        </div>
                        <?php if (form_error('paypal_password')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('paypal_password'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('paypal_signature'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="paypal_signature" name="paypal_signature"
                            class="form-control" placeholder="<?php echo lang('paypal_signature'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'XXXXXXXXXXXXXXXXXXXX' : $payment_getway->paypal_signature); ?>">
                        </div>
                        <?php if (form_error('paypal_signature')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('paypal_signature'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                
                <!-- Paystack Settings -->
                <div class="row">
                    <div class="col-12">
                        <h5><?php echo lang('Paystack'); ?></h5>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('paystack_status'); ?> <span class="required_star">*</span></label>
                            <select class="form-control select2" name="paystack_status" id="paystack_status">
                                <option value="Enable" <?=($payment_getway->paystack_status == 'Enable' ? 'selected':'')?>><?php echo lang('enable'); ?></option>
                                <option value="Disable" <?=($payment_getway->paystack_status == 'Disable' ?'selected':'')?>><?php echo lang('disable'); ?></option>
                            </select>
                        </div>
                        <?php if (form_error('paystack_status')) { ?>
                        <div class="callout callout-danger my-2">
                            <?php echo form_error('paystack_status'); ?>
                        </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('paystack_public_key'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="paystack_public_key" name="paystack_public_key"
                            class="form-control" placeholder="<?php echo lang('paystack_public_key'); ?>"
                            value="<?php echo escape_output( APPLICATION_MODE == "demo" ? 'pk_test_xxxxxxxxxxxxxxxx' : $payment_getway->paystack_public_key ); ?>">
                        </div>
                        <?php if (form_error('paystack_public_key')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('paystack_public_key'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('paystack_secret_key'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="paystack_secret_key" name="paystack_secret_key"
                            class="form-control" placeholder="<?php echo lang('paystack_secret_key'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'sk_test_xxxxxxxxxxxxxxxx' : $payment_getway->paystack_secret_key); ?>">
                        </div>
                        <?php if (form_error('paystack_secret_key')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('paystack_secret_key'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label>Paystack Currency <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="paystack_currency" name="paystack_currency"
                            class="form-control" placeholder="KES"
                            value="<?php echo escape_output($payment_getway->paystack_currency ? strtoupper($payment_getway->paystack_currency) : 'KES'); ?>">
                            <small class="text-muted">Default: KES. Use a currency enabled on your Paystack integration.</small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <h5>Integration Tests</h5>
                    </div>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label>Test Email (Paystack)</label>
                            <input type="email" id="test_paystack_email" class="form-control" value="<?php echo isset($outlet_information->email) && $outlet_information->email ? escape_output($outlet_information->email) : 'customer@example.com'; ?>" placeholder="customer@example.com">
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-2 mb-3">
                        <div class="form-group">
                            <label>Amount</label>
                            <input type="number" id="test_paystack_amount" class="form-control" value="100" min="1" step="0.01">
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-2 mb-3">
                        <div class="form-group">
                            <label>Currency</label>
                            <input type="text" id="test_paystack_currency" class="form-control" value="<?php echo escape_output($payment_getway->paystack_currency ? strtoupper($payment_getway->paystack_currency) : 'KES'); ?>">
                        </div>
                    </div>
                    <div class="col-md-12 col-lg-4 mb-3 d-flex align-items-end">
                        <button type="button" id="btn_test_paystack_init" class="btn bg-blue-btn me-2">Test Paystack Init</button>
                        <button type="button" id="btn_test_paystack_verify" class="btn bg-blue-btn">Test Paystack Verify</button>
                    </div>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label>Verify Reference</label>
                            <input type="text" id="test_paystack_reference" class="form-control" placeholder="Transaction reference">
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label>Test SMS Phone</label>
                            <input type="text" id="test_sms_phone" class="form-control" placeholder="2547XXXXXXXX">
                        </div>
                    </div>
                    <div class="col-md-12 col-lg-8 mb-3">
                        <div class="form-group">
                            <label>Test SMS Message</label>
                            <input type="text" id="test_sms_message" class="form-control" value="This is a test SMS from POS gateway integration.">
                        </div>
                    </div>
                    <div class="col-md-12 col-lg-4 mb-3 d-flex align-items-end">
                        <button type="button" id="btn_test_onfon_sms" class="btn bg-blue-btn">Send Test SMS</button>
                    </div>
                    <div class="col-12">
                        <pre id="gateway_test_output" class="p-2 bg-light border rounded"></pre>
                    </div>
                </div>
                    
                <!-- Bank Transfer Settings -->
                <div class="row">
                    <div class="col-12">
                        <h5><?php echo lang('Bank Transfer'); ?></h5>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('bank_transfer_status'); ?> <span class="required_star">*</span></label>
                            <select class="form-control select2" name="bank_transfer_status" id="bank_transfer_status">
                                <option value="Enable" <?=($payment_getway->bank_transfer_status == 'Enable' ? 'selected':'')?>><?php echo lang('enable'); ?></option>
                                <option value="Disable" <?=($payment_getway->bank_transfer_status == 'Disable' ?'selected':'')?>><?php echo lang('disable'); ?></option>
                            </select>
                        </div>
                        <?php if (form_error('bank_transfer_status')) { ?>
                        <div class="callout callout-danger my-2">
                            <?php echo form_error('bank_transfer_status'); ?>
                        </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('bank_name'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="bank_name" name="bank_name"
                            class="form-control" placeholder="<?php echo lang('bank_name'); ?>"
                            value="<?php echo escape_output($payment_getway->bank_name); ?>">
                        </div>
                        <?php if (form_error('bank_name')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('bank_name'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('account_name'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="account_name" name="account_name"
                            class="form-control" placeholder="<?php echo lang('account_name'); ?>"
                            value="<?php echo escape_output($payment_getway->account_name); ?>">
                        </div>
                        <?php if (form_error('account_name')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('account_name'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('account_number'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="account_number" name="account_number"
                            class="form-control" placeholder="<?php echo lang('account_number'); ?>"
                            value="<?php echo escape_output($payment_getway->account_number); ?>">
                        </div>
                        <?php if (form_error('account_number')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('account_number'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('bank_code'); ?></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="bank_code" name="bank_code"
                            class="form-control" placeholder="<?php echo lang('bank_code'); ?>"
                            value="<?php echo escape_output($payment_getway->bank_code); ?>">
                        </div>
                        <?php if (form_error('bank_code')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('bank_code'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                </div>
                    
                <!-- M-Pesa Settings -->
                <div class="row">
                    <div class="col-12">
                        <h5><?php echo lang('M-Pesa'); ?></h5>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('mpesa_status'); ?> <span class="required_star">*</span></label>
                            <select class="form-control select2" name="mpesa_status" id="mpesa_status">
                                <option value="Enable" <?=($payment_getway->mpesa_status == 'Enable' ? 'selected':'')?>><?php echo lang('enable'); ?></option>
                                <option value="Disable" <?=($payment_getway->mpesa_status == 'Disable' ?'selected':'')?>><?php echo lang('disable'); ?></option>
                            </select>
                        </div>
                        <?php if (form_error('mpesa_status')) { ?>
                        <div class="callout callout-danger my-2">
                            <?php echo form_error('mpesa_status'); ?>
                        </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('mpesa_paybill'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="mpesa_paybill" name="mpesa_paybill"
                            class="form-control" placeholder="<?php echo lang('mpesa_paybill'); ?>"
                            value="<?php echo escape_output($payment_getway->mpesa_paybill); ?>">
                        </div>
                        <?php if (form_error('mpesa_paybill')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('mpesa_paybill'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('mpesa_account_reference'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="mpesa_account_reference" name="mpesa_account_reference"
                            class="form-control" placeholder="<?php echo lang('mpesa_account_reference'); ?>"
                            value="<?php echo escape_output($payment_getway->mpesa_account_reference); ?>">
                        </div>
                        <?php if (form_error('mpesa_account_reference')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('mpesa_account_reference'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('mpesa_consumer_key'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="mpesa_consumer_key" name="mpesa_consumer_key"
                            class="form-control" placeholder="<?php echo lang('mpesa_consumer_key'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'xxxxxxxxxxxxxxxx' : $payment_getway->mpesa_consumer_key); ?>">
                        </div>
                        <?php if (form_error('mpesa_consumer_key')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('mpesa_consumer_key'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('mpesa_consumer_secret'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="mpesa_consumer_secret" name="mpesa_consumer_secret"
                            class="form-control" placeholder="<?php echo lang('mpesa_consumer_secret'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'xxxxxxxxxxxxxxxx' : $payment_getway->mpesa_consumer_secret); ?>">
                        </div>
                        <?php if (form_error('mpesa_consumer_secret')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('mpesa_consumer_secret'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="col-md-6 col-lg-4 mb-3">
                        <div class="form-group">
                            <label><?php echo lang('mpesa_passkey'); ?> <span class="required_star">*</span></label>
                            <input onfocus="select()" autocomplete="off" type="text" id="mpesa_passkey" name="mpesa_passkey"
                            class="form-control" placeholder="<?php echo lang('mpesa_passkey'); ?>"
                            value="<?php echo escape_output(APPLICATION_MODE == "demo" ? 'xxxxxxxxxxxxxxxx' : $payment_getway->mpesa_passkey); ?>">
                        </div>
                        <?php if (form_error('mpesa_passkey')) { ?>
                            <div class="callout callout-danger my-2">
                                <span class="error_paragraph"><?php echo form_error('mpesa_passkey'); ?></span>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
            
            <div class="box-footer">
                <button type="submit" name="submit" value="submit" class="btn bg-blue-btn">
                    <iconify-icon icon="solar:upload-minimalistic-broken"></iconify-icon>
                    <?php echo lang('submit'); ?>
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script src="<?php echo base_url(); ?>frequent_changing/js/edit_outlet.js"></script>
<script>
    (function () {
        "use strict";
        const baseUrl = "<?php echo base_url(); ?>";
        const output = document.getElementById('gateway_test_output');
        function printResult(label, data) {
            output.textContent = label + "\n" + JSON.stringify(data, null, 2);
        }
        function postData(url, payload, label) {
            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: new URLSearchParams(payload).toString()
            }).then(r => r.json()).then(d => printResult(label, d)).catch(err => printResult(label, { status: 'error', message: err.message }));
        }

        document.getElementById('btn_test_paystack_init').addEventListener('click', function () {
            postData(baseUrl + 'Payment_getway/testPaystack', {
                mode: 'initialize',
                email: document.getElementById('test_paystack_email').value,
                amount: document.getElementById('test_paystack_amount').value,
                currency: document.getElementById('test_paystack_currency').value
            }, 'Paystack Initialize');
        });
        document.getElementById('btn_test_paystack_verify').addEventListener('click', function () {
            postData(baseUrl + 'Payment_getway/testPaystack', {
                mode: 'verify',
                reference: document.getElementById('test_paystack_reference').value
            }, 'Paystack Verify');
        });
        document.getElementById('btn_test_onfon_sms').addEventListener('click', function () {
            postData(baseUrl + 'Payment_getway/testOnfonSMS', {
                phone: document.getElementById('test_sms_phone').value,
                message: document.getElementById('test_sms_message').value
            }, 'Onfon SMS Test');
        });
    })();
</script>
