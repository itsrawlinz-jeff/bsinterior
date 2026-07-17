<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Enable full error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

class Public_booking extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        
        // Enable profiler to see detailed errors
        $this->output->enable_profiler(TRUE);
        
        $this->load->model('Common_model');
        $this->load->library('session');
        $this->load->helper('url');
    }
    
    public function add() {
        // Start DB transaction
        $this->db->trans_start();

        try {
            // Get input (JSON or POST)
            $input = json_decode(file_get_contents('php://input'), true);
            if (empty($input)) {
                $input = $this->input->post();
            }

            // For public bookings, set default company/outlet/user IDs
            $input['company_id'] = 1; // Default company ID
            $input['outlet_id'] = 1;  // Default outlet ID
            $input['user_id'] = 1;    // Default user ID (public booking)

            // Validate required fields
            $errors = $this->validateBookingInput($input);
            if (!empty($errors)) {
                throw new Exception(json_encode($errors), 400);
            }

            // Process customer and get customer_id
            $customer_id = $this->processCustomer($input);

            // Normalize items
            $items = $input['items'] ?? $input['booking_items'] ?? [];

            // Combine booking_date + time_slot into start_date
            $start_date = '';
            if (!empty($input['booking_date']) && !empty($input['time_slot'])) {
                $start_date = date('Y-m-d H:i:s', strtotime($input['booking_date'] . ' ' . $input['time_slot']));
            } else if (!empty($input['start_date'])) {
                $start_date = $input['start_date'];
            } else {
                $start_date = date('Y-m-d H:i:s');
            }

            // Build booking data
            $bookingData = [
                'customer_id'       => $customer_id,
                'customer_name'     => $input['customer_name'],
                'customer_phone'    => $input['customer_phone'],
                'customer_email'    => $input['customer_email'] ?? null,
                'outlet_id'         => 1,
                'service_seller_id' => $input['service_seller_id'] ?? null,
                'start_date'        => $start_date,
                'time_slot'         => $input['time_slot'] ?? null,
                'end_date'          => $this->calculateEndDate($input),
                'status'            => $input['status'] ?? 'Booked',
                'note'              => $input['note'] ?? '',
                'total_amount'      => $input['total_amount'] ?? 0,
                'deposit_amount'    => $input['deposit_amount'] ?? 0,
                'payment_method'    => $input['payment_method'] ?? 'cash',
                'payment_status'    => $input['payment_status'] ?? 'pending',
                'payment_reference' => $input['payment_reference'] ?? null,
                'mpesa_transaction_code' => $input['mpesa_code'] ?? null,
                'is_sent_invoice'   => !empty($input['is_sent_invoice']) ? 1 : 0,
                'booking_items'     => json_encode($items),
                'user_id'           => 1,
                'company_id'        => 1,
                'added_date'        => date('Y-m-d H:i:s'),
                'del_status'        => 'Live'
            ];

            // Handle bank proof upload if exists
            if (!empty($_FILES['bank_proof']['name'])) {
                $config['upload_path']   = './uploads/bank_proofs/';
                $config['allowed_types'] = 'jpg|jpeg|png|pdf';
                $config['max_size']      = 2048;
                $config['file_name']     = 'bank_proof_' . time();

                if (!is_dir($config['upload_path'])) {
                    mkdir($config['upload_path'], 0777, true);
                }

                $this->load->library('upload', $config);

                if ($this->upload->do_upload('bank_proof')) {
                    $bookingData['bank_proof_filename'] = $this->upload->data('file_name');
                }
            }

            // Save booking using Common_model
            $booking_id = $this->Common_model->insertInformation($bookingData, 'tbl_bookings');

            // Save booking items if any
            $this->processBookingItems($items, $booking_id);

            // Complete DB transaction
            $this->db->trans_complete();
            if ($this->db->trans_status() === FALSE) {
                throw new Exception('Database transaction failed', 500);
            }

            // Send booking confirmation email if required
            if (!empty($input['is_sent_invoice']) && !empty($input['customer_email'])) {
                $this->sendBookingConfirmation($booking_id, $bookingData);
            }

            // Return JSON response with redirect URL
            $response = [
                'success' => true,
                'booking_id' => $booking_id,
                'payment_status' => $bookingData['payment_status'],
                'message' => 'Booking created successfully',
                'redirect_url' => 'https://aribellebeautybar.pointofsale.co.ke/'
            ];

            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode($response));

        } catch (Exception $e) {
            $this->db->trans_rollback();
            
            $errorData = json_decode($e->getMessage(), true);
            $message   = is_array($errorData) ? implode("\n", $errorData) : $e->getMessage();

            $response = [
                'success' => false,
                'message' => $message,
                'errors'  => is_array($errorData) ? $errorData : null
            ];

            $this->output
                ->set_status_header($e->getCode() ?: 500)
                ->set_content_type('application/json')
                ->set_output(json_encode($response));
        }
    }

    private function validateBookingInput($input) {
        $errors = [];
        
        if (empty($input['customer_name'])) {
            $errors[] = 'Customer name is required';
        }
        
        if (empty($input['customer_phone'])) {
            $errors[] = 'Customer phone is required';
        }
        
        if (empty($input['booking_date'])) {
            $errors[] = 'Booking date is required';
        }
        
        if (empty($input['time_slot'])) {
            $errors[] = 'Time slot is required';
        }
        
        return $errors;
    }

    private function processCustomer($input) {
        // Check if customer exists
        $existing_customer = $this->db->get_where('tbl_customers', [
            'customer_phone' => $input['customer_phone'],
            'del_status' => 'Live'
        ])->row();

        if ($existing_customer) {
            // Update existing customer
            $customer_data = [
                'customer_name' => $input['customer_name'],
                'customer_email' => $input['customer_email'] ?? $existing_customer->customer_email,
                'updated_date' => date('Y-m-d H:i:s')
            ];
            
            $this->db->where('id', $existing_customer->id);
            $this->db->update('tbl_customers', $customer_data);
            
            return $existing_customer->id;
        } else {
            // Create new customer
            $customer_data = [
                'customer_name' => $input['customer_name'],
                'customer_phone' => $input['customer_phone'],
                'customer_email' => $input['customer_email'] ?? null,
                'company_id' => 1,
                'outlet_id' => 1,
                'user_id' => 1,
                'added_date' => date('Y-m-d H:i:s'),
                'del_status' => 'Live'
            ];
            
            return $this->Common_model->insertInformation($customer_data, 'tbl_customers');
        }
    }

    private function processBookingItems($items, $booking_id) {
        if (empty($items)) return;
        
        foreach ($items as $item) {
            $item_data = [
                'booking_id' => $booking_id,
                'item_type' => $item['type'] ?? 'service',
                'item_id' => $item['id'] ?? 0,
                'item_name' => $item['name'] ?? '',
                'quantity' => $item['quantity'] ?? 1,
                'price' => $item['price'] ?? 0,
                'duration' => $item['duration'] ?? 0,
                'added_date' => date('Y-m-d H:i:s')
            ];
            
            $this->Common_model->insertInformation($item_data, 'tbl_booking_items');
        }
    }

public function test() {
    try {
        // Simple test response
        $response = [
            'success' => true,
            'message' => 'Public booking controller is working',
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($response));
            
    } catch (Exception $e) {
        $response = [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage(),
            'error_code' => $e->getCode()
        ];
        
        $this->output
            ->set_status_header(500)
            ->set_content_type('application/json')
            ->set_output(json_encode($response));
    }
}
    private function calculateEndDate($input) {
        if (!empty($input['booking_date']) && !empty($input['time_slot'])) {
            $start_time = strtotime($input['booking_date'] . ' ' . $input['time_slot']);
            $duration = 60; // Default 60 minutes
            
            if (!empty($input['items'])) {
                $total_duration = 0;
                foreach ($input['items'] as $item) {
                    $total_duration += $item['duration'] ?? 60;
                }
                $duration = $total_duration;
            }
            
            return date('Y-m-d H:i:s', $start_time + ($duration * 60));
        }
        
        return null;
    }

    private function sendBookingConfirmation($booking_id, $booking_data) {
        // Prepare email data
        $data = [
            'customer_name'  => $booking_data['customer_name'],
            'booking_id'     => $booking_id,
            'booking_date'   => date('F j, Y', strtotime($booking_data['start_date'])),
            'booking_time'   => date('h:i A', strtotime($booking_data['start_date'])),
            'total_amount'   => '₦' . number_format($booking_data['total_amount'], 2),
            'deposit_amount' => '₦' . number_format($booking_data['deposit_amount'], 2),
            'payment_status' => $booking_data['payment_status'] ?? 'Pending',
        ];

        // Load the email template view as a string
        $message = $this->load->view('emails/booking_confirmation', $data, true);

        // Load email library and send email
        $this->load->library('email');
        $this->email->from('noreply@aribellebeautybar.pointofsale.co.ke', 'AriBelle Beauty Bar');
        $this->email->to($booking_data['customer_email']);
        $this->email->subject("Booking Confirmation #{$booking_id}");
        $this->email->message($message);

        return $this->email->send();
    }

    // Additional method to handle the addBooking endpoint as well
    public function addBooking() {
        // Simply call the add method to handle both endpoints
        $this->add();
    }
}
