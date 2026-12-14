<?php

require_once __DIR__.'/sdk/sdk.php';

use Vintidia\App;
use Vintidia\Field;
use Vintidia\Go;
use Vintidia\Page;
use Vintidia\Request;

$app = new App(__DIR__);

/** The three priorities, in the person's language. */
function priorities(Request $r): array
{
    return [
        'high' => $r->t('High', ar: 'عالية', it: 'Alta'),
        'normal' => $r->t('Normal', ar: 'عادية', it: 'Normale'),
        'low' => $r->t('Low', ar: 'منخفضة', it: 'Bassa'),
    ];
}

/** Names of the columns, used by both lists. */
function columns(Request $r): array
{
    return [
        'title' => $r->t('Task', ar: 'المهمة', it: 'Attività'),
        'person' => $r->t('Who', ar: 'المسؤول', it: 'Chi'),
        'day' => $r->t('Until', ar: 'حتى تاريخ', it: 'Entro'),
        'priority' => $r->t('Priority', ar: 'الأولوية', it: 'Priorità'),
    ];
}

/** Shows the priority as a word instead of "high". */
function rows(Request $r, array $tasks): array
{
    return array_map(fn ($t) => ['priority' => priorities($r)[$t['priority']] ?? ''] + $t, $tasks);
}

// Open tasks, the nearest date first
$app->page('home', function (Request $r) {
    $open = $r->records('tasks')->all(where: ['status' => 'open'], sort: 'day', size: 200);
    $today = date('Y-m-d');
    $late = count(array_filter($open, fn ($t) => $t['day'] < $today));

    $page = Page::make($r->t('Open tasks', ar: 'المهام المفتوحة', it: 'Attività da fare'))
        ->button($r->t('New task', ar: 'مهمة جديدة', it: 'Nuova attività'), to: 'task', kind: 'primary');

    if ($late) {
        $page->notice($r->t("Late tasks: $late", ar: "مهام متأخرة: $late", it: "Attività in ritardo: $late"), 'warning');
    }

    return $page
        ->stats([
            $r->t('Open', ar: 'مفتوحة', it: 'Aperte') => $r->records('tasks')->count(['status' => 'open']),
            $r->t('For today', ar: 'مستحقة اليوم', it: 'Per oggi') => count(array_filter($open, fn ($t) => $t['day'] === $today)),
            $r->t('Finished', ar: 'منتهية', it: 'Completate') => $r->records('tasks')->count(['status' => 'done']),
        ])
        ->table(columns($r), rows($r, $open), to: 'task?id={id}',
            empty: $r->t('Nothing to do', ar: 'لا توجد مهام', it: 'Niente da fare'),
            help: $r->t('Add your first task.', ar: 'أضف أول مهمة.', it: 'Aggiungi la prima attività.'));
});

// The card on the dashboard: how many, and the nearest ones
$app->card('open', function (Request $r) {
    $open = $r->records('tasks')->all(where: ['status' => 'open'], sort: 'day', size: 200);
    $today = date('Y-m-d');

    return Page::make('')
        ->stats([
            $r->t('Open', ar: 'مفتوحة', it: 'Aperte') => count($open),
            $r->t('For today', ar: 'مستحقة اليوم', it: 'Per oggi') => count(array_filter($open, fn ($t) => $t['day'] === $today)),
            $r->t('Late', ar: 'متأخرة', it: 'In ritardo') => count(array_filter($open, fn ($t) => $t['day'] < $today)),
        ])
        ->table(columns($r), rows($r, array_slice($open, 0, 6)), to: 'task?id={id}',
            empty: $r->t('Nothing to do', ar: 'لا توجد مهام', it: 'Niente da fare'));
});

// Finished tasks, the last ones first
$app->page('done', function (Request $r) {
    $done = $r->records('tasks')->all(where: ['status' => 'done'], sort: '-finished', size: 200);

    return Page::make($r->t('Finished tasks', ar: 'المهام المنتهية', it: 'Attività completate'))
        ->table(columns($r) + ['finished' => $r->t('Finished on', ar: 'تاريخ الانتهاء', it: 'Completata il')], rows($r, $done), to: 'task?id={id}',
            empty: $r->t('No finished tasks yet', ar: 'لا توجد مهام منتهية بعد', it: 'Ancora nessuna attività completata'));
});

// One task: a new one, or one to change
$app->page('task', function (Request $r) {
    $task = $r->records('tasks')->find($r->get('id'));
    $page = Page::make($task ? $task['title'] : $r->t('New task', ar: 'مهمة جديدة', it: 'Nuova attività'));

    if ($task) {
        $task['status'] === 'open'
            ? $page->button($r->t('Mark as finished', ar: 'إنهاء المهمة', it: 'Segna come completata'), action: 'finish', kind: 'primary')
            : $page->button($r->t('Open again', ar: 'إعادة الفتح', it: 'Riapri'), action: 'reopen');
        $page->button($r->t('Delete', ar: 'حذف', it: 'Elimina'), action: 'delete', kind: 'danger',
            ask: $r->t('Delete this task?', ar: 'حذف هذه المهمة؟', it: 'Eliminare questa attività?'));
    }

    return $page->form('save', [
        Field::text('title', $r->t('What has to be done?', ar: 'ما المطلوب؟', it: 'Cosa c’è da fare?'))->required(),
        Field::text('person', $r->t('Who does it?', ar: 'من المسؤول؟', it: 'Chi lo fa?')),
        Field::date('day', $r->t('Until', ar: 'حتى تاريخ', it: 'Entro'))->required(),
        Field::choose('priority', $r->t('Priority', ar: 'الأولوية', it: 'Priorità'), priorities($r))->required(),
        Field::area('note', $r->t('Note', ar: 'ملاحظة', it: 'Nota')),
    ], submit: $r->t('Save', ar: 'حفظ', it: 'Salva'), values: $task ?? ['person' => $r->user(), 'day' => date('Y-m-d'), 'priority' => 'normal']);
});

$app->action('save', function (Request $r) {
    $values = $r->check([
        'title' => 'required|max:120',
        'person' => 'max:80',
        'day' => 'required|date',
        'priority' => 'required|in:high,normal,low',
        'note' => 'max:1000',
    ]);

    $tasks = $r->records('tasks');
    $old = $tasks->find($r->get('id'));
    $old ? $tasks->change($old['id'], $values) : $tasks->add($values + ['status' => 'open', 'finished' => '']);

    return Go::to($old && $old['status'] === 'done' ? 'done' : 'home', $r->t('Task saved', ar: 'تم حفظ المهمة', it: 'Attività salvata'));
});

$app->action('finish', function (Request $r) {
    if ($task = $r->records('tasks')->find($r->get('id'))) {
        $r->records('tasks')->change($task['id'], ['status' => 'done', 'finished' => date('Y-m-d')]);
    }

    return Go::to('home', $r->t('Task finished', ar: 'تم إنهاء المهمة', it: 'Attività completata'));
});

$app->action('reopen', function (Request $r) {
    if ($task = $r->records('tasks')->find($r->get('id'))) {
        $r->records('tasks')->change($task['id'], ['status' => 'open', 'finished' => '']);
    }

    return Go::to('home', $r->t('Task is open again', ar: 'تمت إعادة فتح المهمة', it: 'Attività riaperta'));
});

$app->action('delete', function (Request $r) {
    if ($task = $r->records('tasks')->find($r->get('id'))) {
        $r->records('tasks')->delete($task['id']);
    }

    return Go::to('home', $r->t('Task deleted', ar: 'تم حذف المهمة', it: 'Attività eliminata'));
});

$app->run();
