<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Super_admin_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }


    private function hasColumn($table, $column) {
        $table = $this->db->escape_str($table);
        $column = $this->db->escape_str($column);
        $row = $this->db->query("SHOW COLUMNS FROM `$table` LIKE '$column'")->row();
        return !empty($row);
    }

    private function ensureColumn($table, $column, $definition) {
        if (!$this->hasColumn($table, $column)) {
            $table = $this->db->escape_str($table);
            $column = $this->db->escape_str($column);
            $this->db->query("ALTER TABLE `$table` ADD `$column` $definition");
        }
    }

    public function ensureSchema() {
        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_saas_billing_invoices` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `company_id` int(11) NOT NULL,
            `plan_id` int(11) DEFAULT NULL,
            `invoice_no` varchar(55) DEFAULT NULL,
            `description` varchar(255) DEFAULT NULL,
            `amount` decimal(15,2) NOT NULL DEFAULT 0.00,
            `currency` varchar(10) NOT NULL DEFAULT 'KES',
            `billing_cycle` varchar(20) NOT NULL DEFAULT 'monthly',
            `cycle_days` int(11) NOT NULL DEFAULT 30,
            `issued_date` date DEFAULT NULL,
            `due_date` date DEFAULT NULL,
            `status` varchar(20) NOT NULL DEFAULT 'Pending',
            `gateway` varchar(30) DEFAULT 'Paystack',
            `gateway_reference` varchar(150) DEFAULT NULL,
            `provider_checkout_id` varchar(150) DEFAULT NULL,
            `provider_invoice_id` varchar(150) DEFAULT NULL,
            `gateway_response` longtext DEFAULT NULL,
            `payment_link` varchar(255) DEFAULT NULL,
            `last_reminder_sent_at` datetime DEFAULT NULL,
            `paid_at` datetime DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            `updated_at` datetime DEFAULT NULL,
            `created_by` int(11) DEFAULT NULL,
            `del_status` varchar(10) NOT NULL DEFAULT 'Live',
            PRIMARY KEY (`id`),
            KEY `idx_company_status` (`company_id`,`status`),
            KEY `idx_invoice_no` (`invoice_no`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_saas_gateway_settings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `gateway_name` varchar(30) NOT NULL DEFAULT 'Paystack',
            `status` varchar(20) NOT NULL DEFAULT 'Enable',
            `public_key` varchar(255) DEFAULT NULL,
            `secret_key` varchar(255) DEFAULT NULL,
            `paystack_status` varchar(20) NOT NULL DEFAULT 'Enable',
            `paystack_public_key` varchar(255) DEFAULT NULL,
            `paystack_secret_key` varchar(255) DEFAULT NULL,
            `intasend_status` varchar(20) NOT NULL DEFAULT 'Disable',
            `intasend_publishable_key` varchar(255) DEFAULT NULL,
            `intasend_secret_key` varchar(255) DEFAULT NULL,
            `intasend_test_mode` tinyint(1) NOT NULL DEFAULT 1,
            `intasend_base_url` varchar(255) DEFAULT 'https://api.intasend.com',
            `currency` varchar(10) NOT NULL DEFAULT 'KES',
            `notice_days` int(11) NOT NULL DEFAULT 7,
            `auto_invoice_days` int(11) NOT NULL DEFAULT 7,
            `grace_days` int(11) NOT NULL DEFAULT 0,
            `trial_default_days` int(11) NOT NULL DEFAULT 14,
            `smtp_status` varchar(20) NOT NULL DEFAULT 'Disable',
            `smtp_host` varchar(255) DEFAULT NULL,
            `smtp_port` int(11) DEFAULT 587,
            `smtp_encryption` varchar(20) DEFAULT 'tls',
            `smtp_username` varchar(255) DEFAULT NULL,
            `smtp_password` varchar(255) DEFAULT NULL,
            `smtp_from_email` varchar(255) DEFAULT NULL,
            `smtp_from_name` varchar(255) DEFAULT NULL,
            `reminder_days` varchar(100) DEFAULT '14,7,3,1,0',
            `sms_status` varchar(20) NOT NULL DEFAULT 'Disable',
            `sms_provider` varchar(30) NOT NULL DEFAULT 'Onfon',
            `sms_onfon_api_key` varchar(255) DEFAULT NULL,
            `sms_onfon_client_id` varchar(255) DEFAULT NULL,
            `sms_onfon_access_key` varchar(255) DEFAULT NULL,
            `sms_onfon_sender_id` varchar(100) DEFAULT NULL,
            `last_reminder_run_at` datetime DEFAULT NULL,
            `updated_at` datetime DEFAULT NULL,
            `updated_by` int(11) DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_saas_reminder_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `invoice_id` int(11) NOT NULL,
            `company_id` int(11) NOT NULL,
            `reminder_key` varchar(30) NOT NULL,
            `days_left` int(11) DEFAULT NULL,
            `sent_to` varchar(255) DEFAULT NULL,
            `status` varchar(20) NOT NULL DEFAULT 'Sent',
            `response` text DEFAULT NULL,
            `sent_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_invoice_reminder` (`invoice_id`,`reminder_key`),
            KEY `idx_company_sent` (`company_id`,`sent_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_saas_tenant_billing_details` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `company_id` int(11) NOT NULL,
            `billing_company_name` varchar(150) DEFAULT NULL,
            `billing_contact_name` varchar(150) DEFAULT NULL,
            `billing_email` varchar(150) DEFAULT NULL,
            `billing_phone` varchar(50) DEFAULT NULL,
            `billing_sms_phone` varchar(50) DEFAULT NULL,
            `billing_address` varchar(255) DEFAULT NULL,
            `tax_number` varchar(100) DEFAULT NULL,
            `invoice_note` varchar(255) DEFAULT NULL,
            `created_at` datetime DEFAULT NULL,
            `updated_at` datetime DEFAULT NULL,
            `created_by` int(11) DEFAULT NULL,
            `updated_by` int(11) DEFAULT NULL,
            `del_status` varchar(10) NOT NULL DEFAULT 'Live',
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_company` (`company_id`),
            KEY `idx_company` (`company_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->db->query("CREATE TABLE IF NOT EXISTS `tbl_saas_sms_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `campaign_key` varchar(80) NOT NULL,
            `company_id` int(11) DEFAULT NULL,
            `business_name` varchar(150) DEFAULT NULL,
            `recipient_phone` varchar(50) DEFAULT NULL,
            `message` text,
            `status` varchar(20) NOT NULL DEFAULT 'Failed',
            `provider_response` text,
            `created_at` datetime DEFAULT NULL,
            `created_by` int(11) DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_campaign` (`campaign_key`),
            KEY `idx_company_created` (`company_id`,`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->ensureColumn('tbl_saas_billing_invoices', 'provider_checkout_id', "varchar(150) DEFAULT NULL AFTER `gateway_reference`");
        $this->ensureColumn('tbl_saas_billing_invoices', 'provider_invoice_id', "varchar(150) DEFAULT NULL AFTER `provider_checkout_id`");
        $this->ensureColumn('tbl_saas_billing_invoices', 'last_reminder_sent_at', "datetime DEFAULT NULL AFTER `payment_link`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'paystack_status', "varchar(20) NOT NULL DEFAULT 'Enable' AFTER `secret_key`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'paystack_public_key', "varchar(255) DEFAULT NULL AFTER `paystack_status`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'paystack_secret_key', "varchar(255) DEFAULT NULL AFTER `paystack_public_key`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'intasend_status', "varchar(20) NOT NULL DEFAULT 'Disable' AFTER `paystack_secret_key`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'intasend_publishable_key', "varchar(255) DEFAULT NULL AFTER `intasend_status`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'intasend_secret_key', "varchar(255) DEFAULT NULL AFTER `intasend_publishable_key`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'intasend_test_mode', "tinyint(1) NOT NULL DEFAULT 1 AFTER `intasend_secret_key`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'intasend_base_url', "varchar(255) DEFAULT 'https://api.intasend.com' AFTER `intasend_test_mode`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'smtp_status', "varchar(20) NOT NULL DEFAULT 'Disable' AFTER `trial_default_days`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'smtp_host', "varchar(255) DEFAULT NULL AFTER `smtp_status`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'smtp_port', "int(11) DEFAULT 587 AFTER `smtp_host`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'smtp_encryption', "varchar(20) DEFAULT 'tls' AFTER `smtp_port`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'smtp_username', "varchar(255) DEFAULT NULL AFTER `smtp_encryption`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'smtp_password', "varchar(255) DEFAULT NULL AFTER `smtp_username`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'smtp_from_email', "varchar(255) DEFAULT NULL AFTER `smtp_password`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'smtp_from_name', "varchar(255) DEFAULT NULL AFTER `smtp_from_email`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'reminder_days', "varchar(100) DEFAULT '14,7,3,1,0' AFTER `smtp_from_name`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'sms_status', "varchar(20) NOT NULL DEFAULT 'Disable' AFTER `reminder_days`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'sms_provider', "varchar(30) NOT NULL DEFAULT 'Onfon' AFTER `sms_status`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'sms_onfon_api_key', "varchar(255) DEFAULT NULL AFTER `sms_provider`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'sms_onfon_client_id', "varchar(255) DEFAULT NULL AFTER `sms_onfon_api_key`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'sms_onfon_access_key', "varchar(255) DEFAULT NULL AFTER `sms_onfon_client_id`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'sms_onfon_sender_id', "varchar(100) DEFAULT NULL AFTER `sms_onfon_access_key`");
        $this->ensureColumn('tbl_saas_gateway_settings', 'last_reminder_run_at', "datetime DEFAULT NULL AFTER `reminder_days`");

        $exists = $this->db->query("SELECT id FROM tbl_saas_gateway_settings WHERE id=1")->row();
        if (!$exists) {
            $company = $this->db->query("SELECT payment_api_setting FROM tbl_companies WHERE id=1 LIMIT 1")->row();
            $pub = '';
            $sec = '';
            $currency = 'KES';
            if ($company && !empty($company->payment_api_setting)) {
                $payment_api = json_decode($company->payment_api_setting);
                if ($payment_api) {
                    $pub = isset($payment_api->paystack_public_key) ? (string)$payment_api->paystack_public_key : '';
                    $sec = isset($payment_api->paystack_secret_key) ? (string)$payment_api->paystack_secret_key : '';
                    $currency = isset($payment_api->paystack_currency) && $payment_api->paystack_currency ? strtoupper((string)$payment_api->paystack_currency) : 'KES';
                }
            }
            $this->db->insert('tbl_saas_gateway_settings', [
                'id' => 1,
                'gateway_name' => 'Paystack',
                'status' => 'Enable',
                'public_key' => $pub,
                'secret_key' => $sec,
                'paystack_status' => 'Enable',
                'paystack_public_key' => $pub,
                'paystack_secret_key' => $sec,
                'intasend_status' => 'Disable',
                'intasend_test_mode' => 1,
                'intasend_base_url' => 'https://api.intasend.com',
                'currency' => $currency,
                'notice_days' => 7,
                'auto_invoice_days' => 7,
                'grace_days' => 0,
                'trial_default_days' => 14,
                'smtp_status' => 'Disable',
                'smtp_port' => 587,
                'smtp_encryption' => 'tls',
                'reminder_days' => '14,7,3,1,0',
                'sms_status' => 'Disable',
                'sms_provider' => 'Onfon',
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
    }

    public function getSuperAdminByCredentials($username, $password_hash) {
        $username = $this->db->escape_str($username);
        $password_hash = $this->db->escape_str($password_hash);
        return $this->db->query("SELECT * FROM tbl_users
            WHERE del_status='Live'
              AND role='1'
              AND company_id='1'
              AND is_saas='Yes'
              AND will_login='Yes'
              AND active_status='Active'
              AND password='$password_hash'
              AND (email_address='$username' OR phone='$username')
            ORDER BY id ASC
            LIMIT 1")->row();
    }

    public function getSuperAdmins() {
        return $this->db->query("SELECT id, full_name, email_address, phone, active_status, account_creation_date
            FROM tbl_users
            WHERE del_status='Live' AND role='1' AND company_id='1' AND is_saas='Yes' AND will_login='Yes'
            ORDER BY id ASC")->result();
    }

    public function getSuperAdminById($id) {
        $id = (int)$id;
        return $this->db->query("SELECT id, full_name, email_address, phone, active_status, account_creation_date
            FROM tbl_users
            WHERE id=$id AND del_status='Live' AND role='1' AND company_id='1' AND is_saas='Yes' AND will_login='Yes'
            LIMIT 1")->row();
    }

    public function getUserById($id) {
        $id = (int)$id;
        return $this->db->query("SELECT * FROM tbl_users WHERE id=$id AND del_status='Live' LIMIT 1")->row();
    }

    public function superAdminExistsByEmailOrPhone($email, $phone, $exclude_id = 0) {
        $email = $this->db->escape_str((string)$email);
        $phone = $this->db->escape_str((string)$phone);
        $exclude_where = ((int)$exclude_id > 0) ? " AND id!=" . (int)$exclude_id : '';
        $row = $this->db->query("SELECT id FROM tbl_users
            WHERE del_status='Live' AND role='1' AND company_id='1' AND is_saas='Yes' AND will_login='Yes'
              AND (email_address='$email' OR phone='$phone')$exclude_where
            LIMIT 1")->row();
        return !empty($row);
    }

    public function tenantAdminExistsByEmailOrPhone($email, $phone, $company_id, $exclude_id = 0) {
        $company_id = (int)$company_id;
        if ($company_id <= 0) {
            return false;
        }
        $email = $this->db->escape_str((string)$email);
        $phone = $this->db->escape_str((string)$phone);
        $exclude_where = ((int)$exclude_id > 0) ? " AND id!=" . (int)$exclude_id : '';
        $row = $this->db->query("SELECT id FROM tbl_users
            WHERE del_status='Live'
              AND company_id=$company_id
              AND will_login='Yes'
              AND (email_address='$email' OR phone='$phone')$exclude_where
            LIMIT 1")->row();
        return !empty($row);
    }

    private function getTenantAdminRoleId($company_id) {
        $company_id = (int)$company_id;
        if ($company_id <= 0) {
            return 1;
        }
        $row = $this->db->query("SELECT id FROM tbl_roles
            WHERE company_id=$company_id AND del_status='Live'
            ORDER BY (CASE WHEN LOWER(role_name) LIKE '%admin%' THEN 0 ELSE 1 END), id ASC
            LIMIT 1")->row();
        if ($row && (int)$row->id > 0) {
            return (int)$row->id;
        }
        return 1;
    }

    private function getTenantPrimaryOutletId($company_id) {
        $company_id = (int)$company_id;
        if ($company_id <= 0) {
            return '';
        }
        $row = $this->db->query("SELECT id FROM tbl_outlets
            WHERE company_id=$company_id AND del_status='Live'
            ORDER BY id ASC
            LIMIT 1")->row();
        return ($row && (int)$row->id > 0) ? (string)$row->id : '';
    }

    public function createTenantAdmin($company_id, $payload, $created_by = 0) {
        $company_id = (int)$company_id;
        if ($company_id <= 0) {
            return 0;
        }
        $full_name = isset($payload['full_name']) ? trim((string)$payload['full_name']) : '';
        $email = isset($payload['email_address']) ? trim((string)$payload['email_address']) : '';
        $phone = isset($payload['phone']) ? trim((string)$payload['phone']) : '';
        $password = isset($payload['password']) ? (string)$payload['password'] : '';
        if ($full_name === '' || $email === '' || $phone === '' || $password === '') {
            return 0;
        }

        $data = [
            'full_name' => $full_name,
            'phone' => $phone,
            'email_address' => $email,
            'password' => md5($password),
            'designation' => 'Admin',
            'open_cash_drawer' => 'No',
            'will_login' => 'Yes',
            'role' => $this->getTenantAdminRoleId($company_id),
            'account_creation_date' => date('Y-m-d H:i:s'),
            'active_status' => 'Active',
            'sale_price_modify' => 'Yes',
            'is_saas' => 'No',
            'outlet_id' => $this->getTenantPrimaryOutletId($company_id),
            'company_id' => $company_id,
            'del_status' => 'Live'
        ];
        $this->db->insert('tbl_users', $data);
        return (int)$this->db->insert_id();
    }

    public function createSuperAdmin($payload, $created_by = 0) {
        $data = [
            'full_name' => isset($payload['full_name']) ? trim((string)$payload['full_name']) : '',
            'phone' => isset($payload['phone']) ? trim((string)$payload['phone']) : '',
            'email_address' => isset($payload['email_address']) ? trim((string)$payload['email_address']) : '',
            'password' => isset($payload['password']) ? md5((string)$payload['password']) : '',
            'role' => 1,
            'company_id' => 1,
            'outlet_id' => 1,
            'will_login' => 'Yes',
            'sale_price_modify' => 'Yes',
            'active_status' => 'Active',
            'is_saas' => 'Yes',
            'account_creation_date' => date('Y-m-d H:i:s'),
            'del_status' => 'Live'
        ];
        if ($data['full_name'] === '' || $data['phone'] === '' || $data['email_address'] === '' || $data['password'] === '') {
            return 0;
        }
        $this->db->insert('tbl_users', $data);
        return (int)$this->db->insert_id();
    }

    public function updateSuperAdminProfile($id, $payload) {
        $id = (int)$id;
        if ($id <= 0) {
            return false;
        }
        $data = [
            'full_name' => isset($payload['full_name']) ? trim((string)$payload['full_name']) : '',
            'phone' => isset($payload['phone']) ? trim((string)$payload['phone']) : '',
            'email_address' => isset($payload['email_address']) ? trim((string)$payload['email_address']) : ''
        ];
        if (!empty($payload['password'])) {
            $data['password'] = md5((string)$payload['password']);
        }
        $this->db->where('id', $id);
        $this->db->where('role', 1);
        $this->db->where('company_id', 1);
        $this->db->where('is_saas', 'Yes');
        return $this->db->update('tbl_users', $data);
    }

    public function getGatewaySettings() {
        $this->ensureSchema();
        $row = $this->db->query("SELECT * FROM tbl_saas_gateway_settings WHERE id=1")->row();
        if (!$row) {
            return null;
        }
        if (empty($row->paystack_public_key)) {
            $row->paystack_public_key = (string)$row->public_key;
        }
        if (empty($row->paystack_secret_key)) {
            $row->paystack_secret_key = (string)$row->secret_key;
        }
        if (empty($row->reminder_days)) {
            $row->reminder_days = '14,7,3,1,0';
        }
        if (empty($row->intasend_base_url)) {
            $row->intasend_base_url = 'https://api.intasend.com';
        }
        if (empty($row->sms_status)) {
            $row->sms_status = 'Disable';
        }
        if (empty($row->sms_provider)) {
            $row->sms_provider = 'Onfon';
        }
        if (!isset($row->sms_onfon_api_key)) {
            $row->sms_onfon_api_key = '';
        }
        if (!isset($row->sms_onfon_client_id)) {
            $row->sms_onfon_client_id = '';
        }
        if (!isset($row->sms_onfon_access_key)) {
            $row->sms_onfon_access_key = '';
        }
        if (!isset($row->sms_onfon_sender_id)) {
            $row->sms_onfon_sender_id = '';
        }
        return $row;
    }

    public function saveGatewaySettings($data) {
        $this->ensureSchema();
        if (isset($data['paystack_public_key'])) {
            $data['public_key'] = $data['paystack_public_key'];
        }
        if (isset($data['paystack_secret_key'])) {
            $data['secret_key'] = $data['paystack_secret_key'];
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where('id', 1);
        return $this->db->update('tbl_saas_gateway_settings', $data);
    }

    public function getTenants() {
        $sql = "SELECT c.*, p.plan_name, p.price_interval,
            b.billing_company_name, b.billing_contact_name, b.billing_email, b.billing_phone, b.billing_sms_phone, b.billing_address, b.tax_number, b.invoice_note,
            (SELECT COUNT(*) FROM tbl_users u WHERE u.company_id = c.id AND u.del_status='Live') AS total_users,
            (SELECT COUNT(*) FROM tbl_outlets o WHERE o.company_id = c.id AND o.del_status='Live') AS total_outlets,
            (SELECT COUNT(*) FROM tbl_saas_billing_invoices i WHERE i.company_id = c.id AND i.del_status='Live' AND i.status IN ('Pending','Overdue')) AS pending_invoices
        FROM tbl_companies c
        LEFT JOIN tbl_pricing_plans p ON p.id = c.plan_id
        LEFT JOIN tbl_saas_tenant_billing_details b ON b.company_id = c.id AND b.del_status='Live'
        WHERE c.del_status='Live'
        ORDER BY CASE WHEN c.expired_date IS NULL THEN 1 ELSE 0 END, c.expired_date ASC, c.id DESC";
        return $this->db->query($sql)->result();
    }

    public function getTenantById($company_id) {
        $company_id = (int)$company_id;
        return $this->db->query("SELECT c.*, p.plan_name, p.price_interval,
            b.billing_company_name, b.billing_contact_name, b.billing_email, b.billing_phone, b.billing_sms_phone, b.billing_address, b.tax_number, b.invoice_note
            FROM tbl_companies c
            LEFT JOIN tbl_pricing_plans p ON p.id = c.plan_id
            LEFT JOIN tbl_saas_tenant_billing_details b ON b.company_id = c.id AND b.del_status='Live'
            WHERE c.id=$company_id
            LIMIT 1")->row();
    }

    public function saveTenantBillingDetails($company_id, $data, $user_id = 0) {
        $company_id = (int)$company_id;
        if ($company_id <= 0) {
            return false;
        }
        $exists = $this->db->query("SELECT id FROM tbl_saas_tenant_billing_details WHERE company_id=$company_id LIMIT 1")->row();
        $payload = [
            'billing_company_name' => isset($data['billing_company_name']) ? trim((string)$data['billing_company_name']) : '',
            'billing_contact_name' => isset($data['billing_contact_name']) ? trim((string)$data['billing_contact_name']) : '',
            'billing_email' => isset($data['billing_email']) ? trim((string)$data['billing_email']) : '',
            'billing_phone' => isset($data['billing_phone']) ? trim((string)$data['billing_phone']) : '',
            'billing_sms_phone' => isset($data['billing_sms_phone']) ? trim((string)$data['billing_sms_phone']) : '',
            'billing_address' => isset($data['billing_address']) ? trim((string)$data['billing_address']) : '',
            'tax_number' => isset($data['tax_number']) ? trim((string)$data['tax_number']) : '',
            'invoice_note' => isset($data['invoice_note']) ? trim((string)$data['invoice_note']) : '',
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => (int)$user_id,
            'del_status' => 'Live'
        ];

        if ($exists) {
            $this->db->where('company_id', $company_id);
            return $this->db->update('tbl_saas_tenant_billing_details', $payload);
        }

        $payload['company_id'] = $company_id;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $payload['created_by'] = (int)$user_id;
        return $this->db->insert('tbl_saas_tenant_billing_details', $payload);
    }

    public function logSmsSend($payload) {
        return $this->db->insert('tbl_saas_sms_logs', $payload);
    }

    public function getPlans() {
        return $this->db->query("SELECT * FROM tbl_pricing_plans WHERE del_status='Live' ORDER BY id DESC")->result();
    }

    public function savePlan($data, $id = 0) {
        if ($id > 0) {
            $this->db->where('id', $id);
            return $this->db->update('tbl_pricing_plans', $data);
        }
        return $this->db->insert('tbl_pricing_plans', $data);
    }

    public function getInvoices($company_id = 0, $limit = 200) {
        $company_where = ((int)$company_id > 0) ? " AND i.company_id=" . (int)$company_id : '';
        $limit = (int)$limit;
        $sql = "SELECT i.*, c.business_name, c.email AS company_email, c.phone AS company_phone
            FROM tbl_saas_billing_invoices i
            LEFT JOIN tbl_companies c ON c.id = i.company_id
            WHERE i.del_status='Live' $company_where
            ORDER BY i.id DESC
            LIMIT $limit";
        return $this->db->query($sql)->result();
    }

    public function getInvoiceById($invoice_id) {
        $invoice_id = (int)$invoice_id;
        $sql = "SELECT i.*, c.business_name, c.email AS company_email, c.phone AS company_phone
            FROM tbl_saas_billing_invoices i
            LEFT JOIN tbl_companies c ON c.id = i.company_id
            WHERE i.id=$invoice_id AND i.del_status='Live'
            LIMIT 1";
        return $this->db->query($sql)->row();
    }

    public function getLatestPendingInvoice($company_id) {
        $company_id = (int)$company_id;
        return $this->db->query("SELECT * FROM tbl_saas_billing_invoices
            WHERE company_id=$company_id AND del_status='Live' AND status IN ('Pending','Overdue')
            ORDER BY due_date ASC, id DESC
            LIMIT 1")->row();
    }

    public function syncPendingInvoiceToCurrentPlan($invoice_id) {
        $invoice_id = (int)$invoice_id;
        $invoice = $this->getInvoiceById($invoice_id);
        if (!$invoice) {
            return null;
        }
        if (!in_array((string)$invoice->status, ['Pending', 'Overdue'], true)) {
            return $invoice;
        }

        $company = $this->getTenantById((int)$invoice->company_id);
        if (!$company) {
            return $invoice;
        }

        $plan_amount = (float)$company->plan_cost;
        $billing_cycle = 'monthly';
        $cycle_days = 30;
        $plan_row = ((int)$company->plan_id > 0)
            ? $this->db->query("SELECT plan_cost, price_interval FROM tbl_pricing_plans WHERE id=" . (int)$company->plan_id . " LIMIT 1")->row()
            : null;
        if ($plan_row) {
            if ((float)$plan_row->plan_cost > 0) {
                $plan_amount = (float)$plan_row->plan_cost;
            }
            if (strtolower((string)$plan_row->price_interval) === 'yearly') {
                $billing_cycle = 'yearly';
                $cycle_days = 365;
            }
        }
        if ($plan_amount <= 0) {
            return $invoice;
        }

        $needs_update = false;
        $payload = ['updated_at' => date('Y-m-d H:i:s')];
        if ((float)$invoice->amount !== (float)$plan_amount) {
            $payload['amount'] = $plan_amount;
            $needs_update = true;
        }
        if (strtolower((string)$invoice->billing_cycle) !== $billing_cycle) {
            $payload['billing_cycle'] = $billing_cycle;
            $needs_update = true;
        }
        if ((int)$invoice->cycle_days !== (int)$cycle_days) {
            $payload['cycle_days'] = $cycle_days;
            $needs_update = true;
        }
        if (!$needs_update) {
            return $invoice;
        }

        $this->db->where('id', $invoice_id)->update('tbl_saas_billing_invoices', $payload);
        return $this->getInvoiceById($invoice_id);
    }

    public function createInvoice($data) {
        $settings = $this->getGatewaySettings();
        if (empty($data['gateway'])) {
            $data['gateway'] = $settings ? $settings->gateway_name : 'Paystack';
        }
        $this->db->insert('tbl_saas_billing_invoices', $data);
        return $this->db->insert_id();
    }

    public function markInvoicePaid($invoice_id, $reference = '', $gateway_response = '') {
        $invoice = $this->getInvoiceById($invoice_id);
        if (!$invoice) {
            return false;
        }
        if ($invoice->status === 'Paid') {
            return true;
        }
        $this->db->where('id', (int)$invoice_id);
        $this->db->update('tbl_saas_billing_invoices', [
            'status' => 'Paid',
            'gateway_reference' => $reference,
            'gateway_response' => $gateway_response,
            'paid_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        $company = $this->getTenantById($invoice->company_id);
        $days = (int)$invoice->cycle_days > 0 ? (int)$invoice->cycle_days : 30;
        $base_date = date('Y-m-d');
        if (!empty($company->expired_date) && $company->expired_date > $base_date) {
            $base_date = $company->expired_date;
        }
        $new_expiry = date('Y-m-d', strtotime($base_date . " +$days days"));
        $this->db->where('id', (int)$invoice->company_id);
        $this->db->update('tbl_companies', [
            'expired_date' => $new_expiry,
            'payment_clear' => 'Yes',
            'is_active' => 1,
            'del_status' => 'Live',
            'access_day' => $days
        ]);

        $gateway_name = strtoupper(trim((string)$invoice->gateway));
        if ($gateway_name === '') {
            $gateway_name = 'PAYSTACK';
        }
        $this->db->insert('tbl_payment_histories', [
            'payment_type' => 'SaaS-' . $gateway_name,
            'company_id' => $invoice->company_id,
            'payment_date' => date('Y-m-d'),
            'amount' => $invoice->amount,
            'trans_id' => $reference,
            'json_details' => $gateway_response,
            'del_status' => 'Live'
        ]);

        $this->notifySuperAdminsInvoicePaid($invoice, $company, $reference);
        return true;
    }

    public function applyTrial($company_id, $trial_days, $plan_id = 0) {
        $company = $this->getTenantById($company_id);
        if (!$company) {
            return false;
        }
        $trial_days = (int)$trial_days;
        if ($trial_days <= 0) {
            $trial_days = 14;
        }
        $start_date = date('Y-m-d');
        if (!empty($company->expired_date) && $company->expired_date > $start_date) {
            $start_date = $company->expired_date;
        }
        $update = [
            'expired_date' => date('Y-m-d', strtotime($start_date . " +$trial_days days")),
            'access_day' => $trial_days,
            'payment_clear' => 'Yes',
            'is_active' => 1,
            'del_status' => 'Live'
        ];
        if ((int)$plan_id > 0) {
            $update['plan_id'] = (int)$plan_id;
            $plan = $this->db->query("SELECT plan_cost FROM tbl_pricing_plans WHERE id=" . (int)$plan_id . " LIMIT 1")->row();
            if ($plan) {
                $update['plan_cost'] = $plan->plan_cost;
            }
        }
        $this->db->where('id', (int)$company_id);
        return $this->db->update('tbl_companies', $update);
    }

    public function autoCreateDueInvoiceIfNeeded($company_id, $created_by = 1) {
        $company = $this->getTenantById((int)$company_id);
        if (!$company || empty($company->expired_date)) {
            return null;
        }
        $settings = $this->getGatewaySettings();
        $notice_days = (int)$settings->notice_days > 0 ? (int)$settings->notice_days : 7;
        $auto_invoice_days = (int)$settings->auto_invoice_days > 0 ? (int)$settings->auto_invoice_days : $notice_days;
        $today = strtotime(date('Y-m-d'));
        $expiry = strtotime((string)$company->expired_date);
        if (!$expiry) {
            return null;
        }
        $days_left = (int)floor(($expiry - $today) / 86400);
        if ($days_left > $auto_invoice_days) {
            return null;
        }
        $plan_amount = (float)$company->plan_cost;
        $billing_cycle = 'monthly';
        $cycle_days = 30;
        $plan_row = ((int)$company->plan_id > 0)
            ? $this->db->query("SELECT plan_cost, price_interval FROM tbl_pricing_plans WHERE id=" . (int)$company->plan_id . " LIMIT 1")->row()
            : null;
        if ($plan_row) {
            if ((float)$plan_row->plan_cost > 0) {
                $plan_amount = (float)$plan_row->plan_cost;
            }
            if (strtolower((string)$plan_row->price_interval) === 'yearly') {
                $billing_cycle = 'yearly';
                $cycle_days = 365;
            }
        }
        if ($plan_amount <= 0) {
            $plan_amount = (float)$company->plan_cost;
        }

        $pending = $this->getLatestPendingInvoice((int)$company_id);
        if ($pending) {
            if ($pending->status === 'Pending' && strtotime((string)$pending->due_date) < $today) {
                $this->db->where('id', (int)$pending->id)->update('tbl_saas_billing_invoices', [
                    'status' => 'Overdue',
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                $pending->status = 'Overdue';
            }
            // Keep pending renewal invoice aligned with current plan pricing.
            $needs_sync = false;
            $sync_data = ['updated_at' => date('Y-m-d H:i:s')];
            if ((float)$pending->amount !== (float)$plan_amount && $plan_amount > 0) {
                $sync_data['amount'] = $plan_amount;
                $needs_sync = true;
            }
            if (strtolower((string)$pending->billing_cycle) !== $billing_cycle) {
                $sync_data['billing_cycle'] = $billing_cycle;
                $needs_sync = true;
            }
            if ((int)$pending->cycle_days !== (int)$cycle_days) {
                $sync_data['cycle_days'] = $cycle_days;
                $needs_sync = true;
            }
            if ($needs_sync) {
                $this->db->where('id', (int)$pending->id)->update('tbl_saas_billing_invoices', $sync_data);
                return $this->getInvoiceById((int)$pending->id);
            }
            return $pending;
        }

        $id = $this->createInvoice([
            'company_id' => (int)$company_id,
            'plan_id' => (int)$company->plan_id,
            'invoice_no' => 'SINV-' . (int)$company_id . '-' . date('YmdHis'),
            'description' => 'Subscription renewal invoice for ' . $company->business_name,
            'amount' => $plan_amount,
            'currency' => $settings->currency ?: 'KES',
            'billing_cycle' => $billing_cycle,
            'cycle_days' => $cycle_days,
            'issued_date' => date('Y-m-d'),
            'due_date' => $company->expired_date,
            'status' => ($days_left < 0) ? 'Overdue' : 'Pending',
            'gateway' => $settings->gateway_name ?: 'Paystack',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'created_by' => (int)$created_by,
            'del_status' => 'Live'
        ]);
        return $this->getInvoiceById($id);
    }

    public function getTenantSubscriptionAlert($company_id) {
        $company = $this->getTenantById((int)$company_id);
        if (!$company) {
            return null;
        }
        $settings = $this->getGatewaySettings();
        $notice_days = (int)$settings->notice_days > 0 ? (int)$settings->notice_days : 7;
        $today_ts = strtotime(date('Y-m-d'));
        $company_expiry_ts = !empty($company->expired_date) ? strtotime((string)$company->expired_date) : false;
        $invoice = $this->autoCreateDueInvoiceIfNeeded((int)$company_id, 1);
        if (!$invoice) {
            $invoice = $this->getLatestPendingInvoice((int)$company_id);
        }
        $invoice_due_ts = ($invoice && !empty($invoice->due_date)) ? strtotime((string)$invoice->due_date) : false;
        $days_left_company = $company_expiry_ts ? (int)floor(($company_expiry_ts - $today_ts) / 86400) : null;
        $days_left_invoice = $invoice_due_ts ? (int)floor(($invoice_due_ts - $today_ts) / 86400) : null;
        $days_left = ($days_left_company !== null) ? $days_left_company : $days_left_invoice;
        if ($days_left === null) {
            return null;
        }
        if (!(($days_left <= $notice_days) || ($days_left_invoice !== null && $days_left_invoice <= $notice_days))) {
            return null;
        }
        $display_expiry_date = $company->expired_date ?: (($invoice && !empty($invoice->due_date)) ? $invoice->due_date : '');
        return [
            'company_id' => (int)$company->id,
            'business_name' => (string)$company->business_name,
            'expired_date' => (string)$display_expiry_date,
            'days_left' => $days_left,
            'invoice_id' => $invoice ? (int)$invoice->id : 0,
            'invoice_no' => $invoice ? (string)$invoice->invoice_no : '',
            'invoice_amount' => $invoice ? (float)$invoice->amount : 0,
            'currency' => $invoice && $invoice->currency ? (string)$invoice->currency : (($settings && $settings->currency) ? (string)$settings->currency : 'KES'),
            'invoice_status' => $invoice ? (string)$invoice->status : ''
        ];
    }

    private function isSmtpConfigured($settings) {
        if (!$settings) {
            return false;
        }
        return strtolower((string)$settings->smtp_status) === 'enable'
            && !empty($settings->smtp_host)
            && !empty($settings->smtp_port)
            && !empty($settings->smtp_username)
            && !empty($settings->smtp_password)
            && !empty($settings->smtp_from_email);
    }

    public function sendSmtpMail($to, $subject, $html_message, $settings, &$error = '') {
        if (!$this->isSmtpConfigured($settings)) {
            $error = 'SMTP settings are incomplete or disabled.';
            return false;
        }
        $this->load->library('email');
        $config = [
            'protocol' => 'smtp',
            'smtp_host' => $settings->smtp_host,
            'smtp_port' => (int)$settings->smtp_port,
            'smtp_user' => $settings->smtp_username,
            'smtp_pass' => $settings->smtp_password,
            'smtp_crypto' => ($settings->smtp_encryption && strtolower($settings->smtp_encryption) !== 'none') ? strtolower($settings->smtp_encryption) : '',
            'mailtype' => 'html',
            'charset' => 'utf-8',
            'wordwrap' => true,
            'newline' => "\r\n",
            'crlf' => "\r\n"
        ];
        $this->email->initialize($config);
        $this->email->clear(true);
        $this->email->from($settings->smtp_from_email, $settings->smtp_from_name ?: 'Billing');
        $this->email->to($to);
        $this->email->subject($subject);
        $this->email->message($html_message);
        if (!$this->email->send()) {
            $error = $this->email->print_debugger(['headers']);
            return false;
        }
        return true;
    }

    public function sendTestEmail($to_email, $settings, &$error = '') {
        $subject = 'SMTP Test - SaaS Billing';
        $msg = '<p>This is a test email from your SaaS super admin billing SMTP settings.</p><p>Timestamp: ' . date('Y-m-d H:i:s') . '</p>';
        return $this->sendSmtpMail($to_email, $subject, $msg, $settings, $error);
    }

    private function isOnfonSmsConfigured($settings) {
        if (!$settings) {
            return false;
        }
        return strtolower((string)$settings->sms_status) === 'enable'
            && strtolower((string)$settings->sms_provider) === 'onfon'
            && !empty($settings->sms_onfon_api_key)
            && !empty($settings->sms_onfon_client_id)
            && !empty($settings->sms_onfon_access_key)
            && !empty($settings->sms_onfon_sender_id);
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

    private function sendOnfonSmsRaw($phone, $message, $settings) {
        $phone = $this->normalizeKenyaPhone($phone);
        if ($phone === '') {
            return json_encode([
                'ErrorCode' => 500,
                'ErrorDescription' => 'Invalid destination number'
            ]);
        }

        $api_key = preg_replace('/\s+/', '', (string)$settings->sms_onfon_api_key);
        $client_id = trim((string)$settings->sms_onfon_client_id);
        $access_key = preg_replace('/\s+/', '', (string)$settings->sms_onfon_access_key);
        $sender_id = trim((string)$settings->sms_onfon_sender_id);
        if ($api_key === '' || $client_id === '' || $access_key === '' || $sender_id === '') {
            return json_encode([
                'ErrorCode' => 500,
                'ErrorDescription' => 'Missing Onfon credentials'
            ]);
        }

        $payload = [
            'SenderId' => $sender_id,
            'IsUnicode' => false,
            'IsFlash' => false,
            'MessageParameters' => [
                [
                    'Number' => $phone,
                    'Text' => (string)$message
                ]
            ],
            'ApiKey' => $api_key,
            'ClientId' => $client_id
        ];

        $request_body = json_encode($payload);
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
            $decoded = json_decode((string)$response, true);
            if ($this->isOnfonSmsSuccess($decoded)) {
                return $response;
            }
        }
        return $last_response;
    }

    public function sendSmsUsingSettings($phone, $message, $settings, &$provider_response = '') {
        if (!$this->isOnfonSmsConfigured($settings)) {
            $provider_response = 'Onfon SMS is disabled or credentials are incomplete.';
            return false;
        }
        $provider_response = $this->sendOnfonSmsRaw($phone, $message, $settings);
        $decoded = json_decode((string)$provider_response, true);
        return $this->isOnfonSmsSuccess($decoded);
    }

    public function sendWelcomeToSuperAdmin($admin_user, $plain_password, $settings, &$result = []) {
        $result = [
            'email_sent' => false,
            'sms_sent' => false,
            'email_error' => '',
            'sms_error' => ''
        ];
        $portal_url = base_url('super-admin/login');
        $name = isset($admin_user->full_name) ? (string)$admin_user->full_name : 'Admin';
        $email = isset($admin_user->email_address) ? trim((string)$admin_user->email_address) : '';
        $phone = isset($admin_user->phone) ? trim((string)$admin_user->phone) : '';

        if ($email !== '') {
            $subject = 'Welcome to Super Admin Portal';
            $html = '<p>Hello ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
                . '<p>You have been added as a Super Admin.</p>'
                . '<p><strong>Portal URL:</strong> <a href="' . $portal_url . '">' . $portal_url . '</a><br>'
                . '<strong>Login:</strong> ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '<br>'
                . '<strong>Password:</strong> ' . htmlspecialchars((string)$plain_password, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p>Please change your password after first login.</p>';
            $email_error = '';
            $result['email_sent'] = $this->sendSmtpMail($email, $subject, $html, $settings, $email_error);
            $result['email_error'] = $email_error;
        }

        if ($phone !== '') {
            $sms_text = 'Welcome ' . $name . '. Super Admin URL: ' . $portal_url
                . ' Login: ' . $email . ' Password: ' . $plain_password;
            $sms_response = '';
            $result['sms_sent'] = $this->sendSmsUsingSettings($phone, $sms_text, $settings, $sms_response);
            $result['sms_error'] = $result['sms_sent'] ? '' : $sms_response;
            $this->logSmsSend([
                'campaign_key' => 'SA_WELCOME_' . date('YmdHis'),
                'company_id' => 1,
                'business_name' => 'Super Admin',
                'recipient_phone' => $phone,
                'message' => $sms_text,
                'status' => $result['sms_sent'] ? 'Sent' : 'Failed',
                'provider_response' => mb_substr((string)$sms_response, 0, 1000),
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => 1
            ]);
        }

        return $result['email_sent'] || $result['sms_sent'];
    }

    public function sendWelcomeToTenantAdmin($tenant, $admin_user, $plain_password, $settings, &$result = []) {
        $result = [
            'email_sent' => false,
            'sms_sent' => false,
            'email_error' => '',
            'sms_error' => ''
        ];
        $portal_url = base_url('Authentication/index');
        $name = isset($admin_user->full_name) ? (string)$admin_user->full_name : 'Admin';
        $email = isset($admin_user->email_address) ? trim((string)$admin_user->email_address) : '';
        $phone = isset($admin_user->phone) ? trim((string)$admin_user->phone) : '';
        $tenant_name = isset($tenant->business_name) ? (string)$tenant->business_name : 'Tenant';

        if ($email !== '') {
            $subject = 'Welcome to ' . $tenant_name;
            $html = '<p>Hello ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
                . '<p>You have been added as an admin for <strong>' . htmlspecialchars($tenant_name, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
                . '<p><strong>Login URL:</strong> <a href="' . $portal_url . '">' . $portal_url . '</a><br>'
                . '<strong>Login:</strong> ' . htmlspecialchars($email, ENT_QUOTES, 'UTF-8') . '<br>'
                . '<strong>Password:</strong> ' . htmlspecialchars((string)$plain_password, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p>Please change your password after first login.</p>';
            $email_error = '';
            $result['email_sent'] = $this->sendSmtpMail($email, $subject, $html, $settings, $email_error);
            $result['email_error'] = $email_error;
        }

        if ($phone !== '') {
            $sms_text = 'Welcome ' . $name . '. You are now admin for ' . $tenant_name
                . '. URL: ' . $portal_url . ' Login: ' . $email . ' Password: ' . $plain_password;
            $sms_response = '';
            $result['sms_sent'] = $this->sendSmsUsingSettings($phone, $sms_text, $settings, $sms_response);
            $result['sms_error'] = $result['sms_sent'] ? '' : $sms_response;
            $this->logSmsSend([
                'campaign_key' => 'TENANT_ADMIN_WELCOME_' . date('YmdHis'),
                'company_id' => isset($tenant->id) ? (int)$tenant->id : 0,
                'business_name' => $tenant_name,
                'recipient_phone' => $phone,
                'message' => $sms_text,
                'status' => $result['sms_sent'] ? 'Sent' : 'Failed',
                'provider_response' => mb_substr((string)$sms_response, 0, 1000),
                'created_at' => date('Y-m-d H:i:s'),
                'created_by' => isset($admin_user->id) ? (int)$admin_user->id : 0
            ]);
        }

        return $result['email_sent'] || $result['sms_sent'];
    }

    public function notifySuperAdminsInvoicePaid($invoice, $company, $reference = '') {
        $settings = $this->getGatewaySettings();
        $admins = $this->getSuperAdmins();
        if (empty($admins)) {
            return;
        }
        $invoice = (object)$invoice;
        $company = is_object($company) ? $company : (object)[];
        $amount = number_format((float)$invoice->amount, 2);
        $currency = (string)$invoice->currency ?: 'KES';
        $gateway = (string)$invoice->gateway ?: 'Gateway';
        $invoice_no = (string)$invoice->invoice_no;
        $business_name = isset($company->business_name) && $company->business_name ? (string)$company->business_name : (string)$invoice->business_name;
        $paid_at = date('Y-m-d H:i:s');

        foreach ($admins as $admin) {
            $email = trim((string)$admin->email_address);
            $phone = trim((string)$admin->phone);
            if ($email !== '') {
                $subject = 'Client Payment Alert: ' . $invoice_no;
                $html = '<p>Hello ' . htmlspecialchars((string)$admin->full_name, ENT_QUOTES, 'UTF-8') . ',</p>'
                    . '<p>A tenant invoice has been paid.</p>'
                    . '<p><strong>Tenant:</strong> ' . htmlspecialchars($business_name, ENT_QUOTES, 'UTF-8') . '<br>'
                    . '<strong>Invoice:</strong> ' . htmlspecialchars($invoice_no, ENT_QUOTES, 'UTF-8') . '<br>'
                    . '<strong>Amount:</strong> ' . $amount . ' ' . htmlspecialchars($currency, ENT_QUOTES, 'UTF-8') . '<br>'
                    . '<strong>Gateway:</strong> ' . htmlspecialchars($gateway, ENT_QUOTES, 'UTF-8') . '<br>'
                    . '<strong>Reference:</strong> ' . htmlspecialchars((string)$reference, ENT_QUOTES, 'UTF-8') . '<br>'
                    . '<strong>Paid At:</strong> ' . htmlspecialchars($paid_at, ENT_QUOTES, 'UTF-8') . '</p>';
                $tmp_error = '';
                $this->sendSmtpMail($email, $subject, $html, $settings, $tmp_error);
            }

            if ($phone !== '') {
                $sms = 'Payment received: ' . $business_name . ' paid ' . $currency . ' ' . $amount
                    . ' for invoice ' . $invoice_no . '. Ref: ' . $reference . '.';
                $sms_response = '';
                $sms_ok = $this->sendSmsUsingSettings($phone, $sms, $settings, $sms_response);
                $this->logSmsSend([
                    'campaign_key' => 'SA_PAYMENT_ALERT_' . $invoice_no,
                    'company_id' => (int)$invoice->company_id,
                    'business_name' => $business_name,
                    'recipient_phone' => $phone,
                    'message' => $sms,
                    'status' => $sms_ok ? 'Sent' : 'Failed',
                    'provider_response' => mb_substr((string)$sms_response, 0, 1000),
                    'created_at' => date('Y-m-d H:i:s'),
                    'created_by' => (int)$admin->id
                ]);
            }
        }
    }

    public function sendBillingReminderEmail($invoice, $settings, &$error = '') {
        $invoice = (object)$invoice;
        if (!$invoice || empty($invoice->company_email)) {
            $error = 'Tenant email missing.';
            return false;
        }
        $days_left = (int)floor((strtotime((string)$invoice->due_date) - strtotime(date('Y-m-d'))) / 86400);
        $status_label = $days_left < 0 ? 'overdue' : 'due in ' . $days_left . ' day(s)';
        $pay_url = base_url('subscription/pay/' . (int)$invoice->id);
        $subject = 'Invoice Reminder: ' . $invoice->invoice_no . ' (' . strtoupper($invoice->status) . ')';
        $message = '<p>Dear ' . htmlspecialchars((string)$invoice->business_name, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>This is a reminder that your subscription invoice <strong>' . htmlspecialchars((string)$invoice->invoice_no, ENT_QUOTES, 'UTF-8') . '</strong> is <strong>' . htmlspecialchars($status_label, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
            . '<p><strong>Amount:</strong> ' . number_format((float)$invoice->amount, 2) . ' ' . htmlspecialchars((string)$invoice->currency, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>Due Date:</strong> ' . htmlspecialchars((string)$invoice->due_date, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Please complete payment using the link below:</p>'
            . '<p><a href="' . $pay_url . '">' . $pay_url . '</a></p>'
            . '<p>Thank you,<br>' . htmlspecialchars((string)($settings->smtp_from_name ?: 'Billing Team'), ENT_QUOTES, 'UTF-8') . '</p>';
        return $this->sendSmtpMail($invoice->company_email, $subject, $message, $settings, $error);
    }

    public function processAutomatedReminders($run_by = 0) {
        $settings = $this->getGatewaySettings();
        $stats = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'errors' => []];
        if (!$this->isSmtpConfigured($settings)) {
            $stats['errors'][] = 'SMTP is disabled or incomplete.';
            return $stats;
        }
        $day_parts = array_filter(array_map('trim', explode(',', (string)$settings->reminder_days)), 'strlen');
        $days_list = [];
        foreach ($day_parts as $day) {
            if (preg_match('/^-?\d+$/', $day)) {
                $days_list[] = (int)$day;
            }
        }
        if (empty($days_list)) {
            $days_list = [14, 7, 3, 1, 0];
        }
        $days_list = array_values(array_unique($days_list));

        $invoices = $this->db->query("SELECT i.*, c.business_name, c.email AS company_email
            FROM tbl_saas_billing_invoices i
            LEFT JOIN tbl_companies c ON c.id = i.company_id
            WHERE i.del_status='Live' AND i.status IN ('Pending','Overdue') AND i.due_date IS NOT NULL
            ORDER BY i.due_date ASC, i.id DESC")->result();

        foreach ($invoices as $invoice) {
            $stats['processed']++;
            if (empty($invoice->company_email)) {
                $stats['skipped']++;
                continue;
            }
            $days_left = (int)floor((strtotime((string)$invoice->due_date) - strtotime(date('Y-m-d'))) / 86400);
            if (!in_array($days_left, $days_list, true)) {
                $stats['skipped']++;
                continue;
            }
            $reminder_key = 'D' . $days_left;
            $exists = $this->db->query("SELECT id FROM tbl_saas_reminder_logs WHERE invoice_id=" . (int)$invoice->id . " AND reminder_key='" . $this->db->escape_str($reminder_key) . "' LIMIT 1")->row();
            if ($exists) {
                $stats['skipped']++;
                continue;
            }
            $error = '';
            $sent = $this->sendBillingReminderEmail($invoice, $settings, $error);
            $this->db->insert('tbl_saas_reminder_logs', [
                'invoice_id' => (int)$invoice->id,
                'company_id' => (int)$invoice->company_id,
                'reminder_key' => $reminder_key,
                'days_left' => $days_left,
                'sent_to' => $invoice->company_email,
                'status' => $sent ? 'Sent' : 'Failed',
                'response' => $sent ? 'OK' : mb_substr((string)$error, 0, 500),
                'sent_at' => date('Y-m-d H:i:s')
            ]);
            if ($sent) {
                $this->db->where('id', (int)$invoice->id)->update('tbl_saas_billing_invoices', [
                    'last_reminder_sent_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                $stats['sent']++;
            } else {
                $stats['failed']++;
                $stats['errors'][] = 'Invoice ' . $invoice->invoice_no . ': ' . $error;
            }
        }

        $this->db->where('id', 1)->update('tbl_saas_gateway_settings', [
            'last_reminder_run_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => (int)$run_by
        ]);
        return $stats;
    }
}
