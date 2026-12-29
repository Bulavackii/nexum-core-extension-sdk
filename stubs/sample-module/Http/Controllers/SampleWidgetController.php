<?php

declare(strict_types=1);

namespace Modules\AcmeDelivery\Http\Controllers;

final class SampleWidgetController
{
    /**
     * Пример чистой серверной логики расчёта доставки без внешних JS-виджетов.
     *
     * @return array{city: string, eta_days: int, price_rub: int}
     */
    public function estimate(string $city, int $weightGrams): array
    {
        $base = $weightGrams <= 2000 ? 350 : 590;

        return [
            'city'      => trim($city) !== '' ? trim($city) : 'Москва',
            'eta_days'  => 2,
            'price_rub' => $base,
        ];
    }
}
