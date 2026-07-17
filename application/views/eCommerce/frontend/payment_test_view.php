<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class PaymentTest extends CI_Controller {

    public function index() {
        // Load the database
        $this->load->database();

        // Get company ID from session
        $company_id = $this->session->userdata('company_id');

        // Fetch payment info directly from the DB
        $data['payment_info'] = $this->db->get_where('tbl_outlets', ['company_id' => $company_id])->row();

        // Load the test view
        $this->load->view('payment_test_view', $data);
    }
}
