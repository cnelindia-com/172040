<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IpAddressLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Models\AuditLog;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\Image;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Sanctum\PersonalAccessToken;




class AuthController extends Controller
{
    // Register new user
    private function getRealClientIp(): string
    {
        $keys = [
            'HTTP_CF_CONNECTING_IP',           // Cloudflare (highest priority)
            'HTTP_X_REAL_IP',                  // Nginx / some proxies
            'HTTP_X_FORWARDED_FOR',            // Common proxy header
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR'                      // last resort
        ];

        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $value = $_SERVER[$key];

                // Handle comma-separated proxy chains → take first IP
                if (strpos($value, ',') !== false) {
                    $ips = explode(',', $value);
                    $ip  = trim($ips[0]);
                } else {
                    $ip = trim($value);
                }

                // Validate IP (exclude private/reserved ranges)
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }

        return 'unknown';
    }

    private function userFromGoogleLoginToken(?string $plainTextToken): ?User
    {
        if (!$plainTextToken) {
            return null;
        }

        $accessToken = PersonalAccessToken::findToken($plainTextToken);

        if (!$accessToken || $accessToken->name !== 'google-login') {
            return null;
        }

        $user = $accessToken->tokenable;

        return $user instanceof User ? $user : null;
    }

    public function register(Request $request)
    {
        // Get real client IP using the internal method
        $clientIp = $this->getRealClientIp();

        // Optional: log detailed info for debugging (remove in production)
        \Log::info('Registration IP detection', [
            'detected_ip'         => $clientIp,
            'remote_addr'         => $_SERVER['REMOTE_ADDR']           ?? 'not set',
            'cf_connecting_ip'    => $_SERVER['HTTP_CF_CONNECTING_IP'] ?? 'not set',
            'x_forwarded_for'     => $_SERVER['HTTP_X_FORWARDED_FOR']  ?? 'not set',
            'user_agent'          => $_SERVER['HTTP_USER_AGENT']       ?? 'not set',
        ]);

        $request->validate([
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z0-9._]+$/'
            ],
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'dob'      => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:' . Carbon::now()->subYears(18)->format('Y-m-d'),
            ],
            'confirm'  => 'required|accepted',
            
        ], [
            'username.regex'      => 'Username cannot contain spaces. Only letters, numbers, dot (.) and underscore (_) are allowed.',
            'email.unique'        => 'This email is already registered.',
            'dob.before_or_equal' => 'You must be at least 18 years old to register.',
            'confirm.required'    => 'You must confirm that you are at least 18 years old and agree to the terms.',
            'confirm.accepted'    => 'You must confirm that you are at least 18 years old and agree to the terms.',
        ]);

        // Check if username or email already exists
        $existingUser = User::where('username', $request->username)
                            ->orWhere('email', $request->email)
                            ->first();

        if ($existingUser) {
            if ($request->filled('unknown_token')) {
                Image::where('unknown_token', $request->unknown_token)
                    ->update([
                        'user_id'       => $existingUser->id,
                        'unknown_token' => null
                    ]);
            }

            // Log IP for existing user attempt
            IpAddressLog::create([
                'user_id'      => $existingUser->id,
                'ip_addresses' => $clientIp,
                'date'         => now()->toDateString(),
                'action'       => 'register_attempt_existing',
            ]);

            return response()->json([
                'status'  => true,
                'message' => 'User already exists.',
                'user' => [
                    'id'       => $existingUser->id,
                    'username' => $existingUser->username,
                    'name'     => $existingUser->name,
                    'email'    => $existingUser->email,
                ],
            ], 200);
        }

        $user = User::create([
            'username' => $request->username,
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'dob'      => $request->dob,
        ]);

        // ======= CHANGE 1: Register pe IP save  =======
        $user->last_ip_address = $clientIp;
        $user->save();
        // ===================================================

        // Log successful registration
        IpAddressLog::create([
            'user_id'      => $user->id,
            'ip_addresses' => $clientIp,
            'date'         => now()->toDateString(),
            'action'       => 'register_success',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        if ($request->filled('unknown_token')) {
            Image::where('unknown_token', $request->unknown_token)
                ->update([
                    'user_id'       => $user->id,
                    'unknown_token' => null
                ]);
        }

        return response()->json([
            'status'  => true,
            'message' => 'User registered successfully.',
            'token'   => $token,
            'user' => [
                'id'       => $user->id,
                'username' => $user->username,
                'name'     => $user->name,
                'email'    => $user->email,
                'dob'      => $user->dob,
            ],
        ], 201);
    }

     // Login user
    public function googlelogin(Request $request)
    {
        $request->validate([
            'google_login' => 'required|string',
            'username'     => 'nullable|string|min:3|max:20',
            'dob'          => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:' . Carbon::now()->subYears(18)->format('Y-m-d'),
            ],
        ],);
    
        $user = $this->userFromGoogleLoginToken($request->google_login);
    
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }
    
        if (!$user->username && !$request->filled('username')) {
            return response()->json([
                'status' => false,
                'message' => 'Username is required'
            ], 422);
        }

        if (!$user->dob && !$request->filled('dob')) {
            return response()->json([
                'status' => false,
                'message' => 'Date of birth is required'
            ], 422);
        }

        if ($request->filled('username')) {
    
            // Remove spaces automatically
            $cleanUsername = preg_replace('/\s+/', '', $request->username);
    
        
            $exists = User::where('username', $cleanUsername)
                ->where('id', '!=', $user->id)
                ->exists();
    
            if ($exists) {
                return response()->json([
                    'status' => false,
                    'message' => 'Username already exists'
                ], 422);
            }
    
            // Update username
            $user->username = $cleanUsername;
        }

        if ($request->filled('dob')) {
            $user->dob = $request->dob;
        }

        $user->save();
    
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;

        // ======= CHANGE 2: Google login pe last_login_at + IP save  =======
        $user->last_login_at   = now();
        $user->last_ip_address = $this->getRealClientIp();
        $user->save();
        // =======================================================================
    
        if ($request->filled('unknown_token')) {
            Image::where('unknown_token', $request->unknown_token)
                ->whereNull('user_id')
                ->update([
                    'user_id' => $user->id,
                    'unknown_token' => null
                ]);
        }
    
        $profileImageUrl = $user->profile_image
            ? url('uploads/profile-images/' . $user->profile_image)
            : null;


        $clientIp = $this->getRealClientIp();
            IpAddressLog::create([
            'user_id'      => $user->id,
            'ip_addresses' => $clientIp,
            'date'         => now()->toDateString(),
            'action'       => 'google_login',
        ]);


    
        return response()->json([
            'status' => true,
            'message' => 'Login successful',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id'            => $user->id,
                'username'      => $user->username, 
                'email'         => $user->email,
                'profile_image' => $profileImageUrl,
                'type'          => $user->type
            ]
        ], 200);
    }

     public function checkGoogleUsername(Request $request)
    {
        $request->validate([
            'google_login' => 'required|string'
        ]);

        $user = $this->userFromGoogleLoginToken($request->google_login);

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid Google token'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'username_exists' => !empty($user->username) ? true : false,
            'dob_exists' => !empty($user->dob) ? true : false
        ], 200);
    }
     

    // Login user
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'nullable|email',
            'username' => 'nullable|string',
            'password' => 'required|string',
        ]);

        if (! $request->filled('email') && ! $request->filled('username')) {
            return response()->json([
                'status'  => false,
                'message' => 'Email or username is required'
            ], 422);
        }

        $identifier = $request->email ?: $request->username;
        $key = Str::lower($identifier) . '|' . $request->ip();

        


        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'status'  => false,
                'message' => 'Too many login attempts. Try again after 1 minute.'
            ], 429);
        }

        $user = User::where(function ($query) use ($request) {

            if ($request->filled('email')) {
                $query->where('email', $request->email);
            }

            if ($request->filled('username')) {
                $query->orWhere('username', $request->username);
            }

        })->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {

            RateLimiter::hit($key, 60);

            return response()->json([
                'status'  => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        RateLimiter::clear($key);

        $user->tokens()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        // ======= CHANGE 3: Login pe last_login_at + IP save  =======
        $user->last_login_at   = now();
        $user->last_ip_address = $this->getRealClientIp();
        $user->save();
        // ================================================================

        $profileImageUrl = $user->profile_image
            ? url('uploads/profile-images/' . $user->profile_image)
            : null;

        if ($request->filled('unknown_token')) {
            Image::where('unknown_token', $request->unknown_token)
                ->whereNull('user_id')
                ->update([
                    'user_id' => $user->id,
                    'unknown_token' => null
                ]);
        }

        $clientIp = $this->getRealClientIp();
                IpAddressLog::create([
                'user_id'      => $user->id,
                'ip_addresses' => $clientIp,
                'date'         => now()->toDateString(),
                'action'       => 'login',
            ]);

            $clientIp = $this->getRealClientIp();
                IpAddressLog::create([
                'user_id'      => $user->id,
                'ip_addresses' => $clientIp,
                'date'         => now()->toDateString(),
                'action'       => 'google_login',
            ]);

        return response()->json([
            'status'       => true,
            'message'      => 'Login successful',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user' => [
                'id'            => $user->id,
                'username'      => $user->username,
                'name'          => $user->name,
                'email'         => $user->email,
                'profile_image' => $profileImageUrl,
                'type'          => $user->type
            ]
        ], 200);
    }


    // Logout user
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        


        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();

        $profileImageUrl = null;
        if ($user->profile_image) {
            $profileImageUrl = url('uploads/profile-images/' . $user->profile_image);
        }

        return response()->json([
            'status' => true,
            'data'   => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'profile_image' => $profileImageUrl,
                'profile_image_name' => $user->profile_image,
                'created_at' => $user->created_at->toDateTimeString(),
            ]
        ]);
    }

    public function users()
    {
        $users = User::select(
            'id',
            'name',
            'email',
            'profile_image',
            'created_at'
        )
        ->latest('created_at')
        ->paginate(10);
    
        $users->getCollection()->transform(function ($user) {
            if ($user->profile_image) {
                $user->profile_image_url = url('uploads/profile-images/' . $user->profile_image);
            } else {
                $user->profile_image_url = null;
            }
    
            $ipLogs = DB::table('ip_address_log')
                ->where('user_id', $user->id)
                ->select('id', 'ip_addresses', 'date', 'action', 'created_at', 'updated_at')
                ->orderBy('date', 'desc')
                ->orderBy('id', 'desc')
                ->get();
    
            $user->ip_logs = $ipLogs->toArray();
    
            return $user;
        });
    
        return response()->json([
            'status' => true,
            'data'   => $users
        ]);
    }

    public function userDetails($id)
    {
        $user = User::findOrFail($id);
    
        $profileImageUrl = null;
        if ($user->profile_image) {
            $profileImageUrl = url('uploads/profile-images/' . $user->profile_image);
        }
    
        $ipLogs = IpAddressLog::where('user_id', $id)
                    ->orderBy('created_at', 'desc')
                    ->get(['ip_address', 'created_at']);
    
        return response()->json([
            'status'  => true,
            'data'    => [
                'id'                 => $user->id,
                'name'               => $user->name,
                'email'              => $user->email,
                'profile_image'      => $profileImageUrl,
                'profile_image_name' => $user->profile_image,
                'created_at'         => $user->created_at->toDateTimeString(),
                'ip_logs'            => $ipLogs,
            ]
        ]);
    }

    public function uploadProfileImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profile_image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        try {
            $uploadPath = public_path('uploads/profile-images');
            if (!file_exists($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            if ($user->profile_image && file_exists(public_path('uploads/profile-images/' . $user->profile_image))) {
                unlink(public_path('uploads/profile-images/' . $user->profile_image));
            }

            $fileName = 'profile_' . $user->id . '_' . time() . '.' . $request->file('profile_image')->getClientOriginalExtension();
            $request->file('profile_image')->move($uploadPath, $fileName);

            $user->profile_image = $fileName;
            $user->save();

            $imageUrl = url('uploads/profile-images/' . $fileName);

             $clientIp = $this->getRealClientIp();
               IpAddressLog::create([
            'user_id'      => $user->id,
            'ip_addresses' => $clientIp,
            'date'         => now()->toDateString(),
            'action'       => 'upload_profile_image',
        ]);


            return response()->json([
                'status' => true,
                'message' => 'Profile image uploaded successfully',
                'data' => [
                    'image_url' => $imageUrl,
                    'image_name' => $fileName
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to upload image: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getProfileImage(Request $request)
    {
        $user = $request->user();

        if ($user->profile_image) {
            $imageUrl = url('uploads/profile-images/' . $user->profile_image);
            $filePath = public_path('uploads/profile-images/' . $user->profile_image);
            $fileExists = file_exists($filePath);
            
            return response()->json([
                'status' => true,
                'data' => [
                    'image_url'  => $imageUrl,
                    'image_name' => $user->profile_image,
                    'file_exists' => $fileExists,
                    'updated_at' => $user->updated_at->toDateTimeString()
                ]
            ]);
        }

        return response()->json([
            'status' => false,
            'message' => 'No profile image found',
            'data' => null
        ], 200);
    }

    public function deleteProfileImage(Request $request)
    {
        $user = $request->user();

        try {
            if ($user->profile_image) {
                $filePath = public_path('uploads/profile-images/' . $user->profile_image);
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                $user->profile_image = null;
                $user->save();
            }

            return response()->json([
                'status' => true,
                'message' => 'Profile image deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to delete image: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name'          => 'sometimes|string|max:255',
            'email'         => 'sometimes|email|unique:users,email,' . $user->id,
            'profile_image' => 'sometimes|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $updated = false;
            
            if ($request->has('name')) {
                $user->name = $request->name;
                $updated = true;
            }
            
            if ($request->has('email')) {
                $user->email = $request->email;
                $updated = true;
            }

            if ($request->hasFile('profile_image')) {
                $uploadPath = public_path('uploads/profile-images');
                if (!file_exists($uploadPath)) {
                    mkdir($uploadPath, 0755, true);
                }

                if ($user->profile_image && file_exists(public_path('uploads/profile-images/' . $user->profile_image))) {
                    unlink(public_path('uploads/profile-images/' . $user->profile_image));
                }

                $fileName = 'profile_' . $user->id . '_' . time() . '.' . $request->file('profile_image')->getClientOriginalExtension();
                $request->file('profile_image')->move($uploadPath, $fileName);
                $user->profile_image = $fileName;
                $updated = true;
            }

            if ($updated) {
                $user->save();
            }

            $profileImageUrl = null;
            if ($user->profile_image) {
                $profileImageUrl = url('uploads/profile-images/' . $user->profile_image);
            }

            return response()->json([
                'status' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'user' => [
                        'id'                 => $user->id,
                        'name'               => $user->name,
                        'email'              => $user->email,
                        'profile_image'      => $profileImageUrl,
                        'profile_image_name' => $user->profile_image
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Failed to update profile: ' . $e->getMessage()
            ], 500);
        }
    }

    public function googleRedirect()
    {
        dd(
            base_path(),
            file_exists(base_path('vendor/autoload.php')),
            file_exists(base_path('vendor/laravel/socialite/src/Facades/Socialite.php'))
        );
        die();
        try {
            $url = Socialite::driver('google')
                ->stateless()
                ->redirect()
                ->getTargetUrl();
    
            return response()->json([
                'status' => true,
                'url' => $url
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Google redirect failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function googleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')
                ->stateless()
                ->user();

            $user = User::where('email', $googleUser->getEmail())->first();

            if (!$user) {
                $user = User::create([
                    'name'       => $googleUser->getName(),
                    'email'      => $googleUser->getEmail(),
                    'password'   => Hash::make(Str::random(32)),
                ]);
            }

            if ($user->login_type === 1 && $request->has('password')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Please login using Google'
                ], 403);
            }

            $user->tokens()->delete();
            $token = $user->createToken('google-login')->plainTextToken;

            if ($request->unknown_token) {
                Image::where('unknown_token', $request->unknown_token)
                    ->update(['user_id' => $user->id]);
            }

            return response()->json([
                'status' => true,
                'message' => 'Google login successful',
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => [
                    'id'         => $user->id,
                    'name'       => $user->name,
                    'email'      => $user->email,
                    'login_type' => $user->login_type
                ]
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Google authentication failed',
                'error' => $e->getMessage()
            ], 401);
        }
    }
}
