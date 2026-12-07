<?php

final class CustomerAddress
{
    public const REQUIRED = 'Save a delivery address in your Profile before continuing.';
    private ?bool $enabled = null;

    public function __construct(private PDO $db) {}

    public function installed(): bool
    {
        return $this->enabled ??= (bool)$this->db->query("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='customer_delivery_addresses'")->fetchColumn();
    }

    public function saved(int $owner): string
    {
        if (!$this->installed()) return '';
        $query = $this->db->prepare('SELECT delivery_address FROM customer_delivery_addresses WHERE user_id=?');
        $query->execute([$owner]);
        return trim((string)$query->fetchColumn());
    }

    public function record(int $owner): array
    {
        if (!$this->installed()) return [];
        $query = $this->db->prepare('SELECT delivery_address, address_details FROM customer_delivery_addresses WHERE user_id=?');
        $query->execute([$owner]);
        $record = $query->fetch(PDO::FETCH_ASSOC);
        if (!$record) return [];
        $record['address_details'] = json_decode((string)$record['address_details'], true) ?? [];
        return $record;
    }

    public static function fields(array $input): array
    {
        $fields = [];
        foreach (['area'=>80, 'city_code'=>9, 'barangay_code'=>9, 'address_line'=>240, 'landmark'=>80] as $key => $max) {
            $value = $input[$key] ?? '';
            $fields[$key] = is_string($value) ? trim(mb_substr($value, 0, $max + 1)) : '';
        }
        return $fields;
    }

    public function save(int $owner, array $input): void
    {
        CustomerAccess::requireOwner($this->db, $owner);
        if (!$this->installed()) throw new DomainException('Saving addresses is temporarily unavailable.');
        $fields = self::fields($input);
        $city = PhilippineLocalities::city($fields['city_code']);
        if ($fields['area'] === '') throw new DomainException('Select a province or area in the Philippines.');
        if (!$city || $city[1] !== $fields['area']) {
            throw new DomainException('Select a city or municipality in your chosen province or area.');
        }
        $barangay = $city[2][$fields['barangay_code']] ?? null;
        if (!$barangay) throw new DomainException('Select a barangay in your chosen city or municipality.');
        if ($fields['address_line'] === '' || mb_strlen($fields['address_line']) > 240) {
            throw new DomainException('Enter your house or unit number and street, subdivision, or purok using up to 240 characters.');
        }
        if (mb_strlen($fields['landmark']) > 80) throw new DomainException('Use up to 80 characters for the landmark.');
        $line = preg_replace('/\s+/u', ' ', $fields['address_line']);
        $landmark = preg_replace('/\s+/u', ' ', $fields['landmark']);
        $address = implode(', ', [$line, $barangay, $city[0], $city[1], 'Philippines']);
        if ($landmark !== '') $address .= '. Landmark: ' . $landmark;
        if (mb_strlen($address) > 400) throw new DomainException('Shorten your address details or landmark to fit the delivery address.');
        unset($fields['area']);
        $details = json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $query = $this->db->prepare('INSERT INTO customer_delivery_addresses (user_id,delivery_address,address_details) VALUES (?,?,?) ON DUPLICATE KEY UPDATE delivery_address=?,address_details=?');
        $query->execute([$owner, $address, $details, $address, $details]);
    }

    public static function profileUrl(string $purpose = ''): string
    {
        return app_url('views/customer/profile.php' . ($purpose !== '' ? '?address_for=' . rawurlencode($purpose) : '') . '#delivery-address');
    }

    public static function returnUrl(mixed $purpose): ?string
    {
        if ($purpose === 'cart') return app_url('views/customer/checkout.php?cart=1');
        if (!is_string($purpose)) return null;
        if (preg_match('/^pair:([1-9][0-9]{0,9}):([1-9][0-9]{0,4})$/D', $purpose, $parts)) {
            return app_url('views/customer/checkout.php?variant=' . $parts[1] . '&quantity=' . $parts[2]);
        }
        if (preg_match('/^quote:([1-9][0-9]{0,14})$/D', $purpose, $parts)) {
            return app_url('views/customer/orders.php?request=' . $parts[1] . '#order-quote');
        }
        return null;
    }
}
