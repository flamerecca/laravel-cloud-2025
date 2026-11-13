<?php

use Illuminate\Support\Facades\Route;

Route::get('crypt/', function () {
    $str = encrypt("Test String");
    dump($str);
    dump(str($str)->decrypt());
});
