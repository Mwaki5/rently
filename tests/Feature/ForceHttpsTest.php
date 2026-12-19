<?php

use Illuminate\Support\Facades\Route;

test('generated urls use https when https is forced', function () {
    Route::get('/_test/urls', fn (): string => asset('build/test.css').' '.route('login'));

    config(['app.force_https' => true]);

    $this->get('/_test/urls')
        ->assertOk()
        ->assertSee('https://localhost:8000/build/test.css https://localhost:8000/login', false);
});

test('generated urls use the request scheme when https is not forced', function () {
    Route::get('/_test/urls', fn (): string => asset('build/test.css').' '.route('login'));

    config(['app.force_https' => false]);

    $this->get('/_test/urls')
        ->assertOk()
        ->assertSee('http://localhost:8000/build/test.css http://localhost:8000/login', false);
});
