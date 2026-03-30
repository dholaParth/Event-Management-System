<?php
// Currency helper: convert USD amounts stored in DB to INR for display.
// Assumption: amounts in the database are in USD. We only change display to INR.
// If you want to store amounts in INR or accept payments in INR, the payment processing
// code needs to be adjusted accordingly.

// Conversion rate (USD -> INR). Update this value as needed.
if (!defined('USD_TO_INR_RATE')) define('USD_TO_INR_RATE', 83.50);
if (!defined('CURRENCY_SYMBOL')) define('CURRENCY_SYMBOL', '₹');

/**
 * Convert USD to INR and format with symbol.
 * @param float $usd
 * @param int $decimals
 * @return string
 */
function format_inr($usd, $decimals = 2) {
    $inr = floatval($usd) * USD_TO_INR_RATE;
    // Use number_format to include thousands separators
    return CURRENCY_SYMBOL . ' ' . number_format($inr, $decimals);
}

/**
 * Convert USD numeric value to INR numeric value.
 * @param float $usd
 * @return float
 */
function usd_to_inr_value($usd) {
    return floatval($usd) * USD_TO_INR_RATE;
}

?>
