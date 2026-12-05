<?php
// Mail sending for the website (v11 — inquiry verification + admin notification).
// InfinityFree blocks PHP mail(), so mail goes out through Gmail SMTP
// (smtp.gmail.com) with PHPMailer on port 587 with STARTTLS
// (the only SMTP port open; 465 is blocked).
// Settings live in the site_settings table (admin Settings page), NEVER
// in code and NEVER in GitHub: mail_notify_email, mail_smtp_host,
// mail_smtp_user, mail_smtp_pass (a Gmail App Password, not the Gmail
// login password). Sender and notification address, user-set 2026-12-05:
// umer3846@gmail.com. (Yahoo was tried first the same day, but Yahoo does
// not offer an App Password for umersajid11@yahoo.com, so Gmail is used.)
// If SMTP is not configured, send functions return false and the caller
// must NOT pretend the mail was sent.

require_once __DIR__ . '/../vendor/phpmailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailerException;

function mail_settings($db) {
    $notify = '';
    $host = 'smtp.gmail.com';
    $user = '';
    $pass = '';
    if ($db && function_exists('get_site_setting')) {
        $notify = trim((string) get_site_setting($db, 'mail_notify_email', 'umer3846@gmail.com'));
        $host = trim((string) get_site_setting($db, 'mail_smtp_host', 'smtp.gmail.com'));
        $user = trim((string) get_site_setting($db, 'mail_smtp_user', 'umer3846@gmail.com'));
        $pass = (string) get_site_setting($db, 'mail_smtp_pass', '');
    }
    if ($notify === '') $notify = 'umer3846@gmail.com';
    if ($host === '') $host = 'smtp.gmail.com';
    if ($user === '') $user = 'umer3846@gmail.com';
    // App Passwords are shown grouped with spaces — the mail server wants
    // the 16 characters without spaces, so strip spaces here.
    $pass = str_replace(' ', '', $pass);
    return ['notify_email' => $notify, 'smtp_host' => $host, 'smtp_user' => $user, 'smtp_pass' => $pass];
}

function mail_is_configured($db) {
    $s = mail_settings($db);
    return $s['smtp_user'] !== '' && $s['smtp_pass'] !== '';
}

// Send one plain-text mail via Gmail SMTP. Returns [true, ''] or [false, error].
// $replyTo is an email address the recipient can reply to directly.
function send_mail_via_smtp($db, $to, $subject, $bodyText, $replyTo = null) {
    $s = mail_settings($db);
    if ($s['smtp_user'] === '' || $s['smtp_pass'] === '') {
        return [false, 'Mail is not configured yet — add the Gmail App Password in Admin Settings.'];
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return [false, 'The recipient email address is not valid.'];
    }
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $s['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $s['smtp_user'];
        $mail->Password = $s['smtp_pass'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->Timeout = 20;
        $mail->setFrom($s['smtp_user'], 'Umer Sajid — Website');
        $mail->addAddress($to);
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($replyTo);
        }
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body = $bodyText;
        $mail->AltBody = $bodyText;
        $mail->send();
        return [true, ''];
    } catch (MailerException $e) {
        return [false, 'Mail could not be sent.'];
    } catch (Throwable $e) {
        return [false, 'Mail could not be sent.'];
    }
}

function send_inquiry_verification_email($db, $inquiry) {
    // $inquiry['verify_token'] here carries the plain 6-digit code, passed
    // once by the caller (inquiry_create_pending / inquiry_resend_verification).
    // Only its hash is stored in the database.
    $code = trim((string) ($inquiry['verify_token'] ?? ''));
    if (!preg_match('/^[0-9]{6}$/', $code)) return [false, 'No verification code for this inquiry.'];
    $subject = 'Your verification code — inquiry to Umer Sajid';
    $body = "Hello " . ($inquiry['name'] ?? '') . ",\n\n"
        . "Thank you for your inquiry. Your verification code is:\n\n"
        . $code . "\n\n"
        . "Enter this code on the website to confirm that this email address is yours. Your inquiry will reach Umer only after you enter the code.\n\n"
        . "This code works for 15 minutes and for 5 tries. If you did not send this inquiry, please ignore this email.\n\n"
        . "Service: " . ($inquiry['service'] ?? '') . "\n"
        . "Your message: " . ($inquiry['message'] ?? '') . "\n";
    return send_mail_via_smtp($db, $inquiry['email'], $subject, $body);
}

function send_user_verification_email($db, $user) {
    // $user['verify_token'] here carries the plain 6-digit code, passed
    // once by the caller. Only its hash is stored in the database.
    // Same code flow as inquiry verification (user approved 2026-12-05).
    $code = trim((string) ($user['verify_token'] ?? ''));
    if (!preg_match('/^[0-9]{6}$/', $code)) return [false, 'No verification code for this account.'];
    $subject = 'Your verification code — Umer Sajid website';
    $body = "Hello " . ($user['name'] ?? '') . ",\n\n"
        . "Thank you for registering. Your verification code is:\n\n"
        . $code . "\n\n"
        . "Enter this code on the website to confirm that this email address is yours. You will be able to log in only after you enter the code.\n\n"
        . "This code works for 15 minutes and for 5 tries. If you did not register on this site, please ignore this email.\n";
    return send_mail_via_smtp($db, $user['email'], $subject, $body);
}

function send_admin_inquiry_notification($db, $inquiry) {
    $s = mail_settings($db);
    $subject = 'New verified inquiry: ' . ($inquiry['service'] ?? 'General') . ' — ' . ($inquiry['name'] ?? '');
    $body = "A new inquiry was verified on your website.\n\n"
        . "Name: " . ($inquiry['name'] ?? '') . "\n"
        . "Email: " . ($inquiry['email'] ?? '') . "\n"
        . "Service: " . ($inquiry['service'] ?? '') . "\n"
        . "Date: " . ($inquiry['created_at'] ?? '') . "\n\n"
        . "Message:\n" . ($inquiry['message'] ?? '') . "\n\n"
        . "It is also in your Admin Panel under Inquiries (Inbox).\n"
        . "Reply to this email to answer the visitor directly.\n";
    return send_mail_via_smtp($db, $s['notify_email'], $subject, $body, $inquiry['email'] ?? null);
}
