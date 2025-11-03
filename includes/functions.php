<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function generateOTP($length = 6) {
    return str_pad(rand(0, 999999), $length, '0', STR_PAD_LEFT);
}

function sendOTPEmail($to, $otp) {
    $mail = new PHPMailer(true);

    try {
        //Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // or smtp.mailtrap.io if you're testing
        $mail->SMTPAuth   = true;
        $mail->Username   = 'kl2311015274@student.uptm.edu.my'; // your email
        $mail->Password   = '**** **** **** ****';  // app password, not your real Gmail password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        //Recipients
        $mail->setFrom('youremail@gmail.com', 'PhishGuard');
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'PhishGuard - Your OTP Code';
        $mail->Body    = "
        <html>
        <head>
        <style>
            .container {
                font-family: Arial, sans-serif;
                max-width: 600px;
                margin: auto;
                border: 1px solid #e0e0e0;
                padding: 20px;
                border-radius: 8px;
                background-color: #f9f9f9;
            }
            .header {
                background-color: #0d6efd;
                color: #ffffff;
                padding: 10px 20px;
                border-radius: 8px 8px 0 0;
                text-align: center;
            }
            .otp-box {
                font-size: 24px;
                font-weight: bold;
                color: #0d6efd;
                background-color: #e9ecef;
                padding: 15px;
                border-radius: 5px;
                text-align: center;
                letter-spacing: 2px;
                margin: 20px 0;
            }
            .footer {
                font-size: 12px;
                color: #6c757d;
                text-align: center;
                margin-top: 30px;
            }
        </style>
        </head>
        <body>
        <div class='container'>
            <div class='header'>
            <h2>PhishGuard Verification</h2>
            </div>
            <p>Dear user,</p>
            <p>To complete your login or registration, please use the following One-Time Password (OTP):</p>
            <div class='otp-box'>$otp</div>
            <p>This OTP is valid for <strong>5 minutes</strong>. Please do not share this code with anyone for security reasons.</p>
            <p>If you did not request this OTP, please ignore this message or contact our support team.</p>
            <div class='footer'>
            &copy; " . date('Y') . " PhishGuard. All rights reserved.
            </div>
        </div>
        </body>
        </html>";

        $mail->send();
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
    }
}
