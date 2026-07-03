<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Str;

class CertificateService
{
    protected CloudinaryService $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        $this->cloudinary = $cloudinary;
    }

    public function generateFromImageTemplate(Course $course, User $user): array
    {
        $tmpDir = storage_path('app/tmp');
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        // template image url is stored in courses.certificate
        $backgroundUrl = $course->certificate;

        $bgPath = $tmpDir . '/cert_bg_' . Str::uuid() . '.png';
        $outPath = $tmpDir . '/certificate_' . Str::uuid() . '.pdf';

        // download background image
        file_put_contents($bgPath, file_get_contents($backgroundUrl));

        // Decide page size/orientation
        // If your template is landscape A4, keep this. If portrait, switch.
        $orientation = 'L'; // 'P' for portrait
        $w = 297; $h = 210; // A4 landscape in mm. For portrait use 210,297

        $pdf = new \FPDF($orientation, 'mm', 'A4');
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->AddPage();

        // full-page background
        $pdf->Image($bgPath, 0, 0, $w, $h);

        // text config
        $fontSize = (int)($course->certificate_name_font_size ?? 24);
        $alignVal = $course->certificate_name_align ?? 'center';
        $align = strtoupper(substr($alignVal, 0, 1)); // L/C/R

        $x = (float)($course->certificate_name_x ?? 0);
        $y = (float)($course->certificate_name_y ?? ($h / 2));

        $pdf->SetFont('Helvetica', 'B', $fontSize);
        $pdf->SetXY($x, $y);

        // For center align, we set width to page width
        $pdf->Cell($w, 10, $user->name, 0, 0, $align);

        $pdf->Output($outPath, 'F');

        // upload generated pdf
        $courseSlug = Str::slug($course->title);
        $upload = $this->cloudinary->uploadFile($outPath, [
            'folder' => "Courses/{$courseSlug}/Issued",
            'resource_type' => 'raw',
        ]);

        // cleanup background file (keep output path for email attachment)
        @unlink($bgPath);

        return [
            'url' => $upload['secure_url'] ?? $upload['url'] ?? null,
            'local_path' => $outPath,
        ];
    }
}
