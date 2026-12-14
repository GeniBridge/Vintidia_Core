<?php

require_once __DIR__.'/sdk/sdk.php';

use Vintidia\App;
use Vintidia\Page;
use Vintidia\Request;

$app = new App(__DIR__);

$app->page('home', function (Request $r) {
    return Page::make('Hello, '.$r->user())
        ->text('This page comes from your own computer. Change it, save, and reload.');
});

$app->run();
