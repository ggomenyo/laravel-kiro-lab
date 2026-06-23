# Implementation Plan: 割り勘計算アプリ (warikan-calculator)

## Overview

Laravel 13 + Blade + Tailwind CSS v4 を用いてシンプルな割り勘計算 Web アプリを実装する。
`WarikanCalculatorService` による整数演算ロジック、`WarikanController` による HTTP 処理、Blade ビューによる UI の 3 層構成で実装し、PHPUnit によるユニットテスト・機能テストを追加する。

## Tasks

- [x] 1. ルーティングとコントローラーの骨格を作成する
  - [x] 1.1 `WarikanController` を作成し、`index()` と `calculate()` メソッドの骨格を実装する
    - `app/Http/Controllers/WarikanController.php` を新規作成
    - `index()`: Blade ビュー `warikan.index` を返す
    - `calculate()`: バリデーション + サービス呼び出し + ビュー返却の骨格のみ（サービスは後続タスクで注入）
    - _Requirements: 1.1_
  - [x] 1.2 `routes/web.php` にルートを登録する
    - `GET /` → `WarikanController@index`
    - `POST /` → `WarikanController@calculate`
    - _Requirements: 1.1, 2.1_

- [x] 2. 計算ロジックを実装する
  - [x] 2.1 `WarikanCalculatorService` を実装する
    - `app/Services/WarikanCalculatorService.php` を新規作成
    - `calculate(int $totalAmount, int $peopleCount): array` を実装
    - 戻り値: `['amount_per_person' => intdiv($totalAmount, $peopleCount), 'remainder' => $totalAmount % $peopleCount]`
    - _Requirements: 2.1_
  - [x]* 2.2 Property 1 のプロパティテストを書く（`WarikanCalculatorServiceTest`）
    - **Property 1: 計算結果の正確性**
    - **Validates: Requirements 2.1, 2.2**
    - `tests/Unit/WarikanCalculatorServiceTest.php` を新規作成
    - データプロバイダーで正の整数ペアを 100 ケース以上生成し、`intdiv` と `%` の結果と一致することを検証
    - `@group` アノテーションを付与: `Feature: warikan-calculator, Property 1: 計算結果の正確性`
  - [x]* 2.3 Property 2・3 のプロパティテストを書く（`WarikanCalculatorServiceTest`）
    - **Property 2: 余りあり時の表示**、**Property 3: 余りなし時の表示**
    - **Validates: Requirements 2.3, 2.4**
    - 余りが 1 以上のケース・余りが 0 のケースをそれぞれデータプロバイダーで検証
    - `@group` アノテーション: `Property 2`, `Property 3`

- [x] 3. Blade ビューを実装する
  - [x] 3.1 `resources/views/warikan/index.blade.php` を作成する
    - `name="total_amount"` の数値入力欄を実装（`old('total_amount')` で値を復元）
    - `name="people_count"` の数値入力欄を実装（`old('people_count')` で値を復元）
    - `type="submit"` の送信ボタンを実装
    - `@error` ディレクティブで各フィールドのエラーメッセージを隣接位置に表示
    - `@isset($result)` で結果エリアを条件付き表示
    - 結果エリア: 「1人あたり {amount_per_person} 円」を表示
    - 余りが 1 以上の場合: 「余り {remainder} 円」を表示
    - 余りが 0 の場合: 「余りなし」を表示
    - フォームと結果エリアに Tailwind CSS ユーティリティクラスを付与
    - _Requirements: 1.1, 1.2, 1.3, 2.2, 2.3, 2.4, 3.1, 3.2, 3.3, 3.4, 3.5_

- [x] 4. コントローラーにバリデーションとサービスを組み込む
  - [x] 4.1 `WarikanController::calculate()` にバリデーションを実装する
    - `Request::validate()` でバリデーションルールを定義
    - `total_amount`: `['required', 'integer', 'min:1']`
    - `people_count`: `['required', 'integer', 'min:1']`
    - 日本語カスタムエラーメッセージを設定
    - バリデーション失敗時: `back()->withInput()` でリダイレクト
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5_
  - [x] 4.2 `WarikanController` に `WarikanCalculatorService` を DI して計算結果をビューに渡す
    - コンストラクタで `WarikanCalculatorService` を注入
    - バリデーション成功後に `calculate()` を呼び出して `$result` をビューに渡す
    - _Requirements: 2.1, 2.2_

- [x] 5. チェックポイント — 基本動作確認
  - Ensure all tests pass, ask the user if questions arise.

- [x] 6. 機能テストを実装する
  - [x] 6.1 GET `/` の基本テストを実装する（`WarikanCalculatorTest`）
    - `tests/Feature/WarikanCalculatorTest.php` を新規作成
    - GET `/` が HTTP 200 を返すこと、`total_amount` / `people_count` 入力欄・送信ボタンが含まれることを検証
    - _Requirements: 1.1_
  - [x]* 6.2 Property 1・2・3 の機能テストを実装する（`WarikanCalculatorTest`）
    - **Property 1: 計算結果の正確性**、**Property 2: 余りあり時の表示**、**Property 3: 余りなし時の表示**
    - **Validates: Requirements 2.1, 2.2, 2.3, 2.4**
    - 有効な (A, N) をデータプロバイダーで多数生成して POST し、レスポンス HTML に正しい計算結果テキストが含まれることを検証
    - `@group` アノテーション: `Property 1`, `Property 2`, `Property 3`
  - [x]* 6.3 Property 4 の機能テストを実装する（`WarikanCalculatorTest`）
    - **Property 4: 無効な入力に対するフィールドごとのエラーメッセージ**
    - **Validates: Requirements 3.1, 3.2, 3.3**
    - 無効な `total_amount`（空・0 以下・小数）をデータプロバイダーで POST し、正しいエラーメッセージが表示され、結果エリアが非表示であることを検証
    - 無効な `people_count` についても同様に検証
    - `@group` アノテーション: `Property 4`
  - [x]* 6.4 Property 5 の機能テストを実装する（`WarikanCalculatorTest`）
    - **Property 5: 無効な送信後の入力値復元**
    - **Validates: Requirements 1.2, 3.4**
    - バリデーション失敗後のレスポンスに送信した値が `value` 属性として復元されていることをデータプロバイダーで検証
    - `@group` アノテーション: `Property 5`
  - [x]* 6.5 Property 6 の機能テストを実装する（`WarikanCalculatorTest`）
    - **Property 6: 両フィールド同時エラー表示**
    - **Validates: Requirements 3.5**
    - 両フィールドが無効な場合に 1 レスポンスで両エラーメッセージが同時に表示されることをデータプロバイダーで検証
    - `@group` アノテーション: `Property 6`
  - [x]* 6.6 Tailwind CSS クラスの付与テストを実装する（`WarikanCalculatorTest`）
    - GET `/` のレスポンス HTML にフォームと結果エリアの Tailwind クラスが含まれることを検証
    - _Requirements: 1.3_

- [x] 7. 最終チェックポイント — 全テスト通過確認
  - Ensure all tests pass, ask the user if questions arise.

## Notes

- `*` が付いたサブタスクはオプションであり、MVP を優先する場合はスキップ可能
- 各タスクは対応する要件番号を明示しており、トレーサビリティを確保している
- チェックポイントで段階的な検証を行い、最終的に全テストが通過することを確認する
- PHPUnit のデータプロバイダー (`#[DataProvider]`) と乱数生成を組み合わせてプロパティの性質を再現する
- プロパティテストはそれぞれ `@group` アノテーションでタグ付けし、単独実行が可能
- `WarikanCalculatorService::calculate()` は正の整数のみを受け付けるため、バリデーション通過後に例外は発生しない

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2", "2.1"] },
    { "id": 1, "tasks": ["2.2", "2.3", "3.1"] },
    { "id": 2, "tasks": ["4.1", "4.2"] },
    { "id": 3, "tasks": ["6.1"] },
    { "id": 4, "tasks": ["6.2", "6.3", "6.4", "6.5", "6.6"] }
  ]
}
```
