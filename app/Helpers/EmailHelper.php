<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use MailchimpTransactional\ApiClient;

class EmailHelper
{
    /**
     * Send an email using Mailchimp Mandrill API
     *
     * @param object $user      Recipient user object (expects email, first_name)
     * @param array  $data      Data for Blade view
     * @param string $view      Blade view path (e.g. 'emails.contact')
     * @param string $subject   Email subject
     * @param array  $attachments Optional file paths for attachments
     * @param string|null $cc   CC email address
     */
    public static function sendEmail(string $to,string $toName, array $data, string $view, string $subject, array $attachments = [], ?string $cc = null): bool
    {
        try {
            $mandrill = new ApiClient();
            $mandrill->setApiKey(config('mandrill.apikey')); // Replace with your Mandrill API key

            $htmlContent = View::make($view, $data)->render();
            Log::info("------------------1----------------");

            $toList = [
                ['email' => $to, 'name' => $toName, 'type' => 'to']
            ];
            Log::info("------------------2----------------");

            if ($cc) {
                $toList[] = ['email' => $cc, 'type' => 'cc'];
            }

            Log::info("------------------3----------------");

            $mandrillAttachments = [];
            foreach ($attachments as $filePath) {
                if (file_exists($filePath)) {
                    $mandrillAttachments[] = [
                        'type' => mime_content_type($filePath),
                        'name' => basename($filePath),
                        'content' => base64_encode(file_get_contents($filePath)),
                    ];
                }
            }

            Log::info("------------------4----------------");

            $mandrill->messages->send([
                'message' => [
                    'from_email' => 'info@gea-cme.com',
                    'from_name'  => 'GEA-CME',
                    'to'         => $toList,
                    'subject'    => 'GEA - ' . $subject,
                    'html'       => $htmlContent,
                    'attachments' => $mandrillAttachments,
                ],
            ]);

            Log::info("------------------5----------------");
            Log::info("Email sent successfully to " . $to);

            return true;
        } catch (\Exception $e) {
            Log::error('Mandrill Error: ' . $e->getMessage());
            return false;
        }
    }
}
