<?php

namespace App\Http\Controllers;

use Google\Client;
use Google\Service\Gmail;
use Illuminate\Http\Request;

class GoogleMailController extends Controller
{
    /**
     * Create Google OAuth client.
     */
    private function getGoogleClient(): Client
    {
        $client = new Client();

        $client->setClientId(config('services.google.client_id'));

        $client->setClientSecret(config('services.google.client_secret'));

        $client->setRedirectUri(config('services.google.mail_redirect'));

        $client->setScopes([
            Gmail::GMAIL_SEND
        ]);

        // Request permission to send emails.
        $client->setAccessType('offline');

        // Request refresh token.
        $client->setPrompt('consent');

        return $client;
    }

    /**
     * Redirect to Google authorization page.
     */
    public function redirectToGoogle()
    {
        $client = $this->getGoogleClient();

        return redirect()->away($client->createAuthUrl());
    }

    /**
     * Handle Google's OAuth callback.
     */
    public function handleGoogleCallback(Request $request)
    {
        if ($request->has('error')) {
            return response()->json([
                'success' => false,
                'message' => 'Google authorization was cancelled.',
                'error' => $request->query('error')
            ], 400);
        }

        if (!$request->has('code')) {
            return response()->json([
                'success' => false,
                'message' => 'Authorization code not received.'
            ], 400);
        }

        $client = $this->getGoogleClient();

        $token = $client->fetchAccessTokenWithAuthCode(
            $request->query('code')
        );

        if (isset($token['error'])) {
            return response()->json([
                'success' => false,
                'message' => 'Google authentication failed.',
                'error' => $token['error_description'] ?? $token['error']
            ], 400);
        }

        if (empty($token['refresh_token'])) {
            return response()->json([
                'success' => false,
                'message' => 'Refresh token was not returned. Revoke previous access and authorize again.'
            ], 400);
        }

        $refreshToken = $token['refresh_token'];

        // Display the token once so you can save it in .env.
        return response(
            '<h2>Google OAuth Connected Successfully!</h2>' .
            '<p>Copy this refresh token into your local .env file.</p>' .
            '<textarea rows="5" cols="100" readonly>' .
            e($refreshToken) .
            '</textarea>' .
            '<p><strong>Keep this token private. Do not share it or commit it to GitHub.</strong></p>'
        );
    }
}