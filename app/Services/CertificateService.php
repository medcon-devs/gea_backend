<?php

namespace App\Services;

use App\Models\Course;
use App\Models\User;
use setasign\Fpdi\Fpdi;
use Illuminate\Support\Str;

class CertificateService
{
    protected CloudinaryService $cloudinary;

    public function __construct(CloudinaryService $cloudinary)
    {
        $this->cloudinary = $cloudinary;
    }

    public function generate(Course $course, User $user): array
    {
        $templatePath = storage_path('app/tmp/template.pdf');
        $outputPath   = storage_path(
            'app/tmp/certificate_' . Str::uuid() . '.pdf'
        );

        // Download template PDF
        file_put_contents($templatePath, file_get_contents($course->certificate));

        $pdf = new Fpdi();
        $pages = $pdf->setSourceFile($templatePath);

        for ($page = 1; $page <= $pages; $page++) {
            $tpl = $pdf->importPage($page);
            $size = $pdf->getTemplateSize($tpl);

            $pdf->SetAutoPageBreak(false, 0);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tpl, 0, 0, $size['width'], $size['height'], true);

            if ($page == ($course->certificate_name_page ?? 1)) {
                // Use course layout or fallback
                $fontSize = $course->certificate_name_font_size ?? 72;
                $align    = strtoupper($course->certificate_name_align ?? 'C')[0];
                $x        = $course->certificate_name_x ?? 0;
                $y        = $course->certificate_name_y ?? ($size['height'] / 2);

                $pdf->SetFont('Helvetica', 'B', $fontSize);
                // $pdf->SetTextColor(255, 0, 0); // Red

                $pdf->SetXY($x, $y);
                $pdf->Cell($size['width'], $fontSize / 2, $user->name, 0, 0, $align);
            }
        }

        // Save locally
        $pdf->Output($outputPath, 'F');

        // Upload to Cloudinary
        $upload = $this->cloudinary->uploadFile($outputPath, [
            'folder' => 'GEA/Issued-Certificates',
            'resource_type' => 'raw',
        ]);

        return [
            'url' => $upload['secure_url'],
            'local_path' => $outputPath,
        ];
    }
}
