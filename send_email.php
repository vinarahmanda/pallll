<?php
// send_email.php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // pastikan PHPMailer sudah diinstall via Composer

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to      = $_POST['to'] ?? '';
    $subject = $_POST['subject'] ?? 'Nota Pembayaran';
    $message = $_POST['message'] ?? '';
    $file    = $_FILES['nota'] ?? null;

    if (!$to || !$file) {
        echo json_encode(['status' => 'error', 'msg' => 'Data tidak lengkap']);
        exit;
    }

    $mail = new PHPMailer(true);
    try {
        // Gmail SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'EMAIL_GMAIL_ANDA@gmail.com'; // ganti
        $mail->Password   = 'APP_PASSWORD_GMAIL';         // ganti (pakai App Password Gmail)
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('EMAIL_GMAIL_ANDA@gmail.com', 'Sistem Seragam');
        $mail->addAddress($to);

        $mail->Subject = $subject;
        $mail->Body    = $message;

        // Lampiran nota (gambar PNG)
        $mail->addAttachment($file['tmp_name'], $file['name']);

        $mail->send();
        echo json_encode(['status' => 'ok']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'msg' => $mail->ErrorInfo]);
    }
}
