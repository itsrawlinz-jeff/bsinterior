<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Payment_getway extends Cl_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Authentication_model');
        $this->load->model('Common_model');
        $this->load->library('form_validation');
        $this->Common_model->setDefaultTimezone();

        // Access check
        $segment_2 = $this->uri->segment(2);
        $controller = "335";
        $function = ""; 
        if($segment_2=="paymentGetway" || $segment_2=="index" || $segment_2=="testPaystack" || $segment_2=="testOnfonSMS" || $segment_2==""){
            $function = "edit";
        } else {
            $this->session->set_flashdata('exception_1',lang('no_access'));
            redirect('Authentication/userProfile');
        }
        if(!checkAccess($controller,$function)){
            $this->session->set_flashdata('exception_1',lang('no_access'));
            redirect('Authentication/userProfile');
        }

        if (!$this->session->has_userdata('user_id')) {
            redirect('Authentication/index');
        }
    }
    
    // Display the payment form
    public function index() {
        $company_id = $this->session->userdata('company_id') ?: 1;

        // Load outlet info
        $data['outlet_information'] = $this->Common_model->getCompanyInformation($company_id);

        // Load payment gateway info
        $payment_getway = $this->Common_model->getCompanyPaymentGetway();

        // Ensure json_decode receives valid string
        $payment_info_json = '{}';
        if ($payment_getway && !empty($payment_getway->payment_api_setting)) {
            $payment_info_json = $payment_getway->payment_api_setting;
        }

        $data['payment_getway'] = json_decode($payment_info_json) ?? new stdClass();

        // Initialize missing properties to avoid undefined errors
        $defaults = [
            'register_content'=>'',
            'stripe_status'=>'',
            'stripe_api_key'=>'',
            'stripe_secret_key'=>'',
            'stripe_publishable_key'=>'',
            'paypal_status'=>'',
            'paypal_user_name'=>'',
            'paypal_password'=>'',
            'paypal_signature'=>'',
            'paystack_status'=>'',
            'paystack_public_key'=>'',
            'paystack_secret_key'=>'',
            'paystack_currency'=>'KES',
            'bank_transfer_status'=>'',
            'bank_name'=>'',
            'account_name'=>'',
            'account_number'=>'',
            'bank_code'=>'',
            'mpesa_status'=>'',
            'mpesa_paybill'=>'',
            'mpesa_account_reference'=>'',
            'mpesa_consumer_key'=>'',
            'mpesa_consumer_secret'=>'',
            'mpesa_passkey'=>''
        ];
        foreach($defaults as $key => $val){
            if(!isset($data['payment_getway']->$key)){
                $data['payment_getway']->$key = $val;
            }
        }

        $data['main_content'] = $this->load->view('shop_setting/payment_getway', $data, TRUE);
        $this->load->view('userHome', $data);
    }

    // Handle form submission
    public function paymentGetway() {
        $company_id = $this->session->userdata('company_id') ?: 1;

        if ($this->input->post('submit')) {
            // Collect POST data
            $update_data = [
                'action_type_stripe' => $this->input->post('action_type_stripe'),
                'stripe_status' => $this->input->post('stripe_status'),
                'stripe_secret_key' => $this->input->post('stripe_api_key'),
                'stripe_publishable_key' => $this->input->post('stripe_publishable_key'),
                'action_type_paypal' => $this->input->post('action_type_paypal'),
                'paypal_status' => $this->input->post('paypal_status'),
                'paypal_user_name' => $this->input->post('paypal_user_name'),
                'paypal_password' => $this->input->post('paypal_password'),
                'paypal_signature' => $this->input->post('paypal_signature'),
                'paystack_status' => $this->input->post('paystack_status'),
                'paystack_public_key' => $this->input->post('paystack_public_key'),
                'paystack_secret_key' => $this->input->post('paystack_secret_key'),
                'bank_transfer_status' => $this->input->post('bank_transfer_status'),
                'bank_name' => $this->input->post('bank_name'),
                'account_name' => $this->input->post('account_name'),
                'account_number' => $this->input->post('account_number'),
                'bank_code' => $this->input->post('bank_code'),
                'mpesa_status' => $this->input->post('mpesa_status'),
                'mpesa_paybill' => $this->input->post('mpesa_paybill'),
                'mpesa_account_reference' => $this->input->post('mpesa_account_reference'),
                'mpesa_consumer_key' => $this->input->post('mpesa_consumer_key'),
                'mpesa_consumer_secret' => $this->input->post('mpesa_consumer_secret'),
                'mpesa_passkey' => $this->input->post('mpesa_passkey')
            ];

            // Update or insert tbl_payment_methods
            $exists = $this->db->get_where('tbl_payment_methods', ['company_id'=>$company_id,'del_status'=>'Live'])->row();
            if ($exists) {
                $this->db->where('company_id', $company_id)->update('tbl_payment_methods', $update_data);
            } else {
                $update_data['company_id'] = $company_id;
                $update_data['del_status'] = 'Live';
                $this->db->insert('tbl_payment_methods', $update_data);
            }

            // Update JSON payment API settings in tbl_companies
            $api_data = [];
            foreach($update_data as $key => $val){
                $api_data[$key] = htmlspecialcharscustom($this->security->xss_clean($val));
            }
            $paystack_currency = strtoupper(trim((string)$this->input->post('paystack_currency')));
            if ($paystack_currency === '') {
                $paystack_currency = 'KES';
            }
            $api_data['paystack_currency'] = htmlspecialcharscustom($this->security->xss_clean($paystack_currency));
            $api_data['stripe_api_key'] = htmlspecialcharscustom($this->security->xss_clean($this->input->post('stripe_api_key')));
            $api_data['stripe_secret_key'] = $api_data['stripe_api_key'];
            $api_data['company_id'] = $company_id;
            $api_data['user_id'] = $this->session->userdata('user_id');
            $this->Common_model->updateInformation(['payment_api_setting'=>json_encode($api_data)], $company_id, 'tbl_companies');

            $this->session->set_flashdata('exception', 'Payment details updated successfully!');
            redirect(base_url('Payment_getway'));
        } else {
            $this->index(); // Load form if no POST
        }
    }

    // Optional: Return JSON API
    public function get_api() {
        $company_id = $this->session->userdata('company_id');
        $data1 = $this->Common_model->getPaymentApiByCompanyId($company_id);
        echo ($data1->payment_api ?? '');
    }

    public function testOnfonSMS() {
        $phone = trim((string)$this->input->post('phone'));
        $message = trim((string)$this->input->post('message'));
        if ($phone === '' || $message === '') {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Phone and message are required'
            ]));
            return;
        }

        $response = smsSendOnly($message, $phone);
        $decoded = json_decode((string)$response, true);
        $is_success = false;
        if (is_array($decoded)) {
            if (isset($decoded['ErrorCode']) && (string)$decoded['ErrorCode'] === '0') {
                $is_success = true;
            }
            if (isset($decoded['Data'][0]['MessageErrorCode']) && (string)$decoded['Data'][0]['MessageErrorCode'] === '0') {
                $is_success = true;
            }
        }

        $message_text = $is_success ? 'SMS sent successfully' : 'SMS sending failed. Check Onfon credentials (ApiKey, ClientId, AccessKey, SenderId).';
        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => $is_success ? 'success' : 'error',
            'message' => $message_text,
            'provider_response' => $response
        ]));
    }

    public function testPaystack() {
        $mode = trim((string)$this->input->post('mode'));
        $credentials = getCompanyPaymentMethod();
        $secret = trim((string)$this->input->post('secret_key'));
        if ($secret === '' && isset($credentials->paystack_secret_key)) {
            $secret = trim((string)$credentials->paystack_secret_key);
        }
        if ($secret === '') {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Paystack secret key is missing'
            ]));
            return;
        }

        if ($mode === 'initialize') {
            $amount = (float)$this->input->post('amount');
            $email = trim((string)$this->input->post('email'));
            if ($email === '') {
                $email = 'customer@example.com';
            }
            $input_currency = strtoupper(trim((string)$this->input->post('currency')));
            $saved_currency = isset($credentials->paystack_currency) ? strtoupper(trim((string)$credentials->paystack_currency)) : '';
            $currency = $input_currency !== '' ? $input_currency : ($saved_currency !== '' ? $saved_currency : 'KES');
            if ($amount <= 0) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'Valid amount is required'
                ]));
                return;
            }
            $reference = trim((string)$this->input->post('reference'));
            if ($reference === '') {
                $reference = 'TEST_' . time();
            }
            $payload_array = [
                'email' => $email,
                'amount' => (int)round($amount * 100),
                'currency' => $currency,
                'reference' => $reference
            ];

            $sendInitialize = function(array $payload_data) use ($secret) {
                $ch = curl_init('https://api.paystack.co/transaction/initialize');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . $secret,
                    'Content-Type: application/json'
                ]);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload_data));
                $result = curl_exec($ch);
                if ($result === false) {
                    $result = json_encode([
                        'status' => false,
                        'message' => curl_error($ch)
                    ]);
                }
                curl_close($ch);
                return json_decode($result, true);
            };

            $decoded = $sendInitialize($payload_array);
            $fallback_to_default_currency = false;
            if (
                is_array($decoded) &&
                isset($decoded['status'], $decoded['code']) &&
                $decoded['status'] === false &&
                $decoded['code'] === 'unsupported_currency'
            ) {
                $fallback_to_default_currency = true;
                unset($payload_array['currency']);
                $decoded = $sendInitialize($payload_array);
            }

            $response_payload = [
                'status' => isset($decoded['status']) && $decoded['status'] ? 'success' : 'error',
                'response' => $decoded
            ];
            if ($fallback_to_default_currency) {
                $response_payload['note'] = 'Requested currency is not enabled on this Paystack integration. Retried with merchant default currency.';
                $response_payload['requested_currency'] = $currency;
            }
            $this->output->set_content_type('application/json')->set_output(json_encode($response_payload));
            return;
        }

        $reference = trim((string)$this->input->post('reference'));
        if ($reference === '') {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Reference is required for verification'
            ]));
            return;
        }
        $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $secret,
            'Content-Type: application/json'
        ]);
        $result = curl_exec($ch);
        curl_close($ch);
        $decoded = json_decode($result, true);
        $verified = isset($decoded['status'], $decoded['data']['status']) && $decoded['status'] && $decoded['data']['status'] === 'success';
        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => $verified ? 'success' : 'error',
            'verified' => $verified,
            'response' => $decoded
        ]));
    }
}
