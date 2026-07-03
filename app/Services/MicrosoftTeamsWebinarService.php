<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\GeaLive;

class MicrosoftTeamsWebinarService
{
    protected function token(): string
    {
        $tenantId = config('services.ms_graph.tenant_id');
        $clientId = config('services.ms_graph.client_id');
        $secret   = config('services.ms_graph.client_secret');

        $res = Http::asForm()->post("https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token", [
            'client_id' => $clientId,
            'client_secret' => $secret,
            'grant_type' => 'client_credentials',
            'scope' => 'https://graph.microsoft.com/.default',
        ]);

        if (! $res->successful()) {
            throw new \RuntimeException('Graph token failed: ' . $res->body());
        }

        return $res->json('access_token');
    }

    protected function graph()
    {
        return Http::withToken($this->token())
            ->acceptJson()
            ->baseUrl('https://graph.microsoft.com/v1.0');
    }

    public function createRegistration(string $webinarId, array $registrant, ?GeaLive $live = null): array
    {
        $externalId = (string) Str::uuid();

        $payload = [
            'firstName' => $registrant['firstName'] ?? 'GEA',
            'lastName'  => $registrant['lastName'] ?? 'User',
            'email'     => $registrant['email'] ?? null,
            'preferredTimezone' => $registrant['preferredTimezone'] ?? 'Arabian Standard Time',
            'preferredLanguage' => $registrant['preferredLanguage'] ?? 'en-us',
            'externalRegistrationInformation' => [
                'referrer'       => 'GEA',
                'registrationId' => $externalId,
            ],
            // 'registrationQuestionAnswers' => array_values(array_filter([
            //     $this->qAnswer('7fbe2fb2-f14a-428a-af90-11be156c579d', $registrant['phone'] ?? null),          // phone
            //     $this->qAnswer('e23619dc-2769-4d6c-800e-4b490a280936', $registrant['speciality'] ?? null),    // speciality
            //     $this->qAnswer('1ba20f3e-6c48-429a-8d2e-6495d78ef1c8', $registrant['place_of_work'] ?? null), // place of work
            //     $this->qAnswer('de6d39cc-1b5d-4717-bb49-2deb875d10c7', $registrant['country'] ?? null), // Country/Region
            // ])),
            'registrationQuestionAnswers' => $this->buildQuestionAnswers($live, $registrant),

        ];

        $res = $this->graph()
            ->post("/solutions/virtualEvents/webinars/{$webinarId}/registrations", $payload);

        // ✅ App-permission success = 204
        if ($res->status() === 204) {
            return [
                'external_id' => $externalId
            ];
        }

        if (! $res->successful()) {
            throw new \RuntimeException('Create registration failed: HTTP ' . $res->status() . ' - ' . $res->body());
        }

        // Delegated success would return JSON, but still include external_id
        return array_merge($res->json() ?? [], [
            'external_id' => $externalId
        ]);
    }


    public function findRegistrationIdByExternalId(string $webinarId, string $externalId): ?string
    {
        $url = "/solutions/virtualEvents/webinars/{$webinarId}/registrations";

        $res = $this->graph()->get($url);
        if (! $res->successful()) {
            throw new \RuntimeException('List registrations failed: HTTP ' . $res->status() . ' - ' . $res->body());
        }

        $items = $res->json('value') ?? [];

        foreach ($items as $r) {
            $rid = $r['externalRegistrationInformation']['registrationId'] ?? null;
            if ($rid === $externalId) {
                return $r['id'] ?? null;
            }
        }

        return null;
    }


    public function getJoinUrlFromRegistrationSessions(string $webinarId, string $registrationId): ?string
    {
        $res = $this->graph()
            ->get("/solutions/virtualEvents/webinars/{$webinarId}/registrations/{$registrationId}/sessions");

        if (! $res->successful()) {
            throw new \RuntimeException('List sessions failed: ' . $res->body());
        }

        $items = $res->json('value') ?? [];

        // usually first session contains joinWebUrl
        return $items[0]['joinWebUrl'] ?? null;
    }

    public function findRegistrationId(string $webinarId, string $externalId, string $email): ?string
    {
        $res = $this->graph()
            ->get("/solutions/virtualEvents/webinars/{$webinarId}/registrations");

        if (! $res->successful()) {
            throw new \RuntimeException('List registrations failed: HTTP ' . $res->status() . ' - ' . $res->body());
        }

        foreach (($res->json('value') ?? []) as $r) {
            $rid = $r['externalRegistrationInformation']['registrationId'] ?? null;
            $em  = $r['email'] ?? null;

            if ($rid === $externalId || ($email && $em === $email)) {
                return $r['id'] ?? null;
            }
        }

        return null;
    }

    public function findRegistrationIdByEmail(string $webinarId, string $email): ?string
    {
        $res = $this->graph()->get("/solutions/virtualEvents/webinars/{$webinarId}/registrations");

        if (! $res->successful()) {
            throw new \RuntimeException('List registrations failed: HTTP ' . $res->status() . ' - ' . $res->body());
        }

        foreach (($res->json('value') ?? []) as $r) {
            if (($r['email'] ?? null) === $email) {
                return $r['id'] ?? null;
            }
        }

        return null;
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

    protected function buildQuestionAnswers(?GeaLive $live, array $registrant): array
    {
        // If live has configured questions in DB, use them
        if ($live) {
            $questions = $live->registrationQuestions()
                ->where('is_active', true)
                ->get(['id_value', 'key']);

            $answers = [];

            foreach ($questions as $q) {
                $key = $q->key;
                if (! $key) continue;

                $answers[] = $this->qAnswer($q->id_value, $registrant[$key] ?? null);
            }

            return array_values(array_filter($answers));
        }

        // Fallback (your current hardcoded ids)
        return array_values(array_filter([
            $this->qAnswer('7fbe2fb2-f14a-428a-af90-11be156c579d', $registrant['phone'] ?? null),
            $this->qAnswer('e23619dc-2769-4d6c-800e-4b490a280936', $registrant['speciality'] ?? null),
            $this->qAnswer('1ba20f3e-6c48-429a-8d2e-6495d78ef1c8', $registrant['place_of_work'] ?? null),
            $this->qAnswer('de6d39cc-1b5d-4717-bb49-2deb875d10c7', $registrant['country'] ?? null),
        ]));
    }
}
