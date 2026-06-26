<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>割り勘計算</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center py-4">

    <div class="w-full max-w-md mx-auto px-4">
        <h1 class="text-2xl font-semibold text-gray-900 mb-6 text-center">割り勘計算</h1>

        {{-- フォーム --}}
        <form action="/" method="POST" class="bg-white shadow rounded-lg p-6 mb-6">
            @csrf

            {{-- 合計金額 --}}
            <div class="mb-4">
                <label for="total_amount" class="block text-sm font-medium text-gray-700 mb-1">
                    合計金額（円）
                </label>
                <input
                    type="number"
                    id="total_amount"
                    name="total_amount"
                    value="{{ old('total_amount') }}"
                    min="1"
                    class="w-full rounded-md border px-3 py-2 text-gray-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 {{ $errors->has('total_amount') ? 'border-red-500 bg-red-50' : 'border-gray-300' }}"
                    placeholder="例: 5000"
                >
                @error('total_amount')
                    <p class="error-message mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- 人数 --}}
            <div class="mb-6">
                <label for="people_count" class="block text-sm font-medium text-gray-700 mb-1">
                    人数（人）
                </label>
                <input
                    type="number"
                    id="people_count"
                    name="people_count"
                    value="{{ old('people_count') }}"
                    min="1"
                    class="w-full rounded-md border px-3 py-2 text-gray-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 {{ $errors->has('people_count') ? 'border-red-500 bg-red-50' : 'border-gray-300' }}"
                    placeholder="例: 4"
                >
                @error('people_count')
                    <p class="error-message mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ボタン --}}
            <div class="flex gap-3">
                <button
                    type="button"
                    id="clear-btn"
                    onclick="clearForm()"
                    class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-2 px-4 rounded-md transition"
                >
                    クリア
                </button>
                <button
                    type="submit"
                    class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-md transition"
                >
                    計算する
                </button>
            </div>
        </form>

        {{-- 結果エリア --}}
        @if ($result)
            <div id="result-area" class="bg-white shadow rounded-lg p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-3">計算結果</h2>
                <p class="text-gray-900 text-base mb-2">
                    1人あたり {{ $result['amount_per_person'] }} 円
                </p>
                @if ($result['remainder'] > 0)
                    <p class="text-gray-600 text-sm">余り {{ $result['remainder'] }} 円</p>
                @else
                    <p class="text-gray-600 text-sm">余りなし</p>
                @endif
            </div>
        @endif
    </div>

</body>
</html>
