<?php
final class AccountService
{
    public function __construct(private PDO $db) {}
    public function update(int $user, array $input): void
    {
        $text = static function (string $key, int $max, bool $required = false) use ($input): string {
            $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
            if (($required && $value === '') || mb_strlen($value) > $max) throw new DomainException('Check your ' . $key . ' and try again.');
            return $value;
        };
        $first = $text('firstName', 50, true); $last = $text('lastName', 50, true); $phone = $text('phone', 32);
        if ($phone !== '' && (!preg_match('/^\+?[0-9 ()-]{7,32}$/D', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7)) throw new DomainException('Enter a valid contact number.');
        $this->db->prepare('UPDATE users SET firstname=?, lastname=?, contact=?, name=? WHERE user_id=?')->execute([$first, $last, $phone, mb_substr($first . ' ' . $last, 0, 150), $user]);
    }
    public function changePassword(int $user, array $input): int
    {
        $current = $input['current_password'] ?? null; $new = $input['new_password'] ?? null;
        if (!is_string($current) || !is_string($new) || strlen($new) < 8 || strlen($new) > 72 || $new !== ($input['confirm_password'] ?? null)) throw new DomainException('Use a matching new password between 8 and 72 characters.');
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT password, session_version FROM users WHERE user_id=? FOR UPDATE'); $query->execute([$user]); $row = $query->fetch(PDO::FETCH_ASSOC);
            if (!$row || !is_string($row['password']) || !password_verify($current, $row['password'])) throw new DomainException('Your current password is incorrect.');
            if (password_verify($new, $row['password'])) throw new DomainException('Choose a password different from your current password.');
            $version = (int) $row['session_version'] + 1;
            $this->db->prepare('UPDATE users SET password=?,session_version=? WHERE user_id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $version, $user]);
            $this->db->commit(); return $version;
        } catch (Throwable $error) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $error; }
    }
}
