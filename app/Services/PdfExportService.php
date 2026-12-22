<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Http\Response;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class PdfExportService
{
    /**
     * Build a preconfigured mPDF instance using shared ERP defaults.
     *
     * @param  array<string, mixed>  $options
     */
    public function make(array $options = []): Mpdf
    {
        $tempDir = storage_path('app/mpdf');
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $format = $options['format'] ?? 'A4-L';

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'orientation' => $options['orientation'] ?? (str_ends_with((string) $format, '-L') ? 'L' : 'P'),
            'margin_left' => $options['margin_left'] ?? 8,
            'margin_right' => $options['margin_right'] ?? 8,
            'margin_top' => $options['margin_top'] ?? 34,
            'margin_bottom' => $options['margin_bottom'] ?? 13,
            'margin_header' => $options['margin_header'] ?? 6,
            'margin_footer' => $options['margin_footer'] ?? 5,
            'default_font' => $options['default_font'] ?? 'dejavusans',
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetTitle((string) ($options['title'] ?? 'Report'));
        $mpdf->SetAuthor((string) config('app.name'));
        $mpdf->shrink_tables_to_fit = 1;

        return $mpdf;
    }

    /**
     * Render a Blade view through mPDF using the shared ERP header and footer.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function streamView(
        string $view,
        array $data = [],
        string $filename = 'report.pdf',
        array $options = []
    ): Response {
        $project = $data['project'] ?? null;
        if (!$project instanceof Project && !empty($data['projectId'])) {
            $project = Project::find($data['projectId']);
        }
        $activeProject = Project::where('is_active', true)->first();
        $contactProject = $project instanceof Project ? $project : $activeProject;

        $projectName = (string) ($data['projectName'] ?? $project?->name ?? $activeProject?->name ?? 'All Projects');
        $activeProjectName = (string) ($activeProject?->name ?? $contactProject?->name ?? $projectName);
        $projectAddress = (string) ($data['projectAddress'] ?? $this->formatProjectAddress($contactProject));
        $projectPhone = (string) ($data['projectPhone'] ?? ($contactProject?->phone ?? '') ?: config('app.company_phone', ''));
        $projectEmail = (string) ($data['projectEmail'] ?? ($contactProject?->email ?? '') ?: config('app.company_email', ''));
        $logoPath = $this->resolveLogoPath($data['logoPath'] ?? null);
        $reportTitle = (string) ($data['reportTitle'] ?? $options['title'] ?? 'REPORT');

        $meta = [
            'reportTitle' => $reportTitle,
            'projectName' => $projectName,
            'activeProjectName' => $activeProjectName,
            'projectAddress' => $projectAddress,
            'projectPhone' => trim($projectPhone),
            'projectEmail' => trim($projectEmail),
            'filterSummary' => (string) ($data['filterSummary'] ?? ''),
            'logoPath' => $logoPath,
            'copyrightText' => (string) ($data['copyrightText'] ?? ($activeProjectName . ' © ' . date('Y') . '. All rights reserved.')),
        ];

        $mpdf = $this->make(array_merge($options, [
            'title' => $meta['reportTitle'],
        ]));

        if ($options['withHeader'] ?? true) {
            $headerHtml = view('pdf.partials.header', $meta)->render();
            $mpdf->SetHTMLHeader($headerHtml);
        }

        if ($options['withFooter'] ?? true) {
            $footerHtml = view('pdf.partials.footer', $meta)->render();
            $mpdf->SetHTMLFooter($footerHtml);
        }

        $bodyHtml = view($view, array_merge($data, $meta))->render();
        $mpdf->WriteHTML($bodyHtml);

        $download = (bool) ($options['download'] ?? false);
        $safeFilename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename) ?: 'report.pdf';
        if (!str_ends_with(strtolower($safeFilename), '.pdf')) {
            $safeFilename .= '.pdf';
        }

        $bytes = $mpdf->Output($safeFilename, Destination::STRING_RETURN);
        $disposition = $download ? 'attachment' : 'inline';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    private function formatProjectAddress(?Project $project): string
    {
        if (!$project) {
            return '';
        }

        $location = trim((string) ($project->location ?? ''));
        $parts = $location !== '' ? [$location] : [];

        foreach (['city', 'state_or_emirate', 'country'] as $field) {
            $val = trim((string) ($project->{$field} ?? ''));
            if ($val !== '' && stripos($location, $val) === false) {
                $parts[] = $val;
            }
        }

        return implode(', ', $parts);
    }

    private function resolveLogoPath(?string $customPath): ?string
    {
        $candidates = array_filter([
            $customPath,
            public_path('img/logo-tabasco.png'),
            public_path('img/logo1.png'),
            public_path('img/logo.jpg'),
        ]);

        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
