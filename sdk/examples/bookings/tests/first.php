<?php

use Vintidia\Testing;

return [
    'a booking is saved and shown' => function (Testing $t) {
        $answer = $t->send('edit', 'save', ['customer' => 'Mona Ali', 'day' => '2027-01-10']);
        $t->same('home', $answer['go']);
        $t->sees('Mona Ali', $t->open('home'));
    },
    'an empty form is refused' => function (Testing $t) {
        $answer = $t->send('edit', 'save', ['customer' => '', 'day' => 'soon']);
        $t->same(['customer', 'day'], array_keys($answer['errors']));
        $t->same([], $t->records('bookings'));
    },
    'a booking is changed and deleted' => function (Testing $t) {
        $t->send('edit', 'save', ['customer' => 'Karim', 'day' => '2027-01-11']);
        $id = $t->records('bookings')[0]['id'];
        $t->send('edit', 'save', ['customer' => 'Karim Adel', 'day' => '2027-01-12'], ['id' => $id]);
        $t->same('Karim Adel', $t->records('bookings')[0]['customer']);
        $t->send('edit', 'delete', [], ['id' => $id]);
        $t->same([], $t->records('bookings'));
    },
    'a new project plans one meeting, also when the event arrives twice' => function (Testing $t) {
        $t->happens('project.created', ['id' => 7, 'name' => 'New shop']);
        $t->happens('project.created', ['id' => 7, 'name' => 'New shop']);
        $t->same(1, count($t->records('bookings')));
    },
    'the card shows the next booking' => function (Testing $t) {
        $t->send('edit', 'save', ['customer' => 'Mona Ali', 'day' => '2027-01-10']);
        $t->sees('Mona Ali', $t->card('next'));
    },
    'the page is in Arabic too' => function (Testing $t) {
        $t->lang = 'ar';
        $t->sees('الحجوزات', $t->open('home'));
    },
];
