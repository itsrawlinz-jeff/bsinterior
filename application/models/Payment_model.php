<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Payment_model extends CI_Model {

    public function getActiveMethods() {
        $this->db->where('status', 'active');
        $query = $this->db->get('payment_methods');
        return $query->result_array();
    }
}
