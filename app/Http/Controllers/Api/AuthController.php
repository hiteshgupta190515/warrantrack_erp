<?php
// app/Http/Controllers/Api/AuthController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // POST /api/register
    
    public function register(Request $request)
    {
        // Manual validation so we can customize the JSON error format
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                "code"=> 405,
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 405);
        }

        // Create the user
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);
        
        Mail::raw(
                "Hello {$user->name},\n\n"
                . "Welcome to WarranTrack! 🎉\n\n"
                . "Your account has been created successfully.\n\n"
                . "You can now add your appliances, track warranty expiry dates, and receive timely reminders so you never miss a renewal.\n\n"
                . "If you did not register for this account, please contact our support team immediately.\n\n"
                . "Regards,\n"
                . "WarranTrack Team",
                function ($message) use ($user) {
                    $message->to($user->email)
                            ->subject('Welcome to WarranTrack');
                }
            );



        // Issue token
        $token = $user->createToken('mobile_token')->plainTextToken;

        return response()->json([
            "code"=> 200,
            "status"=> "success",
            "message"=> "Registration successful",
            'user'   => $user,
            'token'  => $token,
        ], 200);
    }


    // POST /api/login
    public function login(Request $request)
    {
        // Manual validation for custom error format
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                 "code"=> 405,
                'status'  => 'error',
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 405);
        }

        // Attempt to find the user and check password
        $user = User::where('email', $request->email)->first();
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                 "code"=> 405,
                'status'  => 'error',
                'message' => 'Invalid credentials',
            ], 405);
        }

        // Issue token
        $token = $user->createToken('mobile_token')->plainTextToken;

        return response()->json([
            "code"=> 200,
            "status"=> "success",
            "message"=> "Login successful",
            'user'   => $user,
            'token'  => $token,
        ]);
    }

    // POST /api/logout
    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json([
            "code" => 200,
    "message"=> "Logged out successfully" ]);
    }


        public function forgotPassword(Request $request)
        {
             $validator = Validator::make($request->all(), [
                'email' => 'required|email',
            ], [
                'email.required' => 'Email address is required.',
                'email.email'    => 'Please enter a valid email address.',
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'code' => 422,
                    'message' => $validator->errors()->first(),
                ], 422);
            }
        
             $user = User::where('email', $request->email)->first();
        
            if (!$user) {
                return response()->json([
                    'code' => 404,
                    'message' => 'This email address is not registered with us.',
                ], 404);
            }
        
             $newPassword = Str::random(10);
        
             $user->password = Hash::make($newPassword);
            $user->save();
        
             Mail::raw(
                "Hello {$user->name},\n\n"
                . "Your password has been reset successfully.\n\n"
                . "Your new login password is:\n\n"
                . "{$newPassword}\n\n"
                . "Please login using this password and change it after login for security.\n\n"
                . "Regards,\n"
                . "WarranTrack Team",
                function ($message) use ($user) {
                    $message->to($user->email)
                            ->subject('Your New WarranTrack Password');
                }
            );
        
            return response()->json([
                'code' => 200,
                'message' => 'A new password has been sent to your registered email address.',
            ]);
        }

     
}
