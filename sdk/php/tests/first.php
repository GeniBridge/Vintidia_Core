<?php

use Vintidia\Testing;

return [
    'the first page opens' => function (Testing $t) {
        $t->sees('Hello, Test', $t->open('home'));
    },
];
