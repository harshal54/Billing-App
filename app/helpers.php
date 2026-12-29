<?php

use Illuminate\Support\Facades\Log;

if (!function_exists('pre')) {
    function pre($data = '', $status = FALSE)
    {
        echo "<pre>";
        print_r($data);
        echo "</pre>";
        if (!$status) {
            die;
        }
    }
}

// For API
if (!function_exists('pree')) {
    function pree($data = '', $status = FALSE)
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        if (!$status) {
            die;
        }
    }
}

if (!function_exists('getDateInFormat')) {
    function getDateInFormat($date)
    {
        if (!empty($date)) {
            $dateTimeObject = new DateTime($date);
            return $formattedDateTime = $dateTimeObject->format('d M, Y');
        } else {
            return '-';
        }
    }
}


if (!function_exists('get_avatar')) {
    function get_avatar($avatar = '')
    {
        return $avatar == '' ? asset('assets/img/user.png') : asset($avatar);
    }
}



if (!defined('AES_KEY')) {
    define('AES_KEY', "45557465533552542545455648646868");
    define('AES_IV', "1234569874566462");
}

/**
 * AES Encryption (CBC + PKCS7)
 */
if (!function_exists('aesEncrypt')) {
    function aesEncrypt($plainText)
    {
        if (empty($plainText)) return '';

        $cipher = "AES-256-CBC";
        $key = substr(AES_KEY, 0, 32); // Ensure 32 bytes
        $iv = substr(AES_IV, 0, 16);   // Ensure 16 bytes

        $encrypted = openssl_encrypt($plainText, $cipher, $key, 0, $iv);

        return base64_encode($encrypted);
    }
}

/**
 * CryptoJS Compatible AES Decryption (for BossBill_Gemini_2024)
 */
if (!function_exists('decryptAES')) {
    function decryptAES(string $cipherText): string
    {
        try {
            if (empty($cipherText)) {
                return '';
            }

            // MUST match C# values exactly
            $key = config('app.aes_key');
            $iv  = config('app.aes_iv');  // same as _iv



            // Convert to binary (same as Convert.FromBase64String)
            $cipherBytes = base64_decode($cipherText, true);

            if ($cipherBytes === false) {
                Log::warning('AES decrypt: Invalid Base64', ['cipher' => $cipherText]);
                return $cipherText;
            }

            $decrypted = openssl_decrypt(
                $cipherBytes,
                'AES-256-CBC',   // OR AES-128-CBC depending on key length
                $key,
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($decrypted === false) {
                Log::warning('AES decrypt failed', ['cipher' => $cipherText]);
                return $cipherText;
            }

            return $decrypted;

        } catch (\Throwable $e) {
            Log::error('AES decrypt exception', ['error' => $e->getMessage()]);
            return $cipherText;
        }
    }


    if (!function_exists('sync_model_for')) {
        function sync_model_for($table)
        {
            return config("sync.tables.$table.model");
        }
    }

    if (!function_exists('sync_table_config')) {
        function sync_table_config($table)
        {
            return config("sync.tables.$table");
        }
    }

     if (!function_exists('get_local_patient_id')) {
         function get_local_patient_id($patientId)
        {
            $patient = \App\Models\PatientDetails::select('local_id')
                ->find($patientId);

            return $patient?->local_id ?? $patientId;
        }
    }

}
