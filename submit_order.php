<?php
// submit_order.php - Order Processing File

// Set timezone for Pakistan
date_default_timezone_set('Asia/Karachi');

// Email configuration - Apna email yahan dalen
$admin_email = "info@printmybottle.com"; // Apna email address
$admin_name = "PrintMyBottle Admin";

// Database configuration (Optional - agar database use karna ho)
$db_host = "localhost";
$db_user = "your_database_username";
$db_pass = "your_database_password";
$db_name = "printmybottle_db";

// Check if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Sanitize and get form data
    $name = sanitize_input($_POST['name']);
    $phone = sanitize_input($_POST['phone']);
    $email = sanitize_input($_POST['email']);
    $address = sanitize_input($_POST['address']);
    $product = sanitize_input($_POST['product']);
    $quantity = sanitize_input($_POST['quantity']);
    $design = sanitize_input($_POST['design']);
    $message = sanitize_input($_POST['message']);

    // Validate required fields
    if (empty($name) || empty($phone) || empty($email) || empty($address) || empty($product) || empty($quantity) || empty($design)) {
        redirect_with_message("error", "تمام ضروری فیلڈز کو پُر کریں! / Please fill all required fields!");
        exit();
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirect_with_message("error", "صحیح ای میل درج کریں! / Please enter a valid email!");
        exit();
    }

    // Validate phone number
    if (!preg_match("/^(\+92|0)?[0-9]{10}$/", str_replace(' ', '', $phone))) {
        redirect_with_message("error", "صحیح فون نمبر درج کریں! / Please enter a valid phone number!");
        exit();
    }

    // Handle file upload
    $uploaded_file = "";
    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
        $uploaded_file = handle_file_upload($_FILES['file']);
    }

    // Generate order ID
    $order_id = "ORD-" . date('Ymd') . "-" . rand(1000, 9999);
    $order_date = date('Y-m-d H:i:s');

    // Calculate price
    $price_info = calculate_price($product, $quantity);

    // Save to database (Optional)
    // save_to_database($order_id, $name, $phone, $email, $address, $product, $quantity, $design, $message, $uploaded_file, $price_info['total'], $order_date);

    // Send email to admin
    send_admin_email($order_id, $name, $phone, $email, $address, $product, $quantity, $design, $message, $uploaded_file, $price_info, $order_date);

    // Send confirmation email to customer
    send_customer_email($email, $name, $order_id, $product, $quantity, $price_info);

    // Save to text file (backup method)
    save_to_file($order_id, $name, $phone, $email, $address, $product, $quantity, $design, $message, $uploaded_file, $price_info, $order_date);

    // Redirect with success message
    redirect_with_message("success", "آپ کا آرڈر کامیابی سے موصول ہوا! / Your order has been received successfully! Order ID: " . $order_id);

} else {
    // If accessed directly, redirect to home page
    header("Location: index.html");
    exit();
}

// Function to sanitize input
function sanitize_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to handle file upload
function handle_file_upload($file)
{
    $target_dir = "uploads/";

    // Create uploads directory if it doesn't exist
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    $new_filename = "design_" . time() . "_" . rand(1000, 9999) . "." . $file_extension;
    $target_file = $target_dir . $new_filename;

    // Check file size (max 5MB)
    if ($file["size"] > 5000000) {
        return "error_size";
    }

    // Allow certain file formats
    $allowed_types = array("jpg", "jpeg", "png", "gif", "pdf");
    if (!in_array($file_extension, $allowed_types)) {
        return "error_type";
    }

    // Upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return $new_filename;
    } else {
        return "error_upload";
    }
}

// Function to calculate price
function calculate_price($product, $quantity)
{
    $price_per_unit = 0;
    $product_name = "";

    switch ($product) {
        case 'cup':
            $price_per_unit = 500;
            $product_name = "Custom Printed Cup";
            break;
        case 'bottle':
            $price_per_unit = 800;
            $product_name = "Custom Printed Bottle";
            break;
        case 'giftset':
            $price_per_unit = 1500;
            $product_name = "Gift Set";
            break;
        case 'bulk':
            $price_per_unit = 400;
            $product_name = "Bulk Order";
            break;
        default:
            $price_per_unit = 500;
            $product_name = "Custom Product";
    }

    $subtotal = $price_per_unit * $quantity;
    $discount = ($quantity >= 10) ? 10 : 0;
    $discount_amount = $subtotal * ($discount / 100);
    $total = $subtotal - $discount_amount;

    return array(
        'product_name' => $product_name,
        'price_per_unit' => $price_per_unit,
        'quantity' => $quantity,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'discount_amount' => $discount_amount,
        'total' => $total
    );
}

// Function to send email to admin
function send_admin_email($order_id, $name, $phone, $email, $address, $product, $quantity, $design, $message, $uploaded_file, $price_info, $order_date)
{
    global $admin_email, $admin_name;

    $subject = "New Order Received - " . $order_id;

    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
            .content { background-color: white; padding: 20px; margin-top: 20px; border-radius: 10px; }
            .order-details { margin: 20px 0; }
            .order-details table { width: 100%; border-collapse: collapse; }
            .order-details td { padding: 10px; border-bottom: 1px solid #ddd; }
            .order-details td:first-child { font-weight: bold; width: 40%; }
            .price-box { background-color: #f8f9fa; padding: 15px; margin-top: 20px; border-radius: 8px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎉 New Order Received!</h1>
                <p>PrintMyBottle</p>
            </div>
            <div class='content'>
                <h2>Order ID: {$order_id}</h2>
                <p><strong>Order Date:</strong> {$order_date}</p>
                
                <div class='order-details'>
                    <h3>Customer Details:</h3>
                    <table>
                        <tr><td>Name:</td><td>{$name}</td></tr>
                        <tr><td>Phone:</td><td>{$phone}</td></tr>
                        <tr><td>Email:</td><td>{$email}</td></tr>
                        <tr><td>Address:</td><td>{$address}</td></tr>
                    </table>
                    
                    <h3>Order Details:</h3>
                    <table>
                        <tr><td>Product:</td><td>{$price_info['product_name']}</td></tr>
                        <tr><td>Quantity:</td><td>{$quantity}</td></tr>
                        <tr><td>Design Details:</td><td>{$design}</td></tr>
                        <tr><td>Additional Message:</td><td>{$message}</td></tr>
                        <tr><td>Uploaded File:</td><td>" . ($uploaded_file ? "Yes - {$uploaded_file}" : "No file uploaded") . "</td></tr>
                    </table>
                    
                    <div class='price-box'>
                        <h3>Price Breakdown:</h3>
                        <table>
                            <tr><td>Price per Unit:</td><td>Rs. {$price_info['price_per_unit']}</td></tr>
                            <tr><td>Quantity:</td><td>{$price_info['quantity']}</td></tr>
                            <tr><td>Subtotal:</td><td>Rs. {$price_info['subtotal']}</td></tr>
                            <tr><td>Discount ({$price_info['discount']}%):</td><td>Rs. {$price_info['discount_amount']}</td></tr>
                            <tr style='font-size: 18px; font-weight: bold;'><td>Total:</td><td>Rs. {$price_info['total']}</td></tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: PrintMyBottle <noreply@printmybottle.com>" . "\r\n";

    mail($admin_email, $subject, $body, $headers);
}

// Function to send confirmation email to customer
function send_customer_email($email, $name, $order_id, $product, $quantity, $price_info)
{
    $subject = "Order Confirmation - " . $order_id;

    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f8f9fa; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
            .content { background-color: white; padding: 20px; margin-top: 20px; border-radius: 10px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>✅ Order Confirmed!</h1>
                <p>PrintMyBottle</p>
            </div>
            <div class='content'>
                <h2>Dear {$name},</h2>
                <p>Thank you for your order! We have received your order successfully.</p>
                
                <p><strong>Order ID:</strong> {$order_id}</p>
                <p><strong>Product:</strong> {$price_info['product_name']}</p>
                <p><strong>Quantity:</strong> {$quantity}</p>
                <p><strong>Total Amount:</strong> Rs. {$price_info['total']}</p>
                
                <p>ہم جلد ہی آپ سے رابطہ کریں گے۔<br>We will contact you soon to confirm your order details.</p>
                
                <p>For any queries, please contact us:<br>
                📞 Phone: +92 300 1234567<br>
                📧 Email: info@printmybottle.com</p>
                
                <p>Thank you for choosing PrintMyBottle!</p>
            </div>
        </div>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: PrintMyBottle <noreply@printmybottle.com>" . "\r\n";

    mail($email, $subject, $body, $headers);
}

// Function to save order to text file
function save_to_file($order_id, $name, $phone, $email, $address, $product, $quantity, $design, $message, $uploaded_file, $price_info, $order_date)
{
    $orders_file = "orders/orders.txt";

    // Create orders directory if it doesn't exist
    if (!file_exists("orders")) {
        mkdir("orders", 0777, true);
    }

    $order_data = "
========================================
ORDER ID: {$order_id}
DATE: {$order_date}
========================================
Customer Name: {$name}
Phone: {$phone}
Email: {$email}
Address: {$address}

Product: {$price_info['product_name']}
Quantity: {$quantity}
Design Details: {$design}
Additional Message: {$message}
Uploaded File: " . ($uploaded_file ? $uploaded_file : "None") . "

Price per Unit: Rs. {$price_info['price_per_unit']}
Subtotal: Rs. {$price_info['subtotal']}
Discount: {$price_info['discount']}%
Total: Rs. {$price_info['total']}
========================================

";

    file_put_contents($orders_file, $order_data, FILE_APPEND);
}

// Function to save to database (Optional)
function save_to_database($order_id, $name, $phone, $email, $address, $product, $quantity, $design, $message, $uploaded_file, $total, $order_date)
{
    global $db_host, $db_user, $db_pass, $db_name;

    // Create connection
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Prepare and bind
    $stmt = $conn->prepare("INSERT INTO orders (order_id, name, phone, email, address, product, quantity, design, message, uploaded_file, total, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssssssssds", $order_id, $name, $phone, $email, $address, $product, $quantity, $design, $message, $uploaded_file, $total, $order_date);

    $stmt->execute();
    $stmt->close();
    $conn->close();
}

// Function to redirect with message
function redirect_with_message($type, $message)
{
    $encoded_message = urlencode($message);
    header("Location: index.html?status={$type}&message={$encoded_message}");
    exit();
}
?>