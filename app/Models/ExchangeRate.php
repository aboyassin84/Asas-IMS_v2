<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    use HasFactory;

    protected $table = 'exchange_rates'; // أو exchange_rates_cache إذا أنشأت جدول

    protected $fillable = [
        'base_currency_code',
        'target_currency_code', 
        'buy_rate',
        'sell_rate',
        'effective_date',
        'is_active'
    ];

    protected $casts = [
        'buy_rate' => 'float',
        'sell_rate' => 'float',
        'effective_date' => 'date',
        'is_active' => 'boolean',
    ];

public static function getCurrentRate($fromCurrency, $toCurrency = 'LYD')
{
    if ($fromCurrency === $toCurrency) {
        return 1.0;
    }

    // من LYD إلى عملة أخرى
    if ($fromCurrency === 'LYD') {
        $rate = static::where('base_currency_code', 'LYD')
            ->where('target_currency_code', $toCurrency)
            ->where('is_active', true)
            ->whereDate('effective_date', '<=', now())
            ->orderBy('effective_date', 'desc')
            ->value('sell_rate');

        return $rate ? (float) $rate : 1.0;
    }

    // من عملة أخرى إلى LYD
    if ($toCurrency === 'LYD') {
        $rate = static::where('base_currency_code', 'LYD')
            ->where('target_currency_code', $fromCurrency)
            ->where('is_active', true)
            ->whereDate('effective_date', '<=', now())
            ->orderBy('effective_date', 'desc')
            ->value('sell_rate');

        return $rate ? (float) $rate : 1.0; // نضرب لاحقًا بالمبلغ
    }

    // التحويل بين عملتين غير LYD
    $rateToLYD = static::getCurrentRate($fromCurrency, 'LYD');
    $rateFromLYD = static::getCurrentRate('LYD', $toCurrency);

    return $rateToLYD * $rateFromLYD;
}


    /**
     * تحويل مبلغ بين عملتين
     */
    public static function convertAmount($amount, $fromCurrency, $toCurrency = 'LYD')
    {
        if ($fromCurrency === $toCurrency) {
            return (float) $amount;
        }

        $rate = self::getCurrentRate($fromCurrency, $toCurrency);
        return (float) $amount * $rate;
    }

    /**
     * الحصول على قائمة العملات المتاحة
     */
    public static function getAvailableCurrencies()
    {
        $currencies = static::select('base_currency_code')
            ->distinct()
            ->where('is_active', true)
            ->pluck('base_currency_code')
            ->push('LYD') // تأكد من وجود LYD
            ->unique()
            ->sort()
            ->values();

        return $currencies;
    }

    /**
     * الحصول على أحدث أسعار لعملة معينة
     */
    public static function getLatestRates($baseCurrency = null)
    {
        $query = static::where('is_active', true)
            ->whereDate('effective_date', '<=', now())
            ->orderBy('effective_date', 'desc');

        if ($baseCurrency) {
            $query->where('base_currency_code', $baseCurrency);
        }

        // الحصول على آخر سعر لكل زوج عملات
        $rates = $query->get()->unique(function ($item) {
            return $item->base_currency_code . '_' . $item->target_currency_code;
        });

        return $rates;
    }
}