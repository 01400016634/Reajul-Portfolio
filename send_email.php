<?php
header('Content-Type: application/json');

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get form data
$name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$subject = isset($_POST['subject']) ? filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING) : 'Contact Form Submission';
$message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
$service = isset($_POST['service']) ? filter_input(INPUT_POST, 'service', FILTER_SANITIZE_STRING) : null;

// Validate required fields
if (empty($name) || empty($email) || (empty($message) && empty($service))) {
    http_response_code(400);
    echo json_encode(['error' => 'All required fields must be filled']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid email address']);
    exit;
}

// Set recipient email (replace with your email)
$to = 'reaj.hasan786@gmail.com';

// Build email subject
$email_subject = $subject ?: ($service ? "Service Request: $service" : 'New Contact Form Submission');

// Build email body
$email_body = "You have received a new message.\n\n";
$email_body .= "Name: $name\n";
$email_body .= "Email: $email\n";
if ($service) {
    $email_body .= "Service: $service\n";
}
if ($subject) {
    $email_body .= "Subject: $subject\n";
}
$email_body .= "\nMessage:\n$message\n";

// Handle file uploads if present
$attachments = [];
if (!empty($_FILES['files'])) {
    $upload_dir = 'uploads/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    foreach ($_FILES['files']['tmp_name'] as $key => $tmp_name) {
        $file_name = $_FILES['files']['name'][$key];
        $file_size = $_FILES['files']['size'][$key];
        $file_tmp = $_FILES['files']['tmp_name'][$key];
        $file_type = $_FILES['files']['type'][$key];
        
        // Validate file (basic example - you should add more validation)
        if ($file_size > 5000000) { // 5MB max
            continue;
        }
        
        $new_file_name = uniqid() . '_' . basename($file_name);
        $file_path = $upload_dir . $new_file_name;
        
        if (move_uploaded_file($file_tmp, $file_path)) {
            $attachments[] = $file_path;
            $email_body .= "\nAttachment: $file_name";
        }
    }
}

// Set email headers
$headers = "From: $name <$email>\r\n";
$headers .= "Reply-To: $email\r\n";

// For HTML emails (optional)
// $headers .= "MIME-Version: 1.0\r\n";
// $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

// Send email (with attachments if any)
if (!empty($attachments)) {
    // For multiple attachments, we need to use a more complex method
    $boundary = md5(time());
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";
    
    $email_content = "--$boundary\r\n";
    $email_content .= "Content-Type: text/plain; charset=\"utf-8\"\r\n";
    $email_content .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
    $email_content .= $email_body . "\r\n\r\n";
    
    foreach ($attachments as $file) {
        if (file_exists($file)) {
            $file_content = file_get_contents($file);
            $file_content = chunk_split(base64_encode($file_content));
            $file_name = basename($file);
            
            $email_content .= "--$boundary\r\n";
            $email_content .= "Content-Type: application/octet-stream; name=\"$file_name\"\r\n";
            $email_content .= "Content-Disposition: attachment; filename=\"$file_name\"\r\n";
            $email_content .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $email_content .= $file_content . "\r\n";
        }
    }
    
    $email_content .= "--$boundary--";
    
    $mail_sent = mail($to, $email_subject, $email_content, $headers);
} else {
    $mail_sent = mail($to, $email_subject, $email_body, $headers);
}

// Clean up attachments
foreach ($attachments as $file) {
    if (file_exists($file)) {
        unlink($file);
    }
}

if ($mail_sent) {
    echo json_encode(['message' => 'Thank you! Your message has been sent successfully.']);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Unable to send email. Please try again later.']);
}
?>