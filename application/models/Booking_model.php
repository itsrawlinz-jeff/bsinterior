<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Booking_model extends CI_Model {
    
    public function get_bookings_with_items() {
        $this->db->where('del_status', 'Live');
        $bookings = $this->db->get('tbl_bookings')->result();
        
        foreach ($bookings as $booking) {
            $this->db->where('booking_id', $booking->id);
            $booking->items = $this->db->get('tbl_booking_items')->result();
        }
        
        return $bookings;
    }
    
    public function get_all_bookings() {
        $this->db->where('del_status', 'Live');
        return $this->db->get('tbl_bookings')->result();
    }
}
?>