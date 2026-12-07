<?php

require_once __DIR__ . '/../vendor/autoload.php';

Flight::route('/', function () {
    Flight::json('Hello');
});

Flight::start();
