<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\TemplateProcessor;

class ASCWordController extends Controller
{
    public function download(Request $request)
    {
        $data = $request->validate([
            'case_type'           => ['required', 'string'],
            'application_no'      => ['nullable', 'string', 'max:100'],
            'type_of_application' => ['nullable', 'string', 'max:100'],
            'endorsed_by'         => ['nullable', 'string', 'max:255'],
            'date_endorsed'       => ['nullable', 'date'],
            'date_received'       => ['nullable', 'date'],

            'applicant'           => ['required', 'string', 'max:255'],
            'contact_no'          => ['nullable', 'string', 'max:100'],
            'business_name'       => ['nullable', 'string', 'max:255'],
            'location'            => ['nullable', 'string', 'max:500'],

            'river'               => ['nullable', 'string', 'max:255'],
            'barangay'            => ['nullable', 'string', 'max:255'],
            'city_municipality'   => ['nullable', 'string', 'max:255'],
            'province'            => ['nullable', 'string', 'max:255'],

            'deputized_ge'        => ['nullable', 'string', 'max:255'],
            'date_surveyed'       => ['nullable', 'date'],
            'tie_point'           => ['nullable', 'string', 'max:255'],
            'tie_line'            => ['nullable', 'string', 'max:500'],
            'area_original'       => ['nullable', 'numeric', 'min:0'],
            'area_expan'          => ['nullable', 'numeric', 'min:0'],
            'area_total'          => ['nullable', 'numeric', 'min:0'],

            'latitude'   => ['nullable', 'string', 'max:100'],
            'longitude'  => ['nullable', 'string', 'max:100'],
            'remarks'    => ['nullable', 'string', 'max:255'],

            'prepared_by'         => ['nullable', 'string', 'max:255'],
            'date_prepared'       => ['nullable', 'date'],
            
            'documents_submitted'   => ['nullable', 'array'],
            'documents_submitted.*' => ['nullable', 'in:check,x'],
            'other_document'        => ['nullable', 'string', 'max:255'],
            'other_document_status' => ['nullable', 'in:check,x'],
        ]);

        $templates = [
            'C1' => storage_path(
                'app/templates/asc/C1.docx'
            ),

            'C2' => storage_path(
                'app/templates/asc/C2.docx'
            ),

            'C3_1_CSAG' => storage_path(
                'app/templates/asc/C3_1_CSAG.docx'
            ),
        ];

        if (!isset($templates[$data['case_type']])) {
            return response()->json([
                'message' => 'No Word template is configured for this case.'
            ], 422);
        }

        $templatePath = $templates[$data['case_type']];

        if (!File::exists($templatePath)) {
            return response()->json([
                'message' => 'Word template file was not found.',
                'path' => $templatePath,
            ], 404);
        }

        $template = new TemplateProcessor($templatePath);

        $templateFields = [
            'application_no',
            'type_of_application',
            'endorsed_by',
            'date_endorsed',
            'date_received',

            'applicant',
            'contact_no',
            'business_name',
            'location',

            'river',
            'barangay',
            'city_municipality',
            'province',

            'deputized_ge',
            'date_surveyed',
            'tie_point',
            'tie_line',
            'area_original',
            'area_expan',
            'area_total',

            'prepared_by',
            'date_prepared',
        ];

        foreach ($templateFields as $field) {
            $template->setValue(
                $field,
                (string) ($data[$field] ?? '')
            );
        }

        $template->setValue(
            '${lat}',
            (string) ($data['latitude'] ?? '')
        );

        $template->setValue(
            '${lng}',
            (string) ($data['longitude'] ?? '')
        );

        $template->setValue(
            '${rm}',
            (string) ($data['remarks'] ?? '')
        );

        $documentStatuses = $data['documents_submitted'] ?? [];

        $documentPlaceholders = [
            'benro_endorsement'       => 'd1',
            'mylar_sketch_plan'       => 'd2',
            'blueprint_sketch_plan'   => 'd3',
            'lot_data_computation'    => 'd4',
            'traverse_computation'    => 'd5',
            'field_notes_cover'       => 'd6',
            'v37'                     => 'd7',
            'cadastral_map'           => 'd8',
            'geotagged_photos'        => 'd9',
            'lgu_report'              => 'd10',
            'tax_declaration'         => 'd11',
            'ecopy_td'                => 'd12',
        ];

        foreach ($documentPlaceholders as $field => $placeholder) {
            $status = $documentStatuses[$field] ?? '';

            $mark = match ($status) {
                'check' => '✓',
                'x' => '✗',
                default => '',
            };

            $template->setValue($placeholder, $mark);
        }

        $otherStatus = $data['other_document_status'] ?? '';

        $otherMark = match ($otherStatus) {
            'check' => '✓',
            'x' => '✗',
            default => '',
        };

        $template->setValue('do', $otherMark);
        $template->setValue(
            'other_document',
            (string) ($data['other_document'] ?? '')
        );



        $temporaryDirectory = storage_path('app/temp');

        File::ensureDirectoryExists($temporaryDirectory);

        $outputPath = $temporaryDirectory
            . DIRECTORY_SEPARATOR
            . Str::uuid()
            . '.docx';

        $template->saveAs($outputPath);

        // Remove characters that are not safe in filenames.
        $safeApplicationNumber = preg_replace(
            '/[^A-Za-z0-9_-]+/',
            '-',
            $data['application_no']
        );

        $downloadName = 'ASC-'
            . $data['case_type']
            . '-'
            . $safeApplicationNumber
            . '.docx';

        return response()
            ->download($outputPath, $downloadName)
            ->deleteFileAfterSend(true);
    }
}