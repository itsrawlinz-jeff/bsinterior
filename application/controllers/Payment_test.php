<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Payment_test extends CI_Controller {

    public function index() {
        // Load database
        $this->load->database();

        // Fetch enabled payment methods
        $company_id = 1; // replace with your test company_id if needed
        $this->db->where('company_id', $company_id);
        $this->db->where('del_status', 'Live');
        $this->db->where('status', 'Enable');
        $data['payment_methods'] = $this->db->get('tbl_payment_methods')->result();

        // Load a test view
        $this->load->view('shop_setting/test_payment_display', $data);
    }
}
