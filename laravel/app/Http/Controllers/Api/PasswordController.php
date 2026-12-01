<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\ForgotPasswordMail;

class PasswordController extends Controller
{
    /**
     * Check if username or email exists
     * If username is passed, get email from users table
     * Then get token from reset_password_tokens table
     */
    public function forgotPassword(Request $request)
    {
        Log::info('📥 Forgot Password API called', $request->all());
    
        $request->validate([
            'identifier' => 'required|string'
        ]);
    
        $identifier = trim($request->identifier);
    
        Log::info('🔍 Identifier received', ['identifier' => $identifier]);
    
        $user = User::where('email', $identifier)
                    ->orWhere('username', $identifier)
                    ->first();
    
        if (!$user) {
            Log::warning('❌ User not found', ['identifier' => $identifier]);
    
            return response()->json([
                'status' => false,
                'message' => 'Username or Email does not exist.'
            ], 404);
        }
    
        $email = $user->email;
    
        Log::info('👤 User found', ['email' => $email, 'user_id' => $user->id]);
    
        // 🔐 Generate token
        $token = Str::random(64);
    
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => $token,
                'created_at' => Carbon::now()
            ]
        );
    
        Log::info('🔑 Token generated', ['email' => $email]);
    
      //  $resetLink = url("/reset-password?token=$token");
         $resetLink=env('FRONTEND_URL')."/Resetpassword?token=$token";
    
        Log::info('🔗 Reset link created', ['link' => $resetLink]);

        
                                $to = $email;
                        $subject = "Plenty of Feet - Images Uploaded (Pending Approval)";

                        $message = "
                       <h2>Plenty of Feet</h2>

<p>Hello ".$user->name .",</p>

<p>You requested to reset your password.</p>

<p>
    <a href='" . $resetLink . "'
       style='padding:10px 20px; background:#000; color:#fff; text-decoration:none;'>
        Reset Password
    </a>
</p>

<p>This link will expire in 60 minutes.</p>

<p>If you did not request this, please ignore this email.</p>

<p>— Plenty of Feet Team</p>
                        ";

                        $headers = "MIME-Version: 1.0" . "\r\n";
                        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                        $headers .= "From: Plenty of Feet <support@plentyoffeet.com>" . "\r\n";

                        if (mail($to, $subject, $message, $headers)) {
                            Log::info('📧 Mail sent to user', ['email' =>$email]);
                        } else {
                            Log::warning('⚠️ Mail not sent (no images or email)');
                        }
    
        // 📩 SEND MAIL
        // try {
        //     Mail::to($email)->send(
        //         new ForgotPasswordMail($user, $resetLink)
        //     );
    
        //     Log::info('📧 Forgot password mail sent', ['email' => $email]);
    
        // } catch (\Exception $e) {
        //     Log::error('❌ Mail failed', ['error' => $e->getMessage()]);
        // }
    
        return response()->json([
            'status' => true,
            'message' => 'Password reset link sent to your email.'
        ]);
    }
    /**
     * Update password
     */
    public function resetPassword(Request $request)
    {
       
        $request->validate([
            'token' => 'required|string',
            'password' => 'required|min:6',
            'password_confirmation' => 'required|same:password'
        ]);
    
        // token se row nikaalo
        $resetRow = DB::table('password_reset_tokens')
            ->where('token', $request->token)
            ->first();
    
        if (!$resetRow) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid or expired reset token.'
            ], 404);
        }
    
        // token row se email lo
        $email = $resetRow->email;
    
        // users table me email match karo
        $user = User::where('email', $email)->first();
    
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found.'
            ], 404);
        }
    
        // password update
        $user->password = Hash::make($request->password);
        $user->save();
    
        // used token delete
        DB::table('password_reset_tokens')
            ->where('token', $request->token)
            ->delete();
    
        return response()->json([
            'status' => true,
            'message' => 'Password updated successfully.'
        ]);
    }
}