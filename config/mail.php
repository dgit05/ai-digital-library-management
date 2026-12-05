<?php
// config/mail.php

function sendOtpViaEmailJS($toEmail, $toName, $otpCode) {
    $service_id   = 'service_3ayr4ux';
    $template_id  = 'template_uhwj64t';
    $public_key   = 'svFuaGDOCh8dcTmPk';
    $access_token = 'XxP_1NRsGAfdi2lDZyJ0w';

    $url = 'https://api.emailjs.com/api/v1.0/email/send';

    $payload = [
        'service_id'      => $service_id,
        'template_id'     => $template_id,
        'user_id'         => $public_key,
        'accessToken'     => $access_token,
        'template_params' => [
            'to_name'  => $toName,
            'to_email' => $toEmail,
            'otp'      => $otpCode
        ]
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Origin: http://localhost'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response  = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ($http_code === 200);
}