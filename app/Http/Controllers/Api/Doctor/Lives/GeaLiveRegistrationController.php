<?php

namespace App\Http\Controllers\Api\Doctor\Lives;

use App\Helpers\ApiResponse;
use App\Helpers\EmailHelper;
use App\Http\Controllers\Controller;
use App\Models\GeaLive;
use App\Models\GeaLiveRegistration;
use App\Services\MicrosoftTeamsWebinarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GeaLiveRegistrationController extends Controller
{
    protected MicrosoftTeamsWebinarService $teams;

    public function __construct(MicrosoftTeamsWebinarService $teams)
    {
        $this->teams = $teams;
    }

    // public function register(Request $request, $id)
    // {
    //     $user = Auth::user();

    //     $live = GeaLive::find($id);
    //     if (! $live) return ApiResponse::error('Live not found', 404);
    //     if (! $live->ms_webinar_id) return ApiResponse::error('Teams webinar is not configured for this live', 422);

    //     $data = $request->validate([
    //         'answers' => 'nullable|array',
    //         'answers.*' => 'string',
    //     ]);

    //     // already registered?
    //     $existing = GeaLiveRegistration::where('live_id', $live->id)
    //         ->where('user_id', $user->id)
    //         ->first();

    //     if ($existing && $existing->ms_join_web_url) {
    //         return ApiResponse::success([
    //             'registration' => $existing,
    //             'join_url' => $existing->ms_join_web_url,
    //         ], 'Already registered');
    //     }

    //     try {
    //         $result = DB::transaction(function () use ($user, $live, $data, $existing) {

    //             $registration = $existing ?: new GeaLiveRegistration([
    //                 'live_id' => $live->id,
    //                 'user_id' => $user->id,
    //             ]);

    //             $registration->answers = $data['answers'] ?? null;
    //             $registration->ms_registrant_email = $user->email;
    //             $registration->status = 'registered';
    //             $registration->registered_at = now();
    //             $registration->save();

    //             // 1) Graph: create registration
    //             // $graphReg = $this->teams->createRegistration($live->ms_webinar_id, [
    //             //     'firstName' => $user->name ?? $user->name ?? '',
    //             //     'lastName'  => $user->name ?? '',
    //             //     'email'     => $user->email,
    //             // ]);

    //             $fullName = trim((string) ($user->name ?? ''));
    //             if ($fullName === '') $fullName = 'GEA User';

    //             $parts = preg_split('/\s+/', $fullName, 2);
    //             $first = $parts[0] ?? 'GEA';
    //             $last  = $parts[1] ?? 'User';

    //             if (!filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
    //                 return ApiResponse::error('User email is invalid', 422);
    //             }

    //             $create = $this->teams->createRegistration($live->ms_webinar_id, [
    //                 'firstName' => $first,
    //                 'lastName'  => $last,
    //                 'email'     => $user->email,
    //                 'preferredTimezone' => 'Arabian Standard Time',
    //                 'preferredLanguage' => 'en-us',
    //             ]);

    //             $externalId = $create['external_id'] ?? null;

    //             // app-permission won't return id, delegated might
    //             $msRegId = $create['id'] ?? null;

    //             // ✅ If no msRegId, try to resolve it by email only (fallback)
    //             if (! $msRegId) {
    //                 $msRegId = $this->teams->findRegistrationIdByEmail($live->ms_webinar_id, $user->email);
    //             }

    //             if (! $msRegId) {
    //                 // At this point Teams registration happened, but we can't link it.
    //                 // Save a DB record anyway to not lose it.
    //                 $registration->status = 'registered';
    //                 $registration->ms_registrant_email = $user->email;
    //                 $registration->ms_registration_id = null;
    //                 $registration->ms_registrant_payload = $create;
    //                 $registration->save();

    //                 return ApiResponse::error(
    //                     'Registered on Teams, but could not fetch registration id yet. Try again in 10 seconds.',
    //                     409,
    //                     ['teams_registered' => true]
    //                 );
    //             }
    //             return $registration;
    //         });

    //         // email join link
    //         try {
    //             EmailHelper::sendEmail(
    //                 $user->email,
    //                 [
    //                     'user' => $user,
    //                     'live' => $live,
    //                     'join_url' => $result->ms_join_web_url,
    //                 ],
    //                 'emails.live_webinar_join', // create this blade
    //                 'Webinar Registration Confirmed'
    //             );
    //         } catch (\Throwable $e) {
    //             // ignore email failure (optional log)
    //         }

    //         return ApiResponse::success([
    //             'registration' => $result,
    //             'join_url' => $result->ms_join_web_url,
    //         ], 'Registered successfully', 201);
    //     } catch (\Throwable $e) {
    //         // if something fails, mark failed (best effort)
    //         if (isset($existing)) {
    //             try {
    //                 $existing->status = 'failed';
    //                 $existing->save();
    //             } catch (\Throwable $ignored) {
    //             }
    //         }

    //         return ApiResponse::error('Registration failed: ' . $e->getMessage(), 500);
    //     }
    // }

    public function register(Request $request, $id)
    {
        $user = Auth::user();

        $live = GeaLive::find($id);
        if (! $live) return ApiResponse::error('Live not found', 404);
        if (! $live->ms_webinar_id) return ApiResponse::error('Teams webinar is not configured for this live', 422);

        $data = $request->validate([
            'answers' => 'nullable|array',
            'answers.*' => 'string',
        ]);

        // Already registered and we have join link
        $existing = GeaLiveRegistration::where('live_id', $live->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing && $existing->ms_join_web_url) {
            return ApiResponse::success([
                'registration' => $existing,
                'join_url'     => $existing->ms_join_web_url,
            ], 'Already registered');
        }

        // Validate email
        if (! filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
            return ApiResponse::error('User email is invalid', 422);
        }

        // Build safe first/last name (User model has only "name")
        $fullName = trim((string) ($user->name ?? ''));
        if ($fullName === '') $fullName = 'GEA User';

        $parts = preg_split('/\s+/', $fullName, 2);
        $first = $parts[0] ?? 'GEA';
        $last  = $parts[1] ?? 'User';

        // 1) Create/Update local record first (NO transaction so we don't lose it if Graph fails)
        $registration = $existing ?: new GeaLiveRegistration([
            'live_id' => $live->id,
            'user_id' => $user->id,
        ]);

        $registration->answers            = $data['answers'] ?? null;
        $registration->ms_registrant_email = $user->email;
        $registration->status             = 'registered';
        $registration->registered_at      = now();
        $registration->save();

        try {
            // 2) Graph: create Teams registration
            $create = $this->teams->createRegistration($live->ms_webinar_id, [
                'firstName'         => $first,
                'lastName'          => $last,
                'email'             => $user->email,
                'speciality'         => $user->specialization,
                'phone'             => $user->phone,
                'place_of_work'     => $user->profession,
                'country'           => $user->country,
                'preferredTimezone' => 'Arabian Standard Time',
                'preferredLanguage' => 'en-us',

                
            ],$live);

            // 3) Resolve ms registration id (app-permission returns 204, delegated may return JSON id)
            $msRegId = $create['id'] ?? null;

            if (! $msRegId) {
                // Sometimes not immediately available; try a few times.
                for ($i = 0; $i < 3 && ! $msRegId; $i++) {
                    sleep(1);
                    $msRegId = $this->teams->findRegistrationIdByEmail($live->ms_webinar_id, $user->email);
                }
            }

            // Save whatever we have
            $registration->ms_registrant_payload = $create;

            if ($msRegId) {
                $registration->ms_registration_id = $msRegId;

                // 4) Fetch join URL from sessions (may appear after a short delay)
                $joinUrl = null;
                for ($i = 0; $i < 3 && ! $joinUrl; $i++) {
                    $joinUrl = $this->teams->getJoinUrlFromRegistrationSessions($live->ms_webinar_id, $msRegId);
                    if (! $joinUrl) sleep(1);
                }

                $registration->ms_join_web_url = $joinUrl;
            }

            $registration->save();

            // 5) Email join link (best-effort)
            // try {
            //     EmailHelper::sendEmail(
            //         $user->email,
            //         [
            //             'user'     => $user,
            //             'live'     => $live,
            //             'join_url' => $registration->ms_join_web_url,
            //         ],
            //         'emails.live_webinar_join',
            //         'Webinar Registration Confirmed'
            //     );
            // } catch (\Throwable $e) {
            //     // ignore email failure
            // }

            // If join url not ready yet, still return success + message
            if (! $registration->ms_join_web_url) {
                return ApiResponse::success([
                    'registration' => $registration,
                    'join_url'     => null,
                ], 'Registered successfully. Join link will be available shortly.', 201);
            }

            return ApiResponse::success([
                'registration' => $registration,
                'join_url'     => $registration->ms_join_web_url,
            ], 'Registered successfully', 201);
        } catch (\Throwable $e) {
            // Keep local record, mark failed
            try {
                $registration->status = 'failed';
                $registration->save();
            } catch (\Throwable $ignored) {
            }

            return ApiResponse::error('Registration failed: ' . $e->getMessage(), 500);
        }
    }


    public function myRegistrations()
    {
        $user = Auth::user();

        $items = GeaLiveRegistration::with('live')
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return ApiResponse::success($items, 'My registrations');
    }

    protected function qAnswer(string $questionId, ?string $value): ?array
    {
        $value = is_string($value) ? trim($value) : null;
        if (! $value) return null;

        return [
            'questionId' => $questionId,
            'value'      => $value,
        ];
    }
}
