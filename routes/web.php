<?php

use Illuminate\Support\Facades\Route;

Route::get('/', static function () {
    return view('dispatcher::board');
})->name('dispatcher.board');
