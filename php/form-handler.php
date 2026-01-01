<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';


header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Configuration
define('ADMIN_EMAILS', [
    'dumidu.kodithuwakku@ebeyonds.com',
    'prabhath.senadheera@ebeyonds.com'
]);
define('JSON_FILE', '../data/submissions.json');


define('SMTP_HOST', 'smtp.gmail.com'); 
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'alankarakavi@gmail.com');  // MY email
define('SMTP_PASSWORD', 'xyds akoi jums zhuh');     // My app password
define('SMTP_FROM_EMAIL', 'alankarakavi@gmail.com');
define('SMTP_FROM_NAME', 'Movie Library');


// Main Function
function handleFormSubmission() {
    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            throw new Exception('Invalid request method');
        }
        
        $jsonData = file_get_contents('php://input');
        $data = json_decode($jsonData, true);
        
        if (!$data) {
            throw new Exception('Invalid JSON data');
        }
        
        $errors = validateFormData($data);
        if (!empty($errors)) {
            return respondWithError('Validation failed', $errors);
        }
        
        $sanitizedData = sanitizeData($data);
        $sanitizedData['id'] = uniqid('sub_', true);
        $sanitizedData['timestamp'] = date('Y-m-d H:i:s');
        $sanitizedData['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        
        $saveResult = saveToJson($sanitizedData);
        if (!$saveResult) {
            throw new Exception('Failed to save data');
        }
        
        $emailResults = sendEmails($sanitizedData);
        
        return respondWithSuccess('Form submitted successfully', [
            'saved' => true,
            'auto_response_sent' => $emailResults['auto_response'],
            'admin_notification_sent' => $emailResults['admin_notification']
        ]);
        
    } catch (Exception $e) {
        return respondWithError($e->getMessage());
    }
}


// Validation Functions
function validateFormData($data) {
    $errors = [];
    
    if (empty($data['firstName'])) {
        $errors['firstName'] = 'First name is required';
    } elseif (strlen($data['firstName']) < 2) {
        $errors['firstName'] = 'First name must be at least 2 characters';
    } elseif (!preg_match('/^[a-zA-Z\s]+$/', $data['firstName'])) {
        $errors['firstName'] = 'First name can only contain letters';
    }
    
    if (empty($data['lastName'])) {
        $errors['lastName'] = 'Last name is required';
    } elseif (strlen($data['lastName']) < 2) {
        $errors['lastName'] = 'Last name must be at least 2 characters';
    } elseif (!preg_match('/^[a-zA-Z\s]+$/', $data['lastName'])) {
        $errors['lastName'] = 'Last name can only contain letters';
    }
    
    if (empty($data['email'])) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (!empty($data['phone']) && !preg_match('/^[\d\s\-\+\(\)]+$/', $data['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number';
    }
    
    if (empty($data['comments'])) {
        $errors['comments'] = 'Comments are required';
    } elseif (strlen($data['comments']) < 10) {
        $errors['comments'] = 'Comments must be at least 10 characters';
    }
    
    return $errors;
}


// Sanitization
function sanitizeData($data) {
    return [
        'firstName' => htmlspecialchars(trim($data['firstName']), ENT_QUOTES, 'UTF-8'),
        'lastName' => htmlspecialchars(trim($data['lastName']), ENT_QUOTES, 'UTF-8'),
        'email' => filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL),
        'phone' => htmlspecialchars(trim($data['phone'] ?? ''), ENT_QUOTES, 'UTF-8'),
        'comments' => htmlspecialchars(trim($data['comments']), ENT_QUOTES, 'UTF-8')
    ];
}

// Save to JSON
function saveToJson($data) {
    try {
        $dataDir = dirname(JSON_FILE);
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }
        
        $existingData = [];
        if (file_exists(JSON_FILE)) {
            $jsonContent = file_get_contents(JSON_FILE);
            $existingData = json_decode($jsonContent, true) ?? [];
        }
        
        $existingData[] = $data;
        $jsonString = json_encode($existingData, JSON_PRETTY_PRINT);
        $result = file_put_contents(JSON_FILE, $jsonString, LOCK_EX);
        
        return $result !== false;
        
    } catch (Exception $e) {
        error_log('Error saving to JSON: ' . $e->getMessage());
        return false;
    }
}

// Email Functions with PHPMailer
function sendEmails($data) {
    return [
        'auto_response' => sendAutoResponseEmail($data),
        'admin_notification' => sendAdminNotificationEmail($data)
    ];
}

function sendAutoResponseEmail($data) {
    try {
        $mail = new PHPMailer(true);
        
        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($data['email'], $data['firstName'] . ' ' . $data['lastName']);
        $mail->addReplyTo('support@movielibrary.com', 'Movie Library Support');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Thank you for contacting Movie Library';
        $mail->Body = getAutoResponseEmailTemplate($data);
        $mail->AltBody = strip_tags(getAutoResponseEmailTemplate($data));
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("Auto-response email error: {$mail->ErrorInfo}");
        return false;
    }
}

function sendAdminNotificationEmail($data) {
    $allSent = true;
    
    foreach (ADMIN_EMAILS as $adminEmail) {
        try {
            $mail = new PHPMailer(true);
            
            // SMTP Configuration
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;
            
            // Recipients
            $mail->setFrom(SMTP_FROM_EMAIL, 'Movie Library System');
            $mail->addAddress($adminEmail);
            $mail->addReplyTo($data['email'], $data['firstName'] . ' ' . $data['lastName']);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = 'New Contact Form Submission - Movie Library';
            $mail->Body = getAdminEmailTemplate($data);
            $mail->AltBody = strip_tags(getAdminEmailTemplate($data));
            
            $mail->send();
            
        } catch (Exception $e) {
            error_log("Admin email error for {$adminEmail}: {$mail->ErrorInfo}");
            $allSent = false;
        }
    }
    
    return $allSent;
}

// Email Templates
function getAutoResponseEmailTemplate($data) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 0 auto; }
            .header { background-color: #F5A623; color: #000; padding: 30px 20px; text-align: center; }
            .header h1 { margin: 0; font-size: 28px; }
            .content { padding: 30px 20px; background-color: #f9f9f9; }
            .content h2 { color: #F5A623; margin-top: 0; }
            .details { background-color: #fff; padding: 20px; border-radius: 5px; margin: 20px 0; }
            .details p { margin: 10px 0; }
            .details strong { color: #000; }
            .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; background-color: #000; color: #999; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Movie Library</h1>
            </div>
            <div class='content'>
                <h2>Thank you for reaching out!</h2>
                <p>Dear {$data['firstName']} {$data['lastName']},</p>
                <p>We have received your message and appreciate you taking the time to contact us. Our team will review your submission and get back to you as soon as possible.</p>
                
                <div class='details'>
                    <h3>Your Submission Details:</h3>
                    <p><strong>Name:</strong> {$data['firstName']} {$data['lastName']}</p>
                    <p><strong>Email:</strong> {$data['email']}</p>
                    <p><strong>Phone:</strong> " . ($data['phone'] ?: 'Not provided') . "</p>
                    <p><strong>Message:</strong></p>
                    <p style='padding: 15px; background-color: #f5f5f5; border-left: 3px solid #F5A623;'>
                        {$data['comments']}
                    </p>
                </div>
                
                <p>If you have any urgent questions, please don't hesitate to contact us directly at support@movielibrary.com</p>
                
                <p>Best regards,<br><strong>The Movie Library Team</strong></p>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " Movie Library. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
}

function getAdminEmailTemplate($data) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
            .container { max-width: 600px; margin: 0 auto; }
            .header { background-color: #000; color: #F5A623; padding: 30px 20px; }
            .header h1 { margin: 0; font-size: 24px; }
            .content { padding: 30px 20px; background-color: #fff; border: 1px solid #ddd; }
            .field { margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid #eee; }
            .field:last-child { border-bottom: none; }
            .label { font-weight: bold; color: #F5A623; display: block; margin-bottom: 5px; }
            .value { color: #333; }
            .message-box { padding: 15px; background-color: #f9f9f9; border-left: 4px solid #F5A623; margin-top: 10px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🎬 New Contact Form Submission</h1>
            </div>
            <div class='content'>
                <p style='color: #F5A623; font-weight: bold;'>A new contact form has been submitted on the Movie Library website.</p>
                
                <div class='field'>
                    <span class='label'>Submission ID:</span>
                    <span class='value'>{$data['id']}</span>
                </div>
                
                <div class='field'>
                    <span class='label'>Date & Time:</span>
                    <span class='value'>{$data['timestamp']}</span>
                </div>
                
                <div class='field'>
                    <span class='label'>First Name:</span>
                    <span class='value'>{$data['firstName']}</span>
                </div>
                
                <div class='field'>
                    <span class='label'>Last Name:</span>
                    <span class='value'>{$data['lastName']}</span>
                </div>
                
                <div class='field'>
                    <span class='label'>Email:</span>
                    <span class='value'><a href='mailto:{$data['email']}'>{$data['email']}</a></span>
                </div>
                
                <div class='field'>
                    <span class='label'>Phone:</span>
                    <span class='value'>" . ($data['phone'] ?: 'Not provided') . "</span>
                </div>
                
                <div class='field'>
                    <span class='label'>IP Address:</span>
                    <span class='value'>{$data['ip_address']}</span>
                </div>
                
                <div class='field'>
                    <span class='label'>Message:</span>
                    <div class='message-box'>{$data['comments']}</div>
                </div>
                
                <p style='margin-top: 30px; padding-top: 20px; border-top: 2px solid #F5A623;'>
                    <strong>Action Required:</strong> Please respond to this inquiry at your earliest convenience.
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
}

// Response Functions
function respondWithSuccess($message, $data = []) {
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

function respondWithError($message, $errors = []) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $message,
        'errors' => $errors
    ]);
    exit;
}

// Execute
handleFormSubmission();

// movie-api.php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get search query from URL parameter
$query = isset($_GET['query']) ? trim($_GET['query']) : '';
$api = isset($_GET['api']) ? $_GET['api'] : 'tvmaze'; // 'tvmaze' or 'tmdb'

if (empty($query)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Query parameter is required']);
    exit();
}

// Choose API based on parameter
if ($api === 'tmdb') {
    $results = searchTMDB($query);
} else {
    $results = searchTVMaze($query);
}

echo json_encode($results);

// Function to search TVMaze API
function searchTVMaze($query) {
    $url = 'https://api.tvmaze.com/search/shows?q=' . urlencode($query);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        curl_close($ch);
        return ['success' => false, 'message' => 'API request failed'];
    }
    
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return ['success' => false, 'message' => 'API returned error: ' . $httpCode];
    }
    
    $data = json_decode($response, true);
    
    // Format the results
    $formatted = [];
    foreach ($data as $item) {
        if (isset($item['show'])) {
            $show = $item['show'];
            $formatted[] = [
                'id' => $show['id'],
                'title' => $show['name'],
                'description' => strip_tags($show['summary'] ?? 'No description available'),
                'image' => $show['image']['medium'] ?? $show['image']['original'] ?? null,
                'year' => isset($show['premiered']) ? date('Y', strtotime($show['premiered'])) : null,
                'rating' => $show['rating']['average'] ?? null,
                'genres' => $show['genres'] ?? [],
                'type' => 'tv'
            ];
        }
    }
    
    return ['success' => true, 'results' => $formatted];
}

// Function to search TMDB API
function searchTMDB($query) {
    // TMDB API Key - You need to register at https://www.themoviedb.org/settings/api
    $apiKey = 'YOUR_TMDB_API_KEY_HERE'; // Replace with your actual API key
    
    if ($apiKey === 'YOUR_TMDB_API_KEY_HERE') {
        return [
            'success' => false, 
            'message' => 'TMDB API key not configured. Please register at https://www.themoviedb.org/settings/api'
        ];
    }
    
    $url = 'https://api.themoviedb.org/3/search/multi?api_key=' . $apiKey . '&query=' . urlencode($query);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if (curl_errno($ch)) {
        curl_close($ch);
        return ['success' => false, 'message' => 'API request failed'];
    }
    
    curl_close($ch);
    
    if ($httpCode !== 200) {
        return ['success' => false, 'message' => 'API returned error: ' . $httpCode];
    }
    
    $data = json_decode($response, true);
    
    // Format the results
    $formatted = [];
    if (isset($data['results'])) {
        foreach ($data['results'] as $item) {
            if (in_array($item['media_type'], ['movie', 'tv'])) {
                $formatted[] = [
                    'id' => $item['id'],
                    'title' => $item['title'] ?? $item['name'] ?? 'Unknown',
                    'description' => $item['overview'] ?? 'No description available',
                    'image' => isset($item['poster_path']) 
                        ? 'https://image.tmdb.org/t/p/w500' . $item['poster_path'] 
                        : null,
                    'year' => isset($item['release_date']) 
                        ? date('Y', strtotime($item['release_date'])) 
                        : (isset($item['first_air_date']) ? date('Y', strtotime($item['first_air_date'])) : null),
                    'rating' => $item['vote_average'] ?? null,
                    'type' => $item['media_type']
                ];
            }
        }
    }
    
    return ['success' => true, 'results' => $formatted];
}
?>