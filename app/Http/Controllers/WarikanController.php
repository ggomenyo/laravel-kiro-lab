<?php

namespace App\Http\Controllers;

use App\Services\WarikanCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarikanController extends Controller
{
    public function __construct(
        private readonly WarikanCalculatorService $calculator
    ) {}

    /**
     * GET /
     * 割り勘計算フォームを表示する
     */
    public function index(): View
    {
        return view('warikan.index', [
            'result' => session('result'),
        ]);
    }

    /**
     * POST /
     * バリデーションを行い、計算結果をビューに返す
     */
    public function calculate(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            [
                'total_amount' => ['required', 'integer', 'min:1'],
                'people_count' => ['required', 'integer', 'min:1'],
            ],
            [
                'total_amount.required' => '合計金額は1円以上の整数を入力してください',
                'total_amount.integer' => '合計金額は1円以上の整数を入力してください',
                'total_amount.min' => '合計金額は1円以上の整数を入力してください',
                'people_count.required' => '人数は1人以上の整数を入力してください',
                'people_count.integer' => '人数は1人以上の整数を入力してください',
                'people_count.min' => '人数は1人以上の整数を入力してください',
            ]
        );

        $result = $this->calculator->calculate(
            (int) $validated['total_amount'],
            (int) $validated['people_count']
        );

        return redirect('/')
            ->withInput()
            ->with('result', $result);
    }
}
