<?php

use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BeitragsgruppeController;
use App\Http\Controllers\BestellungController;
use App\Http\Controllers\EigenschaftController;
use App\Http\Controllers\EigenschaftgruppeController;
use App\Http\Controllers\MitgliedController;
use App\Http\Controllers\PrunksitzungController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarenkorbController;
use App\Http\Controllers\ZusatzfeldController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => view('home'))->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/account/password', [AccountPasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [AccountPasswordController::class, 'update'])->name('account.password.update');

    Route::middleware('can:mitglieder-sehen')->group(function () {
        Route::get('mitglieder/export', [MitgliedController::class, 'export'])->name('mitglieder.export');
        Route::resource('mitglieder', MitgliedController::class)->only('index')->parameters(['mitglieder' => 'mitglied']);
    });
    Route::middleware('can:mitglieder-bearbeiten')->group(function () {
        Route::resource('mitglieder', MitgliedController::class)->except(['index', 'show'])->parameters(['mitglieder' => 'mitglied']);
    });

    Route::prefix('veranstaltungen')->group(function () {
        Route::resource('prunksitzungen', PrunksitzungController::class)->parameters(['prunksitzungen' => 'prunksitzung']);
        Route::get('prunksitzungen/{prunksitzung}/platzetiketten', [PrunksitzungController::class, 'etiketten'])->name('prunksitzungen.etiketten');
        Route::get('prunksitzungen/{prunksitzung}/tischetiketten', [PrunksitzungController::class, 'tischetiketten'])->name('prunksitzungen.tischetiketten');
        Route::get('prunksitzungen/{prunksitzung}/saalplan', [PrunksitzungController::class, 'saalplan'])->name('prunksitzungen.saalplan');
        Route::get('prunksitzungen/{prunksitzung}/logo', [PrunksitzungController::class, 'logo'])->name('prunksitzungen.logo');
        Route::post('prunksitzungen/{prunksitzung}/stuhlplan', [PrunksitzungController::class, 'importStuhlplan'])->name('prunksitzungen.stuhlplan.import');
        Route::post('prunksitzungen/{prunksitzung}/stuhlplan/status', [PrunksitzungController::class, 'updateStatus'])->name('prunksitzungen.stuhlplan.status');
        Route::delete('prunksitzungen/{prunksitzung}/stuhlplan', [PrunksitzungController::class, 'destroyStuhlplan'])->name('prunksitzungen.stuhlplan.destroy');
    });

    Route::get('bestellungen', [BestellungController::class, 'index'])->name('bestellungen.index');
    Route::get('bestellungen/mitglieder', [BestellungController::class, 'mitgliederliste'])->name('bestellungen.mitgliederliste');
    Route::middleware('can:bestellungen-verwalten')->prefix('bestellungen/{bestellung}')->name('bestellungen.')->group(function () {
        Route::post('bezahlt', [BestellungController::class, 'bezahlt'])->name('bezahlt');
        Route::post('gedruckt', [BestellungController::class, 'gedruckt'])->name('gedruckt');
        Route::get('mitglieder', [BestellungController::class, 'mitglieder'])->name('mitglieder');
        Route::post('mitglieder', [BestellungController::class, 'mitgliedHinzufuegen'])->name('mitglieder.store');
        Route::delete('mitglieder/{mitglied}', [BestellungController::class, 'mitgliedEntfernen'])->whereNumber('mitglied')->name('mitglieder.destroy');
    });
    Route::post('bestellungen/{bestellung}/stornieren', [BestellungController::class, 'stornieren'])->middleware('can:stornieren')->name('bestellungen.stornieren');
    Route::get('warenkorb', [WarenkorbController::class, 'index'])->name('warenkorb.index');
    Route::delete('warenkorb/positionen/{prunksitzung}', [WarenkorbController::class, 'positionEntfernen'])->name('warenkorb.position.destroy');
    Route::post('warenkorb/checkout', [WarenkorbController::class, 'checkout'])->name('warenkorb.checkout');

    Route::middleware('can:administer')->prefix('verwaltung')->name('verwaltung.')->group(function () {
        Route::post('users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password.reset');
        Route::post('users/{user}/flag', [UserController::class, 'toggleFlag'])->name('users.flag');
        Route::resource('users', UserController::class)->except('show');
        Route::resource('roles', RoleController::class)->except('show');
        Route::resource('beitragsgruppen', BeitragsgruppeController::class)->except('show')->parameters(['beitragsgruppen' => 'beitragsgruppe']);
        Route::resource('eigenschaftgruppen', EigenschaftgruppeController::class)->except('show')->parameters(['eigenschaftgruppen' => 'eigenschaftgruppe']);
        Route::resource('eigenschaften', EigenschaftController::class)->except(['index', 'show'])->parameters(['eigenschaften' => 'eigenschaft']);
        Route::resource('zusatzfelder', ZusatzfeldController::class)->except('show')->parameters(['zusatzfelder' => 'zusatzfeld']);
    });
});
