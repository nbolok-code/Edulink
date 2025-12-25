
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Your reCAPTCHA secret key
    $secret = '6LfdQpIqAAAAAPhSpfFed8Eg7ZiO97lhBGaND3bZ'; 
    
    // reCAPTCHA response from the form submission
    $response = $_POST['g-recaptcha-response'];
    
    // URL for Google's reCAPTCHA verification API
    $verify_url = 'https://www.google.com/recaptcha/api/siteverify';
    
    // Sending the request to Google reCAPTCHA for verification
    $verify_response = file_get_contents($verify_url . '?secret=' . $secret . '&response=' . $response);
    
    // Decode the response from Google (it returns a JSON)
    $response_data = json_decode($verify_response);

    // Check if the reCAPTCHA verification was successful
    if (!$response_data->success) {
        echo "reCAPTCHA verification failed. Please try again.";
        exit;
    }
