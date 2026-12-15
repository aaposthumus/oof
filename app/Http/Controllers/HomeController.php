<?php

namespace App\Http\Controllers;

use App\Support\RevealCountdown;
use App\Support\SocialLinks;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * "/": the pre-launch holding page until the site goes live
 * (config oof.site_live), the home page after. Before launch the home page
 * is on /home (behind site.live); once live, /home redirects to "/".
 */
class HomeController extends Controller
{
    public function index(): View
    {
        if (config('oof.site_live')) {
            return view('home');
        }

        return view('holding', [
            'countdown' => RevealCountdown::fromConfig(),
            'socialLinks' => SocialLinks::enabled(),
        ]);
    }

    public function page(): View|RedirectResponse
    {
        if (config('oof.site_live')) {
            return redirect()->route('home');
        }

        return view('home');
    }
}
