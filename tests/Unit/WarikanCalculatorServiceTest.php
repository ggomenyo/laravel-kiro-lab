<?php

namespace Tests\Unit;

use App\Services\WarikanCalculatorService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * WarikanCalculatorService の単体テスト
 *
 * Property 1: 計算結果の正確性     — Validates: Requirements 2.1, 2.2
 * Property 2: 余りあり時の表示      — Validates: Requirements 2.3
 * Property 3: 余りなし時の表示      — Validates: Requirements 2.4
 */
class WarikanCalculatorServiceTest extends TestCase
{
    private WarikanCalculatorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WarikanCalculatorService();
    }

    // =========================================================================
    // Property 1: 計算結果の正確性
    // Validates: Requirements 2.1, 2.2
    // =========================================================================

    /**
     * 正の整数ペアのデータプロバイダー（100 ケース以上を生成）
     *
     * @return array<string, array{int, int}>
     */
    public static function positiveIntegerPairProvider(): array
    {
        $cases = [];

        // シード固定で再現性を確保しつつランダムな正の整数ペアを 120 ケース生成
        mt_srand(42);
        for ($i = 0; $i < 120; $i++) {
            $totalAmount = mt_rand(1, 1_000_000);
            $peopleCount = mt_rand(1, 1_000);
            $cases["case_{$i}: A={$totalAmount}, N={$peopleCount}"] = [$totalAmount, $peopleCount];
        }

        return $cases;
    }

    /**
     * Property 1: 計算結果の正確性
     *
     * 任意の正の整数 A（合計金額）と N（人数）に対して、
     * calculate(A, N) が intdiv(A, N) と A % N を正しく返すことを検証する。
     *
     * **Validates: Requirements 2.1, 2.2**
     */
    #[DataProvider('positiveIntegerPairProvider')]
    #[Group('Feature: warikan-calculator, Property 1: 計算結果の正確性')]
    public function test_calculate_returns_correct_quotient_and_remainder(int $totalAmount, int $peopleCount): void
    {
        $result = $this->service->calculate($totalAmount, $peopleCount);

        $this->assertSame(
            intdiv($totalAmount, $peopleCount),
            $result['amount_per_person'],
            "amount_per_person は intdiv({$totalAmount}, {$peopleCount}) = " . intdiv($totalAmount, $peopleCount) . " と等しくなければなりません"
        );

        $this->assertSame(
            $totalAmount % $peopleCount,
            $result['remainder'],
            "remainder は {$totalAmount} % {$peopleCount} = " . ($totalAmount % $peopleCount) . " と等しくなければなりません"
        );
    }

    // =========================================================================
    // Property 2: 余りあり時の表示
    // Validates: Requirements 2.3
    // =========================================================================

    /**
     * 余りが 1 以上になる (A, N) ペアを生成するデータプロバイダー
     *
     * @return array<string, array{int, int}>
     */
    public static function remainderPositiveCases(): array
    {
        $cases = [];

        // 固定のシード値を使って再現性のある乱数を生成
        mt_srand(42);

        while (count($cases) < 100) {
            $a = mt_rand(1, 100000);
            $n = mt_rand(2, 1000);
            if ($a % $n > 0) {
                $cases["A={$a}, N={$n}"] = [$a, $n];
            }
        }

        // 代表的な固定ケースも追加
        $cases['A=10, N=3 (余り1)']   = [10, 3];
        $cases['A=7, N=4 (余り3)']    = [7, 4];
        $cases['A=100, N=7 (余り2)']  = [100, 7];
        $cases['A=1, N=2 (余り1)']    = [1, 2];
        $cases['A=999, N=10 (余り9)'] = [999, 10];

        return $cases;
    }

    /**
     * Property 2: 余りが 1 以上となる入力に対して remainder > 0 であること
     *
     * **Validates: Requirements 2.3**
     */
    #[DataProvider('remainderPositiveCases')]
    #[Group('Property 2')]
    public function test_property2_remainder_is_positive_when_not_divisible(int $totalAmount, int $peopleCount): void
    {
        $result = $this->service->calculate($totalAmount, $peopleCount);

        $this->assertGreaterThan(
            0,
            $result['remainder'],
            "A={$totalAmount}, N={$peopleCount} の場合、余りは 1 以上であるべき"
        );

        // 余りが実際に A % N と一致することも確認
        $this->assertSame(
            $totalAmount % $peopleCount,
            $result['remainder'],
            "余りは A % N ({$totalAmount} % {$peopleCount}) と等しいべき"
        );
    }

    // =========================================================================
    // Property 3: 余りなし時の表示
    // Validates: Requirements 2.4
    // =========================================================================

    /**
     * 余りが 0 になる (A, N) ペアを生成するデータプロバイダー
     * A は N の倍数として生成する
     *
     * @return array<string, array{int, int}>
     */
    public static function remainderZeroCases(): array
    {
        $cases = [];

        mt_srand(42);

        while (count($cases) < 100) {
            $n = mt_rand(1, 1000);
            $multiplier = mt_rand(1, 1000);
            $a = $n * $multiplier;
            $key = "A={$a}, N={$n}";
            if (!isset($cases[$key])) {
                $cases[$key] = [$a, $n];
            }
        }

        // 代表的な固定ケースも追加
        $cases['A=10, N=2 (割り切れる)']   = [10, 2];
        $cases['A=100, N=10 (割り切れる)'] = [100, 10];
        $cases['A=1, N=1 (最小値)']        = [1, 1];
        $cases['A=1000, N=5 (割り切れる)'] = [1000, 5];
        $cases['A=7, N=7 (A=N)']           = [7, 7];

        return $cases;
    }

    /**
     * Property 3: 余りが 0 となる入力（A が N の倍数）に対して remainder == 0 であること
     *
     * **Validates: Requirements 2.4**
     */
    #[DataProvider('remainderZeroCases')]
    #[Group('Property 3')]
    public function test_property3_remainder_is_zero_when_divisible(int $totalAmount, int $peopleCount): void
    {
        $result = $this->service->calculate($totalAmount, $peopleCount);

        $this->assertSame(
            0,
            $result['remainder'],
            "A={$totalAmount} は N={$peopleCount} の倍数なので、余りは 0 であるべき"
        );
    }
}
