<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            // TODO: Change printer name to exact name shown in Windows "Devices and Printers"
            'printer_name'   => 'XP-365B',
            'store_name'     => 'SportIQ',
            'store_address'  => 'Colombo, Sri Lanka',
            'store_phone'    => '+94 XX XXX XXXX',
            'currency'       => 'LKR',
            'receipt_footer' => 'Thank you for shopping at SportIQ!',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
