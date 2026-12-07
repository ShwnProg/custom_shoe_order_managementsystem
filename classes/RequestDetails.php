<?php
/** Validated contact/fulfillment metadata stored with the immutable request snapshot. */
final class RequestDetails
{
    public static function validate(array $input, ?array $user = null, bool $allowAddressAtCheckout = false): array
    {
        $name = $input['contact_name'] ?? trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
        $phone = $input['contact_phone'] ?? ($user['contact'] ?? '');
        $method = $input['fulfillment'] ?? 'delivery'; $address = $input['delivery_address'] ?? '';
        if (!is_string($name) || trim($name) === '' || mb_strlen($name) > 120) throw new DomainException('Enter your full contact name.');
        if (!is_string($phone) || (!preg_match('/^\+?[0-9 ()-]{7,32}$/D', trim($phone)) || strlen(preg_replace('/\D/', '', $phone)) < 7)) throw new DomainException('Enter a valid contact number.');
        if ($method !== 'delivery') throw new DomainException('New orders require delivery.');
        if (!is_string($address) || mb_strlen($address) > 400 || (!$allowAddressAtCheckout && trim($address) === '')) throw new DomainException('Enter your delivery address using up to 400 characters.');
        return ['contact_name'=>trim($name), 'contact_phone'=>trim($phone), 'fulfillment'=>$method, 'delivery_address'=>$method === 'delivery' ? trim($address) : ''];
    }
}
