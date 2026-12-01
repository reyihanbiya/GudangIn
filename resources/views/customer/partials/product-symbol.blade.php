@php
    $symbolSource = mb_strtolower(trim(($category ?? '').' '.($name ?? '')));
    $symbols = [
        'alat' => '🛠️',
        'material' => '🪨',
        'paku' => '📌',
        'semen' => '🪣',
        'bata' => '🧱',
        'pasir' => '🏜️',
        'besi' => '🔩',
        'cat' => '🎨',
        'keramik' => '🟫',
        'batu' => '🪨',
        'kayu' => '🪵',
        'pipa' => '🛠️',
    ];
    $symbol = '◆';
    foreach ($symbols as $keyword => $candidate) {
        if (str_contains($symbolSource, $keyword)) {
            $symbol = $candidate;
            break;
        }
    }
@endphp
<span class="{{ $class ?? 'product-symbol' }}" aria-hidden="true">{{ $symbol }}</span>
