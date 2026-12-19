<?php

/** Send an HTML notification through the Resend API. Returns null on success. */
function send_email_notification(string $to, string $subject, string $html): ?string
{
    $apiKey = trim((string)getenv('RESEND_API_KEY'));
    $from = trim((string)getenv('MAIL_FROM'));
    if (!$apiKey || !$from) {
        error_log('Email notification not sent: RESEND_API_KEY or MAIL_FROM is not configured.');
        $missing = [];
        if (!$apiKey) $missing[] = 'RESEND_API_KEY';
        if (!$from) $missing[] = 'MAIL_FROM';
        return 'Email setup is incomplete. Configure ' . implode(' and ', $missing) . ' in Apache, then restart Apache.';
    }
    if (!function_exists('curl_init')) {
        error_log('Email notification not sent: the PHP cURL extension is unavailable.');
        return 'The email service is unavailable because PHP cURL is not enabled.';
    }

    $payload = json_encode([
        'from' => $from,
        'to' => [$to],
        'subject' => $subject,
        'html' => $html,
    ]);
    if ($payload === false) {
        error_log('Email notification not sent: request could not be encoded.');
        return 'The email notification could not be prepared.';
    }

    $curl = curl_init('https://api.resend.com/emails');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    if ($response === false || $status < 200 || $status >= 300) {
        error_log('Email API request failed' . ($status ? ' with HTTP ' . $status : '') . ($curlError ? ': ' . $curlError : '.'));
        return 'The email service could not send the notification.';
    }
    return null;
}

function email_html(string $message): string
{
    return '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#24211f">'
        . '<p>' . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . '</p>'
        . '<p>Thank you,<br>Lume</p></div>';
}
