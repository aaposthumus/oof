<?php

namespace App\Http\Controllers;

use App\Support\RevealCountdown;
use App\Support\SocialLinks;
use Illuminate\Contracts\View\View;

/**
 * "/": the pre-launch holding page until the site goes live
 * (config oof.site_live), the home page after.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        if (config('oof.site_live')) {
            return view('welcome');
        }

        return view('holding', [
            'countdown' => RevealCountdown::fromConfig(),
            'socialLinks' => SocialLinks::enabled(),
        ]);
    }
}
