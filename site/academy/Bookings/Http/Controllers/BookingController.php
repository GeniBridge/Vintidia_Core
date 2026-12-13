<?php

namespace Modules\Bookings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use Illuminate\Http\Request;
use Modules\Bookings\Models\Booking;

class BookingController extends Controller
{
    public function index() { return view('bookings::index', ['rows' => Booking::orderBy('day')->paginate(30)]); }

    public function create() { return view('bookings::edit', ['b' => new Booking]); }

    public function edit(int $id) { return view('bookings::edit', ['b' => Booking::findOrFail($id)]); }

    public function store(Request $r) { return $this->save($r, new Booking); }

    public function update(Request $r, int $id) { return $this->save($r, Booking::findOrFail($id)); }

    private function save(Request $r, Booking $b)
    {
        $new = ! $b->exists;
        $d = $r->validate([
            'customer' => ['required', 'string', 'max:80'],
            'day' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        $b->fill(['note' => $d['note'] ?? ''] + $d)->save();
        AdminLog::add($new ? 'Added booking' : 'Changed booking', $b->customer);

        return redirect('/bookings')->with('ok', __('Booking saved.'));
    }

    public function destroy(int $id)
    {
        $b = Booking::findOrFail($id);
        AdminLog::add('Deleted booking', $b->customer);
        $b->delete();

        return redirect('/bookings')->with('ok', __('Booking deleted.'));
    }
}
