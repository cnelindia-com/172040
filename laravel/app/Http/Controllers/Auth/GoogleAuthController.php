<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        $params = [
            'client_id'     => env('GOOGLE_CLIENT_ID'),
            'redirect_uri'  => env('GOOGLE_REDIRECT_URI'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'access_type'   => 'offline',
            'prompt'        => 'select_account',
        ];

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    }

    public function callback(Request $request)
    {
        if (!$request->has('code')) {
            die('Google login failed');
        }

        // 1️⃣ Exchange code for access token
        $token = $this->getAccessToken($request->code);

        if (!isset($token['access_token'])) {
            die('Token exchange failed');
        }

        // 2️⃣ Get user info
        $googleUser = $this->getUserInfo($token['access_token']);

        if (!isset($googleUser['email'])) {
            die('Failed to fetch Google user');
        }

        // 3️⃣ Find or create user
        // Google does not return a username. Leave it null so the site can
        // ask the user to choose one. Empty string '' collides on the unique
        // users_username_unique index after the first Google signup.
        $user = User::where('email', $googleUser['email'])->first();

        if (!$user) {
            $user = User::create([
                'email' => $googleUser['email'],
                'name' => $googleUser['name'] ?? '',
                'username' => null,
                'password' => bcrypt(str()->random(16)),
            ]);
        }

        Auth::login($user);

    //    die('/dashboard');

      $token = $user->createToken('google-login')->plainTextToken;

      return redirect('https://plentyoffeet.com/?google_login='. $token );

    // return response()->json([
    //     'success' => true,
    //     'message' => 'Login successful',
    //     'access_token' => $token['access_token'],
    //     'token_type' => $token['token_type'] ?? 'Bearer',
    //     'expires_in' => $token['expires_in'] ?? 3600,
    //     'user' => [
    //         'id' => $user->id,
    //         'name' => $user->name,
    //         'email' => $user->email,
    //     ]
    // ]);
    
    }

    private function getAccessToken($code)
    {
        $ch = curl_init('https://oauth2.googleapis.com/token');

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $code,
                'client_id' => env('GOOGLE_CLIENT_ID'),
                'client_secret' => env('GOOGLE_CLIENT_SECRET'),
                'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
                'grant_type' => 'authorization_code',
            ]),
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true);
    }

    private function getUserInfo($accessToken)
    {
        $ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');

        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
            ],
            CURLOPT_RETURNTRANSFER => true,
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true);
    }
}
