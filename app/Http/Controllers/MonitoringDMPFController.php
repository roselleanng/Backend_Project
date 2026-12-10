<?php

namespace App\Http\Controllers;

use App\Models\MonitoringDMPF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str; // Add this for generating random strings
use Exception;

class MonitoringDMPFController extends Controller
{
    /**
     * Store a newly created MonitoringDMPF entry in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'month' => 'required|string',
            'dmpf_endorsed' => 'required|string',
            'filing_date' => 'nullable|date',
            'endorsed' => 'nullable|date',
            'transmittal' => 'nullable|date',
            'released' => 'nullable|date',
            'MOVpdf' => 'nullable|mimes:pdf|max:5120',
        ]);

        $filePath = null;

        if ($request->hasFile('MOVpdf')) {

            $file = $request->file('MOVpdf');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            // 🔹 SAVE LOCAL
            $filePath = $file->storeAs('DMPF', $fileName, 'public');

            // 🔹 SAVE BACKUP
            $this->backupFile($file, 'DMPF/MOVpdf', $fileName);
        }

        $MonitoringDMPF = MonitoringDMPF::create([
            'month' => $request->input('month'),
            'dmpf_endorsed' => $request->input('dmpf_endorsed'),
            'filing_date' => $request->input('filing_date'),
            'endorsed' => $request->input('endorsed'),
            'transmittal' => $request->input('transmittal'),
            'released' => $request->input('released'),
            'MOVpdf' => $filePath,
            'created_by' => $request->input('created_by'),
            'updated_by' => $request->input('created_by'),
        ]);

        return response()->json($MonitoringDMPF, 201);
    }

    /**
     * Display a listing of the MonitoringDMPF entries.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = MonitoringDMPF::query();

        if ($request->has('viewer') && $request->viewer == 1 && $request->filled('dmpf_endorsed')) {
            $approvedDmpf = strtolower(trim($request->dmpf_endorsed));

            $query->whereRaw('LOWER(dmpf_endorsed) LIKE ?', ['%' . $approvedDmpf . '%']);
        }

        return response()->json(
            $query->orderByDesc('released')->get()
        );
    }

    /**
     * Remove the specified MonitoringDMPF entry from storage.
     *
     * @param  int  $no
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($no)
    {
        $MonitoringDMPF = MonitoringDMPF::find($no);

        if (!$MonitoringDMPF) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            // delete local file
            if ($MonitoringDMPF->MOVpdf &&
                Storage::disk('public')->exists($MonitoringDMPF->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringDMPF->MOVpdf);
            }

            // delete backup file
            $this->deleteBackupFile('DMPF/MOVpdf', $MonitoringDMPF->MOVpdf);

            // delete database record
            $MonitoringDMPF->delete();

            return response()->json(['message' => 'Entry deleted successfully']);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to delete entry',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified MonitoringDMPF entry.
     *
     * @param  int  $no
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($no)
    {
        $data = MonitoringDMPF::find($no);
        if ($data) {
            return response()->json($data);
        } else {
            return response()->json(['error' => 'Not found'], 404);
        }
    }

    /**
     * Update the specified MonitoringDMPF entry in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $no
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $no)
    {
        $MonitoringDMPF = MonitoringDMPF::find($no);

        if (!$MonitoringDMPF) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        $validatedData = $request->validate([
            'month' => 'required|string',
            'dmpf_endorsed' => 'required|string',
            'filing_date' => 'nullable|date',
            'endorsed' => 'nullable|date',
            'transmittal' => 'nullable|date',
            'released' => 'nullable|date',
            'MOVpdf' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // DELETE existing file
        if ($request->clear_MOVpdf == '1') {
            if ($MonitoringDMPF->MOVpdf &&
                Storage::disk('public')->exists($MonitoringDMPF->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringDMPF->MOVpdf);
            }

            $this->deleteBackupFile('DMPF/MOVpdf', $MonitoringDMPF->MOVpdf);

            $validatedData['MOVpdf'] = null;
        }

        // REPLACE with new file
        elseif ($request->hasFile('MOVpdf')) {
            if ($MonitoringDMPF->MOVpdf &&
                Storage::disk('public')->exists($MonitoringDMPF->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringDMPF->MOVpdf);
            }

            $this->deleteBackupFile('DMPF/MOVpdf', $MonitoringDMPF->MOVpdf);

            $file = $request->file('MOVpdf');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $filePath = $file->storeAs('DMPF', $fileName, 'public');

            $this->backupFile($file, 'DMPF/MOVpdf', $fileName);

            $validatedData['MOVpdf'] = $filePath;
        }

        // KEEP existing file
        else {
            $validatedData['MOVpdf'] = $MonitoringDMPF->MOVpdf;
        }

        $validatedData['updated_by'] = $request->input('updated_by');

        $MonitoringDMPF->update($validatedData);

        return response()->json($MonitoringDMPF);
    }

    public function deleteAll()
    {
        try {
    
            $files = MonitoringDMPF::whereNotNull('MOVpdf')->pluck('MOVpdf');
    
            Storage::disk('public')->delete($files->toArray());
            MonitoringDMPF::truncate();
    
            return response()->json([
                'message' => 'All entries deleted successfully'
            ]);
    
        } catch (Exception $e) {
    
            return response()->json([
                'message' => 'Failed to delete all entries',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    private function backupFile($file, $folder, $fileName)
    {
        try {
            $backupRoot = env('MTSS_BACKUP_PATH');
            if (!$backupRoot) return;

            $backupFolder = rtrim($backupRoot, '\\/') . '\\' . str_replace('/', '\\', $folder);

            if (!is_dir($backupFolder)) {
                mkdir($backupFolder, 0777, true);
            }

            copy($file->getRealPath(), $backupFolder . '\\' . $fileName);

        } catch (\Throwable $e) {
            \Log::error('DMPF backup failed: ' . $e->getMessage());
        }
    }

    private function deleteBackupFile($folder, $filePath)
    {
        if (!$filePath) return;

        $backupRoot = env('MTSS_BACKUP_PATH');
        if (!$backupRoot) return;

        $backupPath = rtrim($backupRoot, '\\/') . '\\' . str_replace('/', '\\', $folder) . '\\' . basename($filePath);

        if (file_exists($backupPath)) {
            unlink($backupPath);
        }
    }
}
