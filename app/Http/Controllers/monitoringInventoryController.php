<?php

namespace App\Http\Controllers;

use App\Models\MonitoringInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str; // Add this for generating random strings
use Exception;

class MonitoringInventoryController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'province' => 'required|string',
            'city_municipality' => 'required | string',
            'barangay' => 'required | string',
            'sitio' => 'nullable | string',
            'travel_date_from' => 'nullable|date',
            'travel_date_to' => 'nullable|date',
            'report_date' => 'nullable|date',
            'transmittal_date' => 'nullable|date',
            'released_date' => 'nullable|date',
            'mmd_personnel' => 'nullable|string',
            'MOVpdf' => 'nullable|mimes:pdf|max:5120',
        ]);

        $filePath = null;

        if ($request->hasFile('MOVpdf')) {
            $file = $request->file('MOVpdf');

            // Check if the file is indeed a valid instance of UploadedFile
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $file = $request->file('MOVpdf');

                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $file->getClientOriginalExtension();
                $fileName = $originalName . '_' . time() . '.' . $extension;

                $filePath = $file->storeAs('Inventory', $fileName, 'public');

                $this->backupFile($file, 'Inventory/MOVpdf', $fileName);
            } else {
                return response()->json(['message' => 'Uploaded file is not valid'], 400);
            }
        }

        $MonitoringInventory = MonitoringInventory::create([
            'month' => $request->input('month'),
            'province' => $request->input('province'),
            'city_municipality' => $request->input('city_municipality'),
            'barangay' => $request->input('barangay'),
            'sitio' => $request->input('sitio'),
            'travel_date_from' => $request->input('travel_date_from'),
            'travel_date_to' => $request->input('travel_date_to'),
            'report_date' => $request->input('report_date'),
            'transmittal_date' => $request->input('transmittal_date'),
            'released_date' => $request->input('released_date'),
            'mmd_personnel' => $request->input('mmd_personnel'),
            'MOVpdf' => $filePath,
            'created_by' => $request->input('created_by'),
            'updated_by' => $request->input('created_by'),
        ]);

        return response()->json($MonitoringInventory);
    }

    /**
     * Display a listing of the MonitoringInventory entries.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = MonitoringInventory::query();

        if ($request->has('viewer') && $request->viewer == 1 && $request->filled('approved_location')) {
            $location = trim($request->approved_location);
            $parts = array_map('trim', explode('|', $location));

            if (count($parts) >= 1 && $parts[0] !== '') {
                $query->whereRaw('LOWER(province) = ?', [strtolower($parts[0])]);
            }

            if (count($parts) >= 2 && $parts[1] !== '') {
                $query->whereRaw('LOWER(city_municipality) = ?', [strtolower($parts[1])]);
            }

            if (count($parts) >= 3 && $parts[2] !== '') {
                $query->whereRaw('LOWER(barangay) = ?', [strtolower($parts[2])]);
            }
        }

        return response()->json(
            $query->orderByDesc('released_date')->get()
        );
    }

    /**
     * Remove the specified MonitoringInventory entry from storage.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $MonitoringInventory = MonitoringInventory::find($id);

        if (!$MonitoringInventory) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            // 🔴 DELETE LOCAL FILE
            if ($MonitoringInventory->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInventory->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringInventory->MOVpdf);
            }

            // 🔴 DELETE BACKUP FILE
            $this->deleteBackupFile('Inventory/MOVpdf', $MonitoringInventory->MOVpdf);

            // 🔴 DELETE RECORD
            $MonitoringInventory->delete();

            return response()->json(['message' => 'Entry deleted successfully']);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to delete entry',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified MonitoringInventory entry in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        $MonitoringInventory = MonitoringInventory::find($id);

        if (!$MonitoringInventory) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        $validatedData = $request->validate([
            'month' => 'required|string',
            'province' => 'required|string',
            'city_municipality' => 'required|string',
            'barangay' => 'required|string',
            'sitio' => 'nullable|string',
            'travel_date_from' => 'nullable|date',
            'travel_date_to' => 'nullable|date',
            'report_date' => 'nullable|date',
            'transmittal_date' => 'nullable|date',
            'released_date' => 'nullable|date',
            'mmd_personnel' => 'nullable|string',
            'MOVpdf' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // DELETE (checkbox)
        if ($request->clear_MOVpdf == '1') {

            if ($MonitoringInventory->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInventory->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringInventory->MOVpdf);
            }

            $this->deleteBackupFile('Inventory/MOVpdf', $MonitoringInventory->MOVpdf);

            $validatedData['MOVpdf'] = null;
        }

        // REPLACE (new file)
        elseif ($request->hasFile('MOVpdf')) {

            if ($MonitoringInventory->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInventory->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringInventory->MOVpdf);
            }

            $this->deleteBackupFile('Inventory/MOVpdf', $MonitoringInventory->MOVpdf);

            $file = $request->file('MOVpdf');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $fileName = $originalName . '_' . time() . '.' . $extension;

            $filePath = $file->storeAs('Inventory', $fileName, 'public');

            $this->backupFile($file, 'Inventory/MOVpdf', $fileName);

            $validatedData['MOVpdf'] = $filePath;
        }

        // KEEP EXISTING
        else {
            $validatedData['MOVpdf'] = $MonitoringInventory->MOVpdf;
        }

        $validatedData['updated_by'] = $request->input('updated_by');

        $MonitoringInventory->update($validatedData);

        return response()->json($MonitoringInventory);
    }

    public function show($ID)
    {
        $data = MonitoringInventory::find($ID);
        if ($data) {
            return response()->json($data);
        } else {
            return response()->json(['error' => 'Not found'], 404);
        }
    }

    public function deleteAll()
    {
        try {
    
            $files = MonitoringInventory::whereNotNull('MOVpdf')->pluck('MOVpdf');
    
            Storage::disk('public')->delete($files->toArray());
    
            MonitoringInventory::truncate();
    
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

                if (!$backupRoot) {
                    return;
                }

                $backupFolder = rtrim($backupRoot, '\\/') . '\\' . str_replace('/', '\\', $folder);

                if (!is_dir($backupFolder)) {
                    mkdir($backupFolder, 0777, true);
                }

                copy($file->getRealPath(), $backupFolder . '\\' . $fileName);

            } catch (\Throwable $e) {
                \Log::error('OSTC backup failed: ' . $e->getMessage());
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
