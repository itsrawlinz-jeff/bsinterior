<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Booking extends Cl_Controller {

   public function __construct() {
        parent::__construct();

        $this->load->model('Common_model');
        $this->load->model('Master_model');
        $this->load->model('Item_model');
        $this->Common_model->setDefaultTimezone();
        $this->load->library('form_validation');
        $this->load->model('ECommerce_model');

        // ----- PUBLIC ENDPOINTS (no auth, no redirects) -----
        $public_endpoints = [
            'addBooking',
            'bookingData',
            'getAllItems',
            'getItems',
            'getItemsForBooking',
            'get_booked_slots',
            'verifyPaystackPayment',
            'booking',
            'getAllBooking',
            'testConnection'
        ];

        $segment_2 = $this->uri->segment(2);
        if (in_array($segment_2, $public_endpoints, true)) {
            return; // skip access control entirely for public endpoints
        }

        // ----- EXISTING ACCESS CONTROL FOR PRIVATE ROUTES -----
        $controller = "350";
        if ($segment_2 === "editBooking") $function = "edit";
        elseif ($segment_2 === "index") $function = "edit";
        elseif ($segment_2 === "adminBookingList") $function = "edit";
        elseif ($segment_2 === "adminBookingDetails") $function = "edit";
        elseif ($segment_2 === "adminUpdateBooking") $function = "edit";
        elseif ($segment_2 === "deleteBooking") $function = "delete";
        else {
            $this->session->set_flashdata('exception_1', lang('no_access'));
            redirect('Authentication/userProfile');
        }

        if (!checkAccess($controller, $function)) {
            $this->session->set_flashdata('exception_1', lang('no_access'));
            redirect('Authentication/userProfile');
        }
    }
    
    // Test connection function
    public function testConnection() {
        if ($this->db->conn_id) {
            echo "Database connected successfully!";
            
            // Test if tables exist
            $tables = $this->db->list_tables();
            echo "<br>Available tables: " . implode(', ', $tables);
        } else {
            echo "Database connection failed!";
        }
    }

    /**
     * bookingData - Get booking data for calendar
     */
    public function bookingData() {
        $context = $this->resolveBookingContext([
            'company_id' => (int)$this->input->get('company_id'),
            'outlet_id' => (int)$this->input->get('outlet_id')
        ]);
        $booking_data = $this->getBookingData($context['company_id'], $context['outlet_id']);
        $data = [];

        foreach ($booking_data as $item) {
            $start_time = (new DateTime($item->start_date))->format('H:i');
            $end_time   = (new DateTime($item->end_date))->format('H:i');

            $data[] = [
                "title"  => $start_time . '-' . $end_time . ':' . $item->customer_name,
                "start"  => $item->start_date,
                "end"    => $item->end_date,
                "status" => $item->status,
                "id"     => $item->id,
            ];
        }

        $response = [
            'status'  => 'success',
            'message' => $data,
        ];

        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    /**
     * Get booking data from database
     */
    private function getBookingData($company_id, $outlet_id = 0) {
        $this->db->where('company_id', (int)$company_id)
                 ->where('del_status', 'Live');
        if ((int)$outlet_id > 0) {
            $this->db->where('outlet_id', (int)$outlet_id);
        }
        return $this->db->get('tbl_bookings')->result();
    }

    /**
     * addBooking - Public API endpoint for submitting a booking
     */
    public function addBooking() {
        $this->db->trans_start();

        try {
            // Accept JSON or POST data
            $input = json_decode(file_get_contents('php://input'), true);
            if (empty($input)) {
                $input = $this->input->post(NULL, TRUE);
            }
            if (!is_array($input)) $input = [];

            $context = $this->resolveBookingContext($input);
            $input['company_id'] = $context['company_id'];
            $input['outlet_id'] = $context['outlet_id'];

            // Normalize booking items early so validation works for JSON/string payloads.
            $items = [];
            if (!empty($input['items']) && is_array($input['items'])) {
                $items = $input['items'];
            } elseif (!empty($input['items']) && is_string($input['items'])) {
                $decoded_items = json_decode($input['items'], true);
                $items = is_array($decoded_items) ? $decoded_items : [];
            } elseif (!empty($input['booking_items'])) {
                $decoded = is_string($input['booking_items']) ? json_decode($input['booking_items'], true) : $input['booking_items'];
                $items = is_array($decoded) ? $decoded : [];
            }
            $input['items'] = $items;

            // Basic validation
            $required = [
                'customer_name', 'customer_phone', 'customer_location', 
                'time_slot', 'booking_date', 'payment_method', 'items', 'total'
            ];
            
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    throw new Exception("Missing required field: $field", 400);
                }
            }

            $payment_method = strtolower(trim((string)($input['payment_method'] ?? 'cash')));
            $payment_reference = trim((string)($input['payment_reference'] ?? ''));
            if ($payment_method === 'paystack') {
                if ($payment_reference === '') {
                    throw new Exception('Paystack reference is required', 422);
                }
                $verification = $this->verifyPaystackReference($payment_reference, (int)$input['company_id']);
                if (!$verification['verified']) {
                    throw new Exception(!empty($verification['message']) ? $verification['message'] : 'Paystack verification failed', 422);
                }
                $input['payment_status'] = 'completed';
            }

            // Dates
            $start_date = date('Y-m-d H:i:s', strtotime($input['booking_date'].' '.$input['time_slot']));
            $end_date   = $this->calculateEndDate($input);

            // Customer data for public booking
            $customerData = [
                'customer_name'     => $input['customer_name'],
                'customer_phone'    => $input['customer_phone'],
                'customer_email'    => $input['customer_email'] ?? null,
                'customer_location' => $input['customer_location'],
                'house_number'      => $input['house_number'] ?? '',
                'company_id'        => $input['company_id'],
                'user_id'           => 1 // default system user
            ];
            
            $customer_id = $this->processCustomerPublic($customerData);

            // Prepare booking payload
            $bookingData = [
                'customer_id'     => $customer_id,
                'customer_name'   => $input['customer_name'],
                'customer_phone'  => $input['customer_phone'],
                'customer_email'  => $input['customer_email'] ?? null,
                'customer_location' => $input['customer_location'],
                'house_number'    => $input['house_number'] ?? '',
                'company_id'      => $input['company_id'],
                'outlet_id'       => $input['outlet_id'],
                'start_date'      => $start_date,
                'time_slot'       => $input['time_slot'],
                'end_date'        => $end_date,
                'status'          => $input['status'] ?? 'Booked',
                'note'            => $input['note'] ?? '',
                'total_amount'    => (float)($input['total'] ?? $input['total_amount'] ?? 0),
                'deposit_amount'  => (float)($input['deposit_amount'] ?? 0),
                'payment_method'  => $input['payment_method'] ?? 'cash',
                'payment_status'  => $input['payment_status'] ?? 'pending',
                'payment_reference' => $input['payment_reference'] ?? null,
                'mpesa_transaction_code' => $input['mpesa_code'] ?? ($input['mpesa_transaction_code'] ?? null),
                'is_sent_invoice' => !empty($input['is_sent_invoice']) ? 1 : 0,
                'booking_items'   => json_encode($input['items']),
                'added_date'      => date('Y-m-d H:i:s'),
                'del_status'      => 'Live',
            ];

            // Handle bank proof upload if present
            if ($bookingData['payment_method'] === 'bank_transfer' && !empty($_FILES['bank_proof']['name'])) {
                $config['upload_path'] = './uploads/bank_proofs/';
                $config['allowed_types'] = 'jpg|jpeg|png|pdf';
                $config['max_size'] = 2048;
                $this->load->library('upload', $config);

                if (!$this->upload->do_upload('bank_proof')) {
                    throw new Exception($this->upload->display_errors(), 422);
                } else {
                    $file_data = $this->upload->data();
                    $bookingData['bank_proof_filename'] = $file_data['file_name'];
                }
            }

            $booking_id = $this->Common_model->insertInformation($bookingData, 'tbl_bookings');

            // Insert booking items
            if (!empty($input['items'])) {
                $this->processBookingItems($input['items'], $booking_id);
            }

            $this->db->trans_complete();
            if ($this->db->trans_status() === FALSE) {
                throw new Exception('Database transaction failed', 500);
            }

            // Optional email
            if (!empty($input['is_sent_invoice']) && !empty($input['customer_email'])) {
                $this->sendBookingConfirmation($booking_id, array_merge($bookingData, ['start_date' => $start_date]));
            }
            if (!empty($bookingData['customer_phone'])) {
                $this->sendBookingSMS($booking_id, $bookingData);
            }

            // Return JSON success
            $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode([
                    'success'      => true,
                    'booking_id'   => $booking_id,
                    'message'      => 'Booking created successfully',
                    'redirect_url' => base_url('e-home')
                ]));

        } catch (\Throwable $e) {
            $this->db->trans_rollback();
            $code = (int)$e->getCode();
            if ($code < 100 || $code > 599) $code = 500;

            log_message('error', 'addBooking error: '.$e->getMessage());

            $this->output
                ->set_content_type('application/json')
                ->set_status_header($code)
                ->set_output(json_encode([
                    'success' => false,
                    'message' => $e->getMessage()
                ]));
        }
    }

    /**
     * Compatibility endpoint for /Booking/booking
     */
    public function booking() {
        if ($this->session->has_userdata('user_id')) {
            redirect('Booking/index');
            return;
        }
        redirect('e-booking');
    }

    public function verifyPaystackPayment() {
        $reference = trim((string)$this->input->post('reference'));
        if ($reference === '') {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Reference is required'
            ]));
            return;
        }
        $context_input = [
            'company_id' => (int)$this->input->post('company_id'),
            'outlet_id' => (int)$this->input->post('outlet_id')
        ];
        $context = $this->resolveBookingContext($context_input);
        $verification = $this->verifyPaystackReference($reference, $context['company_id']);
        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => $verification['verified'] ? 'success' : 'error',
            'verified' => $verification['verified'],
            'response' => $verification['response'],
            'message' => $verification['message']
        ]));
    }

    private function verifyPaystackReference($reference, $company_id = 0) {
        $payment_credentials = $this->getCompanyPaymentMethodById((int)$company_id);
        $secret = isset($payment_credentials->paystack_secret_key) ? trim((string)$payment_credentials->paystack_secret_key) : '';
        if ($secret === '') {
            return [
                'verified' => false,
                'response' => null,
                'message' => 'Tenant Paystack secret key is missing'
            ];
        }

        $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $secret,
            'Content-Type: application/json'
        ]);
        $result = curl_exec($ch);
        if ($result === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return [
                'verified' => false,
                'response' => null,
                'message' => $error ? $error : 'Unable to verify Paystack payment'
            ];
        }
        curl_close($ch);

        $decoded = json_decode($result, true);
        $verified = isset($decoded['status'], $decoded['data']['status']) && $decoded['status'] && $decoded['data']['status'] === 'success';
        return [
            'verified' => $verified,
            'response' => $decoded,
            'message' => $verified ? 'Payment verified' : 'Payment verification failed'
        ];
    }

    /**
     * Resolve company/outlet for booking actions.
     */
    private function resolveBookingContext(array $input = []) {
        $company_id = !empty($input['company_id']) ? (int)$input['company_id'] : (int)$this->session->userdata('company_id');
        $outlet_id = !empty($input['outlet_id']) ? (int)$input['outlet_id'] : 0;

        if ($outlet_id <= 0) {
            $outlet_id = (int)$this->session->userdata('frontend_outlet_id');
        }
        if ($outlet_id <= 0) {
            $outlet_id = (int)$this->session->userdata('outlet_id');
        }

        if ($company_id <= 0 && $outlet_id > 0) {
            $outlet = $this->db
                ->select('company_id')
                ->where('id', $outlet_id)
                ->where('del_status', 'Live')
                ->limit(1)
                ->get('tbl_outlets')
                ->row();
            if ($outlet) {
                $company_id = (int)$outlet->company_id;
            }
        }

        if ($company_id <= 0) {
            $company_id = 1;
        }

        if ($outlet_id <= 0) {
            $default_outlet = $this->db
                ->select('id')
                ->where('company_id', $company_id)
                ->where('del_status', 'Live')
                ->order_by('id', 'ASC')
                ->limit(1)
                ->get('tbl_outlets')
                ->row();
            $outlet_id = $default_outlet ? (int)$default_outlet->id : 1;
        }

        return [
            'company_id' => $company_id,
            'outlet_id' => $outlet_id
        ];
    }

    private function getCompanyPaymentMethodById($company_id) {
        if ($company_id <= 0) {
            return (object)[];
        }
        $row = $this->db
            ->select('payment_api_setting')
            ->from('tbl_companies')
            ->where('id', $company_id)
            ->limit(1)
            ->get()
            ->row();

        if (!$row || empty($row->payment_api_setting)) {
            return (object)[];
        }
        $decoded = json_decode($row->payment_api_setting);
        return is_object($decoded) ? $decoded : (object)[];
    }
    
    /**
     * Process customer record for public booking
     */
    private function processCustomerPublic($customerData) {
        // Load model if not already loaded
        $this->load->model('Common_model');

        $company_id = $customerData['company_id'] ?? 1;

        if (empty($customerData['customer_phone'])) {
            throw new Exception("Customer phone is required");
        }

        // Check if customer exists by phone & company
        $customer = $this->Common_model->get_row('tbl_customers', [
            'phone'      => $customerData['customer_phone'],
            'company_id' => $company_id,
            'del_status' => 'Live'
        ]);

        if ($customer) {
            // Update only if fields changed
            $update_data = [];
            if (!empty($customerData['customer_name']) && $customer->name !== $customerData['customer_name']) {
                $update_data['name'] = $customerData['customer_name'];
            }
            if (!empty($customerData['customer_email']) && $customer->email !== $customerData['customer_email']) {
                $update_data['email'] = $customerData['customer_email'];
            }

            if (!empty($update_data)) {
                $this->Common_model->update('tbl_customers', $update_data, ['id' => $customer->id]);
            }

            return $customer->id;
        } else {
            // Create new customer
            $new_customer = [
                'name'       => $customerData['customer_name'] ?? null,
                'phone'      => $customerData['customer_phone'],
                'email'      => $customerData['customer_email'] ?? null,
                'added_date' => date('Y-m-d H:i:s'),
                'user_id'    => $customerData['user_id'] ?? 1,
                'company_id' => $company_id,
                'del_status' => 'Live'
            ];

            // Use generic insert method and return inserted ID
            $this->Common_model->insert('tbl_customers', $new_customer);
            return $this->db->insert_id();
        }
    }

    /**
     * Process booking items
     */
    private function processBookingItems($items, $booking_id) {
        // Make sure we have a valid booking id
        if (empty($booking_id)) {
            return false;
        }

        // Remove any existing items for this booking
        $this->db->where('booking_id', $booking_id)->delete('tbl_booking_items');

        if (!empty($items) && is_array($items)) {
            foreach ($items as $item) {
                $bookingItem = [
                    'booking_id' => $booking_id,
                    'item_id'    => $item['id']       ?? null,
                    'item_type'  => $item['type']     ?? null,
                    'item_name'  => $item['name']     ?? null,
                    'quantity'   => $item['quantity'] ?? 1,
                    'price'      => $item['price']    ?? 0,
                    'duration'   => $item['duration'] ?? null,
                    'added_date' => date('Y-m-d H:i:s')
                ];

                $this->Common_model->insertInformation($bookingItem, "tbl_booking_items");
            }
        }

        return true;
    }

    /**
     * Send booking confirmation email
     */
    private function sendBookingConfirmation($booking_id, $bookingData) {
        // Prepare email data
        $data = [
            'customer_name'  => $bookingData['customer_name'],
            'booking_id'     => $booking_id,
            'booking_date'   => date('F j, Y', strtotime($bookingData['start_date'])),
            'booking_time'   => date('h:i A', strtotime($bookingData['start_date'])),
            'total_amount'   => 'Ksh ' . number_format($bookingData['total_amount'], 2),
            'deposit_amount' => 'Ksh ' . number_format($bookingData['deposit_amount'], 2),
            'payment_status' => $bookingData['payment_status'] ?? 'Pending',
        ];

        // Load Email library
        $this->load->library('email');

        // Config for HTML email
        $config['mailtype'] = 'html';
        $config['charset']  = 'utf-8';
        $config['newline']  = "\r\n";
        $config['crlf']     = "\r\n";
        $this->email->initialize($config);

        // Sender and receiver
        $this->email->from('noreply@bsinteriordesign.com', 'BS Interior Design');
        $this->email->to($bookingData['customer_email']);

        // Subject
        $this->email->subject("Booking Confirmation #{$booking_id}");

        // Load the template view with data
        $message = $this->load->view('emails/booking_confirmation', $data, true);

        // Attach HTML message
        $this->email->message($message);

        // Send and log
        if ($this->email->send()) {
            log_message('info', "Booking confirmation email sent successfully to {$bookingData['customer_email']}.");
            return true;
        } else {
            log_message('error', $this->email->print_debugger());
            return false;
        }
    }

    private function sendBookingSMS($booking_id, $bookingData) {
        try {
            $phone = trim((string)$bookingData['customer_phone']);
            if ($phone === '') {
                return false;
            }
            $amount = number_format((float)$bookingData['total_amount'], 2);
            $payment_method = ucfirst(str_replace('_', ' ', (string)$bookingData['payment_method']));
            $payment_status = ucfirst((string)($bookingData['payment_status'] ?? 'pending'));
            $reference = trim((string)($bookingData['payment_reference'] ?? ''));
            $reference_text = $reference !== '' ? ' Ref: '.$reference.'.' : '';
            $msg = 'Hello '.$bookingData['customer_name'].', your booking #'.$booking_id.' is confirmed for '.date('M d, Y h:i A', strtotime($bookingData['start_date'])).'. Total: KES '.$amount.'. Payment: '.$payment_method.' ('.$payment_status.').'.$reference_text.' Thank you for choosing us.';
            smsSendOnly($msg, $phone);
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'sendBookingSMS error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Calculate end date based on items duration
     */
    private function calculateEndDate($input) {
        // Start time from booking date + time slot
        $start_time = strtotime($input['booking_date'] . ' ' . $input['time_slot']);

        $total_duration = 0;

        // Calculate duration from items
        if (!empty($input['items'])) {
            foreach ($input['items'] as $item) {
                if (($item['type'] === 'service' || $item['type'] === 'Service_Product') && isset($item['duration'])) {
                    $duration = (int)$item['duration'];
                    $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 1;
                    $total_duration += $duration * $quantity;
                }
            }
        }

        // Default to 60 minutes if still 0
        if ($total_duration === 0) {
            $total_duration = 60;
        }

        // Calculate end time
        $end_time = $start_time + ($total_duration * 60);

        return date('Y-m-d H:i:s', $end_time);
    }

    /**
     * Get items for booking
     */
    public function getItemsForBooking() {
        $company_id = $this->session->userdata('company_id') ?: 1;
        
        // Get services and products for booking
        $services = $this->Common_model->getAllByCustomCondition("tbl_items", "company_id = $company_id AND type = 'Service_Product' AND del_status = 'Live'");
        $products = $this->Common_model->getAllByCustomCondition("tbl_items", "company_id = $company_id AND type != 'Service_Product' AND type != 'Combo_Product' AND del_status = 'Live'");
        
        $data = array(
            'services' => $services,
            'products' => $products,
            'status' => 'success'
        );
        
        $this->output->set_content_type('application/json')->set_output(json_encode($data));
    }

    /**
     * Get all items
     */
    public function getItems() {
        $context = $this->resolveBookingContext([
            'company_id' => (int)$this->input->get('company_id'),
            'outlet_id' => (int)$this->input->get('outlet_id')
        ]);
        $company_id = $context['company_id'];
        $items = $this->db
            ->where('company_id', $company_id)
            ->where('enable_disable_status', 'Enable')
            ->where('del_status', 'Live')
            ->get('tbl_items')
            ->result();
        
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'status' => 'success',
                'items' => $items
            ]));
    }

    /**
     * Get all bookings
     */
    public function getAllBooking() {
        $context = $this->resolveBookingContext([
            'company_id' => (int)$this->input->get('company_id'),
            'outlet_id' => (int)$this->input->get('outlet_id')
        ]);
        $company_id = $context['company_id'];
        $outlet_id = $context['outlet_id'];
        
        $this->db
            ->select('tbl_bookings.*, tbl_booking_items.item_name, tbl_booking_items.quantity, tbl_booking_items.price')
            ->join('tbl_booking_items', 'tbl_booking_items.booking_id = tbl_bookings.id', 'left')
            ->where('tbl_bookings.company_id', $company_id)
            ->where('tbl_bookings.del_status', 'Live');
        if ((int)$outlet_id > 0) {
            $this->db->where('tbl_bookings.outlet_id', (int)$outlet_id);
        }
        $bookings = $this->db
            ->order_by('tbl_bookings.start_date', 'DESC')
            ->get('tbl_bookings')
            ->result();

        // Prepare HTML content
        $html = '<div class="table-responsive">
            <table id="datatable" class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Date & Time</th>
                        <th>Services</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>';
        
        if(!empty($bookings)) {
            foreach($bookings as $booking) {
                $html .= '<tr class="booking-list-item">
                    <td>#'.$booking->id.'</td>
                    <td>
                        <strong>'.htmlspecialchars($booking->customer_name).'</strong><br>
                        <small>'.$booking->customer_phone.'</small>
                    </td>
                    <td>
                        '.date('M j, Y', strtotime($booking->start_date)).'<br>
                        <small>'.(isset($booking->time_slot) ? $booking->time_slot : date('H:i', strtotime($booking->start_date))).'</small>
                    </td>
                    <td>';
                
                // Display booking items
                if(!empty($booking->item_name)) {
                    $html .= '<div class="booking-items">';
                    $html .= '<div class="booking-item">
                        '.$booking->item_name.' ('.$booking->quantity.' × Ksh'.number_format($booking->price, 2).')
                    </div>';
                    $html .= '</div>';
                } else {
                    $html .= 'No items';
                }
                
                $html .= '</td>
                    <td>Ksh '.number_format($booking->total_amount, 2).'</td>
                    <td>
                        <span class="booking-status status-'.strtolower($booking->status).'">
                            '.$booking->status.'
                        </span>
                    </td>
                    <td>';
                
                if($booking->payment_method) {
                    $html .= '<span class="badge bg-light text-dark">
                        '.ucfirst(str_replace('_', ' ', $booking->payment_method)).'
                    </span>';
                }
                
                $html .= '</td>
                    <td class="booking-actions">
                        <button class="btn btn-sm btn-outline-primary view-booking" data-id="'.$booking->id.'">
                            <i class="bi bi-eye"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-warning edit-booking" data-id="'.$booking->id.'">
                            <i class="bi bi-pencil"></i>
                        </button>';
                
                if($booking->status != 'Cancelled') {
                    $html .= '<button class="btn btn-sm btn-outline-danger cancel-booking" data-id="'.$booking->id.'">
                        <i class="bi bi-x-circle"></i>
                    </button>';
                }
                
                $html .= '</td>
                </tr>';
            }
        } else {
            $html .= '<tr>
                <td colspan="8" class="text-center py-4">
                    <i class="bi bi-calendar-x fs-1 text-muted"></i>
                    <p class="mt-2">No bookings found</p>
                </td>
            </tr>';
        }
        
        $html .= '</tbody>
            </table>
        </div>';
        
        echo $html;
    }

    /**
     * Admin booking list API (JSON)
     */
    public function adminBookingList() {
        $company_id = (int)$this->session->userdata('company_id');
        if ($company_id <= 0) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Unauthorized'
            ]));
            return;
        }

        $status = trim((string)$this->input->get('status'));
        $payment_status = trim((string)$this->input->get('payment_status'));
        $date_from = trim((string)$this->input->get('date_from'));
        $date_to = trim((string)$this->input->get('date_to'));
        $search = trim((string)$this->input->get('search'));

        $this->db
            ->select("b.id,b.customer_name,b.customer_phone,b.customer_email,b.customer_location,b.house_number,b.start_date,b.end_date,b.time_slot,b.status,b.total_amount,b.deposit_amount,b.payment_method,b.payment_status,b.payment_reference,b.note,b.added_date, GROUP_CONCAT(CONCAT(IFNULL(bi.item_name,''),' x',IFNULL(bi.quantity,1)) SEPARATOR ', ') AS items_summary", false)
            ->from('tbl_bookings b')
            ->join('tbl_booking_items bi', 'bi.booking_id = b.id', 'left')
            ->where('b.company_id', $company_id)
            ->where('b.del_status', 'Live');

        if ($status !== '') {
            $this->db->where('b.status', $status);
        }
        if ($payment_status !== '') {
            $this->db->where('b.payment_status', $payment_status);
        }
        if ($date_from !== '') {
            $this->db->where('DATE(b.start_date) >=', $date_from);
        }
        if ($date_to !== '') {
            $this->db->where('DATE(b.start_date) <=', $date_to);
        }
        if ($search !== '') {
            $this->db->group_start()
                ->like('b.customer_name', $search)
                ->or_like('b.customer_phone', $search)
                ->or_like('b.customer_email', $search)
                ->or_like('b.payment_reference', $search)
                ->group_end();
        }

        $rows = $this->db
            ->group_by('b.id')
            ->order_by('b.start_date', 'DESC')
            ->get()
            ->result_array();

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'rows' => $rows
        ]));
    }

    /**
     * Admin booking details API (JSON)
     */
    public function adminBookingDetails() {
        $company_id = (int)$this->session->userdata('company_id');
        $booking_id = (int)$this->input->post('booking_id');
        if ($booking_id <= 0) {
            $booking_id = (int)$this->input->get('booking_id');
        }

        if ($company_id <= 0 || $booking_id <= 0) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Invalid request'
            ]));
            return;
        }

        $booking = $this->db
            ->where('id', $booking_id)
            ->where('company_id', $company_id)
            ->where('del_status', 'Live')
            ->get('tbl_bookings')
            ->row_array();

        if (!$booking) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Booking not found'
            ]));
            return;
        }

        $items = $this->db
            ->where('booking_id', $booking_id)
            ->order_by('id', 'ASC')
            ->get('tbl_booking_items')
            ->result_array();

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'booking' => $booking,
            'items' => $items
        ]));
    }

    /**
     * Admin booking update API (JSON)
     */
    public function adminUpdateBooking() {
        $company_id = (int)$this->session->userdata('company_id');
        $booking_id = (int)$this->input->post('booking_id');
        if ($company_id <= 0 || $booking_id <= 0) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Invalid request'
            ]));
            return;
        }

        $booking = $this->db
            ->where('id', $booking_id)
            ->where('company_id', $company_id)
            ->where('del_status', 'Live')
            ->get('tbl_bookings')
            ->row();
        if (!$booking) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Booking not found'
            ]));
            return;
        }

        $allowed_status = ['Booked', 'Waiting', 'Completed', 'Cancelled'];
        $allowed_payment_status = ['pending', 'completed', 'failed', 'cancelled'];

        $status = trim((string)$this->input->post('status'));
        $payment_status = strtolower(trim((string)$this->input->post('payment_status')));
        $note = trim((string)$this->input->post('note'));

        $update_data = [];
        if ($status !== '' && in_array($status, $allowed_status, true)) {
            $update_data['status'] = $status;
        }
        if ($payment_status !== '' && in_array($payment_status, $allowed_payment_status, true)) {
            $update_data['payment_status'] = $payment_status;
        }
        if ($this->input->post('note') !== null) {
            $update_data['note'] = $note;
        }

        if (empty($update_data)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'No valid fields to update'
            ]));
            return;
        }

        $this->db->where('id', $booking_id)->update('tbl_bookings', $update_data);
        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'message' => 'Booking updated successfully'
        ]));
    }

    /**
     * Get booked time slots
     */
    public function get_booked_slots() {
        $this->output->set_content_type('application/json');

        try {
            $date = $this->input->get('date');
            $employee_id = $this->input->get('employee_id');

            if (!$date) {
                throw new Exception('Missing date parameter');
            }

            $context = $this->resolveBookingContext([
                'company_id' => (int)$this->input->get('company_id'),
                'outlet_id' => (int)$this->input->get('outlet_id')
            ]);
            $company_id = $context['company_id'];
            $outlet_id = $context['outlet_id'];

            // Query booked slots
            $this->db
                ->select('time_slot, start_date, end_date')
                ->where('DATE(start_date)', $date)
                ->where('company_id', $company_id)
                ->where('del_status', 'Live');
            if ((int)$outlet_id > 0) {
                $this->db->where('outlet_id', (int)$outlet_id);
            }
            
            if ($employee_id) {
                $this->db->where('service_seller_id', $employee_id);
            }
                
            $slots = $this->db->get('tbl_bookings')->result_array();

            $this->output->set_output(json_encode([
                'status' => 'success',
                'data' => $slots
            ]));

        } catch (Exception $e) {
            log_message('error', "Booking error: " . $e->getMessage());
            $this->output->set_output(json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]));
        }
    }

    /**
     * Main booking page
     */
    public function index() {
        // Get items directly from database
        $company_id = $this->session->userdata('company_id') ?: 1;
        $outlet_id = $this->session->userdata('outlet_id');
        $data['items'] = $this->db
            ->where('company_id', $company_id)
            ->where('enable_disable_status', 'Enable')
            ->where('del_status', 'Live')
            ->get('tbl_items')
            ->result();

        // Get bookings
        $data['bookings'] = $this->getBookingsWithItems($company_id);

        // Payment and outlet information via Common_model (safe fallback)
        $payment_row = $this->Common_model->getCompanyPaymentGetway();
        $payment_getway = null;
        if ($payment_row && isset($payment_row->payment_api_setting) && $payment_row->payment_api_setting) {
            $decoded = json_decode($payment_row->payment_api_setting);
            $payment_getway = is_object($decoded) ? $decoded : null;
        }
        $outlet_information = $this->Common_model->get_outlet_information($outlet_id);

        // Default fallback values
        $data['payment_getway'] = $payment_getway ? $payment_getway : (object)[
            'action_type_stripe' => 'Disable',
            'stripe_publishable_key' => '',
        ];

        $data['outlet_information'] = $outlet_information ? $outlet_information : (object)[
            'bank_transfer_status' => 'Disable',
            'mpesa_status' => 'Disable',
            'paystack_status' => 'Disable',
        ];

        // Load the booking view
        $this->load->view('booking/booking', $data);
    }

    /**
     * Get bookings with items
     */
    private function getBookingsWithItems($company_id) {
        return $this->db
            ->select('tbl_bookings.*, tbl_booking_items.item_name, tbl_booking_items.quantity, tbl_booking_items.price')
            ->join('tbl_booking_items', 'tbl_booking_items.booking_id = tbl_bookings.id', 'left')
            ->where('tbl_bookings.company_id', $company_id)
            ->where('tbl_bookings.del_status', 'Live')
            ->order_by('tbl_bookings.start_date', 'DESC')
            ->get('tbl_bookings')
            ->result();
    }

    /**
     * Edit booking
     */
    public function editBooking() {
        $book_id = $this->input->post('book_id');
        $id = ctype_digit($book_id) ? $book_id : $this->custom->encrypt_decrypt($book_id, 'decrypt');

        $booking = $this->getSingleBookingData($id);

        $response = $booking
            ? ['status' => 'success', 'data' => $booking]
            : ['status' => 'error', 'data' => 'No data found!'];

        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }

    /**
     * Get single booking data
     */
    private function getSingleBookingData($id) {
        return $this->db
            ->where('id', $id)
            ->where('del_status', 'Live')
            ->get('tbl_bookings')
            ->row();
    }

    /**
     * Delete booking
     */
    public function deleteBooking() {
        $book_id = $this->input->post('book_id');
        $id = ctype_digit((string)$book_id) ? (int)$book_id : (int)$this->custom->encrypt_decrypt($book_id, 'decrypt');
        
        $company_id = (int)$this->session->userdata('company_id');
        if ($id <= 0 || $company_id <= 0) {
            $response = ['status' => 'error', 'data' => 'Invalid request'];
            $this->output->set_content_type('application/json')->set_output(json_encode($response));
            return;
        }

        $this->db
            ->where('id', $id)
            ->where('company_id', $company_id)
            ->update('tbl_bookings', ['del_status' => 'Deleted']);

        $response = ['status' => 'success', 'data' => 'Booking deleted successfully'];
        $this->output->set_content_type('application/json')->set_output(json_encode($response));
    }
}
