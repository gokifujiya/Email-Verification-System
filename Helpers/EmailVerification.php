<?php
namespace Helpers;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException; // ✅ renamed
use PDO;
use Exception;

final class EmailVerification
{
    /** Build a signed verification URL that expires (default 30 min) */
    public static function buildUrl(
        int $userId,
        string $email,
        string $baseUrl,            // e.g. https://yourdomain.com/verify/email
        int $ttlSeconds = 1800
    ): string {
        $secret = Settings::env('SIGNATURE_SECRET_KEY', '');
        if ($secret === '') {
            throw new Exception('SIGNATURE_SECRET_KEY missing');
        }
        $params = [
            'id'         => $userId,
            'user'       => Signer::userHash($email),
            'expiration' => time() + $ttlSeconds,
        ];
        $params['signature'] = Signer::sign($params, $secret);
        return $baseUrl . '?' . http_build_query($params);
    }

    /** Send verification email via PHPMailer using local Postfix relay (127.0.0.1:25) */
    public static function sendVerificationEmail(
        PDO $pdo,
        int $userId,
        string $email,
        string $name = ''
    ): void {
        $verifyBase = Settings::env('APP_URL', 'http://localhost:8000') . '/verify/email';
        $url = self::buildUrl($userId, $email, $verifyBase, 1800);

        // record when we sent it (optional but nice)
        $stmt = $pdo->prepare('UPDATE users SET verification_sent_at = NOW() WHERE id = ?');
        $stmt->execute([$userId]);

        $fromEmail = Settings::env('SMTP_FROM_EMAIL', Settings::env('SMTP_USERNAME', ''));
        $fromName  = Settings::env('SMTP_FROM_NAME', 'SpaceApp');
        if ($fromEmail === '') {
            throw new Exception('SMTP_FROM_EMAIL/SMTP_USERNAME missing');
        }

        $mail = new PHPMailer(true);
        // Use local MTA (Postfix) that already relays to Gmail
        $mail->isSMTP();
        $mail->Host       = '127.0.0.1';
        $mail->Port       = 25;
        $mail->SMTPAuth   = false;
        $mail->SMTPSecure = false;
        $mail->SMTPAutoTLS = false; // ✅ add this line

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($email, $name ?: $email);
        $mail->Subject = 'Verify your email address';

        // HTML
        $mail->isHTML(true);
        $mail->Body = sprintf(
            '<p>Hello%s,</p><p>Please verify your email by clicking the link below (valid for 30 minutes):</p>
             <p><a href="%s">%s</a></p><p>If you didn’t request this, ignore this email.</p>',
            $name ? ' ' . htmlspecialchars($name) : '',
            htmlspecialchars($url),
            htmlspecialchars($url)
        );
        $mail->AltBody = "Verify your email (valid 30 minutes):\n\n{$url}\n";

        $mail->send();
    }
}
