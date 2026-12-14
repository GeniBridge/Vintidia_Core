<?php

require_once __DIR__.'/sdk/sdk.php';

use Vintidia\App;
use Vintidia\Event;
use Vintidia\Field;
use Vintidia\Go;
use Vintidia\Page;
use Vintidia\Request;

$app = new App(__DIR__);

// The list
$app->page('home', function (Request $r) {
    $bookings = $r->records('bookings');

    return Page::make($r->t('Bookings', ar: 'الحجوزات', it: 'Prenotazioni'))
        ->button($r->t('New booking', ar: 'حجز جديد', it: 'Nuova prenotazione'), to: 'edit', kind: 'primary')
        ->stats([
            $r->t('Today', ar: 'اليوم', it: 'Oggi') => $bookings->count(['day' => date('Y-m-d')]),
            $r->t('All', ar: 'الكل', it: 'Tutte') => $bookings->count(),
        ])
        ->table([
            'customer' => $r->t('Customer', ar: 'العميل', it: 'Cliente'),
            'day' => $r->t('Day', ar: 'اليوم', it: 'Giorno'),
            'note' => $r->t('Note', ar: 'ملاحظة', it: 'Nota'),
        ], $bookings->all(sort: 'day'), to: 'edit?id={id}',
            empty: $r->t('No bookings yet', ar: 'لا توجد حجوزات بعد', it: 'Ancora nessuna prenotazione'));
});

// The form: new, or one that exists
$app->page('edit', function (Request $r) {
    $booking = $r->records('bookings')->find($r->get('id'));

    // projects come from Vintidia itself
    $projects = array_column($r->vintidia('projects')->all(), 'name', 'id');

    $page = Page::make($booking ? $booking['customer'] : $r->t('New booking', ar: 'حجز جديد', it: 'Nuova prenotazione'));
    if ($booking) {
        $page->button($r->t('Delete', ar: 'حذف', it: 'Elimina'), action: 'delete', kind: 'danger',
            ask: $r->t('Delete this booking?', ar: 'حذف هذا الحجز؟', it: 'Eliminare questa prenotazione?'));
    }

    return $page->form('save', [
        Field::text('customer', $r->t('Customer', ar: 'العميل', it: 'Cliente'))->required(),
        Field::date('day', $r->t('Day', ar: 'اليوم', it: 'Giorno'))->required(),
        Field::choose('project', $r->t('Project', ar: 'المشروع', it: 'Progetto'), $projects),
        Field::area('note', $r->t('Note', ar: 'ملاحظة', it: 'Nota')),
    ], submit: $r->t('Save', ar: 'حفظ', it: 'Salva'), values: $booking ?? []);
});

$app->action('save', function (Request $r) {
    $values = $r->check([
        'customer' => 'required|max:80',
        'day' => 'required|date',
        'project' => 'number',
        'note' => 'max:500',
    ]);

    $bookings = $r->records('bookings');
    $old = $bookings->find($r->get('id'));
    $old ? $bookings->change($old['id'], $values) : $bookings->add($values);

    return Go::to('home', $r->t('Booking saved', ar: 'تم حفظ الحجز', it: 'Prenotazione salvata'));
});

$app->action('delete', function (Request $r) {
    $booking = $r->records('bookings')->find($r->get('id'));
    if ($booking) {
        $r->records('bookings')->delete($booking['id']);
    }

    return Go::to('home', $r->t('Booking deleted', ar: 'تم حذف الحجز', it: 'Prenotazione eliminata'));
});

// A card on the dashboard: the next bookings
$app->card('next', function (Request $r) {
    $bookings = $r->records('bookings');

    return Page::make('')
        ->stats([$r->t('Today', ar: 'اليوم', it: 'Oggi') => $bookings->count(['day' => date('Y-m-d')])])
        ->table([
            'customer' => $r->t('Customer', ar: 'العميل', it: 'Cliente'),
            'day' => $r->t('Day', ar: 'اليوم', it: 'Giorno'),
        ], $bookings->all(sort: 'day', size: 6), to: 'edit?id={id}',
            empty: $r->t('No bookings yet', ar: 'لا توجد حجوزات بعد', it: 'Ancora nessuna prenotazione'));
});

// A new project in Vintidia: plan a first meeting for tomorrow
$app->on('project.created', function (Event $e) {
    $bookings = $e->records('bookings');
    if ($bookings->count(['event' => $e->id])) {
        return; // the same event arrived twice
    }
    $bookings->add([
        'customer' => $e->data['name'],
        'day' => date('Y-m-d', strtotime('+1 day')),
        'project' => $e->data['id'],
        'note' => 'First meeting',
        'event' => $e->id,
    ]);
});

$app->run();
