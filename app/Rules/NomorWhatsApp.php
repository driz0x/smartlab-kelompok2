<?php

namespace App\Rules;

use App\Services\WhatsAppService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NomorWhatsApp implements ValidationRule
{
    /**
     * Validasi format nomor WhatsApp Indonesia (opsional/kosong diperbolehkan).
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return;
        }

        if (! is_string($value) && ! is_numeric($value)) {
            $fail('Nomor WhatsApp tidak valid. Gunakan format nomor Indonesia, contoh 081234567890.');

            return;
        }

        if (WhatsAppService::normalisasiNomor((string) $value) === null) {
            $fail('Nomor WhatsApp tidak valid. Gunakan format nomor Indonesia, contoh 081234567890.');
        }
    }
}
