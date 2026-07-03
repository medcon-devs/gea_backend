<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UserInterestsRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Models\UserInterest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Helpers\ApiResponse;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Http\Request;
use App\Helpers\EmailHelper;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Exceptions\JWTException;
use App\Services\NotificationService;

class UserController extends Controller
{
    private NotificationService $notifications;

    public function __construct(NotificationService $notifications)
    {
        $this->notifications = $notifications;
    }
    public function signup(RegisterRequest $request)
    {
        $validated = $request->validated();
        Log::info('Validated signup:', $validated);

        // Validate interests separately
        $interestValidator = app(UserInterestsRequest::class);
        $interests = $interestValidator->validated();

        // Hash password
        $validated['password'] = Hash::make($validated['password']);

        // Generate a verification token
        $validated['verification_token'] = Str::random(64);

        //put the type 
        $validated['type'] = 3;

        // Create user
        $user = User::create($validated);

        // Save interests to related table
        UserInterest::create(array_merge($interests, ['user_id' => $user->id]));

        // ✅ Send verification email
        $verifyUrl = url('/verify/' . $user->verification_token);
        EmailHelper::sendEmail(
            $user->email,
            $user->name,
            [
                'name' => $user->name,
                'url'  => $verifyUrl,
            ],
            'emails.verify', // Blade view
            'Verify Your Account'
        );

        // Create JWT token
        $token = JWTAuth::fromUser($user);
        $user->load('interests');

        return ApiResponse::success([
            'user'  => $user,
            'token' => $token,
        ], 'User registered successfully. Please check your email to verify your account.', 201);
    }
    /**
     * Register a new user.
     */

    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        if (!$token = JWTAuth::attempt($credentials)) {
            return ApiResponse::error('Invalid credentials.', 400);
        }

        $user = auth()->user();

        // ✅ Check if user is verified
        if (is_null($user->verified_at)) {
            try {
                if (empty($user->verification_token)) {
                    $user->verification_token = Str::random(64);
                    $user->save();
                }

                $verifyUrl = url('/verify/' . $user->verification_token);
                EmailHelper::sendEmail(
                    $user->email,
                    $user->name,
                    [
                        'name' => $user->name,
                        'url'  => $verifyUrl,
                    ],
                    'emails.verify',
                    'Verify Your Account'
                );
            } catch (\Exception $e) {
                \Log::error('Verification email failed: ' . $e->getMessage());
            }

            return ApiResponse::error('Please verify your account first. A new verification email has been sent.', 403);
        }

        $user->load('interests');

        return ApiResponse::success([
            'user'  => $user,
            'token' => $token,
        ], 'Login successful.');
    }


    //     public function update(UpdateUserRequest $request)
    // {
    //     $user = User::findOrFail($request->id);
    //     $validated = $request->validated();

    //     Log::info('Updating user:', $validated);

    //     $user->update($validated);

    //     if (isset($validated['subscribed_newsletter']) && $validated['subscribed_newsletter']) {
    //         $emailSent = EmailHelper::sendEmail(
    //             $user->email,
    //             ['name' => $user->name,],
    //             'emails.newsletter-subscribed',
    //             'Thanks for Subscribing to our Newsletter'
    //         );
    //     }

    //     return ApiResponse::success([
    //         'user' => $user->fresh()
    //     ], 'User updated successfully.');
    // }

    public function update(UpdateUserRequest $request)
    {
        $validated = $request->validated();
        Log::info('Update request received:', $validated);

        // Case 1️⃣: If payload contains 'id' → normal user profile update
        if (isset($validated['id'])) {
            $user = User::find($validated['id']);

            if (!$user) {
                return ApiResponse::error('User not found.', 404);
            }

            $user->update($validated);

            if (!empty($validated['subscribed_newsletter'])) {
                EmailHelper::sendEmail(
                    $user->email,
                    $user->name,
                    ['name' => $user->name],
                    'emails.newsletter-subscribed',
                    'Thanks for Subscribing to our Newsletter'
                );
            }

            return ApiResponse::success([
                'user' => $user->fresh()
            ], 'User updated successfully.');
        }

        // Case 2️⃣: No ID, but 'email' is present → newsletter subscription request
        if (isset($validated['email'])) {
            $user = User::where('email', $validated['email'])->first();

            if (!$user) {
                return ApiResponse::error('Email not found. Please put the registered email or register first.', 404);
            }

            // If user already subscribed
            if ($user->subscribed_newsletter) {
                return ApiResponse::error('You are already subscribed to our newsletter.', 400);
            }

            // Otherwise, subscribe and send confirmation email
            $user->update(['subscribed_newsletter' => true]);

            EmailHelper::sendEmail(
                $user->email,
                $user->name,
                ['name' => $user->name],
                'emails.newsletter-subscribed',
                'Thanks for Subscribing to our Newsletter'
            );

            return ApiResponse::success([
                'user' => $user->fresh()
            ], 'Successfully subscribed to newsletter.');
        }

        // Case 3️⃣: Neither ID nor Email provided → invalid request
        return ApiResponse::error('Invalid request. Please provide an ID or email.', 400);
    }





    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return ApiResponse::error('User not found', 400);
        }

        $token = JWTAuth::fromUser($user);
        // $url = "http://localhost:3000/hcp/resetpassword?session_id=" . $token; // Include the token
        // $url = "http://localhost:3000/hcp/resetpassword/" . $token; // Include the token
        $url = "https://gea-cme.com/doctor/resetpassword?session_id=" . $token; // Include the token

        $emailSent = EmailHelper::sendEmail(
            $user->email,
            $user->name,
            ['name' => $user->name, 'url' => $url],
            'emails.forgot-password',
            'Reset Your GEA Password'
        );

        if (!$emailSent) {
            return ApiResponse::error('Failed to send password reset email', 500);
        }

        return ApiResponse::success([], 'Password reset email sent.');
    }

    public function forgotPasswordLocal(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return ApiResponse::error('User not found', 400);
        }

        $token = JWTAuth::fromUser($user);
        $url = "http://localhost:3000/hcp/resetpassword?session_id=" . $token; // Include the token
        // $url = "http://localhost:3000/hcp/resetpassword/" . $token; // Include the token
        // $url = "https://staging.gea-cme.com/hcp/resetpassword?session_id=" . $token; // Include the token

        $emailSent = EmailHelper::sendEmail(
            $user->email,
            $user->name,
            ['name' => $user->name, 'url' => $url],
            'emails.forgot-password',
            'Reset Your GEA Password'
        );

        if (!$emailSent) {
            return ApiResponse::error('Failed to send password reset email', 500);
        }

        return ApiResponse::success([], 'Password reset email sent.');
    }



    // public function verifyEmail($token)
    // {
    //     $user = User::where('verification_token', $token)->first();

    //     if (!$user) {
    //         return view('auth.verification-failed');
    //     }

    //     $user->verified_at = now();
    //     $user->verification_token = null;
    //     $user->save();

    //     return view('auth.verification-success', ['name' => $user->first_name]);
    // }

    public function verifyEmail($token)
    {
        $user = User::where('verification_token', $token)->first();

        if (! $user) {
            return view('auth.verification-failed');
        }

        $user->verified_at = now();
        $user->verification_token = null;
        $user->save();

        // ✅ send notification after verification
        try {
            $title = "<b>Account verified ✅</b>";
            $content = "<p>Welcome {$user->name}! Your account has been verified successfully.</p>";

            $this->notifications->sendToUser($user->id, $title, $content);
        } catch (\Throwable $e) {
            // don't break verification page
            Log::error('Notification after verify failed: ' . $e->getMessage());
        }

        return view('auth.verification-success', ['name' => $user->name]);
    }


    public function resendVerification()
    {
        return view('auth.resend-verification');
    }

    public function getUserEmail(Request $request)
    {
        try {
            $token = $request->bearerToken();

            if (!$token) {
                return ApiResponse::error('Token is missing', 400);
            }
            // $user = JWTAuth::setToken($token)->authenticate();
            $user = auth()->user();
            if (!$user) {
                return  ApiResponse::error('Invalid token.', 401);
            }
            $token = JWTAuth::fromUser($user);
            return ApiResponse::success([
                'email' => $user->email,
                'token' => $token,
            ], 'User email retrieved successfully.');
        } catch (JWTException $e) {
            return ApiResponse::error('Token error: ' . $e->getMessage(), 401);
        }
    }

    public function updatePassword(Request $request)
    {
        try {
            $validated = $request->validate([
                'password' => 'required|min:8'
            ]);
            $token = $request->bearerToken();

            if (!$token) {
                return ApiResponse::error('Token is missing', 400);
            }
            // $user = JWTAuth::setToken($token)->authenticate();
            $user = auth()->user();
            if (!$user) {
                return  ApiResponse::error('Invalid token.', 401);
            }
            $user->password = Hash::make($validated['password']);
            $user->save();
            return     ApiResponse::success(null, 'Password has been updated successfully ', 200);
        } catch (JWTException $e) {
        }
    }
}
