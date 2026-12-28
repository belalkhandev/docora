<?php

namespace App\Modules\Auth\Http\Controllers\Web;

use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/** The page where people choose their password with a code sent by SMS. */
final class PasswordController extends Controller
{
    public function __construct(private readonly SeoBuilder $seo) {}

    public function forgot(): View
    {
        return $this->page('forgot');
    }

    /** Where the SMS sends somebody who was just added by a doctor or an organization. */
    public function start(): View
    {
        return $this->page('start');
    }

    private function page(string $reason): View
    {
        $this->seo->title(__("auth::messages.password_page.{$reason}_title"))->noindex();

        return view('auth::password', ['reason' => $reason]);
    }
}
