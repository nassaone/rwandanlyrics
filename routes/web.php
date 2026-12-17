<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\AlbumController as AdminAlbumController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ArtistController as AdminArtistController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ClaimController;
use App\Http\Controllers\Admin\GenreController as AdminGenreController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\LyricRequestController as AdminLyricRequestController;
use App\Http\Controllers\Admin\LanguageController as AdminLanguageController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SongController as AdminSongController;
use App\Http\Controllers\Admin\SubmissionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdsTxtController;
use App\Http\Controllers\AlbumController;
use App\Http\Controllers\ArtistController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\LyricRequestController;
use App\Http\Controllers\ProController;
use App\Http\Controllers\ProDashboardController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SocialCardController;
use App\Http\Controllers\SongController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ResolveRedirects;
use Illuminate\Support\Facades\Route;

Route::middleware(ResolveRedirects::class)->group(function () {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/songs', [SongController::class, 'index'])->name('songs.index');
    Route::get('/songs/{slug}', [SongController::class, 'show'])->name('songs.show');
    Route::get('/songs/{slug}/karaoke', [\App\Http\Controllers\KaraokeController::class, 'show'])->name('songs.karaoke');

    Route::get('/artists', [ArtistController::class, 'index'])->name('artists.index');
    Route::get('/artists/{slug}', [ArtistController::class, 'show'])->name('artists.show');

    Route::get('/albums', [AlbumController::class, 'index'])->name('albums.index');
    Route::get('/albums/{slug}', [AlbumController::class, 'show'])->name('albums.show');

    Route::get('/genres', [GenreController::class, 'index'])->name('genres.index');
    Route::get('/genres/{slug}', [GenreController::class, 'show'])->name('genres.show');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1,login');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1,register');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1,password')->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1,password')->name('password.store');
});

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('/account', [AccountController::class, 'updateProfile'])->name('account.update');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');

});

Route::middleware(['auth', EnsureUserIsActive::class, EnsureRole::class.':editor'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminController::class)->name('dashboard');
        Route::post('songs/bulk', [AdminSongController::class, 'bulk'])->name('songs.bulk');
        Route::resource('songs', AdminSongController::class)->except('show');
        Route::get('songs/{id}/sync', [\App\Http\Controllers\Admin\SongSyncController::class, 'edit'])->whereNumber('id')->name('songs.sync');
        Route::post('songs/{id}/sync', [\App\Http\Controllers\Admin\SongSyncController::class, 'update'])->whereNumber('id')->name('songs.sync.save');
        Route::get('songs/sync/{slug}', [\App\Http\Controllers\Admin\SongSyncController::class, 'bySlug'])->where('slug', '[A-Za-z0-9-]+')->name('songs.sync.slug');
        Route::post('artists/bulk', [AdminArtistController::class, 'bulk'])->name('artists.bulk');
        Route::resource('artists', AdminArtistController::class)->except('show');
        Route::post('artists/{artist}/merge', [AdminArtistController::class, 'merge'])->name('artists.merge');
        Route::resource('albums', AdminAlbumController::class)->except('show');
        Route::post('genres/merge', [AdminGenreController::class, 'merge'])->name('genres.merge');
        Route::resource('genres', AdminGenreController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
        Route::resource('languages', AdminLanguageController::class)->only(['index', 'store', 'edit', 'update', 'destroy']);
        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
        Route::resource('redirects', RedirectController::class)->only(['index', 'store', 'destroy']);

        Route::middleware(EnsureRole::class.':admin')->group(function () {
            Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::get('users/{user}', [UserController::class, 'edit'])->name('users.edit');
            Route::patch('users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
            Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
            Route::post('users/{user}/unsuspend', [UserController::class, 'unsuspend'])->name('users.unsuspend');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        });
    });

// Unknown URLs: send known old URLs to their new home, otherwise show the 404 page.
Route::fallback(fn () => abort(404))->middleware(ResolveRedirects::class);

Route::get('/search', SearchController::class)
    ->middleware('throttle:60,1')
    ->name('search');
Route::get('/search/suggest', [SearchController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');
Route::get('/social/songs/{slug}.png', [SocialCardController::class, 'song'])->where('slug', '[A-Za-z0-9_\-]+')->middleware('throttle:120,1')->name('social.song');

Route::middleware(['auth', EnsureUserIsActive::class, EnsureRole::class.':contributor'])
    ->prefix('contribute')->name('contribute.')->group(function () {
        Route::get('/', [ContributionController::class, 'index'])->name('index');
        Route::get('/new', [ContributionController::class, 'create'])->name('create');
        Route::post('/', [ContributionController::class, 'store'])->middleware('throttle:20,60,submit')->name('store');
        Route::get('/{submission}', [ContributionController::class, 'show'])->name('show');
    });

Route::middleware(['auth', EnsureUserIsActive::class, EnsureRole::class.':editor'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::get('submissions/{submission}', [SubmissionController::class, 'show'])->name('submissions.show');
        Route::post('submissions/{submission}/approve', [SubmissionController::class, 'approve'])->name('submissions.approve');
        Route::post('submissions/{submission}/reject', [SubmissionController::class, 'reject'])->name('submissions.reject');
    });

Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'index'])->name('seo.sitemap');
Route::get('/sitemaps/{type}-{page}.xml', [SeoController::class, 'show'])
    ->where(['type' => 'pages|songs|artists|albums|genres|news', 'page' => '[0-9]+'])
    ->name('seo.sitemap.show');

Route::get('/privacy', LegalPageController::class)->defaults('page', 'privacy')->name('legal.privacy');
Route::get('/copyright', LegalPageController::class)->defaults('page', 'copyright')->name('legal.copyright');
Route::get('/takedown', LegalPageController::class)->defaults('page', 'takedown')->name('legal.takedown');
Route::get('/report-lyrics-errors', LegalPageController::class)->defaults('page', 'corrections')->name('legal.corrections');

Route::middleware(['auth', EnsureUserIsActive::class, EnsureRole::class.':editor'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    });

// Site settings: super administrators only.
Route::middleware(['auth', EnsureUserIsActive::class, EnsureRole::class.':super_admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::get('settings/{group}', [SettingsController::class, 'show'])->name('settings.show');
        Route::put('settings/{group}', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('settings/storage/test', [SettingsController::class, 'testR2'])->name('settings.test-r2');
    });

Route::get('/ads.txt', AdsTxtController::class)->name('ads-txt');

// Bulk import from CSV: administrators.
Route::middleware(['auth', EnsureUserIsActive::class, EnsureRole::class.':admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('import', [ImportController::class, 'index'])->name('import.index');
        Route::get('import/template/{kind}', [ImportController::class, 'template'])->whereIn('kind', ['songs', 'artists', 'artist-descriptions'])->name('import.template');
        Route::post('import/preview', [ImportController::class, 'preview'])->name('import.preview');
        Route::post('import/commit', [ImportController::class, 'commit'])->name('import.commit');
    });

// Vocal Vibes Nation Pro: artists claim their profile.
Route::get('/pro', [ProController::class, 'index'])->name('pro.index');
Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/pro/claim', [ProController::class, 'claimForm'])->name('pro.claim');
    Route::post('/pro/claim', [ProController::class, 'claimStore'])->middleware('throttle:10,60,claim')->name('pro.claim.store');
});
Route::middleware(['auth', EnsureUserIsActive::class, EnsureRole::class.':admin'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('claims', [ClaimController::class, 'index'])->name('claims.index');
        Route::post('claims/{claim}/approve', [ClaimController::class, 'approve'])->name('claims.approve');
        Route::post('claims/{claim}/reject', [ClaimController::class, 'reject'])->name('claims.reject');
    });

// Pro dashboard: artists who own a profile.
Route::middleware(['auth', EnsureUserIsActive::class])->prefix('pro')->name('pro.')->group(function () {
    Route::get('dashboard', [ProDashboardController::class, 'index'])->name('dashboard');
    Route::get('artists/{artist}/edit', [ProDashboardController::class, 'edit'])->name('artist.edit');
    Route::put('artists/{artist}', [ProDashboardController::class, 'update'])->name('artist.update');
});

// Request a lyric.
Route::get('/request-lyric', [LyricRequestController::class, 'create'])->name('lyrics.request');
Route::get('/request-lyric/ready', [LyricRequestController::class, 'ready'])->middleware('throttle:60,1,lyric-ready')->name('lyrics.request.ready');
Route::post('/request-lyric', [LyricRequestController::class, 'storeNew'])->middleware('throttle:5,60,lyric-request-new')->name('lyrics.request.store');
Route::post('/songs/{slug}/request-lyrics', [LyricRequestController::class, 'store'])->middleware('throttle:20,60,lyric-request')->name('lyrics.request.song');

// Comments, song meanings and the chart.
Route::post('/songs/{slug}/comments', [\App\Http\Controllers\CommentController::class, 'store'])->middleware('throttle:5,10,song-comment')->name('comments.store');
Route::post('/comments/{comment}/report', [\App\Http\Controllers\CommentController::class, 'report'])->middleware('throttle:10,10,comment-report')->name('comments.report');
Route::post('/comments/{comment}/reply', [\App\Http\Controllers\CommentController::class, 'reply'])->middleware(['auth', 'throttle:30,10,comment-reply'])->name('comments.reply');
Route::post('/comments/{comment}/pin', [\App\Http\Controllers\CommentController::class, 'pin'])->middleware(['auth', 'throttle:30,10,comment-pin'])->name('comments.pin');
Route::post('/songs/{slug}/meaning', [\App\Http\Controllers\MeaningController::class, 'store'])->middleware(['auth', 'throttle:5,60,song-meaning'])->name('meanings.store');
Route::get('/charts', [\App\Http\Controllers\ChartController::class, 'index'])->name('charts.index');
Route::get('/lyrics/a-z/{letter?}', [\App\Http\Controllers\LyricsIndexController::class, 'show'])->where('letter', '[A-Za-z]|other')->name('lyrics.az');

// News.
Route::get('/news', [\App\Http\Controllers\NewsController::class, 'index'])->name('news.index');
Route::get('/news/feed.xml', [\App\Http\Controllers\NewsController::class, 'feed'])->name('news.feed');
Route::get('/news/{slug}', [\App\Http\Controllers\NewsController::class, 'show'])->where('slug', '[A-Za-z0-9-]+')->name('news.show');

// Saved songs (kept in the visitor's browser).
Route::get('/favorites', [\App\Http\Controllers\FavoritesController::class, 'index'])->name('favorites.index');
Route::get('/favorites/songs', [\App\Http\Controllers\FavoritesController::class, 'songs'])->middleware('throttle:60,1,favorites')->name('favorites.songs');
Route::middleware(['auth', EnsureUserIsActive::class, EnsureRole::class.':editor'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('lyric-requests', [AdminLyricRequestController::class, 'index'])->name('lyric-requests.index');
        Route::delete('lyric-requests/{lyricRequest}', [AdminLyricRequestController::class, 'destroy'])->name('lyric-requests.destroy');
        Route::get('comments', [\App\Http\Controllers\Admin\CommentController::class, 'index'])->name('comments.index');
        Route::post('comments/{comment}/approve', [\App\Http\Controllers\Admin\CommentController::class, 'approve'])->name('comments.approve');
        Route::delete('comments/{comment}', [\App\Http\Controllers\Admin\CommentController::class, 'destroy'])->name('comments.destroy');
        Route::get('meanings', [\App\Http\Controllers\Admin\MeaningController::class, 'index'])->name('meanings.index');
        Route::post('meanings/{meaning}/approve', [\App\Http\Controllers\Admin\MeaningController::class, 'approve'])->name('meanings.approve');
        Route::delete('meanings/{meaning}', [\App\Http\Controllers\Admin\MeaningController::class, 'destroy'])->name('meanings.destroy');
        Route::post('news/chart-recap', [\App\Http\Controllers\Admin\NewsController::class, 'chartRecap'])->name('news.chart-recap');
        Route::post('news/upload-image', [\App\Http\Controllers\Admin\NewsController::class, 'uploadImage'])->name('news.upload-image');
        Route::resource('news', \App\Http\Controllers\Admin\NewsController::class)->except('show');
    });
