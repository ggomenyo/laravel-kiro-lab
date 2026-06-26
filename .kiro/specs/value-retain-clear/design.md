# Design Document: 値の保持とクリアボタン（value-retain-clear）

## Overview

割り勘計算アプリに対して以下の2つの改善を加える。

1. **PRGパターン（Post/Redirect/Get）の適用**: `WarikanController::calculate()` の成功時レスポンスを `view()` 直接返しからリダイレクトに変更し、`old()` ヘルパーが正常に機能するようにする。これにより計算成功後も入力値がフォームに残り、微調整して再計算しやすくなる。

2. **クリアボタンの追加**: フォームにクリアボタンを追加し、JavaScriptのみでフィールド・結果エリア・エラーメッセージを一括リセットする。サーバーへのリクエストを発生させない。

### 現状の問題

`calculate()` が `view('warikan.index', compact('result'))` を直接返しているため、Laravelの `old()` ヘルパーが機能するセッションのフラッシュデータが作られない。`old()` が空を返すので入力値が計算後にクリアされてしまう。

### 解決方針

```
POST /  →  calculate()  →  redirect('/')->withInput()->with('result', $result)
                                ↓
GET /   →  index()      →  view('warikan.index', ['result' => session('result')])
```

---

## Architecture

### リクエストフロー（PRG適用後）

```mermaid
sequenceDiagram
    participant Browser
    participant Controller as WarikanController
    participant Service as WarikanCalculatorService
    participant Session as Laravel Session

    Browser->>Controller: POST / {total_amount, people_count}
    Controller->>Controller: validate()
    alt バリデーション失敗
        Controller-->>Browser: redirect back (302) + withInput() + withErrors()
        Browser->>Controller: GET /
        Controller-->>Browser: 200 + old() values + error messages
    else バリデーション成功
        Controller->>Service: calculate(totalAmount, peopleCount)
        Service-->>Controller: {amount_per_person, remainder}
        Controller->>Session: withInput() → _old_input フラッシュ
        Controller->>Session: with('result', $result) → result フラッシュ
        Controller-->>Browser: redirect to GET / (302)
        Browser->>Controller: GET /
        Controller->>Session: session('result') 取得
        Controller-->>Browser: 200 + old() values + result
    end
```

### コンポーネント構成

```mermaid
graph TB
    subgraph HTTP Layer
        A[WarikanController::index\nGET /]
        B[WarikanController::calculate\nPOST /]
    end
    subgraph Service Layer
        C[WarikanCalculatorService::calculate]
    end
    subgraph View Layer
        D[warikan/index.blade.php]
    end
    subgraph Client Side
        E[clearForm\nJavaScript]
    end
    subgraph Laravel Session
        F[_old_input フラッシュ]
        G[result フラッシュ]
    end

    B -->|validate| B
    B --> C
    C -->|array| B
    B -->|withInput + with result| F
    B -->|withInput + with result| G
    B -->|redirect 302| A
    F -->|old helper| D
    G -->|session result| A
    A -->|result var| D
    E -->|DOM 操作| D
```

---

## Components and Interfaces

### WarikanController

#### `index(): View`

変更前: セッションを参照せずにビューを返すだけ。  
変更後: セッションフラッシュから `result` を取り出してビューに渡す。

```php
public function index(): View
{
    return view('warikan.index', [
        'result' => session('result'),
    ]);
}
```

`session('result')` はフラッシュデータが存在する場合のみ配列を返し、存在しない場合は `null` を返す。ビュー側は `@isset($result)` で条件分岐する。

#### `calculate(Request $request): RedirectResponse`

変更前: 成功時に `view()` を直接返す。  
変更後: 成功時に `redirect('/')->withInput()->with('result', $result)` を返す。

```php
public function calculate(Request $request): RedirectResponse
{
    $validated = $request->validate([...]);

    $result = $this->calculator->calculate(
        (int) $validated['total_amount'],
        (int) $validated['people_count']
    );

    return redirect('/')
        ->withInput()
        ->with('result', $result);
}
```

戻り値型が `View|RedirectResponse` から `RedirectResponse` 単独に変わる。

### warikan/index.blade.php

#### 変更箇所

| 箇所 | 変更内容 |
|------|---------|
| `old('total_amount')` / `old('people_count')` | 既存実装のまま機能するようになる（PRG適用で `_old_input` フラッシュが正しく設定される） |
| `@isset($result)` → `@if($result)` | `session('result')` が null を返すケースに対応するため変更 |
| 結果エリア div | `id="result-area"` を付与（JS から参照） |
| エラーメッセージ `<p>` | `class="error-message"` を付与（JS から参照） |
| 送信ボタンの左隣 | クリアボタンを追加 |
| 入力フィールド | `id` 属性が既存のまま使える（`id="total_amount"`, `id="people_count"`） |

#### クリアボタンの HTML

```html
<button
    type="button"
    id="clear-btn"
    class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-2 px-4 rounded-md transition"
    onclick="clearForm()"
>
    クリア
</button>
```

`type="button"` によりフォーム送信（サーバーリクエスト）は発生しない。

#### ボタン配置レイアウト

```html
<div class="flex gap-3">
    <button type="button" id="clear-btn" ...>クリア</button>
    <button type="submit" ...>計算する</button>
</div>
```

Tailwind の `flex gap-3` で横並びにし、各ボタンに `flex-1` で等幅にする。

### JavaScript（clearForm 関数）

`resources/js/app.js` に実装する。

```javascript
function clearForm() {
    // フィールドをクリア
    document.getElementById('total_amount').value = '';
    document.getElementById('people_count').value = '';

    // 結果エリアを非表示
    const resultArea = document.getElementById('result-area');
    if (resultArea) {
        resultArea.style.display = 'none';
    }

    // エラーメッセージを非表示
    document.querySelectorAll('.error-message').forEach(el => {
        el.style.display = 'none';
    });

    // エラー時の入力フィールドのスタイルをリセット
    document.getElementById('total_amount').classList.remove('border-red-500', 'bg-red-50');
    document.getElementById('people_count').classList.remove('border-red-500', 'bg-red-50');
    document.getElementById('total_amount').classList.add('border-gray-300');
    document.getElementById('people_count').classList.add('border-gray-300');
}
```

グローバル関数として定義し、`onclick="clearForm()"` から呼び出す。あるいは `DOMContentLoaded` 内でイベントリスナーを登録するアプローチも取れる（後者の方がよりモダンだが、Viteバンドル後にグローバルスコープへのアクセスが必要になるため、インラインハンドラとの整合性に注意する）。

---

## Data Models

### セッションフラッシュデータ

PRG パターンで使用するセッションキーと値の型。

| セッションキー | 設定方法 | 取得方法 | 型 | 説明 |
|--------------|---------|---------|-----|------|
| `_old_input` | `withInput()` が自動設定 | `old('total_amount')`, `old('people_count')` | `array<string, string>` | Laravelが管理する入力フラッシュ |
| `result` | `with('result', $result)` | `session('result')` | `array{amount_per_person: int, remainder: int}` | 計算結果フラッシュ |

### `$result` 配列の構造

`WarikanCalculatorService::calculate()` の戻り値（既存の型定義を変更しない）。

```php
[
    'amount_per_person' => int,  // 1人あたりの金額（切り捨て）
    'remainder'         => int,  // 余り（0以上）
]
```

---

## Correctness Properties

*プロパティとは、システムの全ての有効な実行にわたって成立すべき特性や振る舞いのことであり、「システムが何をすべきか」に関する形式的な記述です。プロパティは人間が読める仕様と、機械で検証可能な正確性保証の橋渡しをします。*

### Property 1: PRG ラウンドトリップで入力値が保持される

*任意の* 有効な `total_amount`（1以上の整数）と `people_count`（1以上の整数）の組み合わせに対して、POST 後のリダイレクトを経由した GET レスポンスの HTML に、送信した `total_amount` と `people_count` の値が `value` 属性として含まれている。

**Validates: Requirements 1.1, 1.2, 1.3**

### Property 2: PRG ラウンドトリップで計算結果が表示される

*任意の* 有効な `total_amount` と `people_count` の組み合わせに対して、POST 後のリダイレクトを経由した GET レスポンスには、`intdiv(total_amount, people_count)` の値を含む「1人あたり〜円」の文字列が含まれており、余りが正の場合は「余り〜円」が、余りが 0 の場合は「余りなし」が表示される。

**Validates: Requirements 1.4, 3.1, 3.2, 3.3, 3.4, 3.6**

### Property 3: 計算成功時のレスポンスは必ずリダイレクト（302）である

*任意の* 有効な入力に対して、POST `/` のレスポンスは HTTP 302 リダイレクトであり、`Location` ヘッダーが `/` を指している。（直接 200 を返さない）

**Validates: Requirements 1.1, 3.1**

> **Property 反省（冗長性の排除）**
>
> Property 1・2 は本来独立しているが、同一のリクエスト/レスポンスで検証できるため一つのテストにまとめることも可能。ただし失敗時の診断容易性を考慮して別プロパティとして維持する。
> Property 3 は Property 1・2 の前提条件（PRG が機能するためにはリダイレクトが必要）を明示的に検証する。これを独立させることで、リダイレクト自体の漏れを早期に検出できる。

---

## Error Handling

### バリデーションエラー（既存動作を維持）

Laravelの `validate()` が失敗した場合、自動的に `back()->withInput()->withErrors()` が実行される（変更なし）。

- `old('total_amount')`, `old('people_count')` でフィールドの値が復元される
- `$errors->has('total_amount')`, `$errors->has('people_count')` でエラースタイルが適用される
- エラーメッセージが対応フィールド直下に表示される

### セッションフラッシュが存在しない場合

- `session('result')` は `null` を返す
- ビューの `@if($result)` が `false` になり結果エリアが表示されない
- `old('total_amount')`, `old('people_count')` は空文字を返し、フィールドは空で表示される

### JavaScript エラーの防御

`clearForm()` 内では `getElementById` の結果が `null` の可能性があるため、`if (resultArea)` でガードする。結果エリアは計算実行後にのみ存在するため、初回アクセス時はスキップする必要がある。

---

## Testing Strategy

### 既存テストへの影響と調整方針

PRG 導入により `test_valid_post_shows_correct_result` が壊れる。このテストは現在 POST → 200 を前提にしているが、POST → 302 → GET の流れに変わる。

**調整方法**: `followingRedirects()` を使ってリダイレクト後の GET レスポンスを検証するように変更する。

```php
// 変更前
$response = $this->post('/', [...]);
$response->assertStatus(200);

// 変更後
$response = $this->followingRedirects()->post('/', [...]);
$response->assertStatus(200);
```

既存の `test_invalid_total_amount_shows_error` / `test_invalid_people_count_shows_error` / `test_invalid_input_is_restored_after_validation_failure` / `test_both_invalid_fields_show_both_errors_simultaneously` はすでに `followingRedirects()` を使っているため変更不要。

### 新規テストの追加

#### Property 1・2 に対応するテスト（PBT）

```
テスト名: test_prd_round_trip_preserves_input_and_shows_result
対象: Property 1, Property 2
手法: データプロバイダー（ランダム生成含む）+ followingRedirects()
検証:
  - value="$amount" が HTML に含まれる
  - value="$people" が HTML に含まれる
  - "1人あたり {expectedPerPerson} 円" が含まれる
  - remainder > 0 → "余り {remainder} 円" が含まれる
  - remainder == 0 → "余りなし" が含まれる
```

#### Property 3 に対応するテスト

```
テスト名: test_valid_post_returns_redirect_to_root
対象: Property 3
手法: followingRedirects() を使わずに assertRedirect('/')
検証: HTTP 302 + Location: /
```

#### Requirement 1.5 / 3.5 に対応するテスト（Example）

```
テスト名: test_initial_get_shows_empty_form_without_result
手法: セッションなしで GET /
検証:
  - フィールドの value="" または value 属性なし
  - 結果エリアが表示されない（assertDontSee('計算結果')）
```

#### Requirement 2.1 / 2.5 に対応するテスト（Example）

```
テスト名: test_clear_button_exists_with_correct_type
手法: GET /
検証:
  - type="button" の button 要素が存在する（クリアボタン）
  - onclick="clearForm()" または id="clear-btn" が存在する
```

### デュアルテスト戦略

| テストの種類 | カバー対象 | ツール |
|------------|----------|--------|
| プロパティベーステスト | Property 1, 2, 3（入力バリエーション全般） | PHPUnit DataProvider（ランダム生成含む） |
| ユニット/例示テスト | 初回アクセス、クリアボタンの存在確認 | PHPUnit |
| 既存テスト調整 | `test_valid_post_shows_correct_result` を PRG 対応に変更 | PHPUnit |

JavaScriptの `clearForm()` 動作（2.2〜2.6）はブラウザ環境が必要なため、Jest + jsdom または Laravel Dusk による E2E テストを別途検討する。本スコープでは PHP 側のテストのみを実装対象とする。
