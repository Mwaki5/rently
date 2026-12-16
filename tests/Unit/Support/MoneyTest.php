<?php

use App\Support\Money;

test('amounts are formatted with the currency symbol and grouping', function () {
    expect(Money::format(96000, 'KES'))->toBe('Ksh 96,000.00')
        ->and(Money::format('48000.5', 'kes'))->toBe('Ksh 48,000.50')
        ->and(Money::format(0))->toBe('Ksh 0.00');
});

test('precision controls the number of decimals', function () {
    expect(Money::format(96000, 'KES', 0))->toBe('Ksh 96,000')
        ->and(Money::format(1234.567, 'KES', 2))->toBe('Ksh 1,234.57')
        ->and(Money::format(1234.567, 'KES', null))->toBe('Ksh 1,234.57');
});

test('unknown currencies fall back to the code and negatives keep their sign', function () {
    expect(Money::format(-1500, 'AED', 0))->toBe('-AED 1,500')
        ->and(Money::format(10, '', 0))->toBe('Ksh 10');
});
