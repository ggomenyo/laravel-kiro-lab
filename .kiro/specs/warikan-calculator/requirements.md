# Requirements Document

## Introduction

割り勘計算アプリは、飲み会や食事などで発生した合計金額を人数で均等に分割する Web アプリケーションです。ユーザーは合計金額と人数を入力し、1人あたりの負担金額と余りをブラウザ上で即座に確認できます。DBや認証は使用せず、シンプルな入力・計算・表示のみで構成します。

## Glossary

- **Calculator（割り勘計算機）**: 合計金額と人数を受け取り、1人あたりの金額と余りを計算するシステム
- **合計金額 (total_amount)**: 参加者全員で割り勘する対象の総費用（円単位の正の整数）
- **人数 (people_count)**: 費用を分担する参加人数（1以上の正の整数）
- **1人あたりの金額 (amount_per_person)**: 合計金額を人数で割った商（円単位の整数）
- **余り (remainder)**: 合計金額を人数で割った余り（0以上の整数）

---

## Requirements

### 要件1: 入力フォームの表示

**ユーザーストーリー:** ユーザーとして、割り勘計算フォームにアクセスしたい。そうすることで、合計金額と人数を入力して計算を開始できる。

#### 受け入れ基準

1. WHEN ユーザーがルートURL (`/`) に GET リクエストを送信した場合, THE Calculator SHALL `name="total_amount"` の数値入力欄・`name="people_count"` の数値入力欄・`type="submit"` の送信ボタンを含む Blade ビューを HTTP 200 で返す
2. IF バリデーションエラーによりセッションに直前の入力値が保持されている場合, THEN THE Calculator SHALL 合計金額入力欄に直前の `total_amount` 値、人数入力欄に直前の `people_count` 値をそれぞれ初期値として表示する
3. THE Calculator SHALL Tailwind CSS のユーティリティクラスを使用してレンダリングされた HTML を返す（フォームおよび結果エリアに Tailwind クラスが付与されていること）

---

### 要件2: 割り勘計算の実行

**ユーザーストーリー:** ユーザーとして、合計金額と人数を POST 送信したい。そうすることで、1人あたりの金額と余りをすぐに確認できる。

#### 受け入れ基準

1. WHEN バリデーションを通過した合計金額 `A` と人数 `N` が POST 送信された場合, THE Calculator SHALL `amount_per_person = floor(A / N)` および `remainder = A mod N` を整数演算で計算する
2. WHEN 計算が完了した場合, THE Calculator SHALL 同一ページ内に「1人あたり {amount_per_person} 円」というテキストを含む結果エリアを表示する
3. WHEN `remainder` が 1 以上の場合, THE Calculator SHALL 結果エリア内に「余り {remainder} 円」というテキストを表示する
4. WHEN `remainder` が 0 の場合, THE Calculator SHALL 結果エリア内に余りが 0 円（割り切れた旨）を示すテキストを表示する（「余りなし」または「余り 0 円」のいずれか）

---

### 要件3: バリデーション

**ユーザーストーリー:** ユーザーとして、不正な値を入力したときにエラーメッセージを受け取りたい。そうすることで、正しい値で再入力できる。

#### 受け入れ基準

1. IF `total_amount` が未入力、または 0 以下の値、または小数を含む整数でない値の場合, THEN THE Calculator SHALL `total_amount` 入力欄に隣接した位置に「合計金額は1円以上の整数を入力してください」というエラーメッセージを表示する
2. IF `people_count` が未入力、または 0 以下の値、または小数を含む整数でない値の場合, THEN THE Calculator SHALL `people_count` 入力欄に隣接した位置に「人数は1人以上の整数を入力してください」というエラーメッセージを表示する
3. WHEN バリデーションエラーが発生した場合, THE Calculator SHALL 計算結果エリアを表示しない
4. WHEN バリデーションエラーが発生した場合, THE Calculator SHALL `total_amount` および `people_count` の入力欄に直前に送信された値をそれぞれ保持して表示する
5. WHEN `total_amount` と `people_count` の両方がバリデーションエラーとなった場合, THE Calculator SHALL 両フィールドのエラーメッセージを同時に表示する（順次表示ではなく一括表示）
