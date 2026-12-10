<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\TemplateProcessor;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\SimpleType\Jc;


class FactsheetWordController extends Controller
{
    public function download(
        string $mode,
        string $applicationType,
        int $id
    ) {
        if (!in_array($mode, ['initial', 'renewal'], true)) {
            abort(422, 'Invalid factsheet mode.');
        }

        $applicationTypes = [
            'ep',
            'ftaa',
            'mpsa',
            'isag',
            'mpp',
            'moep',
            'otp',
            'ssmc',
            'dmb',
            'mpl',
        ];

        if (!in_array(strtolower($applicationType), $applicationTypes, true)) {
            abort(422, 'Invalid application type.');
        }

        $isRenewal = $mode === 'renewal';

        $detail = DB::table('details')
            ->where('id', $id)
            ->first();

        if (!$detail) {
            abort(404, 'Application not found.');
        }

        /*
         * Select the initial or renewal database tables.
         */
        $chronologyTable = $isRenewal
            ? 'renewal_chronologies'
            : 'chronologies';

        $requirementsTable = $isRenewal
            ? 'renewal_requirements'
            : 'mandatory_requirements';

        $signaturesTable = $isRenewal
            ? 'renewal_signatures'
            : 'signatures';

        $statusTable = $isRenewal
            ? 'renewal_mtsrstatus'
            : 'mtsrstatus';

        $chronologies = DB::table($chronologyTable)
            ->where('id_reference', $id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $requirements = DB::table($requirementsTable)
            ->where('id_reference', $id)
            ->orderBy('requirement_no')
            ->orderBy('id')
            ->get();

        $signatures = DB::table($signaturesTable)
            ->where('id_reference', $id)
            ->orderBy('id')
            ->get();

        $overallRecord = DB::table($statusTable)
            ->where('id_reference', $id)
            ->orderByDesc('id')
            ->first();

        $prepared = $signatures->firstWhere(
            'signature_type',
            'prepared'
        );

        $received = $signatures->firstWhere(
            'signature_type',
            'received'
        );

        $receivedNoted = $signatures->firstWhere(
            'signature_type',
            'received_noted'
        );

        /*
         * Load the single reusable template.
         */
        $templateFilename = $isRenewal
            ? 'renewal_factsheet.docx'
            : 'factsheet.docx';

        $templatePath = storage_path(
            'app/templates/factsheets/' .
            $templateFilename
        );

        if (!File::exists($templatePath)) {
            abort(500, 'The factsheet Word template was not found.');
        }

        $word = new TemplateProcessor($templatePath);

        $applicationCode = strtoupper($applicationType);

        $applicationName = $this->applicationName(
            $applicationType
        );

        if ($isRenewal) {
            $applicationName =
                'APPLICATION FOR ' .
                $applicationName .
                ' (' . $applicationCode . ') RENEWAL';
        }

        $status = (string) ($detail->status ?? '');

        $isExpired = str_contains(
            strtolower($status),
            'expired'
        );

        /*
         * Replace ordinary placeholders.
         */
        $word->setValues([
            'application' => $applicationName,


            'tenement_number' =>
                $detail->tenement_number ?? '',

            'tenement_name' =>
                $detail->tenement_name ?? '',

            'location' =>
                $this->formatLocations($detail),

            'commodity' =>
                $detail->commodity ?? '',

            'total_area' =>
                $this->calculateTotalArea($detail),

            'date_filed' => $this->formatDate(
                $isRenewal
                    ? (
                        $detail->renewal_file_date
                        ?? $detail->date_filed
                        ?? null
                    )
                    : ($detail->date_filed ?? null)
            ),

            'category' =>
                $detail->category ?? '',

            'authorized_rep' =>
                $detail->authorized_rep ?? '',

            'address' =>
                $detail->address ?? '',

            'email' =>
                $detail->email ?? '',

            'contact_no' =>
                $detail->contact_no ?? '',

            

            'status' => $status,

            'stage_of_processing' =>
                $detail->stage_of_processing ?? '',

            'expiration_line' => $isExpired
                ? 'Expiration Date: ' .
                    $this->formatDate(
                        $detail->expiration_date ?? null
                    )
                : '',

            'overall_status' =>
                $overallRecord->overallstatus ?? '',

            'evaluated_name' =>
                $prepared->name ?? '',

            'evaluated_designation' =>
                $prepared->designation ?? '',

            'checked_name' =>
                $received->name ?? '',

            'checked_designation' =>
                $received->designation ?? '',

            'noted_name' =>
                $receivedNoted->name ?? '',

            'noted_designation' =>
                $receivedNoted->designation ?? '',
        ]);
        $othersText = trim(
            (string) ($detail->others ?? '')
        );

        $othersRun = new TextRun([
            'alignment' => Jc::BOTH,
            'spaceAfter' => 0,
            'lineHeight' => 1.0,
        ]);

        $lines = preg_split(
            '/\R/u',
            $othersText
        ) ?: [''];

        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $othersRun->addTextBreak();
            }

            $othersRun->addText($line, [
                'name' => 'Calibri',
                'size' => 11,
            ]);
        }

        $word->setComplexValue(
            'others',
            $othersRun
        );


        $chronologyRows = $chronologies
            ->map(fn ($row) => [
                'chronology_date' =>
                    $this->formatDate(
                        $row->chronology_date ?? null
                    ),

                'chronology_remarks' =>
                    $row->chronology_remarks ?? '',
            ])
            ->values()
            ->all();

        if (empty($chronologyRows)) {
            $chronologyRows[] = [
                'chronology_date' => '',
                'chronology_remarks' => '',
            ];
        }

        $word->cloneRowAndSetValues(
            'chronology_date',
            $chronologyRows
        );

        /*
         * Insert the dynamic requirements tables.
         */
        $word->setComplexBlock(
            'requirements_table',
            $this->buildRequirementsTable($requirements)
        );

        $word->setComplexBlock(
            'summary_table',
            $this->buildSummaryTable($requirements)
        );

        /*
         * Create and download the output.
         */
        $temporaryDirectory = storage_path('app/temp');

        File::ensureDirectoryExists($temporaryDirectory);

        $temporaryFile = $temporaryDirectory
            . DIRECTORY_SEPARATOR
            . Str::uuid()
            . '.docx';

        $word->saveAs($temporaryFile);

        $safeNumber = Str::slug(
            $detail->tenement_number ?: (string) $id
        );

        $filePrefix = $isRenewal
            ? 'Renewal-Factsheet'
            : 'Factsheet';

        $filename = "{$filePrefix}-{$applicationType}-{$safeNumber}.docx";

        return response()
            ->download(
                $temporaryFile,
                $filename,
                [
                    'Content-Type' =>
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ]
            )
            ->deleteFileAfterSend(true);
    }

    private function applicationName(
        string $applicationType
    ): string {
        return match (strtolower($applicationType)) {
            'ep' => 'EXPLORATION PERMIT',
            
            'amtrd' => 'ACCREDITATION AS MINERAL TRADER, RETAILER, AND DEALER',

            'ftaa' =>
                'FINANCIAL OR TECHNICAL ASSISTANCE AGREEMENT',

            'mpsa' =>
                'MINERAL PRODUCTION SHARING AGREEMENT',

            'isag' =>
                'INDUSTRIAL SAND AND GRAVEL PERMIT',

            'mpp' =>
                'MINERAL PROCESSING PERMIT',

            'moep' =>
                'MINERAL ORE EXPORT PERMIT',

            'otp' =>
                'ORE TRANSPORT PERMIT',

            'ssmc' =>
                'SMALL-SCALE MINING CONTRACT',

            'dmb' =>
                'DECLARATION OF MINAHANG BAYAN',

            'mpl' =>
                "MINERAL PROCESSOR'S LICENSE",

            default => strtoupper($applicationType),
        };
    }

    private function legalBasis(
        string $applicationType
    ): string {
        return match (strtolower($applicationType)) {
            'ep' =>
                '(as per Chapter V of DAO No. 2010-21, MGB Memorandum dated October 09, 2017, and DAO No. 2025-17)',

            /*
             * Insert the official legal bases of the other
             * application types here.
             */
            default => '',
        };
    }

    private function buildRequirementsTable(
        Collection $requirements
    ): Table {
        $table = new Table([
            'borderSize' => 6,
            'borderColor' => '808080',
            'cellMargin' => 80,
        ]);

        $header = $table->addRow(null, [
            'tblHeader' => true,
            'cantSplit' => true,
        ]);

        $this->addCellText(
            $header->addCell(4500),
            'DOCUMENTS REQUIRED',
            true
        );

        $this->addCellText(
            $header->addCell(2300),
            'REMARKS/STATUS',
            true
        );

        $this->addCellText(
            $header->addCell(2200),
            'RECOMMENDATION',
            true
        );

        $visibleNumber = 0;

        foreach ($requirements as $requirement) {
            $rowType = strtolower(
                (string) (
                    $requirement->row_type
                    ?? $requirement->type
                    ?? 'requirement'
                )
            );

            $isHeader = in_array(
                $rowType,
                ['header', 'group'],
                true
            );

            if ($isHeader) {
                $visibleNumber = 0;

                $row = $table->addRow(null, [
                    'cantSplit' => true,
                ]);

                $cell = $row->addCell(9000, [
                    'gridSpan' => 3,
                    'bgColor' => 'D9DDE3',
                ]);

                $this->addCellText(
                    $cell,
                    $requirement->requirement_text ?? '',
                    true
                );

                continue;
            }

            $visibleNumber++;

            $row = $table->addRow(null, [
                'cantSplit' => true,
            ]);

            $this->addCellText(
                $row->addCell(4500),
                $visibleNumber . '. ' .
                    ($requirement->requirement_text ?? '')
            );

            $this->addCellText(
                $row->addCell(2300),
                $requirement->remarks ?? ''
            );

            $this->addCellText(
                $row->addCell(2200),
                $requirement->recommendation ?? ''
            );
        }

        return $table;
    }

     private function buildSummaryTable(
        Collection $requirements
    ): Table {
        $table = new Table([
            'borderSize' => 6,
            'borderColor' => '808080',
            'cellMargin' => 80,
        ]);

        $header = $table->addRow(null, [
            'tblHeader' => true,
            'cantSplit' => true,
        ]);

        $this->addCellText(
            $header->addCell(5500),
            'DOCUMENTS REQUIRED',
            true
        );

        $this->addCellText(
            $header->addCell(3500),
            'RECOMMENDATION OR LACKING SUBMISSION',
            true
        );

        $visibleNumber = 0;

        foreach ($requirements as $requirement) {
            $rowType = strtolower(
                (string) (
                    $requirement->row_type
                    ?? $requirement->type
                    ?? 'requirement'
                )
            );

            $isHeader = in_array(
                $rowType,
                ['header', 'group'],
                true
            );

            if ($isHeader) {
                $visibleNumber = 0;

                $row = $table->addRow(null, [
                    'cantSplit' => true,
                ]);

                $cell = $row->addCell(9000, [
                    'gridSpan' => 2,
                    'bgColor' => 'D9DDE3',
                ]);

                $this->addCellText(
                    $cell,
                    $requirement->requirement_text ?? '',
                    true
                );

                continue;
            }

            $visibleNumber++;

            $row = $table->addRow(null, [
                'cantSplit' => true,
            ]);

            $this->addCellText(
                $row->addCell(5500),
                $visibleNumber . '. ' .
                    ($requirement->requirement_text ?? '')
            );

            $this->addCellText(
                $row->addCell(3500),
                $requirement->recommendation ?? ''
            );
        }

        return $table;
    }

       private function addCellText(
        Cell $cell,
        ?string $text,
        bool $bold = false
    ): void {
        $lines = preg_split(
            '/\R/u',
            (string) $text
        ) ?: [''];

        $textRun = $cell->addTextRun([
            'spaceAfter' => 0,
        ]);

        foreach ($lines as $index => $line) {
            if ($index > 0) {
                $textRun->addTextBreak();
            }

            $textRun->addText($line, [
                'name' => 'Calibri',
                'size' => 11,
                'bold' => $bold,
                
            ]);
        }
    }

    private function calculateTotalArea(
        object $detail
    ): string {
        $total =
            (float) ($detail->area_hectares ?? 0) +
            (float) ($detail->area_hectares1 ?? 0) +
            (float) ($detail->area_hectares2 ?? 0) +
            (float) ($detail->area_hectares3 ?? 0);

        return rtrim(
            rtrim(number_format($total, 8, '.', ''), '0'),
            '.'
        );
    }

    private function formatLocations(
        object $detail
    ): string {
        $locations = [];

        for ($index = 0; $index <= 3; $index++) {
            $suffix = $index === 0
                ? ''
                : (string) $index;

            $parts = array_filter([
                $detail->{'barangay' . $suffix} ?? null,
                $detail->{'city' . $suffix} ?? null,
                $detail->{'province' . $suffix} ?? null,
            ], fn ($value) =>
                $value !== null &&
                trim((string) $value) !== ''
            );

            if (!empty($parts)) {
                $locations[] = implode(', ', $parts);
            }
        }

        return implode(
            '; ',
            array_unique($locations)
        );
    }

    private function formatDate($date): string
    {
        if (!$date) {
            return '';
        }

        try {
            return Carbon::parse($date)->format('d/m/Y');
        } catch (\Throwable $exception) {
            return (string) $date;
        }
    }
}