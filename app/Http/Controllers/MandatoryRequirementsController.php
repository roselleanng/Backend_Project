<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MandatoryRequirement;
use App\Models\MandatoryRequirementUpload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MandatoryRequirementsController extends Controller
{
    public function index($id_reference)
    {
        $requirements = MandatoryRequirement::with('uploads')
            ->where('id_reference', $id_reference)
            ->orderBy('requirement_no')
            ->get();

        return response()->json($requirements);
    }

    public function update(Request $request, $id_reference)
    {
        $request->validate([
            'requirements' => 'required',
        ]);

        $requirements = json_decode($request->requirements, true);

        if (!is_array($requirements)) {
            return response()->json(['message' => 'Invalid requirements payload'], 422);
        }

        DB::beginTransaction();

        try {
            $savedIds = [];

            foreach ($requirements as $index => $req) {
                $requirement = MandatoryRequirement::updateOrCreate(
                    [
                        'id' => $req['id'] ?? null
                    ],
                    [
                        'id_reference' => $id_reference,
                        'requirement_no' => $req['requirement_no'] ?? ($index + 1),
                        'requirement_text' => $req['requirement_text'] ?? '',
                        'remarks' => $req['remarks'] ?? null,
                        'recommendation' => $req['recommendation'] ?? null,
                    ]
                );

                $savedIds[] = $requirement->id;

                if ($request->hasFile("uploads.$index")) {
                    $uploadedFiles = $request->file("uploads.$index");
                    $uploadTypes = $request->input("uploads_meta.$index", []);

                    foreach ($uploadedFiles as $fileIndex => $file) {
                        $type = $uploadTypes[$fileIndex] ?? 'document';

                        $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
                        $folder = "mandatory_requirements/{$id_reference}/requirement_{$requirement->id}";
                        $path = $file->storeAs($folder, $fileName, 'public');

                        MandatoryRequirementUpload::create([
                            'mandatory_requirement_id' => $requirement->id,
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $path,
                            'file_type' => $type,
                        ]);
                    }
                }
            }

            MandatoryRequirement::where('id_reference', $id_reference)
                ->whereNotIn('id', $savedIds)
                ->delete();

            DB::commit();

            return response()->json(['message' => 'Mandatory requirements updated successfully']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Update failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteUpload($id)
    {
        $upload = MandatoryRequirementUpload::findOrFail($id);

        Storage::disk('public')->delete($upload->file_path);
        $upload->delete();

        return response()->json(['message' => 'Upload deleted successfully']);
    }
}