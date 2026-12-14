<?php

namespace Modules\Rates;

use App\Modules\ModuleServiceProvider;
use App\Sdk\Event;
use Modules\Rates\Models\Rate;

/** Example for the connection SDK: one call out, one webhook in, one API address. */
class RatesServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->routes(__DIR__.'/routes.php');
        $this->api(__DIR__.'/api.php');
        $this->views(__DIR__.'/resources/views');
        $this->translations(__DIR__.'/lang');
        $this->permissions('Workspace', ['Exchange rates' => ['rates.view' => 'View', 'rates.edit' => 'Edit']]);
        $this->menu('own', 'Exchange rates', '/rates', 'scale', 'rates.view');

        // another system says that a rate changed; the signature is already checked
        $this->webhook('own', function (Event $e) {
            $code = (string) $e->json('code');
            $rate = $e->json('rate');
            if (! is_numeric($rate) || ! preg_match('/^[A-Z]{3}$/', $code)) {
                throw new \UnexpectedValueException('The event needs "code" and "rate".');
            }
            Rate::updateOrCreate(['code' => $code], ['rate' => $rate]);
        });
    }
}
