<?php
 require_once('africastalking/src/AfricasTalking.php');
   
   use AfricasTalking\SDK\AfricasTalking;

$username = 'sandbox'; // use 'sandbox' for development in the test environment
$apiKey   = '25b9cca0b2e19a4c486f3ea0bc2d4a575350906a044d77696ddd26546d7711c3'; // use your sandbox app API key for development in the test environment
$AT       = new AfricasTalking($username, $apiKey);

// Get one of the services
$sms      = $AT->sms();

// Use the service
$result   = $sms->send([
    'to'      => '+254721850599',
    'message' => 'Hello World!'
]);

print_r($result);
    
    ?>