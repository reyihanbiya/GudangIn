<?php

namespace Tests\Unit;

use Tests\TestCase;

class CustomerProductSymbolTest extends TestCase
{
    public function test_product_categories_have_distinct_symbols(): void
    {
        foreach ([
            'Alat' => '🛠️',
            'Material' => '🪨',
            'Paku' => '📌',
            'Semen' => '🪣',
            'Bata' => '🧱',
        ] as $category => $symbol) {
            $html = view('customer.partials.product-symbol', [
                'category' => $category,
                'name' => $category,
            ])->render();

            $this->assertStringContainsString($symbol, $html);
        }
    }
}
