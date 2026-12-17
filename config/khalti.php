<?php
/**
 * Khalti ePayment v2 Configuration (Sandbox)
 *
 * Docs: https://docs.khalti.com/khalti-epayment/
 * Replace KHALTI_PUBLIC_KEY and KHALTI_SECRET_KEY with your
 * Khalti Sandbox credentials from https://test-admin.khalti.com/
 */

define('KHALTI_ENV', 'sandbox');
define('KHALTI_API_BASE', 'https://dev.khalti.com/api/v2/');
define('KHALTI_PUBLIC_KEY', getenv('KHALTI_PUBLIC_KEY') ?: 'live_public_key_97c8478a22954e0f909c0065848a04b4');
define('KHALTI_SECRET_KEY', getenv('KHALTI_SECRET_KEY') ?: 'live_secret_key_68791341fdd94846a146f0457ff7b455');

/**
 * Initiate a Khalti ePayment v2 transaction.
 *
 * @param array $payload
 * @return array ['success' => bool, 'data' => array|null, 'error' => string|null]
 */
function khalti_initiate_payment(array $payload): array
{
    if (KHALTI_SECRET_KEY === 'YOUR_KHALTI_SANDBOX_SECRET_KEY' || empty(KHALTI_SECRET_KEY)) {
        return [
            'success' => false,
            'data' => null,
            'error' => 'Khalti Sandbox Secret Key is not configured in config/khalti.php.'
        ];
    }

    $ch = curl_init(KHALTI_API_BASE . 'epayment/initiate/');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => [
            'Authorization: Key ' . KHALTI_SECRET_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'data' => null, 'error' => 'Khalti connection error: ' . $curlError];
    }

    $decoded = json_decode($response, true);
    if ($httpCode === 200 && !empty($decoded['payment_url']) && !empty($decoded['pidx'])) {
        return ['success' => true, 'data' => $decoded, 'error' => null];
    }

    $errorMsg = $decoded['detail'] ?? ($decoded['message'] ?? 'Failed to initiate Khalti payment.');
    return ['success' => false, 'data' => $decoded, 'error' => $errorMsg];
}

/**
 * Verify a Khalti ePayment v2 transaction using the Lookup API.
 *
 * @param string $pidx
 * @return array ['success' => bool, 'data' => array|null, 'error' => string|null]
 */
function khalti_lookup_payment(string $pidx): array
{
    $ch = curl_init(KHALTI_API_BASE . 'epayment/lookup/');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['pidx' => $pidx]),
        CURLOPT_HTTPHEADER => [
            'Authorization: Key ' . KHALTI_SECRET_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'data' => null, 'error' => 'Khalti verification connection error: ' . $curlError];
    }

    $decoded = json_decode($response, true);
    if ($httpCode === 200 && !empty($decoded['status'])) {
        return ['success' => true, 'data' => $decoded, 'error' => null];
    }

    $errorMsg = $decoded['detail'] ?? ($decoded['message'] ?? 'Failed to verify Khalti payment.');
    return ['success' => false, 'data' => $decoded, 'error' => $errorMsg];
}
