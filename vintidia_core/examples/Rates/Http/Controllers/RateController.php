<?php

namespace Modules\Rates\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Sdk\ApiException;
use App\Sdk\Connect;
use Modules\Rates\Models\Rate;

class RateController extends Controller
{
    public function index() { return view('rates::index', ['rows' => Rate::orderBy('code')->get(), 'ready' => Connect::ready('rates.open')]); }

    /** Ask the other system and keep the answer. */
    public function refresh()
    {
        try {
            $reply = Connect::to('rates.open')->get('/latest/USD');
        } catch (ApiException $e) {
            return back()->withErrors(['rates' => $e->getMessage()]);
        }
        if (! $reply->ok() || $reply->json('result') !== 'success') {
            return back()->withErrors(['rates' => __('The rates could not be read.')]);
        }
        foreach (['EGP', 'AED', 'SAR', 'EUR'] as $code) {
            $rate = $reply->json("rates.$code");
            if (! is_numeric($rate)) continue;
            Rate::updateOrCreate(['code' => $code], ['rate' => $rate])->touch();
        }
        return back()->with('ok', __('Rates updated.'));
    }

    public function api()
    {
        $rates = Rate::orderBy('code')->pluck('rate', 'code');
        return response()->json(['base' => 'USD', 'data' => $rates]);
    }
}
