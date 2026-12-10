<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MandatoryRequirement;
use App\Models\MandatoryRequirementUpload;
use App\Models\Details;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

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

        $detail = Details::findOrFail($id_reference);

        $applicationType = Str::slug($detail->application ?? 'unknown_application');
        $tenementName = Str::slug($detail->tenement_name ?? 'unknown_tenement');


        $maximumFileSize =
            2 * 1024 * 1024 * 1024; // 2 GB

        $allowedExtensions = [
            'pdf',
            'doc',
            'docx',
            'jpg',
            'jpeg',
            'png',
            'gif',
            'webp',
        ];

        $uploadGroups = $request->file(
            'uploads',
            []
        );

        foreach ($uploadGroups as $requirementIndex => $files) {
            foreach ((array) $files as $fileIndex => $file) {
                if (!$file || !$file->isValid()) {
                    return response()->json([
                        'message' =>
                            'One of the uploaded files is invalid.',
                        'requirement_index' =>
                            $requirementIndex,
                        'file_index' =>
                            $fileIndex,
                    ], 422);
                }

                $fileSize = $file->getSize();

                if (
                    $fileSize === false ||
                    $fileSize > $maximumFileSize
                ) {
                    return response()->json([
                        'message' =>
                            'The maximum allowed file size is 2 GB per file.',
                        'file_name' =>
                            $file->getClientOriginalName(),
                    ], 422);
                }

                $extension = Str::lower(
                    $file->getClientOriginalExtension()
                );

                if (!in_array(
                    $extension,
                    $allowedExtensions,
                    true
                )) {
                    return response()->json([
                        'message' =>
                            'This file type is not allowed.',
                        'file_name' =>
                            $file->getClientOriginalName(),
                    ], 422);
                }
            }
        }


        DB::beginTransaction();

        try {
            $savedIds = [];

            foreach ($requirements as $index => $req) {
                /*
                |--------------------------------------------------------------------------
                | DETERMINE THE ROW TYPE
                |--------------------------------------------------------------------------
                */

                $rowType = in_array(
                    $req['row_type'] ?? 'requirement',
                    ['requirement', 'header'],
                    true
                )
                    ? $req['row_type']
                    : 'requirement';

                /*
                |--------------------------------------------------------------------------
                | PREPARE DATABASE VALUES
                |--------------------------------------------------------------------------
                | Header rows must never contain remarks or recommendations.
                */

                $values = [
                    'id_reference' => $id_reference,
                    'requirement_no' => $index + 1,
                    'requirement_text' => $req['requirement_text'] ?? '',
                    'row_type' => $rowType,

                    'remarks' => $rowType === 'header'
                        ? null
                        : ($req['remarks'] ?? null),

                    'recommendation' => $rowType === 'header'
                        ? null
                        : ($req['recommendation'] ?? null),
                ];

                /*
                |--------------------------------------------------------------------------
                | UPDATE OR CREATE
                |--------------------------------------------------------------------------
                */

                if (!empty($req['id'])) {
                    $requirement = MandatoryRequirement::where(
                        'id_reference',
                        $id_reference
                    )
                        ->where('id', $req['id'])
                        ->firstOrFail();

                    $requirement->update($values);
                } else {
                    $requirement = MandatoryRequirement::create($values);
                }

                $savedIds[] = $requirement->id;

                /*
                |--------------------------------------------------------------------------
                | UPLOADS
                |--------------------------------------------------------------------------
                | Header rows should not receive uploaded files.
                */

                if (
                    $rowType !== 'header' &&
                    $request->hasFile("uploads.$index")
                ) {
                    $uploadedFiles = $request->file("uploads.$index");
                    $uploadTypes = $request->input(
                        "uploads_meta.$index",
                        []
                    );

                    foreach ($uploadedFiles as $fileIndex => $file) {
                        $type = $uploadTypes[$fileIndex] ?? 'document';

                        $requirementNo =
                            $requirement->requirement_no ?? ($index + 1);

                        $fileName =
                            Str::uuid() . '.' .
                            $file->getClientOriginalExtension();

                        $folder =
                            "mandatory_requirements/{$applicationType}/" .
                            "{$tenementName}/requirement_{$requirementNo}";

                        $path = $file->storeAs(
                            $folder,
                            $fileName,
                            'public'
                        );

                        $this->backupFile(
                            $file,
                            $folder,
                            $fileName
                        );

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

        // delete local
        Storage::disk('public')->delete($upload->file_path);

        // delete backup
        $this->deleteBackupFile(
            dirname($upload->file_path),
            $upload->file_path
        );

        $upload->delete();

        return response()->json(['message' => 'Upload deleted successfully']);
    }

    private function backupFile($file, $folder, $fileName)
    {
        try {
            $backupRoot = env('MTES_BACKUP_PATH');

            if (!$backupRoot) {
                return;
            }

            $backupFolder = rtrim($backupRoot, '\\/') . '\\' . str_replace('/', '\\', $folder);

            if (!is_dir($backupFolder)) {
                mkdir($backupFolder, 0777, true);
            }

            copy($file->getRealPath(), $backupFolder . '\\' . $fileName);

        } catch (\Throwable $e) {
            \Log::error('File backup failed: ' . $e->getMessage());
        }
    }

    private function deleteBackupFile($folder, $filePath)
    {
        if (!$filePath) return;

        $backupRoot = env('MTES_BACKUP_PATH');
        if (!$backupRoot) return;

        $backupPath = rtrim($backupRoot, '\\/') . '\\' . str_replace('/', '\\', $folder) . '\\' . basename($filePath);

        if (file_exists($backupPath)) {
            unlink($backupPath);
        }
    }
}