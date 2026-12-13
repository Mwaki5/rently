<?php

use App\Support\PhoneNumber;

test('formatted phone numbers are normalized to digits', function () {
    expect(PhoneNumber::normalize('0712 345 678'))->toBe('0712345678')
        ->and(PhoneNumber::normalize('(0712) 345-678'))->toBe('0712345678')
        ->and(PhoneNumber::normalize('  0712345678  '))->toBe('0712345678');
});

test('international phone numbers keep a single leading plus sign', function () {
    expect(PhoneNumber::normalize('+254 (712) 345-678'))->toBe('+254712345678')
        ->and(PhoneNumber::normalize('00254712345678'))->toBe('+254712345678')
        ->and(PhoneNumber::normalize('+254712345678'))->toBe('+254712345678');
});

test('empty phone numbers normalize to an empty string', function () {
    expect(PhoneNumber::normalize(null))->toBe('')
        ->and(PhoneNumber::normalize(''))->toBe('')
        ->and(PhoneNumber::normalize('   '))->toBe('')
        ->and(PhoneNumber::normalize('---'))->toBe('');
});

test('phone numbers are valid when they contain seven to fifteen digits', function () {
    expect(PhoneNumber::isValid('0712345678'))->toBeTrue()
        ->and(PhoneNumber::isValid('+254712345678'))->toBeTrue()
        ->and(PhoneNumber::isValid('1234567'))->toBeTrue()
        ->and(PhoneNumber::isValid('123456789012345'))->toBeTrue();
});

test('phone numbers outside the digit range are invalid', function () {
    expect(PhoneNumber::isValid('123456'))->toBeFalse()
        ->and(PhoneNumber::isValid('1234567890123456'))->toBeFalse()
        ->and(PhoneNumber::isValid('+'))->toBeFalse()
        ->and(PhoneNumber::isValid(''))->toBeFalse();
});
