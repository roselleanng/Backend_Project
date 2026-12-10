<?php

namespace App\Http\Controllers;

use App\Models\MonitoringPCMRB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str; // Add this for generating random strings
use Exception;

class MonitoringPCMRBController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'meetings_conducted' => 'required|string',
            'province_huc' => 'required|string',
            'meeting_date' => 'nullable|date',
            'MOVpdf' => 'nullable|mimes:pdf|max:5120',
        ]);

        $filePath = null;

        if ($request->hasFile('MOVpdf')) {

            $file = $request->file('MOVpdf');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            // 🔹 SAVE LOCAL
            $filePath = $file->storeAs('PCMRB_Monitoring', $fileName, 'public');

            // 🔹 SAVE BACKUP
            $this->backupFile($file, 'PCMRB_Monitoring/MOVpdf', $fileName);
        }

        $MonitoringPCMRB = MonitoringPCMRB::create([
            'month' => $request->input('month'),
            'meetings_conducted' => $request->input('meetings_conducted'),
            'province_huc' => $request->input('province_huc'),
            'meeting_date' => $request->input('meeting_date'),
            'MOVpdf' => $filePath,
            'created_by' => $request->input('created_by'),
            'updated_by' => $request->input('created_by'),
        ]);

        return response()->json($MonitoringPCMRB);
    }

    public function index(Request $request)
    {
        $query = MonitoringPCMRB::query();

        if ($request->has('viewer') && $request->viewer == 1 && $request->filled('meetings_conducted')) {
            $approvedMeeting = strtolower(trim($request->meetings_conducted));

            $query->whereRaw('LOWER(meetings_conducted) LIKE ?', ['%' . $approvedMeeting . '%']);
        }

        return response()->json(
            $query->orderByDesc('meeting_date')->get()
        );
    }

    /**
     * Remove the specified MonitoringPCMRB entry from storage.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($ID)
    {
        $MonitoringPCMRB = MonitoringPCMRB::find($ID);

        if (!$MonitoringPCMRB) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            // 🔴 DELETE LOCAL FILE
            if ($MonitoringPCMRB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringPCMRB->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringPCMRB->MOVpdf);
            }

            // 🔴 DELETE BACKUP FILE
            $this->deleteBackupFile('PCMRB_Monitoring/MOVpdf', $MonitoringPCMRB->MOVpdf);

            // 🔴 DELETE RECORD
            $MonitoringPCMRB->delete();

            return response()->json(['message' => 'Entry deleted successfully']);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to delete entry',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified MonitoringPCMRB entry.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($ID)
    {
        $data = MonitoringPCMRB::find($ID);
        if ($data) {
            return response()->json($data);
        } else {
            return response()->json(['error' => 'Not found'], 404);
        }
    }

    /**
     * Update the specified MonitoringPCMRB entry in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $ID)
    {
        $MonitoringPCMRB = MonitoringPCMRB::find($ID);

        if (!$MonitoringPCMRB) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        $validatedData = $request->validate([
            'month' => 'required|string',
            'meetings_conducted' => 'required|string',
            'province_huc' => 'required|string',
            'meeting_date' => 'nullable|date',
            'MOVpdf' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // DELETE existing file
        if ($request->clear_MOVpdf == '1') {
            if ($MonitoringPCMRB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringPCMRB->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringPCMRB->MOVpdf);
            }

            $this->deleteBackupFile('PCMRB_Monitoring/MOVpdf', $MonitoringPCMRB->MOVpdf);

            $validatedData['MOVpdf'] = null;
        }

        // REPLACE with new file
        elseif ($request->hasFile('MOVpdf')) {
            if ($MonitoringPCMRB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringPCMRB->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringPCMRB->MOVpdf);
            }

            $this->deleteBackupFile('PCMRB_Monitoring/MOVpdf', $MonitoringPCMRB->MOVpdf);

            $file = $request->file('MOVpdf');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $fileName = $originalName . '_' . time() . '.' . $extension;

            $filePath = $file->storeAs('PCMRB_Monitoring', $fileName, 'public');

            $this->backupFile($file, 'PCMRB_Monitoring/MOVpdf', $fileName);

            $validatedData['MOVpdf'] = $filePath;
        }

        // KEEP existing file
        else {
            $validatedData['MOVpdf'] = $MonitoringPCMRB->MOVpdf;
        }

        $validatedData['updated_by'] = $request->input('updated_by');

        $MonitoringPCMRB->update($validatedData);

        return response()->json($MonitoringPCMRB);
    }

    public function deleteAll()
    {
        try {
    
            $files = MonitoringPCMRB::whereNotNull('MOVpdf')->pluck('MOVpdf');
    
            Storage::disk('public')->delete($files->toArray());
    
            MonitoringPCMRB::truncate();
    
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