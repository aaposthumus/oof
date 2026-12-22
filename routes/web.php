<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ArtController;
use App\Http\Controllers\CastController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Dev\CurtainTeaserController;
use App\Http\Controllers\HallOfFameAndShameController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\OofiesController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\RacesController;
use App\Http\Controllers\StampArtController;
use App\Http\Controllers\StampBookController;
use App\Http\Controllers\StampImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// The home page before launch (behind site.live); once the site is live it lives on "/".
Route::get('/home', [HomeController::class, 'page'])->middleware('site.live')->name('home-page');

Route::get('/about', AboutController::class)->middleware('site.live')->name('about');

Route::middleware('site.live')->group(function () {
    Route::get('/cast', [CastController::class, 'index'])->name('cast');
    Route::get('/cast/{year}', [CastController::class, 'season'])->where('year', '[0-9]{4}')->name('cast.season');
    Route::get('/cast/{slug}/{year?}', [CastController::class, 'driver'])->where('slug', '[a-z0-9-]+')->whereNumber('year')->name('cast.driver');
    Route::get('/races', [RacesController::class, 'index'])->name('races');
    Route::get('/races/{year}', [RacesController::class, 'season'])->whereNumber('year')->name('races.season');
    Route::get('/races/{year}/{slug}', [RacesController::class, 'show'])->whereNumber('year')->where('slug', '[a-z0-9-]+')->name('races.show');
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard');
    Route::get('/leaderboard/{year}', [LeaderboardController::class, 'season'])->whereNumber('year')->name('leaderboard.season');
    Route::get('/stamp-book', [StampBookController::class, 'index'])->name('stamp-book');
    Route::get('/stamp-book/{year}', [StampBookController::class, 'season'])->whereNumber('year')->name('stamp-book.season');
    Route::get('/stamp-book/{year}/{key}', [StampBookController::class, 'stamp'])->whereNumber('year')->where('key', '[a-z0-9_-]+')->name('stamp-book.stamp');
    Route::get('/oofies', [OofiesController::class, 'index'])->name('oofies');
    Route::get('/oofies/{year}', [OofiesController::class, 'season'])->whereNumber('year')->name('oofies.season');
    Route::get('/hall-of-fame-and-shame', HallOfFameAndShameController::class)->name('hall-of-fame-and-shame');
    Route::get('/history', HistoryController::class)->name('history');

    // Artwork and stamp art of the public pages, resized to WebP.
    Route::get('/art/{kind}/{width}/{name}.webp', ArtController::class)->whereNumber('width')->where('name', '(?:[0-9]{4}/)?[a-z0-9-]+')->name('art.show');
    Route::get('/stamps/{achievement:key}/{width}.webp', StampImageController::class)->whereNumber('width')->name('stamps.public');
});

Route::get('/privacy', PrivacyController::class)->name('privacy');

Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

// Achievement art framed for the stamp window, for the CMS (admins only).
Route::get('/_nimda/stamps/{achievement:key}.png', [StampArtController::class, 'show'])->name('stamps.show');

// Local test pages: 404 unless the app runs locally.
Route::get('/dev/curtain-teaser', CurtainTeaserController::class)->name('dev.curtain-teaser');

// Decoy: the real admin panel lives elsewhere, so /admin must point nowhere.
Route::any('/admin/{path?}', fn () => abort(404))->where('path', '.*');
