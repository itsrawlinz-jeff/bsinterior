<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ecommerce Helper
 * Contains all e-commerce related helper functions
 */

// ------------------------------------------------------------------------

if (!function_exists('getBookingData'))
{
    /**
     * Get Booking Data
     * 
     * @return array Booking data
     */
    function getBookingData()
    {
        $CI =& get_instance();
        $CI->load->model('Booking_model');
        
        return $CI->Booking_model->get_all_bookings();
    }
}

// ------------------------------------------------------------------------

if (!function_exists('calculateTotalDuration'))
{
    /**
     * Calculate Total Duration from booking items
     * 
     * @param array $items Booking items
     * @return int Total duration in minutes
     */
    function calculateTotalDuration($items)
    {
        $total = 0;
        foreach ($items as $item) {
            if (isset($item['type']) && $item['type'] === 'service') {
                $duration = isset($item['duration']) ? (int)$item['duration'] : 60;
                $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 1;
                $total += $duration * $quantity;
            }
        }
        return $total ?: 60; // Default to 60 minutes if no services
    }
}

// ------------------------------------------------------------------------

if (!function_exists('formatCurrency'))
{
    /**
     * Format currency with symbol
     * 
     * @param float $amount Amount to format
     * @param string $currency Currency symbol (default: ₦)
     * @return string Formatted currency string
     */
    function formatCurrency($amount, $currency = '₦')
    {
        return $currency . number_format($amount, 2);
    }
}

// ------------------------------------------------------------------------

if (!function_exists('generateBookingReference'))
{
    /**
     * Generate a unique booking reference
     * 
     * @return string Booking reference
     */
    function generateBookingReference()
    {
        return 'BK' . date('Ymd') . strtoupper(substr(uniqid(), -6));
    }
}

// ------------------------------------------------------------------------

if (!function_exists('validateBookingTime'))
{
    /**
     * Validate if booking time is available
     * 
     * @param string $date Booking date
     * @param string $time Booking time
     * @param int $employee_id Service provider ID
     * @param int $duration Service duration in minutes
     * @return bool True if time slot is available
     */
    function validateBookingTime($date, $time, $employee_id, $duration = 60)
    {
        $CI =& get_instance();
        
        $start_time = strtotime($date . ' ' . $time);
        $end_time = $start_time + ($duration * 60);
        
        $CI->db->where('service_seller_id', $employee_id);
        $CI->db->where('DATE(start_date)', date('Y-m-d', $start_time));
        $CI->db->where('status !=', 'Cancelled');
        $CI->db->group_start();
        $CI->db->where("(start_date BETWEEN '" . date('Y-m-d H:i:s', $start_time) . "' AND '" . date('Y-m-d H:i:s', $end_time) . "'");
        $CI->db->or_where("end_date BETWEEN '" . date('Y-m-d H:i:s', $start_time) . "' AND '" . date('Y-m-d H:i:s', $end_time) . "'");
        $CI->db->or_where("(start_date <= '" . date('Y-m-d H:i:s', $start_time) . "' AND end_date >= '" . date('Y-m-d H:i:s', $end_time) . "')");
        $CI->db->group_end();
        
        $existing_bookings = $CI->db->count_all_results('tbl_bookings');
        
        return $existing_bookings === 0;
    }
}

// ------------------------------------------------------------------------

if (!function_exists('sendBookingConfirmationEmail'))
{
    /**
     * Send booking confirmation email
     * 
     * @param int $booking_id Booking ID
     * @param array $booking_data Booking data
     * @return bool True if email sent successfully
     */
    function sendBookingConfirmationEmail($booking_id, $booking_data)
    {
        $CI =& get_instance();
        $CI->load->library('email');
        
        $subject = "Booking Confirmation #" . $booking_id;
        
        // Load email template
        $message = $CI->load->view('emails/booking_confirmation', [
            'booking_id' => $booking_id,
            'booking_data' => $booking_data
        ], TRUE);
        
        $CI->email->from('noreply@aribellebeautybar.pointofsale.co.ke', 'AriBelle Beauty Bar');
        $CI->email->to($booking_data['customer_email']);
        $CI->email->subject($subject);
        $CI->email->message($message);
        
        return $CI->email->send();
    }
}

// ------------------------------------------------------------------------

if (!function_exists('getTimeSlots'))
{
    /**
     * Get available time slots for a date
     * 
     * @param string $date Date to get slots for
     * @param int $employee_id Service provider ID
     * @return array Available time slots
     */
    function getTimeSlots($date, $employee_id = null)
    {
        $slots = [];
        $start_time = strtotime($date . ' 09:00:00'); // Salon opens at 9 AM
        $end_time = strtotime($date . ' 18:00:00');   // Salon closes at 6 PM
        
        $interval = 30 * 60; // 30 minutes in seconds
        
        for ($time = $start_time; $time < $end_time; $time += $interval) {
            $slot = date('H:i', $time);
            
            // Check if slot is available if employee_id is provided
            if ($employee_id) {
                $is_available = validateBookingTime($date, $slot, $employee_id, 30);
                if ($is_available) {
                    $slots[] = $slot;
                }
            } else {
                $slots[] = $slot;
            }
        }
        
        return $slots;
    }
}

// ------------------------------------------------------------------------

if (!function_exists('processPayment'))
{
    /**
     * Process payment for booking
     * 
     * @param array $payment_data Payment data
     * @return array Payment result
     */
    function processPayment($payment_data)
    {
        $result = [
            'success' => false,
            'message' => 'Payment processing failed',
            'transaction_id' => null
        ];
        
        // Implement payment processing logic based on payment method
        switch ($payment_data['payment_method']) {
            case 'mpesa':
                $result = processMpesaPayment($payment_data);
                break;
                
            case 'card':
                $result = processCardPayment($payment_data);
                break;
                
            case 'cash':
                $result = [
                    'success' => true,
                    'message' => 'Cash payment will be collected on arrival',
                    'transaction_id' => 'CASH-' . time()
                ];
                break;
                
            default:
                $result['message'] = 'Unsupported payment method';
                break;
        }
        
        return $result;
    }
}

// ------------------------------------------------------------------------

if (!function_exists('processMpesaPayment'))
{
    /**
     * Process M-Pesa payment
     * 
     * @param array $payment_data Payment data
     * @return array Payment result
     */
    function processMpesaPayment($payment_data)
    {
        // Check if M-Pesa code is provided
        if (empty($payment_data['mpesa_code'])) {
            return [
                'success' => false,
                'message' => 'M-Pesa transaction code is required'
            ];
        }
        
        // Validate M-Pesa code format (basic validation)
        if (!preg_match('/^[A-Z0-9]{10}$/', $payment_data['mpesa_code'])) {
            return [
                'success' => false,
                'message' => 'Invalid M-Pesa transaction code format'
            ];
        }
        
        // Simulate successful payment
        return [
            'success' => true,
            'message' => 'M-Pesa payment processed successfully',
            'transaction_id' => $payment_data['mpesa_code']
        ];
    }
}

// ------------------------------------------------------------------------

if (!function_exists('processCardPayment'))
{
    /**
     * Process card payment
     * 
     * @param array $payment_data Payment data
     * @return array Payment result
     */
    function processCardPayment($payment_data)
    {
        // Simulate successful card payment
        return [
            'success' => true,
            'message' => 'Card payment processed successfully',
            'transaction_id' => 'CARD-' . time() . '-' . rand(1000, 9999)
        ];
    }
}

// ------------------------------------------------------------------------

if (!function_exists('processCustomerPublic'))
{
    /**
     * Create or update customer using request payload (no session)
     * 
     * @param array $data Customer data
     * @return int Customer ID
     */
    function processCustomerPublic($data)
    {
        $CI =& get_instance();
        $CI->load->model('Common_model');
        
        $company_id = !empty($data['company_id']) ? (int)$data['company_id'] : 1;
        $user_id = !empty($data['user_id']) ? (int)$data['user_id'] : 1;

        if (empty($data['customer_phone'])) {
            throw new Exception("Customer phone is required", 400);
        }

        // Look up by phone + company
        $customer = $CI->Common_model->get_row('tbl_customers', [
            'customer_phone' => $data['customer_phone'],
            'company_id' => $company_id,
            'del_status' => 'Live'
        ]);

        if ($customer) {
            $update = [];
            if (!empty($data['customer_name']) && $customer->customer_name !== $data['customer_name']) {
                $update['customer_name'] = $data['customer_name'];
            }
            if (!empty($data['customer_email']) && $customer->customer_email !== $data['customer_email']) {
                $update['customer_email'] = $data['customer_email'];
            }
            if (!empty($update)) {
                $CI->Common_model->update('tbl_customers', $update, ['id' => $customer->id]);
            }
            return (int)$customer->id;
        }

        // Create new customer
        $new_customer = [
            'customer_name' => $data['customer_name'] ?? null,
            'customer_phone' => $data['customer_phone'],
            'customer_email' => $data['customer_email'] ?? null,
            'added_date' => date('Y-m-d H:i:s'),
            'user_id' => $user_id,
            'company_id' => $company_id,
            'del_status' => 'Live'
        ];
        
        $CI->Common_model->insert('tbl_customers', $new_customer);
        return (int)$CI->db->insert_id();
    }
}

// ------------------------------------------------------------------------

/* End of file ecommerce_helper.php */
/* Location: ./application/helpers/ecommerce_helper.php */