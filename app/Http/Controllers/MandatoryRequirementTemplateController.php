<?php

namespace App\Http\Controllers;

use App\Models\MandatoryRequirementTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MandatoryRequirementTemplateController extends Controller
{
    public function index($applicationType)
    {
        $applicationType = $this->normalizeApplicationType(
            $applicationType
        );

        $templates = MandatoryRequirementTemplate::where(
            'application_type',
            $applicationType
        )
            ->orderBy('requirement_no')
            ->get();

        return response()->json($templates);
    }

    public function store(Request $request, $applicationType)
    {
        $validated = $request->validate([
            'requirements' => ['required', 'array'],

            'requirements.*.requirement_text' => [
                'required',
                'string',
            ],

            'requirements.*.row_type' => [
                'required',
                'in:requirement,header',
            ],
        ]);

        $applicationType = $this->normalizeApplicationType(
            $applicationType
        );

        DB::transaction(function () use (
            $validated,
            $applicationType
        ) {
            // Replace the old template for this application type.
            MandatoryRequirementTemplate::where(
                'application_type',
                $applicationType
            )->delete();

            foreach ($validated['requirements'] as $index => $requirement) {
                MandatoryRequirementTemplate::create([
                    'application_type' => $applicationType,

                    // This is the actual row order, including headers.
                    'requirement_no' => $index + 1,

                    'requirement_text' => trim(
                        $requirement['requirement_text']
                    ),

                    'row_type' =>
                        $requirement['row_type'] ?? 'requirement',
                ]);
            }
        });

        return response()->json([
            'message' => 'Requirement template saved successfully.'
        ]);
    }

    private function normalizeApplicationType($value): string
    {
        $value = Str::lower(trim((string) $value));

        $aliases = [
            'financial-or-technical-assistance-agreement' => 'ftta',
            'financial or technical assistance agreement' => 'ftta',

            'mineral-production-sharing-agreement' => 'mpsa',
            'mineral production sharing agreement' => 'mpsa',

            'exploration-permit' => 'ep',
            'exploration permit' => 'ep',

            'industrial-sand-and-gravel-permit' => 'isg',
            'industrial sand and gravel permit' => 'isg',
            'isag' => 'isg',

            'mineral-processing-permit' => 'mpp',
            'mineral processing permit' => 'mpp',

            'ore-transport-permit' => 'otp',
            'ore transport permit' => 'otp',
        ];

        return $aliases[$value] ?? Str::slug($value);
    }
}