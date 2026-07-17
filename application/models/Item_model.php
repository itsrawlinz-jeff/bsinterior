<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Item_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    /**
     * Get all active items for booking
     */
    public function getActiveItemsForBooking() {
        return $this->db
            ->select('id, code, name, type, sale_price, description, enable_disable_status, added_date')
            ->where('enable_disable_status', 'Enable')
            ->where('del_status', 'Live')
            ->order_by('name', 'ASC')
            ->get('tbl_items')
            ->result();
    }

    // /**
    //  * Get all active items (general use)
    //  */
    // public function getAllActiveItems() {
    //     return $this->db
    //         ->select('id, code, name, type, sale_price, description')
    //         ->where('enable_disable_status', 'Enable')
    //         ->where('del_status', 'Live')
    //         ->order_by('name', 'ASC')
    //         ->get('tbl_items')
    //         ->result();
    // }

    /**
     * Get active items filtered by type (e.g. Service/Product)
     */
    public function getItemsByType($type) {
        return $this->db
            ->select('id, code, name, type, sale_price, description')
            ->where('enable_disable_status', 'Enable')
            ->where('del_status', 'Live')
            ->where('type', $type)
            ->order_by('name', 'ASC')
            ->get('tbl_items')
            ->result();
    }


    // public function __construct() {
    //     parent::__construct();
    // }

    // ✅ Fetch ALL active items (for booking/public API)
    public function getAllActiveItems() {
        return $this->db
            ->select('id, code, name, alternative_name, description, sale_price, photo, type, p_type, company_id, added_date')
            ->where('enable_disable_status', 'Enable')
            ->where('del_status', 'Live')
            ->order_by('name', 'ASC')
            ->get('tbl_items')
            ->result();
    }


// In your item_model
public function getItemsForBooking() {
    $this->db->select('id, code, name, sale_price as price, description, p_type as type');
    $this->db->from('tbl_items');
    $this->db->where('del_status', 'Live');
    $this->db->where('enable_disable_status', 'Enable');
    $this->db->where_in('p_type', ['General_Product', 'Service_Product']);
    $this->db->order_by('name', 'ASC');
    
    $query = $this->db->get();
    return $query->result();
}


    /**
     * Get booking items by company ID and type
     */
    public function getBookingItemsByType($company_id, $type) {
        return $this->db
            ->select('id, code, name, alternative_name, description, sale_price, photo, type, p_type')
            ->where('enable_disable_status', 'Enable')
            ->where('del_status', 'Live')
            ->where('company_id', $company_id)
            ->where('type', $type) // e.g. 'Service' or 'Product'
            ->order_by('name', 'ASC')
            ->get('tbl_items')
            ->result();
    }

}
