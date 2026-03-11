<?php

namespace App\Helpers;

use App\Models\Product;


class BarcodeHelper
{
    public static function generateUniqueBarcode(): string
    {
        do {
            $barcode = (string) random_int(100000000000, 999999999999);
        } while (Product::where('barcode', $barcode)->exists());

        return $barcode;
    }
}
