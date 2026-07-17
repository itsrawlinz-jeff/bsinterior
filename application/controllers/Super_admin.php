<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Super_admin extends Cl_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Super_admin_model');
        $this->load->model('Common_model');
        $this->load->library('form_validation');
        $this->Super_admin_model->ensureSchema();
    }

    private function requireSuperAdmin() {
        if (!$this->session->userdata('super_admin_user_id')) {
            if ($this->session->userdata('user_id')) {
                $this->session->set_flashdata('exception_1', 'Super admin portal is only available from super admin login.');
                redirect('Dashboard/dashboard');
            }
            redirect('super-admin/login');
        }
    }

    private function isCli() {
        return (php_sapi_name() === 'cli');
    }

    public function login() {
        if ($this->session->userdata('super_admin_user_id')) {
            redirect('super-admin/dashboard');
        }
        if ($this->session->userdata('user_id')) {
            $this->session->set_flashdata('exception_1', 'Logout tenant account first to access super admin portal.');
            redirect('Dashboard/dashboard');
        }

        if ($this->input->post('submit')) {
            $this->form_validation->set_rules('username', 'Username or email', 'required|max_length[100]');
            $this->form_validation->set_rules('password', 'Password', 'required|max_length[100]');
            if ($this->form_validation->run() === true) {
                $username = trim((string)$this->input->post('username'));
                $password = md5((string)$this->input->post('password'));
                $user = $this->Super_admin_model->getSuperAdminByCredentials($username, $password);
                if ($user) {
                    $this->session->set_userdata([
                        'super_admin_user_id' => (int)$user->id,
                        'super_admin_name' => $user->full_name,
                        'super_admin_email' => $user->email_address,
                        'super_admin_logged_at' => date('Y-m-d H:i:s')
                    ]);
                    redirect('super-admin/dashboard');
                }
                $this->session->set_flashdata('exception_1', 'Invalid super admin credentials');
                redirect('super-admin/login');
            }
        }

        $this->load->view('super_admin/login');
    }

    public function logout() {
        $this->session->unset_userdata('super_admin_user_id');
        $this->session->unset_userdata('super_admin_name');
        $this->session->unset_userdata('super_admin_email');
        $this->session->unset_userdata('super_admin_logged_at');
        redirect('super-admin/login');
    }

    public function dashboard() {
        $this->requireSuperAdmin();

        $tenants = $this->Super_admin_model->getTenants();
        $settings = $this->Super_admin_model->getGatewaySettings();
        $pending_invoices = $this->db->query("SELECT COUNT(*) AS total FROM tbl_saas_billing_invoices WHERE del_status='Live' AND status IN ('Pending','Overdue')")->row();
        $paid_this_month = $this->db->query("SELECT COALESCE(SUM(amount),0) AS total FROM tbl_saas_billing_invoices WHERE del_status='Live' AND status='Paid' AND DATE_FORMAT(paid_at, '%Y-%m') = '" . date('Y-m') . "'")->row();

        $due_soon = 0;
        $expired = 0;
        $notice_days = (int)$settings->notice_days;
        if ($notice_days <= 0) {
            $notice_days = 7;
        }
        foreach ($tenants as $tenant) {
            if (!$tenant->expired_date) {
                continue;
            }
            $days_left = (int)floor((strtotime($tenant->expired_date) - strtotime(date('Y-m-d'))) / 86400);
            if ($days_left < 0) {
                $expired++;
            }
            if ($days_left <= $notice_days) {
                $due_soon++;
            }
        }

        $data = [];
        $data['settings'] = $settings;
        $data['tenants'] = $tenants;
        $failed_reminders = $this->db->query("SELECT COUNT(*) AS total FROM tbl_saas_reminder_logs WHERE status='Failed'")->row();
        $reminder_sent_today = $this->db->query("SELECT COUNT(*) AS total FROM tbl_saas_reminder_logs WHERE DATE(sent_at)=CURDATE()")->row();

        $data['stats'] = [
            'total_tenants' => count($tenants),
            'due_soon' => $due_soon,
            'expired' => $expired,
            'pending_invoices' => (int)$pending_invoices->total,
            'paid_this_month' => (float)$paid_this_month->total,
            'failed_reminders' => (int)$failed_reminders->total,
            'reminder_sent_today' => (int)$reminder_sent_today->total
        ];
        $data['recent_invoices'] = $this->Super_admin_model->getInvoices(0, 12);
        $data['reminder_logs'] = $this->db->query("SELECT r.*, i.invoice_no, c.business_name
            FROM tbl_saas_reminder_logs r
            LEFT JOIN tbl_saas_billing_invoices i ON i.id=r.invoice_id
            LEFT JOIN tbl_companies c ON c.id=r.company_id
            ORDER BY r.id DESC
            LIMIT 10")->result();

        $this->load->view('super_admin/dashboard', $data);
    }

    public function tenants() {
        $this->requireSuperAdmin();

        $data = [];
        $data['settings'] = $this->Super_admin_model->getGatewaySettings();
        $data['tenants'] = $this->Super_admin_model->getTenants();
        $data['plans'] = $this->Super_admin_model->getPlans();

        $this->load->view('super_admin/tenants', $data);
    }

    public function generateInvoice($company_id = 0) {
        $this->requireSuperAdmin();
        $company_id = (int)$company_id;
        $settings = $this->Super_admin_model->getGatewaySettings();
        $tenant = $this->Super_admin_model->getTenantById($company_id);
        if (!$tenant) {
            $this->session->set_flashdata('exception_1', 'Tenant not found');
            redirect('super-admin/tenants');
        }

        $amount = (float)$this->input->post('amount');
        if ($amount <= 0) {
            $amount = 0;
            if ((int)$tenant->plan_id > 0) {
                $plan_row = $this->db->query("SELECT plan_cost FROM tbl_pricing_plans WHERE id=" . (int)$tenant->plan_id . " LIMIT 1")->row();
                if ($plan_row && (float)$plan_row->plan_cost > 0) {
                    $amount = (float)$plan_row->plan_cost;
                }
            }
            if ($amount <= 0) {
                $amount = (float)$tenant->plan_cost;
            }
        }

        $billing_cycle = trim((string)$this->input->post('billing_cycle'));
        if ($billing_cycle === '') {
            $billing_cycle = 'monthly';
        }

        $cycle_days = (int)$this->input->post('cycle_days');
        if ($cycle_days <= 0) {
            $cycle_days = strtolower($billing_cycle) === 'yearly' ? 365 : 30;
        }

        $due_date = trim((string)$this->input->post('due_date'));
        if ($due_date === '') {
            $due_date = $tenant->expired_date ?: date('Y-m-d', strtotime('+7 days'));
        }

        $currency = trim((string)$this->input->post('currency'));
        if ($currency === '') {
            $currency = $settings->currency ?: 'KES';
        }

        $description = trim((string)$this->input->post('description'));
        if ($description === '') {
            $description = 'Subscription invoice for ' . $tenant->business_name;
            if (!empty($tenant->invoice_note)) {
                $description .= ' - ' . trim((string)$tenant->invoice_note);
            }
        }

        $gateway = trim((string)$this->input->post('gateway'));
        if ($gateway === '') {
            $gateway = $settings->gateway_name ?: 'Paystack';
        }

        $invoice_data = [
            'company_id' => $company_id,
            'plan_id' => (int)$tenant->plan_id,
            'invoice_no' => 'SINV-' . $company_id . '-' . date('YmdHis'),
            'description' => $description,
            'amount' => $amount,
            'currency' => strtoupper($currency),
            'billing_cycle' => $billing_cycle,
            'cycle_days' => $cycle_days,
            'issued_date' => date('Y-m-d'),
            'due_date' => $due_date,
            'status' => (strtotime($due_date) < strtotime(date('Y-m-d'))) ? 'Overdue' : 'Pending',
            'gateway' => $gateway,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'created_by' => (int)$this->session->userdata('super_admin_user_id'),
            'del_status' => 'Live'
        ];

        $invoice_id = $this->Super_admin_model->createInvoice($invoice_data);
        $msg = 'Invoice created successfully. Invoice #' . $invoice_id;
        $settings = $this->Super_admin_model->getGatewaySettings();
        $invoice_row = $this->Super_admin_model->getInvoiceById($invoice_id);
        if ($invoice_row) {
            $error = '';
            if ($this->Super_admin_model->sendBillingReminderEmail($invoice_row, $settings, $error)) {
                $msg .= ' Reminder email sent.';
            } elseif ($error) {
                $msg .= ' Reminder email failed: ' . $error;
            }
        }
        $this->session->set_flashdata('exception', $msg);
        redirect('super-admin/invoices?company_id=' . $company_id);
    }

    public function markInvoicePaid($invoice_id = 0) {
        $this->requireSuperAdmin();
        $invoice_id = (int)$invoice_id;
        $invoice = $this->Super_admin_model->getInvoiceById($invoice_id);
        if (!$invoice) {
            $this->session->set_flashdata('exception_1', 'Invoice not found');
            redirect('super-admin/invoices');
        }

        $manual_ref = 'MANUAL-' . date('YmdHis') . '-' . $invoice_id;
        $this->Super_admin_model->markInvoicePaid($invoice_id, $manual_ref, json_encode(['marked_by' => 'super_admin_manual']));
        $this->session->set_flashdata('exception', 'Invoice marked as paid and subscription extended.');
        redirect('super-admin/invoices?company_id=' . $invoice->company_id);
    }

    public function invoices() {
        $this->requireSuperAdmin();
        $company_id = (int)$this->input->get('company_id');

        $data = [];
        $data['selected_company_id'] = $company_id;
        $data['tenants'] = $this->Super_admin_model->getTenants();
        $data['invoices'] = $this->Super_admin_model->getInvoices($company_id);

        $this->load->view('super_admin/invoices', $data);
    }

    public function plans() {
        $this->requireSuperAdmin();

        if ($this->input->post('submit_plan')) {
            $plan_id = (int)$this->input->post('plan_id');
            $plan_data = [
                'plan_name' => trim((string)$this->input->post('plan_name')),
                'free_trial_status' => trim((string)$this->input->post('free_trial_status')),
                'plan_cost' => (float)$this->input->post('plan_cost'),
                'number_of_maximum_users' => trim((string)$this->input->post('number_of_maximum_users')),
                'number_of_maximum_outlets' => trim((string)$this->input->post('number_of_maximum_outlets')),
                'number_of_maximum_invoices' => trim((string)$this->input->post('number_of_maximum_invoices')),
                'trail_days' => trim((string)$this->input->post('trail_days')),
                'price_interval' => trim((string)$this->input->post('price_interval')),
                'description' => trim((string)$this->input->post('description')),
                'del_status' => 'Live'
            ];
            if ($plan_data['plan_name'] === '') {
                $this->session->set_flashdata('exception_1', 'Plan name is required');
                redirect('super-admin/plans');
            }
            $this->Super_admin_model->savePlan($plan_data, $plan_id);
            $this->session->set_flashdata('exception', 'Plan saved successfully');
            redirect('super-admin/plans');
        }

        $data = [];
        $data['plans'] = $this->Super_admin_model->getPlans();
        $data['tenants'] = $this->Super_admin_model->getTenants();
        $this->load->view('super_admin/plans', $data);
    }

    public function applyTrial($company_id = 0) {
        $this->requireSuperAdmin();
        $company_id = (int)$company_id;
        $trial_days = (int)$this->input->post('trial_days');
        if ($trial_days <= 0) {
            $settings = $this->Super_admin_model->getGatewaySettings();
            $trial_days = (int)$settings->trial_default_days;
        }
        $plan_id = (int)$this->input->post('plan_id');
        $ok = $this->Super_admin_model->applyTrial($company_id, $trial_days, $plan_id);
        if ($ok) {
            $this->session->set_flashdata('exception', 'Trial applied successfully');
        } else {
            $this->session->set_flashdata('exception_1', 'Could not apply trial');
        }
        redirect('super-admin/tenants');
    }

    public function saveTenantBillingDetails($company_id = 0) {
        $this->requireSuperAdmin();
        $company_id = (int)$company_id;
        if ($company_id <= 0) {
            $company_id = (int)$this->input->post('company_id');
        }
        if ($company_id <= 0) {
            $this->session->set_flashdata('exception_1', 'Tenant is required.');
            redirect('super-admin/tenants');
        }
        $tenant = $this->Super_admin_model->getTenantById($company_id);
        if (!$tenant) {
            $this->session->set_flashdata('exception_1', 'Tenant not found.');
            redirect('super-admin/tenants');
        }

        $billing_email = trim((string)$this->input->post('billing_email'));
        if ($billing_email !== '' && !filter_var($billing_email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('exception_1', 'Billing email is invalid.');
            redirect('super-admin/tenants');
        }

        $payload = [
            'billing_company_name' => trim((string)$this->input->post('billing_company_name')),
            'billing_contact_name' => trim((string)$this->input->post('billing_contact_name')),
            'billing_email' => $billing_email,
            'billing_phone' => trim((string)$this->input->post('billing_phone')),
            'billing_sms_phone' => trim((string)$this->input->post('billing_sms_phone')),
            'billing_address' => trim((string)$this->input->post('billing_address')),
            'tax_number' => trim((string)$this->input->post('tax_number')),
            'invoice_note' => trim((string)$this->input->post('invoice_note'))
        ];
        $ok = $this->Super_admin_model->saveTenantBillingDetails($company_id, $payload, (int)$this->session->userdata('super_admin_user_id'));
        if ($ok) {
            $this->session->set_flashdata('exception', 'Billing details updated for ' . $tenant->business_name . '.');
        } else {
            $this->session->set_flashdata('exception_1', 'Could not save tenant billing details.');
        }
        redirect('super-admin/tenants');
    }

    public function createTenantAdmin() {
        $this->requireSuperAdmin();

        $company_id = (int)$this->input->post('company_id');
        $full_name = trim((string)$this->input->post('full_name'));
        $email = trim((string)$this->input->post('email_address'));
        $phone = trim((string)$this->input->post('phone'));
        $password = (string)$this->input->post('password');
        $confirm_password = (string)$this->input->post('confirm_password');
        $notify_user = (int)$this->input->post('notify_user') === 1;

        if ($company_id <= 0 || $full_name === '' || $email === '' || $phone === '' || $password === '' || $confirm_password === '') {
            $this->session->set_flashdata('exception_1', 'All tenant admin fields are required.');
            redirect('super-admin/tenants');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('exception_1', 'Tenant admin email is invalid.');
            redirect('super-admin/tenants');
        }
        if (strlen($password) < 6) {
            $this->session->set_flashdata('exception_1', 'Tenant admin password must be at least 6 characters.');
            redirect('super-admin/tenants');
        }
        if ($password !== $confirm_password) {
            $this->session->set_flashdata('exception_1', 'Password and confirm password do not match.');
            redirect('super-admin/tenants');
        }

        $tenant = $this->Super_admin_model->getTenantById($company_id);
        if (!$tenant) {
            $this->session->set_flashdata('exception_1', 'Tenant not found.');
            redirect('super-admin/tenants');
        }
        if ($this->Super_admin_model->tenantAdminExistsByEmailOrPhone($email, $phone, $company_id)) {
            $this->session->set_flashdata('exception_1', 'A tenant admin with this email or phone already exists for this tenant.');
            redirect('super-admin/tenants');
        }

        $new_id = $this->Super_admin_model->createTenantAdmin($company_id, [
            'full_name' => $full_name,
            'email_address' => $email,
            'phone' => $phone,
            'password' => $password
        ], (int)$this->session->userdata('super_admin_user_id'));

        if ($new_id <= 0) {
            $this->session->set_flashdata('exception_1', 'Could not create tenant admin account.');
            redirect('super-admin/tenants');
        }

        $msg = 'Tenant admin created successfully for ' . $tenant->business_name . '.';
        if ($notify_user) {
            $new_user = $this->Super_admin_model->getUserById($new_id);
            $settings = $this->Super_admin_model->getGatewaySettings();
            $notify_result = [];
            $this->Super_admin_model->sendWelcomeToTenantAdmin($tenant, $new_user, $password, $settings, $notify_result);
            $msg .= ' Welcome notification';
            $msg .= !empty($notify_result['email_sent']) ? ' [Email: OK]' : ' [Email: Failed]';
            $msg .= !empty($notify_result['sms_sent']) ? ' [SMS: OK]' : ' [SMS: Failed]';
            $msg .= '.';
        }

        $this->session->set_flashdata('exception', $msg);
        redirect('super-admin/tenants');
    }

    public function createSuperAdmin() {
        $this->requireSuperAdmin();
        $full_name = trim((string)$this->input->post('full_name'));
        $email = trim((string)$this->input->post('email_address'));
        $phone = trim((string)$this->input->post('phone'));
        $password = (string)$this->input->post('password');
        $confirm_password = (string)$this->input->post('confirm_password');

        if ($full_name === '' || $email === '' || $phone === '' || $password === '' || $confirm_password === '') {
            $this->session->set_flashdata('exception_1', 'All super admin fields are required.');
            redirect('super-admin/settings');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('exception_1', 'Super admin email is invalid.');
            redirect('super-admin/settings');
        }
        if (strlen($password) < 6) {
            $this->session->set_flashdata('exception_1', 'Password must be at least 6 characters.');
            redirect('super-admin/settings');
        }
        if ($password !== $confirm_password) {
            $this->session->set_flashdata('exception_1', 'Password and confirm password do not match.');
            redirect('super-admin/settings');
        }
        if ($this->Super_admin_model->superAdminExistsByEmailOrPhone($email, $phone)) {
            $this->session->set_flashdata('exception_1', 'A super admin with this email or phone already exists.');
            redirect('super-admin/settings');
        }

        $new_id = $this->Super_admin_model->createSuperAdmin([
            'full_name' => $full_name,
            'email_address' => $email,
            'phone' => $phone,
            'password' => $password
        ], (int)$this->session->userdata('super_admin_user_id'));

        if ($new_id <= 0) {
            $this->session->set_flashdata('exception_1', 'Could not create super admin account.');
            redirect('super-admin/settings');
        }

        $new_admin = $this->Super_admin_model->getSuperAdminById($new_id);
        $settings = $this->Super_admin_model->getGatewaySettings();
        $notify_result = [];
        $this->Super_admin_model->sendWelcomeToSuperAdmin($new_admin, $password, $settings, $notify_result);
        $msg = 'Super admin created successfully.';
        if (!empty($notify_result['email_sent']) || !empty($notify_result['sms_sent'])) {
            $msg .= ' Welcome notification sent';
            $msg .= !empty($notify_result['email_sent']) ? ' [Email: OK]' : ' [Email: Failed]';
            $msg .= !empty($notify_result['sms_sent']) ? ' [SMS: OK]' : ' [SMS: Failed]';
            $msg .= '.';
        } else {
            $msg .= ' Welcome notification was not sent. Check SMTP/SMS settings.';
        }
        $this->session->set_flashdata('exception', $msg);
        redirect('super-admin/settings');
    }

    public function updateProfile() {
        $this->requireSuperAdmin();
        $user_id = (int)$this->session->userdata('super_admin_user_id');
        if ($user_id <= 0) {
            $this->session->set_flashdata('exception_1', 'Session expired. Please login again.');
            redirect('super-admin/login');
        }

        $full_name = trim((string)$this->input->post('profile_full_name'));
        $email = trim((string)$this->input->post('profile_email_address'));
        $phone = trim((string)$this->input->post('profile_phone'));
        $password = (string)$this->input->post('profile_password');
        $confirm_password = (string)$this->input->post('profile_confirm_password');

        if ($full_name === '' || $email === '' || $phone === '') {
            $this->session->set_flashdata('exception_1', 'Name, email, and phone are required.');
            redirect('super-admin/settings');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('exception_1', 'Profile email is invalid.');
            redirect('super-admin/settings');
        }
        if ($this->Super_admin_model->superAdminExistsByEmailOrPhone($email, $phone, $user_id)) {
            $this->session->set_flashdata('exception_1', 'Another super admin already uses this email or phone.');
            redirect('super-admin/settings');
        }
        if ($password !== '') {
            if (strlen($password) < 6) {
                $this->session->set_flashdata('exception_1', 'New password must be at least 6 characters.');
                redirect('super-admin/settings');
            }
            if ($password !== $confirm_password) {
                $this->session->set_flashdata('exception_1', 'New password and confirmation do not match.');
                redirect('super-admin/settings');
            }
        }

        $ok = $this->Super_admin_model->updateSuperAdminProfile($user_id, [
            'full_name' => $full_name,
            'email_address' => $email,
            'phone' => $phone,
            'password' => $password
        ]);
        if ($ok) {
            $this->session->set_userdata('super_admin_name', $full_name);
            $this->session->set_userdata('super_admin_email', $email);
            $this->session->set_flashdata('exception', 'Profile updated successfully.');
        } else {
            $this->session->set_flashdata('exception_1', 'Could not update your profile.');
        }
        redirect('super-admin/settings');
    }

    public function settings() {
        $this->requireSuperAdmin();

        if ($this->input->post('submit')) {
            $current_settings = $this->Super_admin_model->getGatewaySettings();
            $gateway_name = trim((string)$this->input->post('gateway_name'));
            if ($gateway_name === '') {
                $gateway_name = 'Paystack';
            }

            $paystack_status = trim((string)$this->input->post('paystack_status'));
            if ($paystack_status === '') {
                $paystack_status = 'Enable';
            }
            $intasend_status = trim((string)$this->input->post('intasend_status'));
            if ($intasend_status === '') {
                $intasend_status = 'Disable';
            }
            $smtp_status = trim((string)$this->input->post('smtp_status'));
            if ($smtp_status === '') {
                $smtp_status = 'Disable';
            }
            $sms_status = trim((string)$this->input->post('sms_status'));
            if ($sms_status === '') {
                $sms_status = 'Disable';
            }
            $sms_provider = trim((string)$this->input->post('sms_provider'));
            if ($sms_provider === '') {
                $sms_provider = 'Onfon';
            }

            $payload = [
                'gateway_name' => $gateway_name,
                'status' => trim((string)$this->input->post('status')),
                'paystack_status' => $paystack_status,
                'paystack_public_key' => trim((string)$this->input->post('paystack_public_key')),
                'paystack_secret_key' => trim((string)$this->input->post('paystack_secret_key')),
                'intasend_status' => $intasend_status,
                'intasend_publishable_key' => trim((string)$this->input->post('intasend_publishable_key')),
                'intasend_secret_key' => trim((string)$this->input->post('intasend_secret_key')),
                'intasend_test_mode' => (int)$this->input->post('intasend_test_mode') === 1 ? 1 : 0,
                'intasend_base_url' => trim((string)$this->input->post('intasend_base_url')),
                'currency' => strtoupper(trim((string)$this->input->post('currency'))),
                'notice_days' => (int)$this->input->post('notice_days'),
                'auto_invoice_days' => (int)$this->input->post('auto_invoice_days'),
                'grace_days' => (int)$this->input->post('grace_days'),
                'trial_default_days' => (int)$this->input->post('trial_default_days'),
                'smtp_status' => $smtp_status,
                'smtp_host' => trim((string)$this->input->post('smtp_host')),
                'smtp_port' => (int)$this->input->post('smtp_port'),
                'smtp_encryption' => trim((string)$this->input->post('smtp_encryption')),
                'smtp_username' => trim((string)$this->input->post('smtp_username')),
                'smtp_password' => trim((string)$this->input->post('smtp_password')),
                'smtp_from_email' => trim((string)$this->input->post('smtp_from_email')),
                'smtp_from_name' => trim((string)$this->input->post('smtp_from_name')),
                'reminder_days' => trim((string)$this->input->post('reminder_days')),
                'sms_status' => $sms_status,
                'sms_provider' => $sms_provider,
                'sms_onfon_api_key' => trim((string)$this->input->post('sms_onfon_api_key')),
                'sms_onfon_client_id' => trim((string)$this->input->post('sms_onfon_client_id')),
                'sms_onfon_access_key' => trim((string)$this->input->post('sms_onfon_access_key')),
                'sms_onfon_sender_id' => trim((string)$this->input->post('sms_onfon_sender_id')),
                'updated_by' => (int)$this->session->userdata('super_admin_user_id')
            ];

            if ($payload['currency'] === '') {
                $payload['currency'] = 'KES';
            }
            if ($payload['notice_days'] <= 0) {
                $payload['notice_days'] = 7;
            }
            if ($payload['auto_invoice_days'] <= 0) {
                $payload['auto_invoice_days'] = $payload['notice_days'];
            }
            if ($payload['trial_default_days'] <= 0) {
                $payload['trial_default_days'] = 14;
            }
            if ($payload['status'] === '') {
                $payload['status'] = 'Enable';
            }
            if ($payload['smtp_port'] <= 0) {
                $payload['smtp_port'] = 587;
            }
            if ($payload['smtp_encryption'] === '') {
                $payload['smtp_encryption'] = 'tls';
            }
            if ($payload['reminder_days'] === '') {
                $payload['reminder_days'] = '14,7,3,1,0';
            }
            if ($payload['intasend_base_url'] === '') {
                $payload['intasend_base_url'] = 'https://api.intasend.com';
            }
            if ($payload['sms_provider'] === '') {
                $payload['sms_provider'] = 'Onfon';
            }

            $sensitive_fields = [
                'paystack_public_key',
                'paystack_secret_key',
                'intasend_publishable_key',
                'intasend_secret_key',
                'smtp_password',
                'sms_onfon_api_key',
                'sms_onfon_access_key'
            ];
            foreach ($sensitive_fields as $field) {
                if ($payload[$field] === '' && isset($current_settings->$field)) {
                    $payload[$field] = (string)$current_settings->$field;
                }
            }

            $this->Super_admin_model->saveGatewaySettings($payload);
            $this->session->set_flashdata('exception', 'SaaS gateway settings updated');
            redirect('super-admin/settings');
        }

        $data = [];
        $data['settings'] = $this->Super_admin_model->getGatewaySettings();
        $data['super_admins'] = $this->Super_admin_model->getSuperAdmins();
        $data['current_admin'] = $this->Super_admin_model->getSuperAdminById((int)$this->session->userdata('super_admin_user_id'));
        $this->load->view('super_admin/settings', $data);
    }

    public function sendBulkSms() {
        $this->requireSuperAdmin();
        $settings = $this->Super_admin_model->getGatewaySettings();
        if (!$settings) {
            $this->session->set_flashdata('exception_1', 'Gateway settings not found.');
            redirect('super-admin/tenants');
        }
        if (strtolower((string)$settings->sms_status) !== 'enable') {
            $this->session->set_flashdata('exception_1', 'SMS is disabled in super admin settings.');
            redirect('super-admin/tenants');
        }

        $credentials = [
            'api_key' => trim((string)$settings->sms_onfon_api_key),
            'client_id' => trim((string)$settings->sms_onfon_client_id),
            'access_key' => trim((string)$settings->sms_onfon_access_key),
            'sender_id' => trim((string)$settings->sms_onfon_sender_id),
        ];
        foreach ($credentials as $name => $value) {
            if ($value === '') {
                $this->session->set_flashdata('exception_1', 'Bulk SMS failed: missing Onfon credential `' . $name . '`.');
                redirect('super-admin/tenants');
            }
        }

        $target = strtolower(trim((string)$this->input->post('sms_target')));
        if ($target === '') {
            $target = 'due_soon';
        }
        $template = trim((string)$this->input->post('sms_message'));
        if ($template === '') {
            $this->session->set_flashdata('exception_1', 'SMS message is required.');
            redirect('super-admin/tenants');
        }
        $tenant_rows = $this->Super_admin_model->getTenants();
        $notice_days = (int)$settings->notice_days;
        if ($notice_days <= 0) {
            $notice_days = 7;
        }
        $selected_company_ids = $this->input->post('selected_company_ids');
        if (!is_array($selected_company_ids)) {
            $selected_company_ids = [];
        }
        $selected_company_ids = array_map('intval', $selected_company_ids);
        $selected_company_ids = array_values(array_unique(array_filter($selected_company_ids)));

        $custom_numbers_raw = trim((string)$this->input->post('custom_numbers'));
        $custom_numbers = [];
        if ($custom_numbers_raw !== '') {
            $parts = preg_split('/[\s,;]+/', $custom_numbers_raw);
            foreach ($parts as $part) {
                $part = trim((string)$part);
                if ($part !== '') {
                    $custom_numbers[] = $part;
                }
            }
        }

        $recipients = [];
        $today_ts = strtotime(date('Y-m-d'));
        foreach ($tenant_rows as $tenant) {
            $days_left = 9999;
            if (!empty($tenant->expired_date)) {
                $days_left = (int)floor((strtotime((string)$tenant->expired_date) - $today_ts) / 86400);
            }
            $include = false;
            if ($target === 'all') {
                $include = true;
            } elseif ($target === 'due_soon') {
                $include = ($days_left <= $notice_days);
            } elseif ($target === 'overdue') {
                $include = ($days_left < 0);
            } elseif ($target === 'selected') {
                $include = in_array((int)$tenant->id, $selected_company_ids, true);
            }
            if (!$include) {
                continue;
            }
            $phone = trim((string)$tenant->billing_sms_phone);
            if ($phone === '') {
                $phone = trim((string)$tenant->billing_phone);
            }
            if ($phone === '') {
                $phone = trim((string)$tenant->phone);
            }
            if ($phone === '') {
                continue;
            }
            $recipients[] = [
                'company_id' => (int)$tenant->id,
                'business_name' => (string)$tenant->business_name,
                'billing_contact_name' => (string)$tenant->billing_contact_name,
                'phone' => $phone,
                'days_left' => $days_left
            ];
        }

        if ($target === 'custom') {
            foreach ($custom_numbers as $num) {
                $recipients[] = [
                    'company_id' => 0,
                    'business_name' => 'Custom Recipient',
                    'billing_contact_name' => 'Customer',
                    'phone' => $num,
                    'days_left' => 0
                ];
            }
        }

        if (empty($recipients)) {
            $this->session->set_flashdata('exception_1', 'No valid recipients found for selected target.');
            redirect('super-admin/tenants');
        }

        $campaign_key = 'SA_SMS_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
        $summary = [
            'campaign_key' => $campaign_key,
            'target' => $target,
            'total' => count($recipients),
            'sent' => 0,
            'failed' => 0,
            'errors' => []
        ];
        $user_id = (int)$this->session->userdata('super_admin_user_id');
        foreach ($recipients as $recipient) {
            $invoice = $recipient['company_id'] > 0 ? $this->Super_admin_model->getLatestPendingInvoice($recipient['company_id']) : null;
            $amount = $invoice ? number_format((float)$invoice->amount, 2) : '0.00';
            $currency = $invoice && !empty($invoice->currency) ? (string)$invoice->currency : (string)$settings->currency;
            $due_date = $invoice && !empty($invoice->due_date) ? (string)$invoice->due_date : 'N/A';
            $invoice_no = $invoice && !empty($invoice->invoice_no) ? (string)$invoice->invoice_no : 'N/A';
            $message = strtr($template, [
                '{business_name}' => $recipient['business_name'],
                '{contact_name}' => $recipient['billing_contact_name'] !== '' ? $recipient['billing_contact_name'] : $recipient['business_name'],
                '{amount}' => $amount,
                '{currency}' => $currency ?: 'KES',
                '{due_date}' => $due_date,
                '{invoice_no}' => $invoice_no,
                '{days_left}' => (string)$recipient['days_left']
            ]);

            $response = $this->sendOnfonSms($recipient['phone'], $message, $credentials);
            $decoded = json_decode((string)$response, true);
            $ok = $this->isOnfonSmsSuccess($decoded);
            $this->Super_admin_model->logSmsSend([
                'campaign_key' => $campaign_key,
                'company_id' => (int)$recipient['company_id'],
                'business_name' => $recipient['business_name'],
                'recipient_phone' => $recipient['phone'],
                'message' => $message,
                'status' => $ok ? 'Sent' : 'Failed',
                'provider_response' => is_array($decoded) ? json_encode($decoded) : mb_substr((string)$response, 0, 1000),
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => $user_id
            ]);
            if ($ok) {
                $summary['sent']++;
            } else {
                $summary['failed']++;
                if (count($summary['errors']) < 10) {
                    $summary['errors'][] = $recipient['phone'] . ': ' . (is_array($decoded) ? json_encode($decoded) : (string)$response);
                }
            }
        }

        $this->session->set_flashdata('sa_bulk_sms_summary', json_encode($summary, JSON_PRETTY_PRINT));
        if ($summary['failed'] > 0) {
            $this->session->set_flashdata('exception_1', 'Bulk SMS completed with errors. Sent: ' . $summary['sent'] . ', Failed: ' . $summary['failed']);
        } else {
            $this->session->set_flashdata('exception', 'Bulk SMS sent successfully. Total sent: ' . $summary['sent']);
        }
        redirect('super-admin/tenants');
    }

    public function sendTestEmail() {
        $this->requireSuperAdmin();
        $settings = $this->Super_admin_model->getGatewaySettings();
        $to_email = trim((string)$this->input->post('test_email'));
        if ($to_email === '') {
            $to_email = (string)$this->session->userdata('super_admin_email');
        }
        if ($to_email === '') {
            $this->session->set_flashdata('exception_1', 'Provide a test email address.');
            redirect('super-admin/settings');
        }

        $error = '';
        $ok = $this->Super_admin_model->sendTestEmail($to_email, $settings, $error);
        if ($ok) {
            $this->session->set_flashdata('exception', 'Test email sent to ' . $to_email);
        } else {
            $this->session->set_flashdata('exception_1', 'SMTP test failed: ' . $error);
        }
        redirect('super-admin/settings');
    }

    public function testIntaSend() {
        $this->requireSuperAdmin();
        $settings = $this->Super_admin_model->getGatewaySettings();
        if (!$settings) {
            $this->session->set_flashdata('exception_1', 'Super admin settings were not found.');
            redirect('super-admin/settings');
        }
        if (empty($settings->intasend_publishable_key)) {
            $this->session->set_flashdata('exception_1', 'IntaSend publishable key is required for test.');
            redirect('super-admin/settings');
        }

        $email = trim((string)$this->input->post('test_intasend_email'));
        if ($email === '') {
            $email = trim((string)$this->session->userdata('super_admin_email'));
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set_flashdata('exception_1', 'Enter a valid test email for IntaSend.');
            redirect('super-admin/settings');
        }

        $amount = (float)$this->input->post('test_intasend_amount');
        if ($amount <= 0) {
            $amount = 100;
        }
        $currency = strtoupper(trim((string)$this->input->post('test_intasend_currency')));
        if ($currency === '') {
            $currency = strtoupper((string)$settings->currency ?: 'KES');
        }
        $base_url = trim((string)$settings->intasend_base_url);
        if ($base_url === '') {
            $base_url = 'https://api.intasend.com';
        }
        $base_url = rtrim($base_url, '/');
        $reference = 'SA_TEST_' . date('YmdHis') . '_' . mt_rand(1000, 9999);
        $payload = [
            'email' => $email,
            'amount' => $amount,
            'currency' => $currency,
            'api_ref' => $reference,
            'comment' => 'Super admin IntaSend integration test'
        ];
        $redirect_url = base_url('super-admin/settings');
        if ($this->isSafeIntaSendRedirectUrl($redirect_url)) {
            $payload['redirect_url'] = $redirect_url;
        }

        $result = $this->callIntaSend($base_url . '/api/v1/checkout/', $payload, (string)$settings->intasend_publishable_key, 'public');
        if (!$result['ok']) {
            $this->session->set_flashdata('exception_1', 'IntaSend test failed: ' . $result['message']);
            redirect('super-admin/settings');
        }

        $decoded = $result['response'];
        $checkout_url = $this->extractIntaSendCheckoutUrl($decoded);
        $this->session->set_flashdata('sa_intasend_test_response', json_encode($decoded, JSON_PRETTY_PRINT));
        if ($checkout_url === '') {
            $this->session->set_flashdata('exception_1', 'IntaSend test ran but checkout URL is missing in provider response.');
            redirect('super-admin/settings');
        }

        $this->session->set_flashdata('exception', 'IntaSend test initialized successfully. Checkout URL returned.');
        redirect('super-admin/settings');
    }

    public function testSms() {
        $this->requireSuperAdmin();
        $settings = $this->Super_admin_model->getGatewaySettings();
        if (!$settings) {
            $this->session->set_flashdata('exception_1', 'Super admin settings were not found.');
            redirect('super-admin/settings');
        }

        $phone = trim((string)$this->input->post('test_sms_phone'));
        $message = trim((string)$this->input->post('test_sms_message'));
        if ($phone === '' || $message === '') {
            $this->session->set_flashdata('exception_1', 'Test SMS phone and message are required.');
            redirect('super-admin/settings');
        }
        if (strtolower((string)$settings->sms_status) !== 'enable') {
            $this->session->set_flashdata('exception_1', 'SMS is disabled in super admin settings.');
            redirect('super-admin/settings');
        }

        $credentials = [
            'api_key' => trim((string)$settings->sms_onfon_api_key),
            'client_id' => trim((string)$settings->sms_onfon_client_id),
            'access_key' => trim((string)$settings->sms_onfon_access_key),
            'sender_id' => trim((string)$settings->sms_onfon_sender_id),
        ];
        foreach ($credentials as $name => $value) {
            if ($value === '') {
                $this->session->set_flashdata('exception_1', 'SMS test failed: missing Onfon credential `' . $name . '`.');
                redirect('super-admin/settings');
            }
        }

        $response = $this->sendOnfonSms($phone, $message, $credentials);
        $decoded = json_decode((string)$response, true);
        $is_success = $this->isOnfonSmsSuccess($decoded);
        $this->session->set_flashdata('sa_sms_test_response', is_array($decoded) ? json_encode($decoded, JSON_PRETTY_PRINT) : (string)$response);

        if ($is_success) {
            $this->session->set_flashdata('exception', 'SMS test sent successfully.');
        } else {
            $this->session->set_flashdata('exception_1', 'SMS test failed. Check Onfon credentials and sender setup.');
        }
        redirect('super-admin/settings');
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
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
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

    private function extractIntaSendCheckoutUrl($decoded) {
        if (!is_array($decoded)) {
            return '';
        }
        if (isset($decoded['url']) && $decoded['url']) {
            return (string)$decoded['url'];
        }
        if (isset($decoded['checkout_url']) && $decoded['checkout_url']) {
            return (string)$decoded['checkout_url'];
        }
        if (isset($decoded['data']['url']) && $decoded['data']['url']) {
            return (string)$decoded['data']['url'];
        }
        return '';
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

    private function normalizeKenyaPhone($phone) {
        $phone = preg_replace('/\D+/', '', (string)$phone);
        if ($phone === '') {
            return '';
        }
        if (strpos($phone, '0') === 0) {
            return '254' . substr($phone, 1);
        }
        if (strlen($phone) === 9 && (strpos($phone, '7') === 0 || strpos($phone, '1') === 0)) {
            return '254' . $phone;
        }
        return $phone;
    }

    private function sendOnfonSms($phone, $message, $credentials) {
        $phone = $this->normalizeKenyaPhone($phone);
        if ($phone === '') {
            return json_encode([
                'ErrorCode' => 500,
                'ErrorDescription' => 'Invalid destination number'
            ]);
        }

        $payload = [
            'SenderId' => (string)$credentials['sender_id'],
            'IsUnicode' => false,
            'IsFlash' => false,
            'MessageParameters' => [
                [
                    'Number' => $phone,
                    'Text' => (string)$message
                ]
            ],
            'ApiKey' => preg_replace('/\s+/', '', (string)$credentials['api_key']),
            'ClientId' => trim((string)$credentials['client_id'])
        ];

        $request_body = json_encode($payload);
        $access_key = preg_replace('/\s+/', '', (string)$credentials['access_key']);
        $client_id = trim((string)$credentials['client_id']);
        $api_key = preg_replace('/\s+/', '', (string)$credentials['api_key']);
        $attempts = [
            [
                'url' => 'https://api.onfonmedia.co.ke/v1/sms/SendBulkSMS',
                'headers' => [
                    'AccessKey: ' . $access_key,
                    'Content-Type: application/json',
                    'ClientId: ' . $client_id,
                    'ApiKey: ' . $api_key
                ]
            ],
            [
                'url' => 'https://api.onfonmedia.co.ke/v1/sms/SendBulkSMS',
                'headers' => [
                    'Accesskey: ' . $access_key,
                    'Content-Type: application/json',
                    'ClientId: ' . $client_id,
                    'ApiKey: ' . $api_key
                ]
            ],
            [
                'url' => 'https://api.onfonmedia.com/v1/sms/SendBulkSMS',
                'headers' => [
                    'AccessKey: ' . $access_key,
                    'Content-Type: application/json',
                    'ClientId: ' . $client_id,
                    'ApiKey: ' . $api_key
                ]
            ]
        ];

        $last_response = '';
        foreach ($attempts as $attempt) {
            $ch = curl_init($attempt['url']);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $attempt['headers']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $request_body);
            $response = curl_exec($ch);
            if ($response === false) {
                $response = json_encode([
                    'ErrorCode' => 500,
                    'ErrorDescription' => curl_error($ch)
                ]);
            }
            curl_close($ch);
            $last_response = $response;
            $decoded = json_decode($response, true);
            if ($this->isOnfonSmsSuccess($decoded)) {
                return $response;
            }
        }
        return $last_response;
    }

    private function isOnfonSmsSuccess($decoded) {
        if (!is_array($decoded)) {
            return false;
        }
        if (isset($decoded['ErrorCode']) && (string)$decoded['ErrorCode'] === '0') {
            return true;
        }
        if (isset($decoded['Data'][0]['MessageErrorCode']) && (string)$decoded['Data'][0]['MessageErrorCode'] === '0') {
            return true;
        }
        return false;
    }

    public function runReminders() {
        if (!$this->isCli()) {
            $this->requireSuperAdmin();
        }

        $run_by = $this->isCli() ? 0 : (int)$this->session->userdata('super_admin_user_id');
        $stats = $this->Super_admin_model->processAutomatedReminders($run_by);

        if ($this->isCli()) {
            echo json_encode($stats) . PHP_EOL;
            return;
        }

        if (!empty($stats['errors'])) {
            $this->session->set_flashdata('exception_1', 'Reminder run completed with errors. Sent: ' . $stats['sent'] . ', Failed: ' . $stats['failed']);
        } else {
            $this->session->set_flashdata('exception', 'Reminder run completed. Sent: ' . $stats['sent'] . ', Skipped: ' . $stats['skipped']);
        }
        redirect('super-admin/dashboard');
    }
}
