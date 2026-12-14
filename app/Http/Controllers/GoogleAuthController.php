<?php 
// app/Http/Controllers/GoogleAuthController.php
namespace App\Http\Controllers;

use Google\Client;
use Google\Service\Drive;
use Illuminate\Http\Request;

class GoogleAuthController extends Controller
{
    protected function client(): Client
    {
        $c = new Client();
        $c->setClientId(config('services.google_drive.client_id'));
        $c->setClientSecret(config('services.google_drive.client_secret'));
        $c->setRedirectUri(config('services.google_drive.redirect_uri'));
        $c->setScopes([Drive::DRIVE]);
        $c->setAccessType('offline');
        $c->setPrompt('consent');
        return $c;
    }

    public function connect()
    {
        return redirect($this->client()->createAuthUrl());
    }

    public function callback(Request $request)
    {
        $token = $this->client()->fetchAccessTokenWithAuthCode($request->get('code'));

        // Tampilkan sekali, salin ke .env, lalu hapus route ini
        return response()->json([
            'refresh_token' => $token['refresh_token'] ?? 'TIDAK ADA: cabut akses app di myaccount.google.com/permissions lalu ulangi',
        ]);
    }
}