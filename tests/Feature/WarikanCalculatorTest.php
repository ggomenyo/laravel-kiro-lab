<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class WarikanCalculatorTest extends TestCase
{
    /**
     * GET / が HTTP 200 を返し、必須フィールドを含む
     *
     * Requirements 1.1
     */
    public function test_get_root_returns_200_with_required_fields(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('name="total_amount"', false);
        $response->assertSee('name="people_count"', false);
        $response->assertSee('type="submit"', false);
    }

    // -------------------------------------------------------------------------
    // Property 1・2・3: 計算結果の正確性・余りあり・余りなし (6.2)
    // Validates: Requirements 2.1, 2.2, 2.3, 2.4
    // -------------------------------------------------------------------------

    public static function validInputProvider(): array
    {
        $cases = [];

        // 固定ケース
        $cases['1000円 / 4人 (余りなし)'] = [1000, 4, 250, 0];
        $cases['1001円 / 3人 (余りあり)'] = [1001, 3, 333, 2];
        $cases['100円 / 10人 (余りなし)'] = [100, 10, 10, 0];
        $cases['7円 / 3人 (余りあり)'] = [7, 3, 2, 1];
        $cases['1円 / 1人 (最小値)'] = [1, 1, 1, 0];
        $cases['999円 / 7人'] = [999, 7, 142, 5];
        $cases['10000円 / 3人'] = [10000, 3, 3333, 1];
        $cases['6円 / 2人 (余りなし)'] = [6, 2, 3, 0];
        $cases['1000000円 / 9人'] = [1000000, 9, 111111, 1];
        $cases['1000000円 / 10人 (余りなし)'] = [1000000, 10, 100000, 0];

        // ランダム生成ケース (90ケース)
        srand(42);
        for ($i = 0; $i < 90; $i++) {
            $a = rand(1, 100000);
            $n = rand(1, 100);
            $cases["random_{$i}: {$a}円 / {$n}人"] = [
                $a,
                $n,
                intdiv($a, $n),
                $a % $n,
            ];
        }

        return $cases;
    }

    /**
     * 有効な (A, N) を POST すると正しい計算結果・余り表示が得られる
     *
     * Validates: Requirements 2.1, 2.2, 2.3, 2.4
     */
    #[DataProvider('validInputProvider')]
    #[Group('Property 1')]
    #[Group('Property 2')]
    #[Group('Property 3')]
    public function test_valid_post_shows_correct_result(
        int $amount,
        int $people,
        int $expectedPerPerson,
        int $expectedRemainder
    ): void {
        $response = $this->followingRedirects()->post('/', [
            'total_amount' => $amount,
            'people_count' => $people,
        ]);

        $response->assertStatus(200);

        // Property 1: 1人あたりの金額が正しい
        $response->assertSee("1人あたり {$expectedPerPerson} 円");
        $response->assertSee('value="'.$amount.'"', false);
        $response->assertSee('value="'.$people.'"', false);

        if ($expectedRemainder > 0) {
            // Property 2: 余りあり
            $response->assertSee("余り {$expectedRemainder} 円");
        } else {
            // Property 3: 余りなし
            $response->assertSee('余りなし');
        }
    }

    /**
     * 有効な入力を POST すると PRG パターンで / にリダイレクトする
     */
    public function test_valid_post_returns_redirect_to_root(): void
    {
        $response = $this->post('/', [
            'total_amount' => 5000,
            'people_count' => 4,
        ]);

        $response->assertRedirect('/');
    }

    /**
     * 初回表示では入力値と計算結果を表示しない
     */
    public function test_initial_get_shows_empty_form_without_result(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('name="total_amount"', false);
        $response->assertSee('name="people_count"', false);
        $response->assertSee('value=""', false);
        $response->assertDontSee('計算結果');
        $response->assertDontSee('1人あたり');
    }

    /**
     * クリアボタンが計算ボタンと同じフォーム内に存在する
     */
    public function test_clear_button_exists_with_correct_type(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('id="clear-btn"', false);
        $response->assertSee('type="button"', false);
        $response->assertSee('onclick="clearForm()"', false);
        $response->assertSee('クリア');
    }

    // -------------------------------------------------------------------------
    // Property 4: 無効な入力に対するフィールドごとのエラーメッセージ (6.3)
    // Validates: Requirements 3.1, 3.2, 3.3
    // -------------------------------------------------------------------------

    public static function invalidTotalAmountProvider(): array
    {
        return [
            '空文字' => ['', '5'],
            '0' => ['0', '5'],
            '負の値' => ['-1', '5'],
            '小数' => ['1.5', '5'],
            '小数 (0.9)' => ['0.9', '5'],
            '文字列' => ['abc', '5'],
            '大きな負値' => ['-100', '5'],
        ];
    }

    /**
     * 無効な total_amount を POST すると total_amount エラーが表示され結果エリアが非表示
     *
     * Validates: Requirements 3.1, 3.3
     */
    #[DataProvider('invalidTotalAmountProvider')]
    #[Group('Property 4')]
    public function test_invalid_total_amount_shows_error(
        string $totalAmount,
        string $peopleCount
    ): void {
        $response = $this->followingRedirects()->post('/', [
            'total_amount' => $totalAmount,
            'people_count' => $peopleCount,
        ]);

        $response->assertStatus(200);
        $response->assertSee('合計金額は1円以上の整数を入力してください');
        $response->assertDontSee('1人あたり');
    }

    public static function invalidPeopleCountProvider(): array
    {
        return [
            '空文字' => ['5000', ''],
            '0' => ['5000', '0'],
            '負の値' => ['5000', '-1'],
            '小数' => ['5000', '1.5'],
            '小数 (0.9)' => ['5000', '0.9'],
            '文字列' => ['5000', 'abc'],
            '大きな負値' => ['5000', '-100'],
        ];
    }

    /**
     * 無効な people_count を POST すると people_count エラーが表示され結果エリアが非表示
     *
     * Validates: Requirements 3.2, 3.3
     */
    #[DataProvider('invalidPeopleCountProvider')]
    #[Group('Property 4')]
    public function test_invalid_people_count_shows_error(
        string $totalAmount,
        string $peopleCount
    ): void {
        $response = $this->followingRedirects()->post('/', [
            'total_amount' => $totalAmount,
            'people_count' => $peopleCount,
        ]);

        $response->assertStatus(200);
        $response->assertSee('人数は1人以上の整数を入力してください');
        $response->assertDontSee('1人あたり');
    }

    // -------------------------------------------------------------------------
    // Property 5: 無効な送信後の入力値復元 (6.4)
    // Validates: Requirements 1.2, 3.4
    // -------------------------------------------------------------------------

    public static function inputRestorationProvider(): array
    {
        return [
            'total_amount が空' => ['', '3'],
            'people_count が空' => ['5000', ''],
            'total_amount が 0' => ['0', '3'],
            'people_count が 0' => ['5000', '0'],
            'total_amount が小数' => ['1.5', '3'],
            'people_count が小数' => ['5000', '1.5'],
            '両方無効 (0, 0)' => ['0', '0'],
            '両方無効 (abc, abc)' => ['abc', 'abc'],
            '大きな値で無効' => ['-9999', '-1'],
        ];
    }

    /**
     * バリデーション失敗後のレスポンスに送信した値が value 属性として復元されている
     *
     * Validates: Requirements 1.2, 3.4
     */
    #[DataProvider('inputRestorationProvider')]
    #[Group('Property 5')]
    public function test_invalid_input_is_restored_after_validation_failure(
        string $totalAmount,
        string $peopleCount
    ): void {
        $response = $this->followingRedirects()->post('/', [
            'total_amount' => $totalAmount,
            'people_count' => $peopleCount,
        ]);

        $response->assertStatus(200);

        // old('total_amount') が value 属性として出力されているか確認
        if ($totalAmount !== '') {
            $response->assertSee('value="'.$totalAmount.'"', false);
        }

        // old('people_count') が value 属性として出力されているか確認
        if ($peopleCount !== '') {
            $response->assertSee('value="'.$peopleCount.'"', false);
        }
    }

    // -------------------------------------------------------------------------
    // Property 6: 両フィールド同時エラー表示 (6.5)
    // Validates: Requirements 3.5
    // -------------------------------------------------------------------------

    public static function bothFieldsInvalidProvider(): array
    {
        return [
            '両方空' => ['', ''],
            '両方 0' => ['0', '0'],
            '両方負の値' => ['-1', '-1'],
            '両方小数' => ['1.5', '2.5'],
            '両方文字列' => ['abc', 'xyz'],
            '片方空・片方負' => ['', '-5'],
            '片方負・片方小数' => ['-10', '0.5'],
        ];
    }

    /**
     * 両フィールドが無効な場合に1レスポンスで両エラーメッセージが同時に表示される
     *
     * Validates: Requirements 3.5
     */
    #[DataProvider('bothFieldsInvalidProvider')]
    #[Group('Property 6')]
    public function test_both_invalid_fields_show_both_errors_simultaneously(
        string $totalAmount,
        string $peopleCount
    ): void {
        $response = $this->followingRedirects()->post('/', [
            'total_amount' => $totalAmount,
            'people_count' => $peopleCount,
        ]);

        $response->assertStatus(200);
        $response->assertSee('合計金額は1円以上の整数を入力してください');
        $response->assertSee('人数は1人以上の整数を入力してください');
        $response->assertDontSee('1人あたり');
    }

    // -------------------------------------------------------------------------
    // 6.6: Tailwind CSS クラスの付与テスト
    // Requirements: 1.3
    // -------------------------------------------------------------------------

    /**
     * GET / のレスポンスにフォームと結果エリアの Tailwind クラスが含まれる
     *
     * Requirements 1.3
     */
    public function test_get_root_contains_tailwind_classes(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        // フォームに Tailwind クラスが付与されていること
        $response->assertSee('bg-white', false);
        $response->assertSee('shadow', false);
        $response->assertSee('rounded', false);
        $response->assertSee('p-6', false);
    }
}
