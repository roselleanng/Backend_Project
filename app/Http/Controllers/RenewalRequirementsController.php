<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RenewalRequirement;
use App\Models\RenewalRequirementUpload;
use App\Models\Details;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class RenewalRequirementsController extends Controller
{
    public function index($id_reference)
    {
        try {
            $requirements = RenewalRequirement::with('uploads')
                ->where('id_reference', $id_reference)
                ->orderBy('requirement_no')
                ->get();

            return response()->json($requirements);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to fetch renewal requirements',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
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

        DB::beginTransaction();

        try {
            $savedIds = [];

            foreach ($requirements as $index => $req) {
                $requirement = RenewalRequirement::updateOrCreate(
                    [
                        'id' => $req['id'] ?? null
                    ],
                    [
                        'id_reference' => $id_reference,
                        'requirement_no' => $req['requirement_no'] ?? ($index + 1),
                        'requirement_text' => $req['requirement_text'] ?? '',
                        'type' => $req['type'] ?? 'requirement',
                        'remarks' => $req['remarks'] ?? null,
                        'recommendation' => $req['recommendation'] ?? null,
                    ]
                );

                $savedIds[] = $requirement->id;

                if (($req['type'] ?? 'requirement') !== 'note' && $request->hasFile("uploads.$index")) {
                    $uploadedFiles = $request->file("uploads.$index");
                    $uploadTypes = $request->input("uploads_meta.$index", []);

                    foreach ($uploadedFiles as $fileIndex => $file) {
                        $type = $uploadTypes[$fileIndex] ?? 'document';
                        $requirementNo = $requirement->requirement_no ?? ($index + 1);

                        $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
                        $folder = "renewal_requirements/{$applicationType}/{$tenementName}/requirement_{$requirementNo}";

                        $path = $file->storeAs($folder, $fileName, 'public');
                        $this->backupFile($file, $folder, $fileName);

                        RenewalRequirementUpload::create([
                            'renewal_requirement_id' => $requirement->id,
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $path,
                            'file_type' => $type,
                        ]);
                    }
                }
            }

            RenewalRequirement::where('id_reference', $id_reference)
                ->whereNotIn('id', $savedIds)
                ->delete();

            DB::commit();

            return response()->json([
                'message' => 'Renewal requirements updated successfully'
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Update failed',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
    }

    public function deleteUpload($id)
    {
        $upload = RenewalRequirementUpload::findOrFail($id);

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