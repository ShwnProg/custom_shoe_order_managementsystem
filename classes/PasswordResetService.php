<?php

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

class PasswordResetService
{
    private const OTP_LIFETIME_SECONDS = 600;
    private const TOKEN_LIFETIME_SECONDS = 900;
    private const RATE_LIMIT_WINDOW_SECONDS = 900;
    private const RATE_LIMIT_MAX_REQUESTS = 3;

    public function __construct(private PDO $conn)
    {
    }

    public function requestCode(string $email): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $windowStart = $now->modify('-' . self::RATE_LIMIT_WINDOW_SECONDS . ' seconds');

        $userStatement = $this->conn->prepare('SELECT user_id, firstname FROM users WHERE email = :email LIMIT 1');
        $userStatement->execute([':email' => $email]);
        $user = $userStatement->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return ['account_exists' => false, 'rate_limited' => false];
        }

        $rateStatement = $this->conn->prepare(
            'SELECT COUNT(*) FROM password_resets WHERE email = :email AND requested_at >= :window_start'
        );
        $rateStatement->execute([
            ':email' => $email,
            ':window_start' => $windowStart->format('Y-m-d H:i:s'),
        ]);

        if ((int) $rateStatement->fetchColumn() >= self::RATE_LIMIT_MAX_REQUESTS) {
            $oldestStatement = $this->conn->prepare(
                'SELECT requested_at FROM password_resets
                 WHERE email = :email AND requested_at >= :window_start
                 ORDER BY requested_at ASC LIMIT 1'
            );
            $oldestStatement->execute([
                ':email' => $email,
                ':window_start' => $windowStart->format('Y-m-d H:i:s'),
            ]);
            $oldest = new DateTimeImmutable((string) $oldestStatement->fetchColumn(), new DateTimeZone('UTC'));
            $retryAfter = max(1, $oldest->getTimestamp() + self::RATE_LIMIT_WINDOW_SECONDS - $now->getTimestamp());
            return ['account_exists' => true, 'rate_limited' => true, 'retry_after' => $retryAfter];
        }

        $otp = (string) random_int(100000, 999999);
        $expiresAt = $now->modify('+' . self::OTP_LIFETIME_SECONDS . ' seconds');
        $insertStatement = $this->conn->prepare(
            'INSERT INTO password_resets (email, otp_hash, expires_at, requested_at)
             VALUES (:email, :otp_hash, :expires_at, :requested_at)'
        );
        $insertStatement->execute([
            ':email' => $email,
            ':otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
            ':expires_at' => $expiresAt->format('Y-m-d H:i:s'),
            ':requested_at' => $now->format('Y-m-d H:i:s'),
        ]);
        $resetId = $this->conn->lastInsertId();

        try {
            $this->sendOtpEmail($email, (string) $user['firstname'], $otp);
        } catch (Throwable $error) {
            // A failed delivery must not consume one of the user's rate-limit slots.
            $deleteStatement = $this->conn->prepare('DELETE FROM password_resets WHERE id = :id');
            $deleteStatement->execute([':id' => $resetId]);
            throw $error;
        }

        return [
            'account_exists' => true,
            'rate_limited' => false,
            'expires_at' => $expiresAt->format(DateTimeInterface::ATOM),
        ];
    }

    public function verifyCode(string $email, string $otp): array
    {
        $this->conn->beginTransaction();
        try {
            $statement = $this->conn->prepare(
                'SELECT id, otp_hash, expires_at, used FROM password_resets
                 WHERE email = :email ORDER BY requested_at DESC, id DESC LIMIT 1 FOR UPDATE'
            );
            $statement->execute([':email' => $email]);
            $reset = $statement->fetch(PDO::FETCH_ASSOC);
            $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));

            if (!$reset || (int) $reset['used'] === 1) {
                $this->conn->rollBack();
                return ['success' => false, 'reason' => 'incorrect'];
            }

            $expiresAt = new DateTimeImmutable($reset['expires_at'], new DateTimeZone('UTC'));
            if ($expiresAt <= $now) {
                $this->conn->rollBack();
                return ['success' => false, 'reason' => 'expired'];
            }

            if (!password_verify($otp, $reset['otp_hash'])) {
                $this->conn->rollBack();
                return ['success' => false, 'reason' => 'incorrect'];
            }

            $token = bin2hex(random_bytes(32));
            $tokenExpiresAt = $now->modify('+' . self::TOKEN_LIFETIME_SECONDS . ' seconds');
            $updateStatement = $this->conn->prepare(
                'UPDATE password_resets
                 SET used = 1, verified_at = :verified_at, reset_token_hash = :token_hash,
                     token_expires_at = :token_expires_at
                 WHERE id = :id'
            );
            $updateStatement->execute([
                ':verified_at' => $now->format('Y-m-d H:i:s'),
                ':token_hash' => hash('sha256', $token),
                ':token_expires_at' => $tokenExpiresAt->format('Y-m-d H:i:s'),
                ':id' => $reset['id'],
            ]);
            $this->conn->commit();

            return ['success' => true, 'token' => $token];
        } catch (Throwable $error) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $error;
        }
    }

    public function tokenIsValid(string $token): bool
    {
        $statement = $this->conn->prepare(
            'SELECT id FROM password_resets
             WHERE reset_token_hash = :token_hash AND token_used = 0
               AND token_expires_at > :now LIMIT 1'
        );
        $statement->execute([
            ':token_hash' => hash('sha256', $token),
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);
        return (bool) $statement->fetchColumn();
    }

    public function resetPassword(string $token, string $newPassword): bool
    {
        $this->conn->beginTransaction();
        try {
            $statement = $this->conn->prepare(
                'SELECT id, email FROM password_resets
                 WHERE reset_token_hash = :token_hash AND token_used = 0
                   AND token_expires_at > :now LIMIT 1 FOR UPDATE'
            );
            $statement->execute([
                ':token_hash' => hash('sha256', $token),
                ':now' => gmdate('Y-m-d H:i:s'),
            ]);
            $reset = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$reset) {
                $this->conn->rollBack();
                return false;
            }

            $userStatement = $this->conn->prepare(
                'UPDATE users SET password = :password, session_version = session_version + 1 WHERE email = :email'
            );
            $userStatement->execute([
                ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':email' => $reset['email'],
            ]);

            if ($userStatement->rowCount() !== 1) {
                $this->conn->rollBack();
                return false;
            }

            $invalidateStatement = $this->conn->prepare(
                'UPDATE password_resets SET used = 1, token_used = 1 WHERE email = :email'
            );
            $invalidateStatement->execute([':email' => $reset['email']]);
            $this->conn->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $error;
        }
    }

    private function sendOtpEmail(string $email, string $firstName, string $otp): void
    {
        if (!class_exists(PHPMailer::class)) {
            throw new RuntimeException('PHPMailer is not installed. Run composer install.');
        }

        $config = require __DIR__ . '/../config/mail.php';
        foreach (['host', 'username', 'password', 'from_address'] as $required) {
            if ($config[$required] === '') {
                throw new RuntimeException('SMTP configuration is incomplete.');
            }
        }

        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $config['host'];
        $mailer->Port = $config['port'];
        $mailer->SMTPAuth = true;
        $mailer->Username = $config['username'];
        $mailer->Password = $config['password'];
        $mailer->CharSet = 'UTF-8';
        $mailer->SMTPSecure = $config['encryption'] === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->setFrom($config['from_address'], $config['from_name']);
        $mailer->addAddress($email, $firstName);
        $mailer->isHTML(true);
        $mailer->Subject = 'Your Soleform password reset code';

        $safeName = htmlspecialchars($firstName ?: 'there', ENT_QUOTES, 'UTF-8');
        $mailer->Body = '<!doctype html><html><body style="margin:0;background:#f2f2ef;font-family:Arial,sans-serif;color:#1d1d1d">'
            . '<div style="max-width:520px;margin:32px auto;background:#fff;border:1px solid #dedede">'
            . '<div style="padding:22px 28px;background:#1a1a1a;color:#fff;font-size:13px;font-weight:700;letter-spacing:2px">SOLEFORM</div>'
            . '<div style="padding:32px 28px"><p style="margin:0 0 16px">Hello ' . $safeName . ',</p>'
            . '<h1 style="margin:0 0 12px;font-size:24px">Reset your password</h1>'
            . '<p style="margin:0;color:#6b7280;line-height:1.6">Enter this code in Soleform to continue:</p>'
            . '<div style="margin:24px 0;padding:18px;background:#f5f5f3;border:1px solid #dedede;text-align:center;font-size:30px;font-weight:700;letter-spacing:10px">' . $otp . '</div>'
            . '<p style="margin:0;color:#6b7280;font-size:14px;line-height:1.6">This code expires in 10 minutes and can be used once. If you did not request it, you can ignore this email.</p>'
            . '</div></div></body></html>';
        $mailer->AltBody = "Your Soleform password reset code is {$otp}. It expires in 10 minutes.";
        $mailer->send();
    }
}

