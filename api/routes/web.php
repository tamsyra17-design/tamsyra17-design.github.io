<?php

use Illuminate\Support\Facades\Route;

// The API has no public homepage; send visitors to the storefront.
Route::get('/', fn () => redirect()->away('https://aleiz.qzz.io'));
