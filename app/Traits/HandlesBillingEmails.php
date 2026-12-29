<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Http\Request;

trait HandlesBillingEmails
{
    /**
     * Prepare billing email input before validation.
     *
     * - `billing_emails[]` (or JSON / comma string) is normalised.
     * - `billing_email[]` sent as a list (common typo) is treated as `billing_emails`.
     * - Plain `billing_email` string (older app versions) is left untouched.
     */
    protected function prepareBillingEmails(Request $request): void
    {
        if (! $request->has('billing_emails') && is_array($request->input('billing_email'))) {
            $request->merge(['billing_emails' => $request->input('billing_email')]);
            $request->offsetUnset('billing_email');
        }

        if ($request->has('billing_emails')) {
            $request->merge([
                'billing_emails' => User::normalizeBillingEmailsInput($request->input('billing_emails')),
            ]);
        }
    }
}
