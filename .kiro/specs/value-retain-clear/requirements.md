# Requirements Document

## Introduction

割り勘計算アプリにおいて、計算実行後も入力値（合計金額・人数）をフォームに保持し、
少し値を変えて再計算しやすくする機能を追加する。
また、入力値を一括でリセットするクリアボタンをフォームに追加する。

現状の問題: `WarikanController::calculate()` がバリデーション成功時に `view()` を直接返すため、
`old()` ヘルパーが機能せず入力値が計算後にクリアされてしまっている。

## Glossary

- **WarikanController**: 割り勘計算の HTTP リクエストを処理するコントローラー
- **CalculationForm**: 合計金額・人数を入力し計算を実行するフォーム
- **InputValue**: フォームの入力値（合計金額・人数）
- **ResultArea**: 計算結果を表示するエリア
- **ClearButton**: 入力値をリセットするボタン
- **FlashInput**: セッションのフラッシュデータとして一時保存された入力値

## Requirements

### Requirement 1: 計算後の入力値保持

**User Story:** ユーザーとして、計算成功後に入力値がフォームに残り続けることを望む。
少しだけ値を変えて再計算したいときに、最初から入力し直さなくて済むようにするため。

#### Acceptance Criteria

1. WHEN CalculationForm が正常に送信されてバリデーションを通過した場合、THE WarikanController SHALL 入力値をセッションのフラッシュデータとして保存した上でリダイレクト（POST/Redirect/GET パターン）を返す
2. WHEN リダイレクト後の GET リクエストが発生した場合、THE CalculationForm SHALL `total_amount` フィールドに直前の計算で送信した合計金額（1〜999,999,999 の整数）を `value` 属性として表示する
3. WHEN リダイレクト後の GET リクエストが発生した場合、THE CalculationForm SHALL `people_count` フィールドに直前の計算で送信した人数（1〜1,000 の整数）を `value` 属性として表示する
4. WHEN リダイレクト後の GET リクエストが発生した場合、THE ResultArea SHALL 計算結果（`amount_per_person` と `remainder`）を表示する
5. WHEN 直前の計算フラッシュデータが存在しない場合（初回アクセス・セッション期限切れ）、THE CalculationForm SHALL `total_amount` と `people_count` フィールドを空で表示し、THE ResultArea SHALL 非表示のままにする
6. WHEN バリデーションが失敗した場合、THE CalculationForm SHALL 送信した値を `value` 属性として各フィールドに表示し、対応するエラーメッセージを表示する

### Requirement 2: クリアボタンの追加

**User Story:** ユーザーとして、CalculationForm 上のクリアボタンを押すことで入力値と計算結果を一括でリセットしたい。
新しい計算を始めるときに、フィールドを個別に消去する手間をなくすため。

#### Acceptance Criteria

1. THE CalculationForm SHALL 計算ボタンの左隣にクリアボタンを表示する
2. WHEN クリアボタンが押された場合、THE CalculationForm SHALL `total_amount` フィールドの値を空にする
3. WHEN クリアボタンが押された場合、THE CalculationForm SHALL `people_count` フィールドの値を空にする
4. WHEN クリアボタンが押された場合、THE ResultArea SHALL 表示を非表示にする
5. WHEN クリアボタンが押された場合、THE ClearButton SHALL ページリロードやサーバーへのリクエストを発生させることなく、クライアントサイドのみで動作する
6. WHEN クリアボタンが押された場合、THE CalculationForm SHALL バリデーションエラーメッセージが表示されていればそれも非表示にする

### Requirement 3: 計算結果のセッション保持

**User Story:** ユーザーとして、計算成功後のリダイレクト先でも計算結果が表示されることを望む。
入力値と計算結果を同一ページで確認できるようにするため。

#### Acceptance Criteria

1. WHEN CalculationForm が正常に送信されてバリデーションを通過した場合、THE WarikanController SHALL 計算結果（`amount_per_person` と `remainder`）をセッションのフラッシュデータとして保存し、リダイレクト後の GET リクエストのビューで参照できるようにする
2. WHEN 計算結果のフラッシュデータが存在する場合、THE ResultArea SHALL 1人あたりの金額を「1人あたり {amount_per_person} 円」の形式で表示する
3. WHEN 計算結果のフラッシュデータが存在し `remainder` が 1 以上の場合、THE ResultArea SHALL 「余り {remainder} 円」を表示する
4. WHEN 計算結果のフラッシュデータが存在し `remainder` が 0 の場合、THE ResultArea SHALL 「余りなし」を表示する
5. WHEN 計算結果のフラッシュデータが存在しない場合、THE ResultArea SHALL 結果エリアを表示しない
6. WHEN 計算結果のフラッシュデータが存在する場合、THE ResultArea SHALL 入力値（`total_amount` と `people_count`）も同一ページ上で確認できる状態にする
