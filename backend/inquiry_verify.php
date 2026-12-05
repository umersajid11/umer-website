<?php
// Inquiry verification — shared logic for the Contact form, the chatbot
// and the verify page (v11, code version — user approved 2026-12-05).
// Rule the user set: NO dummy mail. An inquiry reaches the Admin Panel
// Inbox only after the visitor proves the email is real by entering the
// 6-digit code sent to that exact address (like an account-creation OTP).
// The code expires after 15 minutes and allows 5 tries. Only its SHA-256
// hash is stored in the database (verify_token column) — never the code.
// New inquiries are saved with status 'pending'. Verified ones become 'new'.
// Logged-in users are already verified by their login, so their inquiries
// (user/dashboard.php) are saved as 'new' directly and are NOT gated here.

function inquiry_blocked_domains() {
    return [
        'example.com', 'example.org', 'example.net', 'example.edu',
        'test.com', 'test.org', 'test.net', 'localhost',
        'mailinator.com', 'tempmail.com', '10minutemail.com',
        'guerrillamail.com', 'yopmail.com', 'trashmail.com',
    ];
}

// Returns [true, ''] if the email looks like a real, deliverable address,
// otherwise [false, reason]. This checks the domain (MX/A record) — it
// cannot prove a made-up address at a real domain exists; only the
// verification code proves that.
function inquiry_email_is_real($email, &$reason = '') {
    $email = trim((string) $email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $reason = 'Please enter a valid email address.';
        return [false, $reason];
    }
    $domain = strtolower(substr(strrchr($email, '@'), 1));
    if (in_array($domain, inquiry_blocked_domains(), true)) {
        $reason = 'Please use your real email address — example and temporary addresses are not accepted.';
        return [false, $reason];
    }
    if (function_exists('checkdnsrr')) {
        $hasMx = @checkdnsrr($domain, 'MX');
        $hasA = $hasMx ? true : @checkdnsrr($domain, 'A');
        if (!$hasMx && !$hasA) {
            $reason = 'That email domain does not accept mail. Please use your real email address.';
            return [false, $reason];
        }
    }
    return [true, ''];
}

// Save a new inquiry as 'pending' and return [id, code] or [0, ''] on failure.
// The code is returned in plain text ONLY so the caller can email it once.
// What is stored is hash('sha256', code) in the verify_token column.
// Falls back to the old columns if the migration has not run yet.
function inquiry_create_pending($db, $name, $email, $service, $message) {
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $tokenHash = hash('sha256', $code);
    $expires = date('Y-m-d H:i:s', time() + 15 * 60);
    try {
        $stmt = $db->prepare("INSERT INTO inquiries (name, email, service, message, status, verify_token, verify_expires_at, is_verified) VALUES (?, ?, ?, ?, 'pending', ?, ?, 0)");
        $stmt->execute([$name, $email, $service, $message, $tokenHash, $expires]);
        return [(int) $db->lastInsertId(), $code];
    } catch (Throwable $e) {
        try {
            $stmt = $db->prepare("INSERT INTO inquiries (name, email, service, message, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$name, $email, $service, $message]);
            return [(int) $db->lastInsertId(), ''];
        } catch (Throwable $e2) {
            return [0, ''];
        }
    }
}

function inquiry_find_pending_by_email($db, $email) {
    $stmt = $db->prepare("SELECT * FROM inquiries WHERE email = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([trim((string) $email)]);
    $row = $stmt->fetch();
    return $row ? $row : null;
}

// Check a 6-digit code for the latest pending inquiry from this email.
// Returns ['ok' => bool, 'error' => string, 'tries_left' => int].
// On a wrong code the attempt is counted (verify_attempts column, when it
// exists); after 5 wrong tries the code is dead and a new one must be sent.
function inquiry_verify_code($db, $email, $code) {
    $code = trim((string) $code);
    if (!preg_match('/^[0-9]{6}$/', $code)) {
        return ['ok' => false, 'error' => 'Please enter the 6-digit code from your email.', 'tries_left' => 5];
    }
    $inquiry = inquiry_find_pending_by_email($db, $email);
    if (!$inquiry) {
        return ['ok' => false, 'error' => 'No pending inquiry for that email. Please send a new inquiry.', 'tries_left' => 0];
    }
    $expires = $inquiry['verify_expires_at'] ?? null;
    if ($expires && strtotime($expires) < time()) {
        return ['ok' => false, 'error' => 'This code has expired (15 minutes). Please ask for a new code.', 'tries_left' => 0];
    }
    $attempts = (int) ($inquiry['verify_attempts'] ?? 0);
    if ($attempts >= 5) {
        return ['ok' => false, 'error' => 'Too many wrong tries. Please ask for a new code.', 'tries_left' => 0];
    }
    $stored = (string) ($inquiry['verify_token'] ?? '');
    if ($stored === '' || !hash_equals($stored, hash('sha256', $code))) {
        try {
            $stmt = $db->prepare("UPDATE inquiries SET verify_attempts = verify_attempts + 1 WHERE id = ?");
            $stmt->execute([(int) $inquiry['id']]);
        } catch (Throwable $e) {}
        $left = max(0, 5 - ($attempts + 1));
        return ['ok' => false, 'error' => 'Wrong code. ' . $left . ' tries left.', 'tries_left' => $left];
    }
    $result = inquiry_verify_and_notify($db, $inquiry);
    if (!$result['verified']) {
        return ['ok' => false, 'error' => $result['mail_error'], 'tries_left' => 0];
    }
    return ['ok' => true, 'error' => '', 'tries_left' => 5, 'notified' => $result['notified']];
}

// Mark a pending inquiry verified, move it to Inbox ('new'), and send the
// admin notification mail. Returns ['verified' => bool, 'notified' => bool,
// 'mail_error' => string]. Verification succeeds even if the notification
// mail fails — the inquiry is still in the Admin Panel Inbox.
function inquiry_verify_and_notify($db, $inquiry) {
    if (($inquiry['status'] ?? '') !== 'pending') {
        return ['verified' => false, 'notified' => false, 'mail_error' => 'This inquiry is not waiting for verification.'];
    }
    $expires = $inquiry['verify_expires_at'] ?? null;
    if ($expires && strtotime($expires) < time()) {
        return ['verified' => false, 'notified' => false, 'mail_error' => 'This link has expired.'];
    }
    try {
        $stmt = $db->prepare("UPDATE inquiries SET status = 'new', is_verified = 1, verify_token = NULL, verify_expires_at = NULL WHERE id = ?");
        $stmt->execute([(int) $inquiry['id']]);
    } catch (Throwable $e) {
        try {
            $stmt = $db->prepare("UPDATE inquiries SET status = 'new' WHERE id = ?");
            $stmt->execute([(int) $inquiry['id']]);
        } catch (Throwable $e2) {
            return ['verified' => false, 'notified' => false, 'mail_error' => 'Verification could not be saved. Please try again.'];
        }
    }
    $inquiry['status'] = 'new';
    list($ok, $err) = send_admin_inquiry_notification($db, $inquiry);
    return ['verified' => true, 'notified' => $ok, 'mail_error' => $err];
}

// Create a fresh 6-digit code for the latest pending inquiry from this
// email and send a new verification mail. Returns [true, ''] or [false, error].
// The message is deliberately generic in the caller, so it does not reveal
// whether an inquiry exists for that email.
function inquiry_resend_verification($db, $email) {
    $row = inquiry_find_pending_by_email($db, $email);
    if (!$row) return [false, 'No pending inquiry for that email.'];
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $tokenHash = hash('sha256', $code);
    $expires = date('Y-m-d H:i:s', time() + 15 * 60);
    try {
        $stmt = $db->prepare("UPDATE inquiries SET verify_token = ?, verify_expires_at = ?, verify_attempts = 0 WHERE id = ?");
        $stmt->execute([$tokenHash, $expires, (int) $row['id']]);
    } catch (Throwable $e) {
        try {
            $stmt = $db->prepare("UPDATE inquiries SET verify_token = ?, verify_expires_at = ? WHERE id = ?");
            $stmt->execute([$tokenHash, $expires, (int) $row['id']]);
        } catch (Throwable $e2) {
            return [false, 'The code could not be renewed.'];
        }
    }
    $row['verify_token'] = $code;
    return send_inquiry_verification_email($db, $row);
}
