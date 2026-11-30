<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Validation\ValidationException;

class CustomerContact
{
    public const PHONE_PATTERN = '/^(?:\+?998[ ()\-]*)?\(?\d{2}\)?[ ()\-]*\d{3}[ ()\-]*\d{2}[ ()\-]*\d{2}$/D';

    public const CATEGORY_SLUGS = ['kiyimlar', 'suzanalar', 'yostiqlar', 'sumkalar', 'aksessuarlar'];

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (strlen($digits) === 9) {
            $digits = '998'.$digits;
        }

        if (strlen($digits) !== 12 || ! str_starts_with($digits, '998')) {
            throw ValidationException::withMessages([
                'phone' => trans('storefront.phone_invalid'),
            ]);
        }

        return sprintf('+998 %s %s %s %s', substr($digits, 3, 2), substr($digits, 5, 3), substr($digits, 8, 2), substr($digits, 10, 2));
    }

    public static function saveCustomer(array $data): Customer
    {
        $values = ['name' => $data['customer_name']];

        foreach (['telegram', 'instagram'] as $field) {
            if (isset($data[$field])) {
                $values[$field] = $data[$field];
            }
        }

        // A public form does not prove ownership of the supplied phone number.
        // Keep established customer details intact; the submitted order keeps
        // its own contact snapshot for the administrator to verify.
        return Customer::query()->firstOrCreate(['phone' => $data['phone']], $values);
    }
}
