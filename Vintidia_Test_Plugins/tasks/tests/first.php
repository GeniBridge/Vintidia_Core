<?php

use Vintidia\Testing;

$task = fn (array $x = []) => $x + ['title' => 'Call the supplier', 'person' => 'Mona', 'day' => date('Y-m-d'), 'priority' => 'high', 'note' => ''];

return [
    'the empty list says what to do' => function (Testing $t) {
        $t->sees('Nothing to do', $t->open('home'));
    },
    'a task is saved and shown' => function (Testing $t) use ($task) {
        $t->same('home', $t->send('task', 'save', $task())['go']);
        $page = $t->open('home');
        $t->sees('Call the supplier', $page);
        $t->sees('"High"', $page);
    },
    'wrong values are refused' => function (Testing $t) use ($task) {
        $answer = $t->send('task', 'save', $task(['title' => '', 'day' => 'soon', 'priority' => 'urgent']));
        $t->same(['title', 'day', 'priority'], array_keys($answer['errors']));
        $t->same([], $t->records('tasks'));
    },
    'finish, open again and delete' => function (Testing $t) use ($task) {
        $t->send('task', 'save', $task());
        $id = ['id' => $t->records('tasks')[0]['id']];
        $t->send('task', 'finish', [], $id);
        $t->same('done', $t->records('tasks')[0]['status']);
        $t->sees('Call the supplier', $t->open('done'));
        $t->sees('Nothing to do', $t->open('home'));
        $t->send('task', 'reopen', [], $id);
        $t->same('open', $t->records('tasks')[0]['status']);
        $t->send('task', 'delete', [], $id);
        $t->same([], $t->records('tasks'));
    },
    'changing a task keeps its status' => function (Testing $t) use ($task) {
        $t->send('task', 'save', $task());
        $id = ['id' => $t->records('tasks')[0]['id']];
        $t->send('task', 'finish', [], $id);
        $t->same('done', $t->send('task', 'save', $task(['title' => 'Call again']), $id)['go']);
        $t->same('done', $t->records('tasks')[0]['status']);
    },
    'a late task gives a warning' => function (Testing $t) use ($task) {
        $t->send('task', 'save', $task(['day' => '2020-01-01']));
        $t->sees('Late tasks: 1', $t->open('home'));
    },
    'the card shows open tasks only' => function (Testing $t) use ($task) {
        $t->send('task', 'save', $task());
        $t->sees('Call the supplier', $t->card('open'));
        $t->send('task', 'finish', [], ['id' => $t->records('tasks')[0]['id']]);
        $t->sees('Nothing to do', $t->card('open'));
    },
    'every page opens in Arabic and Italian' => function (Testing $t) {
        foreach (['ar' => ['المهام المفتوحة', 'المهام المنتهية', 'مهمة جديدة'], 'it' => ['Attività da fare', 'Attività completate', 'Nuova attività']] as $lang => $titles) {
            $t->lang = $lang;
            foreach (['home', 'done', 'task'] as $i => $page) {
                $t->sees($titles[$i], $t->open($page));
            }
        }
    },
];
