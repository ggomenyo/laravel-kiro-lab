<?php

namespace App\Services;

class WarikanCalculatorService
{
    /**
     * @param  int  $totalAmount   合計金額（1以上の正の整数）
     * @param  int  $peopleCount   人数（1以上の正の整数）
     * @return array{amount_per_person: int, remainder: int}
     */
    public function calculate(int $totalAmount, int $peopleCount): array
    {
        return [
            'amount_per_person' => intdiv($totalAmount, $peopleCount),
            'remainder'         => $totalAmount % $peopleCount,
        ];
    }
}
