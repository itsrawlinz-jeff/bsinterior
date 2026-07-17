<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Subscription extends Cl_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Super_admin_model');
        $this->load->model('Common_model');
        $this->load->library('form_validation');
        $this->Super_admin_model->ensureSchema();

        if (!$this->session->has_userdata('user_id')) {
            redirect('Authentication/index');
        }
    }

    public function index() {
        $company_id = (int)$this->session->userdata('company_id');
        $this->Super_admin_model->autoCreateDueInvoiceIfNeeded($company_id, (int)$this->session->userdata('user_id'));

        $data = [];
        $data['tenant'] = $this->Super_admin_model->getTenantById($company_id);
        $data['gateway'] = $this->Super_admin_model->getGatewaySettings();
        $data['latest_invoice'] = $this->Super_admin_model->getLatestPendingInvoice($company_id);
        if ($data['latest_invoice']) {
            $data['latest_invoice'] = $this->Super_admin_model->syncPendingInvoiceToCurrentPlan((int)$data['latest_invoice']->id);
        }
        $data['invoices'] = $this->Super_admin_model->getInvoices($company_id, 100);
        $data['main_content'] = $this->load->view('subscription/index', $data, true);
        $this->load->view('userHome', $data);
    }

    public function pay($invoice_id = 0) {
        $company_id = (int)$this->session->userdata('company_id');
        $invoice_id = (int)$invoice_id;
        $invoice = $this->Super_admin_model->getInvoiceById($invoice_id);
        if ($invoice && (int)$invoice->company_id === $company_id) {
            $invoice = $this->Super_admin_model->syncPendingInvoiceToCurrentPlan($invoice_id);
        }

        if (!$invoice || (int)$invoice->company_id !== $company_id) {
            $this->session->set_flashdata('exception_1', 'Invoice not found for this account');
            redirect('Subscription/index');
        }

        if ($invoice->status === 'Paid') {
            $this->session->set_flashdata('exception', 'This invoice is already paid');
            redirect('Subscription/index');
        }

        $data = [];
        $data['invoice'] = $invoice;
        $data['gateway'] = $this->Super_admin_model->getGatewaySettings();
        $data['main_content'] = $this->load->view('subscription/pay_invoice', $data, true);
        $this->load->view('userHome', $data);
    }

    public function initializePaystack() {
        $company_id = (int)$this->session->userdata('company_id');
        $invoice_id = (int)$this->input->post('invoice_id');
        $invoice = $this->Super_admin_model->getInvoiceById($invoice_id);
        if (!$invoice || (int)$invoice->company_id !== $company_id) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Invoice not found'
            ]));
            return;
        }

        if ($invoice->status === 'Paid') {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Invoice already paid'
            ]));
            return;
        }

        $gateway = $this->Super_admin_model->getGatewaySettings();
        if (!$gateway || strtolower((string)$gateway->status) !== 'enable') {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'SaaS payment gateway is disabled'
            ]));
            return;
        }

        $reference = 'SINV_' . $invoice->id . '_' . time() . '_' . mt_rand(1000, 9999);

        $email = trim((string)$invoice->company_email);
        if ($email === '') {
            $email = trim((string)$this->session->userdata('email_address'));
        }
        if ($email === '') {
            $email = 'billing@example.com';
        }

        $gateway_name = strtolower(trim((string)$gateway->gateway_name));
        if ($gateway_name === '') {
            $gateway_name = strtolower(trim((string)$invoice->gateway));
        }
        if ($gateway_name === 'intasend') {
            if (strtolower((string)$gateway->intasend_status) !== 'enable') {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'IntaSend is disabled in super admin settings'
                ]));
                return;
            }
            if (empty($gateway->intasend_publishable_key)) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'IntaSend publishable key is missing'
                ]));
                return;
            }

            $base_url = trim((string)$gateway->intasend_base_url);
            if ($base_url === '') {
                $base_url = 'https://api.intasend.com';
            }
            $base_url = rtrim($base_url, '/');
            $payload = [
                'email' => $email,
                'amount' => (float)$invoice->amount,
                'currency' => strtoupper((string)$invoice->currency ?: (string)$gateway->currency ?: 'KES'),
                'api_ref' => $reference,
                'comment' => 'SaaS Subscription: ' . $invoice->invoice_no
            ];
            $redirect_url = base_url('subscription/pay/callback?invoice_id=' . $invoice->id . '&gateway=intasend');
            if ($this->isSafeIntaSendRedirectUrl($redirect_url)) {
                $payload['redirect_url'] = $redirect_url;
            }
            $result = $this->callIntaSend($base_url . '/api/v1/checkout/', $payload, (string)$gateway->intasend_publishable_key, 'public');
            if (!$result['ok']) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'error',
                    'message' => $result['message']
                ]));
                return;
            }

            $decoded = $result['response'];
            $checkout_url = $this->extractIntaSendCheckoutUrl($decoded);
            $provider_checkout_id = '';
            $provider_invoice_id = '';
            if (isset($decoded['id'])) {
                $provider_checkout_id = (string)$decoded['id'];
            } elseif (isset($decoded['data']['id'])) {
                $provider_checkout_id = (string)$decoded['data']['id'];
            } elseif (isset($decoded['invoice']['id'])) {
                $provider_invoice_id = (string)$decoded['invoice']['id'];
            }
            if (isset($decoded['invoice']['invoice_id'])) {
                $provider_invoice_id = (string)$decoded['invoice']['invoice_id'];
            }
            if ($checkout_url === '') {
                $provider_msg = $this->extractIntaSendProviderMessage($decoded);
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'error',
                    'message' => $provider_msg !== '' ? ('IntaSend init failed: ' . $provider_msg) : 'IntaSend did not return a checkout URL',
                    'response' => $decoded
                ]));
                return;
            }

            $this->db->where('id', (int)$invoice->id)->update('tbl_saas_billing_invoices', [
                'gateway' => 'IntaSend',
                'gateway_reference' => $reference,
                'provider_checkout_id' => $provider_checkout_id,
                'provider_invoice_id' => $provider_invoice_id,
                'payment_link' => $checkout_url,
                'gateway_response' => json_encode($decoded),
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'success',
                'gateway' => 'IntaSend',
                'message' => 'Payment initialized',
                'reference' => $reference,
                'amount' => (float)$invoice->amount,
                'currency' => $payload['currency'],
                'email' => $email,
                'authorization_url' => $checkout_url,
                'response' => $decoded
            ]));
            return;
        }

        if (strtolower((string)$gateway->paystack_status) !== 'enable') {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Paystack is disabled in super admin settings'
            ]));
            return;
        }
        if (empty($gateway->paystack_secret_key) || empty($gateway->paystack_public_key)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Paystack keys are missing'
            ]));
            return;
        }

        $payload = [
            'email' => $email,
            'amount' => (int)round(((float)$invoice->amount) * 100),
            'currency' => strtoupper((string)$invoice->currency ?: (string)$gateway->currency ?: 'KES'),
            'reference' => $reference,
            'callback_url' => base_url('Subscription/payCallback?invoice_id=' . $invoice->id . '&gateway=paystack')
        ];
        $result = $this->callPaystack('/transaction/initialize', $payload, (string)$gateway->paystack_secret_key);
        if (!$result['ok']) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => $result['message']
            ]));
            return;
        }
        $decoded = $result['response'];
        if (!isset($decoded['status']) || !$decoded['status']) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => isset($decoded['message']) ? $decoded['message'] : 'Failed to initialize payment',
                'response' => $decoded
            ]));
            return;
        }
        $update = [
            'gateway' => 'Paystack',
            'gateway_reference' => $reference,
            'payment_link' => isset($decoded['data']['authorization_url']) ? $decoded['data']['authorization_url'] : '',
            'updated_at' => date('Y-m-d H:i:s')
        ];
        $this->db->where('id', $invoice->id)->update('tbl_saas_billing_invoices', $update);
        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'gateway' => 'Paystack',
            'message' => 'Payment initialized',
            'public_key' => $gateway->paystack_public_key,
            'reference' => $reference,
            'amount' => (float)$invoice->amount,
            'currency' => $payload['currency'],
            'email' => $email,
            'authorization_url' => $update['payment_link'],
            'response' => $decoded
        ]));
    }

    public function verifyPaystack() {
        $company_id = (int)$this->session->userdata('company_id');
        $invoice_id = (int)$this->input->post('invoice_id');
        $reference = trim((string)$this->input->post('reference'));

        $invoice = $this->Super_admin_model->getInvoiceById($invoice_id);
        if (!$invoice || (int)$invoice->company_id !== $company_id) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Invoice not found'
            ]));
            return;
        }

        if ($reference === '') {
            $reference = (string)$invoice->gateway_reference;
        }

        if ($reference === '') {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Payment reference is required'
            ]));
            return;
        }

        $gateway = $this->Super_admin_model->getGatewaySettings();
        $invoice_gateway = strtolower(trim((string)$invoice->gateway));
        if ($invoice_gateway === '') {
            $invoice_gateway = strtolower(trim((string)$gateway->gateway_name));
        }

        if ($invoice_gateway === 'intasend') {
            if (empty($gateway->intasend_secret_key)) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'error',
                    'message' => 'IntaSend secret key not configured'
                ]));
                return;
            }
            $base_url = trim((string)$gateway->intasend_base_url);
            if ($base_url === '') {
                $base_url = 'https://api.intasend.com';
            }
            $base_url = rtrim($base_url, '/');

            $payload = [];
            if (!empty($invoice->provider_invoice_id)) {
                $payload['invoice_id'] = (string)$invoice->provider_invoice_id;
            }
            if (!empty($invoice->provider_checkout_id)) {
                $payload['checkout_id'] = (string)$invoice->provider_checkout_id;
            }
            if ($reference !== '') {
                $payload['api_ref'] = $reference;
            }
            if (empty($payload)) {
                $payload['api_ref'] = (string)$invoice->gateway_reference;
            }

            $result = $this->callIntaSend($base_url . '/api/v1/payment/status/', $payload, (string)$gateway->intasend_secret_key, 'secret');
            if (!$result['ok']) {
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'error',
                    'message' => $result['message']
                ]));
                return;
            }
            $decoded = $result['response'];
            $paid = $this->isIntaSendPaid($decoded);
            if ($paid) {
                $this->Super_admin_model->markInvoicePaid($invoice->id, $reference ?: (string)$invoice->gateway_reference, json_encode($decoded));
                $this->output->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'success',
                    'message' => 'Payment verified successfully',
                    'response' => $decoded
                ]));
                return;
            }
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'IntaSend payment is not yet completed.',
                'response' => $decoded
            ]));
            return;
        }

        if (!$gateway || empty($gateway->paystack_secret_key)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Paystack secret key not configured'
            ]));
            return;
        }
        $result = $this->callPaystack('/transaction/verify/' . rawurlencode($reference), null, (string)$gateway->paystack_secret_key, 'GET');
        if (!$result['ok']) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => $result['message']
            ]));
            return;
        }
        $decoded = $result['response'];
        $paid = isset($decoded['status'], $decoded['data']['status']) && $decoded['status'] && $decoded['data']['status'] === 'success';
        if ($paid) {
            $this->Super_admin_model->markInvoicePaid($invoice->id, $reference, json_encode($decoded));
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'success',
                'message' => 'Payment verified successfully',
                'response' => $decoded
            ]));
            return;
        }
        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'error',
            'message' => isset($decoded['data']['status']) && $decoded['data']['status']
                ? ('Payment status is ' . $decoded['data']['status'] . '. Transaction not confirmed as paid.')
                : (isset($decoded['message']) ? $decoded['message'] : 'Payment not completed'),
            'response' => $decoded
        ]));
    }

    public function payCallback() {
        $company_id = (int)$this->session->userdata('company_id');
        $invoice_id = (int)$this->input->get('invoice_id');
        $reference = trim((string)$this->input->get('reference'));
        $gateway_q = strtolower(trim((string)$this->input->get('gateway')));
        $status_q = strtolower(trim((string)$this->input->get('status')));

        $invoice = $this->Super_admin_model->getInvoiceById($invoice_id);
        if (!$invoice || (int)$invoice->company_id !== $company_id) {
            $this->session->set_flashdata('exception_1', 'Invoice not found');
            redirect('Subscription/index');
        }

        if ($reference === '') {
            $reference = (string)$invoice->gateway_reference;
        }

        if ($reference === '') {
            $this->session->set_flashdata('exception_1', 'Missing payment reference');
            redirect('Subscription/pay/' . $invoice->id);
        }

        $settings = $this->Super_admin_model->getGatewaySettings();
        $invoice_gateway = strtolower(trim((string)$invoice->gateway));
        if ($invoice_gateway === '') {
            $invoice_gateway = $gateway_q !== '' ? $gateway_q : strtolower(trim((string)$settings->gateway_name));
        }

        if ($invoice_gateway === 'intasend') {
            $verify_payload = [
                'invoice_id' => (string)$invoice->provider_invoice_id,
                'checkout_id' => (string)$invoice->provider_checkout_id,
                'api_ref' => (string)$invoice->gateway_reference
            ];
            $base_url = trim((string)$settings->intasend_base_url);
            if ($base_url === '') {
                $base_url = 'https://api.intasend.com';
            }
            $base_url = rtrim($base_url, '/');
            $result = $this->callIntaSend($base_url . '/api/v1/payment/status/', $verify_payload, (string)$settings->intasend_secret_key, 'secret');
            if ($result['ok'] && ($this->isIntaSendPaid($result['response']) || in_array($status_q, ['complete', 'completed', 'success', 'paid'], true))) {
                $this->Super_admin_model->markInvoicePaid($invoice->id, $reference ?: (string)$invoice->gateway_reference, json_encode($result['response']));
                $this->session->set_flashdata('exception', 'Subscription payment confirmed. Thank you.');
                redirect('Subscription/index');
            }
            $this->session->set_flashdata('exception_1', 'Payment verification failed. Please retry or contact support.');
            redirect('Subscription/pay/' . $invoice->id);
        }

        $result = $this->callPaystack('/transaction/verify/' . rawurlencode($reference), null, (string)$settings->paystack_secret_key, 'GET');
        if ($result['ok']) {
            $decoded = $result['response'];
            $paid = isset($decoded['status'], $decoded['data']['status']) && $decoded['status'] && $decoded['data']['status'] === 'success';
            if ($paid) {
                $this->Super_admin_model->markInvoicePaid($invoice->id, $reference, json_encode($decoded));
                $this->session->set_flashdata('exception', 'Subscription payment confirmed. Thank you.');
                redirect('Subscription/index');
            }
        }
        $this->session->set_flashdata('exception_1', 'Payment verification failed. Please retry or contact support.');
        redirect('Subscription/pay/' . $invoice->id);
    }

    private function callPaystack($endpoint, $payload, $secret, $method = 'POST') {
        $url = 'https://api.paystack.co' . $endpoint;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $secret,
            'Content-Type: application/json'
        ]);

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            return ['ok' => false, 'message' => $err ?: 'Paystack request failed'];
        }

        curl_close($ch);
        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'message' => 'Invalid response from Paystack'];
        }

        return ['ok' => true, 'response' => $decoded];
    }

    private function callIntaSend($url, $payload, $key, $auth_type = 'public') {
        if (is_array($payload)) {
            $payload = array_filter($payload, function($v) {
                return !($v === null || $v === '');
            });
        }
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_TIMEOUT, 25);
        $headers = ['Content-Type: application/json'];
        if ($auth_type === 'secret') {
            $headers[] = 'Authorization: Bearer ' . $key;
        } else {
            $headers[] = 'X-IntaSend-Public-API-Key: ' . $key;
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            return ['ok' => false, 'message' => $err ?: 'IntaSend request failed'];
        }
        curl_close($ch);
        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return ['ok' => false, 'message' => 'Invalid response from IntaSend'];
        }
        return ['ok' => true, 'response' => $decoded];
    }

    private function isSafeIntaSendRedirectUrl($url) {
        $url = trim((string)$url);
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        if (preg_match('/[<>\^\\s]/', $url)) {
            return false;
        }
        $parts = parse_url($url);
        if (!$parts || empty($parts['host']) || empty($parts['scheme'])) {
            return false;
        }
        $host = strtolower((string)$parts['host']);
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }
        if (preg_match('/^(10\\.|192\\.168\\.|172\\.(1[6-9]|2\\d|3[0-1])\\.)/', $host)) {
            return false;
        }
        return true;
    }

    private function extractIntaSendCheckoutUrl($response) {
        if (!is_array($response)) {
            return '';
        }
        $candidates = [
            isset($response['url']) ? (string)$response['url'] : '',
            isset($response['checkout_url']) ? (string)$response['checkout_url'] : '',
            isset($response['payment_url']) ? (string)$response['payment_url'] : '',
            isset($response['invoice_url']) ? (string)$response['invoice_url'] : '',
            isset($response['hosted_invoice_url']) ? (string)$response['hosted_invoice_url'] : '',
            isset($response['data']['url']) ? (string)$response['data']['url'] : '',
            isset($response['data']['checkout_url']) ? (string)$response['data']['checkout_url'] : '',
            isset($response['data']['payment_url']) ? (string)$response['data']['payment_url'] : '',
            isset($response['invoice']['url']) ? (string)$response['invoice']['url'] : '',
            isset($response['invoice']['checkout_url']) ? (string)$response['invoice']['checkout_url'] : '',
            isset($response['invoice']['payment_url']) ? (string)$response['invoice']['payment_url'] : ''
        ];
        foreach ($candidates as $candidate) {
            $candidate = trim((string)$candidate);
            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_URL)) {
                return $candidate;
            }
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveArrayIterator($response));
        foreach ($iterator as $value) {
            if (!is_string($value)) {
                continue;
            }
            $candidate = trim($value);
            if ($candidate === '' || !filter_var($candidate, FILTER_VALIDATE_URL)) {
                continue;
            }
            if (stripos($candidate, 'intasend') !== false || stripos($candidate, 'checkout') !== false || stripos($candidate, 'payment') !== false) {
                return $candidate;
            }
        }
        return '';
    }

    private function extractIntaSendProviderMessage($response) {
        if (!is_array($response)) {
            return '';
        }
        $keys = ['message', 'detail', 'error', 'description'];
        foreach ($keys as $k) {
            if (isset($response[$k]) && is_string($response[$k]) && trim($response[$k]) !== '') {
                return trim($response[$k]);
            }
        }
        if (isset($response['errors']) && is_array($response['errors'])) {
            foreach ($response['errors'] as $err) {
                if (is_string($err) && trim($err) !== '') {
                    return trim($err);
                }
                if (is_array($err)) {
                    foreach (['message', 'detail', 'error'] as $k) {
                        if (isset($err[$k]) && is_string($err[$k]) && trim($err[$k]) !== '') {
                            return trim($err[$k]);
                        }
                    }
                }
            }
        }
        return '';
    }

    private function isIntaSendPaid($response) {
        if (!is_array($response)) {
            return false;
        }
        $status_values = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveArrayIterator($response));
        foreach ($iterator as $key => $value) {
            $k = strtolower((string)$key);
            if (in_array($k, ['status', 'state', 'invoice_state', 'payment_status'], true)) {
                $status_values[] = strtolower(trim((string)$value));
            }
        }
        foreach ($status_values as $status) {
            if (in_array($status, ['complete', 'completed', 'success', 'paid', 'succeeded', 'successful'], true)) {
                return true;
            }
            if (in_array($status, ['failed', 'cancelled', 'canceled', 'declined', 'abandoned', 'pending'], true)) {
                return false;
            }
        }
        return false;
    }
}
