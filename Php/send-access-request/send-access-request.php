
<?php
header('Content-Type: application/json');

// Configuration
$tng_email = "support@tngsolutions.co.za"; // TNG Solutions support email
$sender_email = "noreply@yourdomain.co.za"; // Your domain's noreply email
$site_name = "Kago HC Access Request";

// Get form data
$first_name = htmlspecialchars($_POST['first_name']);
$last_name = htmlspecialchars($_POST['last_name']);
$email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
$phone = htmlspecialchars($_POST['phone']);
$company = htmlspecialchars($_POST['company']);
$employee_id = htmlspecialchars($_POST['employee_id']);
$id_number = htmlspecialchars($_POST['id_number']);
$department = htmlspecialchars($_POST['department']);
$issue_type = htmlspecialchars($_POST['issue_type']);
$issue_description = htmlspecialchars($_POST['issue_description']);
$urgency = htmlspecialchars($_POST['urgency']);
$additional_info = htmlspecialchars($_POST['additional_info']);

// Generate request ID
$request_id = 'ACC-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));

// Email subject
$subject_to_tng = "Access Request #$request_id - $first_name $last_name from $company";
$subject_to_user = "Confirmation: Access Request #$request_id Received";

// Email headers
$headers = "MIME-Version: 1.0" . "\r\n";
$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
$headers .= "From: $site_name <$sender_email>" . "\r\n";
$headers .= "Reply-To: $email" . "\r\n";

// Email to TNG Solutions
$message_to_tng = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #3b82f6; color: white; padding: 20px; border-radius: 5px; }
        .content { background: #f9fafb; padding: 20px; border-radius: 5px; margin-top: 20px; }
        .info-item { margin-bottom: 15px; }
        .label { font-weight: bold; color: #374151; }
        .urgent { color: #dc2626; font-weight: bold; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>New Account Access Request</h1>
            <p>Request ID: $request_id</p>
        </div>
        
        <div class='content'>
            <h2>Request Details</h2>
            
            <div class='info-item'>
                <span class='label'>Requester:</span> $first_name $last_name
            </div>
            
            <div class='info-item'>
                <span class='label'>Company:</span> $company
            </div>
            
            <div class='info-item'>
                <span class='label'>Employee ID:</span> $employee_id
            </div>
            
            <div class='info-item'>
                <span class='label'>SA ID Number:</span> $id_number
            </div>
            
            <div class='info-item'>
                <span class='label'>Department:</span> " . ($department ?: 'Not specified') . "
            </div>
            
            <div class='info-item'>
                <span class='label'>Contact Email:</span> <a href='mailto:$email'>$email</a>
            </div>
            
            <div class='info-item'>
                <span class='label'>Contact Phone:</span> " . ($phone ?: 'Not provided') . "
            </div>
            
            <div class='info-item'>
                <span class='label'>Issue Type:</span> $issue_type
            </div>
            
            <div class='info-item'>
                <span class='label'>Urgency:</span> <span class='" . ($urgency === 'urgent' || $urgency === 'emergency' ? 'urgent' : '') . "'>" . ucfirst($urgency) . "</span>
            </div>
            
            <div class='info-item'>
                <span class='label'>Issue Description:</span><br>
                $issue_description
            </div>
            
            " . ($additional_info ? "
            <div class='info-item'>
                <span class='label'>Additional Information:</span><br>
                $additional_info
            </div>
            " : "") . "
            
            <div style='margin-top: 30px; padding: 15px; background: #fef3c7; border-radius: 5px;'>
                <strong>Action Required:</strong> Please verify this request with $company before granting access.
            </div>
            
            <div style='margin-top: 20px; text-align: center;'>
                <a href='mailto:$email?subject=Re:%20Access%20Request%20#$request_id' style='background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                    Reply to Requester
                </a>
            </div>
        </div>
        
        <div class='footer'>
            <p>This request was submitted via the Kago HC Access Request Form.</p>
            <p>Submitted on: " . date('Y-m-d H:i:s') . "</p>
            <p>IP Address: " . $_SERVER['REMOTE_ADDR'] . "</p>
        </div>
    </div>
</body>
</html>
";

// Email to user (confirmation)
$message_to_user = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #10b981; color: white; padding: 20px; border-radius: 5px; }
        .content { background: #f9fafb; padding: 20px; border-radius: 5px; margin-top: 20px; }
        .info-item { margin-bottom: 10px; }
        .footer { margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h1>Access Request Received</h1>
            <p>Request ID: $request_id</p>
        </div>
        
        <div class='content'>
            <p>Dear $first_name $last_name,</p>
            
            <p>Thank you for submitting your access request to Kago HC. We have received your request and will process it shortly.</p>
            
            <h3>Request Summary:</h3>
            <div class='info-item'><strong>Company:</strong> $company</div>
            <div class='info-item'><strong>Employee ID:</strong> $employee_id</div>
            <div class='info-item'><strong>Issue Type:</strong> $issue_type</div>
            <div class='info-item'><strong>Urgency:</strong> " . ucfirst($urgency) . "</div>
            
            <p><strong>Next Steps:</strong></p>
            <ol>
                <li>Our team will verify your information with $company</li>
                <li>You will receive an email once access has been granted or if we need additional information</li>
                <li>If approved, you will receive login instructions via email</li>
            </ol>
            
            <p><strong>Expected Processing Time:</strong><br>
            " . ($urgency === 'emergency' ? '4-8 hours' : ($urgency === 'urgent' ? '8-24 hours' : '24-48 hours')) . " during business hours (Mon-Fri, 8am-5pm SAST)</p>
            
            <div style='margin-top: 20px; padding: 15px; background: #f0f9ff; border-radius: 5px;'>
                <strong>Note:</strong> If you need to update your request or have additional information, please reply to this email.
            </div>
        </div>
        
        <div class='footer'>
            <p>This is an automated message. Please do not reply directly to this email.</p>
            <p>If you have questions, contact TNG Solutions Support at support@tngsolutions.co.za or call +27 11 456 7890.</p>
            <p>Submitted on: " . date('Y-m-d H:i:s') . "</p>
        </div>
    </div>
</body>
</html>
";

// Send emails
$success = false;
$error_message = '';

try {
    // Send to TNG Solutions
    $mail1 = mail($tng_email, $subject_to_tng, $message_to_tng, $headers);
    
    // Send confirmation to user
    $mail2 = mail($email, $subject_to_user, $message_to_user, $headers);
    
    if ($mail1 && $mail2) {
        $success = true;
        
        // Log the request (optional)
        $log_entry = date('Y-m-d H:i:s') . " | $request_id | $first_name $last_name | $company | $email | " . $_SERVER['REMOTE_ADDR'] . "\n";
        file_put_contents('access_requests.log', $log_entry, FILE_APPEND);
    } else {
        $error_message = 'Failed to send email. Please check your email configuration.';
    }
} catch (Exception $e) {
    $error_message = 'Error: ' . $e->getMessage();
}

// Return JSON response
if ($success) {
    echo json_encode([
        'success' => true,
        'message' => 'Request submitted successfully',
        'request_id' => $request_id
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $error_message ?: 'Failed to submit request. Please try again.'
    ]);
}
?>