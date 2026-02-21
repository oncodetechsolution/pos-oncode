<?php

namespace App\Traits;

trait ManagesCurrencies
{
    /**
     * Returns a comprehensive list of available currencies.
     *
     * @return array
     */
    private function getCurrencies(): array
    {
        return [
            'USD' => 'United States Dollar', 'EUR' => 'Euro', 'GBP' => 'British Pound Sterling',
            'JPY' => 'Japanese Yen', 'AUD' => 'Australian Dollar', 'CAD' => 'Canadian Dollar',
            'CHF' => 'Swiss Franc', 'CNY' => 'Chinese Yuan', 'INR' => 'Indian Rupee',
            'LKR' => 'Sri Lankan Rupee', 'AED' => 'United Arab Emirates Dirham',
            'QAR' => 'Qatari Riyal', 'SAR' => 'Saudi Riyal', 'OMR' => 'Omani Rial',
            'KWD' => 'Kuwaiti Dinar', 'BHD' => 'Bahraini Dinar', 'SGD' => 'Singapore Dollar',
        ];
    }
}