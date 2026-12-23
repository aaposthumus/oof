<?php

namespace App\Http\Controllers;

use App\Support\HoldingPage;
use App\Support\PrivacyStatement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The privacy page; until the site goes live (config oof.site_live), a
 * popup on the holding page.
 */
class PrivacyController extends Controller
{
    public function __invoke(Request $request, PrivacyStatement $statement, HoldingPage $holdingPage): View
    {
        if (! config('oof.site_live')) {
            return $holdingPage->view($request, 'privacy');
        }

        return view('privacy', $statement->data());
    }
}
