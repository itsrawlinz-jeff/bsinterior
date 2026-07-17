<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Public_api extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('Item_model');
    }

    // ✅ Fetch all active items (services + products combined)
    public function items() {
        $items = $this->Item_model->getAllActiveItems();

        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'count'  => count($items),
            'data'   => $items
        ]);
    }
}
