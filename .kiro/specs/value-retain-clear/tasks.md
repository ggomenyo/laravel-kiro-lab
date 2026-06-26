# Implementation Plan: 値の保持とクリアボタン（value-retain-clear）

## Overview

PRGパターン（Post/Redirect/Get）の適用とクリアボタンの追加を行う。
`WarikanController::calculate()` の成功時レスポンスをリダイレクトに変更し、`old()` ヘルパーが正常に機能するようにする。
あわせて Blade ビューにクリアボタンと必要な属性を追加し、`resources/js/app.js` に `clearForm()` 関数を実装する。
既存テストを PRG 対応に修正し、新規テストを追加する。

## Tasks

- [x] 1. WarikanController に PRG パターンを適用する
  - [x] 1.1 `index()` メソッドに `session('result')` を取り出してビューに渡す処理を追加する
    - `return view('warikan.index', ['result' => session('result')]);` に変更する
    - 戻り値型は `View` のままでよい
    - _Requirements: 1.1, 1.4, 3.1_
  - [x] 1.2 `calculate()` の成功時レスポンスを `redirect('/')->withInput()->with('result', $result)` に変更する
    - 戻り値型を `View|RedirectResponse` から `RedirectResponse` に変更する
    - `use Illuminate\View\View;` の import を削除してよい（他で使っていない場合）
    - _Requirements: 1.1, 1.2, 1.3, 3.1_

- [ ] 2. Blade ビューを更新する
  - [-] 2.1 結果エリアの `<div>` に `id="result-area"` を付与し、条件分岐を `@isset($result)` から `@if($result)` に変更する
    - `session('result')` が `null` を返すケースに対応するため `@if($result)` を使用する
    - _Requirements: 3.1, 3.2, 3.3, 3.4, 3.5_
  - [-] 2.2 エラーメッセージの `<p>` タグに `class="error-message"` を追加する
    - `total_amount` と `people_count` 両方のエラーメッセージ要素に付与する
    - JS の `clearForm()` がこのクラスでエラーを非表示にするため必要
    - _Requirements: 2.6_
  - [-] 2.3 送信ボタンをフレックスレイアウト内に移動し、クリアボタンを左隣に追加する
    - ボタン群を `<div class="flex gap-3">` で囲み、各ボタンに `flex-1` を追加する
    - クリアボタン: `type="button"`, `id="clear-btn"`, `onclick="clearForm()"` を設定する
    - `type="button"` によりフォーム送信（サーバーリクエスト）を防ぐ
    - _Requirements: 2.1, 2.5_

- [ ] 3. `resources/js/app.js` に `clearForm()` 関数を追加する
  - [ ] 3.1 `clearForm()` 関数を実装する
    - `total_amount` と `people_count` の `value` を空文字にする
    - `id="result-area"` の要素を `style.display = 'none'` で非表示にする（`null` ガード付き）
    - `.error-message` クラスの要素をすべて `style.display = 'none'` で非表示にする
    - `total_amount` / `people_count` から `border-red-500` / `bg-red-50` クラスを除去し `border-gray-300` を追加する
    - グローバル関数として定義し `onclick="clearForm()"` から呼び出せるようにする
    - _Requirements: 2.2, 2.3, 2.4, 2.5, 2.6_

- [~] 4. チェックポイント — ここまでの実装を確認する
  - すべてのファイルが保存されていること、PHPの構文エラーがないことを確認する
  - 疑問点があればユーザーに確認する

- [ ] 5. 既存テストを PRG 対応に修正し、新規テストを追加する
  - [~] 5.1 `test_valid_post_shows_correct_result` に `followingRedirects()` を追加する
    - `$this->post(...)` を `$this->followingRedirects()->post(...)` に変更する
    - `assertStatus(200)` はそのまま維持する（リダイレクト後の GET が 200 を返すことを確認）
    - _Requirements: 1.1, 1.4, 3.1_
  - [ ]* 5.2 Property 3 テスト: `test_valid_post_returns_redirect_to_root` を追加する
    - **Property 3: 計算成功時のレスポンスは必ずリダイレクト（302）である**
    - **Validates: Requirements 1.1, 3.1**
    - `followingRedirects()` を使わずに POST し、`assertRedirect('/')` で 302 と Location ヘッダーを確認する
  - [ ]* 5.3 Property 1・2 テスト: `test_prd_round_trip_preserves_input_and_shows_result` を追加する
    - **Property 1: PRG ラウンドトリップで入力値が保持される**
    - **Property 2: PRG ラウンドトリップで計算結果が表示される**
    - **Validates: Requirements 1.1, 1.2, 1.3, 1.4, 3.1, 3.2, 3.3, 3.4, 3.6**
    - `followingRedirects()` を使い POST 後の GET レスポンスを検証する
    - `value="$amount"` と `value="$people"` が HTML に含まれることを確認する
    - 計算結果文字列（「1人あたり〜円」「余り〜円」または「余りなし」）が含まれることを確認する
    - データプロバイダーを使い複数の有効入力で検証する（既存の `validInputProvider` を流用可）
  - [ ]* 5.4 初回アクセステスト: `test_initial_get_shows_empty_form_without_result` を追加する
    - セッションなしで `GET /` にアクセスし、結果エリアが表示されないことを確認する
    - `assertDontSee('計算結果')` で結果エリアが非表示であることを確認する
    - _Requirements: 1.5, 3.5_
  - [ ]* 5.5 クリアボタン存在確認テスト: `test_clear_button_exists_with_correct_type` を追加する
    - `GET /` のレスポンスに `type="button"` のボタンと `id="clear-btn"` が存在することを確認する
    - `onclick="clearForm()"` が HTML に含まれることも確認する
    - _Requirements: 2.1, 2.5_

- [~] 6. 最終チェックポイント — すべてのテストが通ることを確認する
  - `php artisan test tests/Feature/WarikanCalculatorTest.php` を実行してすべてパスすることを確認する
  - 疑問点があればユーザーに確認する

## Notes

- `*` が付いたタスクはオプションであり、より速い MVP を目指す場合はスキップ可能
- Property 3 は Property 1・2 の前提条件（PRG が機能するためにはリダイレクトが必要）を明示的に検証する
- JavaScript の `clearForm()` 動作（Requirement 2.2〜2.6）はブラウザ環境が必要なため、PHP 側のテストでは DOM 操作の直接検証は行わない
- 各タスクは特定の要件を参照しており、変更箇所が明確になっている

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["1.1", "1.2"] },
    { "id": 1, "tasks": ["2.1", "2.2", "2.3", "3.1"] },
    { "id": 2, "tasks": ["5.1"] },
    { "id": 3, "tasks": ["5.2", "5.3", "5.4", "5.5"] }
  ]
}
```
