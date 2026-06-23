# Design Document: 割り勘計算アプリ (warikan-calculator)

## Overview

割り勘計算アプリは、合計金額と人数を入力するだけで 1 人あたりの負担金額と余りを即座に計算・表示する、シンプルな単一ページ Web アプリケーションです。

技術スタックは以下の通りです。

- **バックエンド**: Laravel 13 (PHP 8.3+)
- **フロントエンド**: Blade テンプレート + Tailwind CSS v4
- **テスト**: PHPUnit 12 (Laravel Feature/Unit テスト)
- **DB・認証**: 使用しない

ユーザーフローは次のとおりです。

```
GET /  → フォーム表示
POST / → バリデーション → 計算実行 → 結果を同一ページに表示
         バリデーション失敗 → エラーメッセージ + 入力値復元
```

---

## Architecture

### リクエスト処理フロー

```mermaid
sequenceDiagram
    participant User as ブラウザ
    participant Route as routes/web.php
    participant Controller as WarikanController
    participant Service as WarikanCalculatorService
    participant View as warikan.blade.php

    User->>Route: GET /
    Route->>Controller: index()
    Controller->>View: render (フォーム)
    View-->>User: HTTP 200

    User->>Route: POST /
    Route->>Controller: calculate(Request)
    Controller->>Controller: validate()
    alt バリデーション失敗
        Controller-->>User: redirect back with errors & old input
    else バリデーション成功
        Controller->>Service: calculate(total_amount, people_count)
        Service-->>Controller: {amount_per_person, remainder}
        Controller->>View: render (フォーム + 結果)
        View-->>User: HTTP 200
    end
```

### ディレクトリ構成（追加・変更ファイル）

```
app/
  Http/
    Controllers/
      WarikanController.php      # GET / および POST / を処理
  Services/
    WarikanCalculatorService.php # 整数演算ロジック
resources/
  views/
    warikan/
      index.blade.php            # フォーム + 結果 + エラー表示
routes/
  web.php                        # ルート定義
tests/
  Unit/
    WarikanCalculatorServiceTest.php  # 計算ロジックの単体テスト
  Feature/
    WarikanCalculatorTest.php         # HTTP レベルの機能テスト
```

---

## Components and Interfaces

### WarikanController

`app/Http/Controllers/WarikanController.php`

```php
class WarikanController extends Controller
{
    public function __construct(
        private readonly WarikanCalculatorService $calculator
    ) {}

    // GET /
    public function index(): View

    // POST /
    public function calculate(Request $request): View|RedirectResponse
}
```

**index()**: Blade ビュー `warikan.index` を返す。セッションにエラーや旧入力値があれば Blade 側の `@error` / `old()` で自動反映される。

**calculate()**: 以下の順で処理する。

1. `Request::validate()` でバリデーション実行
2. バリデーション失敗時: `back()->withInput()` でリダイレクト（Laravel が自動的に `@error` と `old()` をセッションに保存）
3. 成功時: `WarikanCalculatorService::calculate()` を呼び出してビューに結果を渡す

### WarikanCalculatorService

`app/Services/WarikanCalculatorService.php`

```php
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
```

`intdiv()` と `%` はどちらも整数演算であり、PHP の `floor()` と等価な動作を正の整数に対して保証する。

### Blade ビュー

`resources/views/warikan/index.blade.php`

ビューは 1 ファイルにフォーム・エラー・結果をまとめる。結果エリアは計算結果が存在する場合のみ表示する。

```
[Page]
  [Form]
    - total_amount input  (@error で赤枠 + エラーメッセージ)
    - people_count input  (@error で赤枠 + エラーメッセージ)
    - submit button
  [Result Area] (計算結果がある場合のみ表示)
    - 「1人あたり {amount_per_person} 円」
    - 「余り {remainder} 円」 または 「余りなし」
```

---

## Data Models

本アプリは DB を持たないため、永続化データモデルは存在しない。処理中のデータは以下の形で流れる。

### リクエスト入力

| フィールド | 型 | バリデーションルール |
|---|---|---|
| `total_amount` | string (入力値) → int | required, integer, min:1 |
| `people_count` | string (入力値) → int | required, integer, min:1 |

### 計算結果（ビューへの受け渡し）

| キー | 型 | 説明 |
|---|---|---|
| `amount_per_person` | int | `intdiv(total_amount, people_count)` |
| `remainder` | int | `total_amount % people_count` |

### バリデーションルール詳細

```php
$rules = [
    'total_amount' => ['required', 'integer', 'min:1'],
    'people_count' => ['required', 'integer', 'min:1'],
];

$messages = [
    'total_amount.required' => '合計金額は1円以上の整数を入力してください',
    'total_amount.integer'  => '合計金額は1円以上の整数を入力してください',
    'total_amount.min'      => '合計金額は1円以上の整数を入力してください',
    'people_count.required' => '人数は1人以上の整数を入力してください',
    'people_count.integer'  => '人数は1人以上の整数を入力してください',
    'people_count.min'      => '人数は1人以上の整数を入力してください',
];
```

Laravel の `integer` バリデーションルールは小数点付き文字列（例: `"1.5"`）を拒否するため、小数チェックを別途実装する必要はない。

---

## Correctness Properties

*プロパティとは、システムのすべての有効な実行にわたって真であるべき特性や振る舞いのことです。形式的に「システムが何をすべきか」を記述し、人間が読める仕様と機械による正当性検証をつなぐ橋渡しをします。*

本アプリの中核ロジック (`WarikanCalculatorService`) は純粋な整数演算であり、入力の組み合わせが変わるとすべての出力が変化します。これはプロパティベーステストが最も効果を発揮するシナリオです。HTTP 層（Controller + View）については、入力の変化に応じた表示の正しさを検証するプロパティテストとして記述します。

---

### Property 1: 計算結果の正確性

*For any* 正の整数の合計金額 `A` と正の整数の人数 `N` に対して、POST 送信後に表示される「1人あたりの金額」は `intdiv(A, N)` と等しく、「余り」は `A % N` と等しい。

**Validates: Requirements 2.1, 2.2**

---

### Property 2: 余りあり時の表示

*For any* 正の整数の合計金額 `A` と正の整数の人数 `N` において、`A % N > 0` となる場合、結果エリアには「余り {A % N} 円」というテキストが含まれる。

**Validates: Requirements 2.3**

---

### Property 3: 余りなし時の表示

*For any* 正の整数の合計金額 `A` と正の整数の人数 `N` において、`A % N == 0` となる場合（つまり `A` が `N` で割り切れる場合）、結果エリアには余りが 0 であることを示すテキスト（「余りなし」または「余り 0 円」）が表示される。

**Validates: Requirements 2.4**

---

### Property 4: 無効な入力に対するフィールドごとのエラーメッセージ

*For any* 無効な `total_amount`（空・0 以下・小数）が送信された場合は「合計金額は1円以上の整数を入力してください」というエラーメッセージが表示され、*For any* 無効な `people_count`（空・0 以下・小数）が送信された場合は「人数は1人以上の整数を入力してください」というエラーメッセージが表示される。いずれのケースでも結果エリアは表示されない。

**Validates: Requirements 3.1, 3.2, 3.3**

---

### Property 5: 無効な送信後の入力値復元

*For any* バリデーションに失敗する `total_amount` と `people_count` の値の組み合わせに対して、POST 送信後のレスポンスに含まれるフォームには、送信した値がそれぞれ `value` 属性として復元されている。

**Validates: Requirements 1.2, 3.4**

---

### Property 6: 両フィールド同時エラー表示

*For any* `total_amount` と `people_count` がともに無効な値の場合、1 回のレスポンスで両フィールドのエラーメッセージが同時に表示される。

**Validates: Requirements 3.5**

---

## Error Handling

本アプリはシンプルな入力検証のみを扱うため、エラーハンドリングは以下の 2 層で完結する。

### バリデーションエラー（ユーザー起因）

- Laravel の `Request::validate()` が例外を発生させ、Laravel が自動的に直前の URL へリダイレクトし、エラーメッセージと旧入力値をセッションに保存する
- Blade ビューは `@error('field')` ディレクティブでエラーメッセージを表示し、`old('field')` で旧入力値をフォームに復元する
- 結果エリアはコントローラーが `$result` 変数をビューに渡した場合のみ表示する（`@isset($result)`）

### 予期しないエラー（システム起因）

- `WarikanCalculatorService::calculate()` は正の整数のみを受け付けるため、バリデーション通過後に例外が発生することはない
- 万一の場合は Laravel のデフォルト例外ハンドラーが 500 ページを返す

---

## Testing Strategy

### 方針

本アプリのテストは **単体テスト（Unit）** と **機能テスト（Feature）** の 2 層で構成する。

- **単体テスト**: `WarikanCalculatorService` の純粋な整数演算ロジックを検証する
- **機能テスト**: HTTP リクエスト〜レスポンスの全体フロー（Controller + View）を検証する

Laravel には現時点でプロパティベーステストライブラリが標準で含まれていないため、**phpunit/phpunit** をそのまま使用し、データプロバイダー（`#[DataProvider]`）と乱数生成を組み合わせてプロパティの性質を再現する。具体的には以下のように実装する。

- データプロバイダーで広範な入力バリエーションを生成（正の整数のランダム組み合わせを 100 ケース以上）
- 各テストメソッドに `@group` アノテーションでプロパティ番号をタグ付けする
  - タグ形式: `Feature: warikan-calculator, Property {番号}: {プロパティテキスト}`

### 単体テスト: `WarikanCalculatorServiceTest`

`tests/Unit/WarikanCalculatorServiceTest.php`

| テスト内容 | 対応プロパティ |
|---|---|
| `calculate()` が正の整数ペアで正しい商と余りを返す（データプロバイダーで 100 ケース以上） | Property 1 |
| 余りが 0 になるケース（`A` が `N` の倍数） | Property 3 |
| 余りが 1 以上になるケース | Property 2 |
| `A = 1, N = 1`（最小値） | Edge case |
| 非常に大きな整数 | Edge case |

### 機能テスト: `WarikanCalculatorTest`

`tests/Feature/WarikanCalculatorTest.php`

| テスト内容 | 対応プロパティ / 要件 |
|---|---|
| GET `/` が HTTP 200 を返し、必須フィールドを含む | Requirements 1.1 |
| 有効な (A, N) を POST すると正しい計算結果が表示される（データプロバイダー） | Property 1, 2, 3 |
| 無効な `total_amount` を POST すると正しいエラーメッセージが表示される（データプロバイダー） | Property 4 |
| 無効な `people_count` を POST すると正しいエラーメッセージが表示される（データプロバイダー） | Property 4 |
| バリデーション失敗時に結果エリアが表示されない | Property 4 |
| バリデーション失敗時に旧入力値がフォームに復元される（データプロバイダー） | Property 5 |
| 両フィールド無効時に両エラーメッセージが同時に表示される（データプロバイダー） | Property 6 |
| Tailwind CSS クラスがフォームと結果エリアに付与されている | Requirements 1.3 |

### 実行コマンド

```bash
php artisan test
# または
./vendor/bin/phpunit
```
