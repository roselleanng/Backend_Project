<?php

namespace App\Http\Controllers;

use App\Models\MonitoringMB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str; // Add this for generating random strings
use Exception;

class MonitoringMBController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'petitioner' => 'required|string',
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

            'MOVpdf' => 'nullable|mimes:pdf|max:5120',
            'map' => 'nullable|mimes:jpeg|max:5120',
        ]);

        $filePath_a = null;
        $filePath_b = null;

        // STORE MOVpdf
        if ($request->hasFile('MOVpdf')) {
            $file = $request->file('MOVpdf');
            $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();

            $filePath_a = $file->storeAs('Minahang_Bayan_Monitoring', $fileName, 'public');
            $this->backupFile($file, 'Minahang_Bayan_Monitoring/MOVpdf', $fileName);
        }

        // STORE map
        if ($request->hasFile('map')) {
            $file = $request->file('map');
            $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();

            $filePath_b = $file->storeAs('Minahang_Bayan_Monitoring', $fileName, 'public');
            $this->backupFile($file, 'Minahang_Bayan_Monitoring/map', $fileName);
        }

        $MonitoringMB = MonitoringMB::create([
            'month' => $request->input('month'),
            'petitioner' => $request->input('petitioner'),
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

            'MOVpdf' => $filePath_a,
            'map' => $filePath_b,

            'created_by' => $request->input('created_by'),
            'updated_by' => $request->input('created_by'),
        ]);

        return response()->json($MonitoringMB, 201);
    }

    public function index(Request $request)
    {
        $query = MonitoringMB::query();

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
            $query->orderByDesc('released_date')->get(),
            200
        );
    }

    /**
     * Remove the specified MonitoringMB entry from storage.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($ID)
    {
        $MonitoringMB = MonitoringMB::find($ID);

        if (!$MonitoringMB) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            // 🔴 DELETE LOCAL MOV
            if ($MonitoringMB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringMB->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringMB->MOVpdf);
            }

            // 🔴 DELETE BACKUP MOV
            $this->deleteBackupFile('Minahang_Bayan_Monitoring/MOVpdf', $MonitoringMB->MOVpdf);

            // 🔴 DELETE LOCAL MAP
            if ($MonitoringMB->map &&
                Storage::disk('public')->exists($MonitoringMB->map)) {

                Storage::disk('public')->delete($MonitoringMB->map);
            }

            // 🔴 DELETE BACKUP MAP
            $this->deleteBackupFile('Minahang_Bayan_Monitoring/map', $MonitoringMB->map);

            // 🔴 DELETE RECORD
            $MonitoringMB->delete();

            return response()->json(['message' => 'Entry deleted successfully']);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to delete entry',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified MonitoringMB entry.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($ID)
    {
        $data = MonitoringMB::find($ID);
        if ($data) {
            return response()->json($data);
        } else {
            return response()->json(['error' => 'Not found'], 404);
        }
    }

/**
 * Update the specified MonitoringMB entry in storage.
 *
 * @param  \Illuminate\Http\Request  $request
 * @param  int  $ID
 * @return \Illuminate\Http\JsonResponse
 */
    public function update(Request $request, $ID)
    {
        $MonitoringMB = MonitoringMB::find($ID);

        if (!$MonitoringMB) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        $validatedData = $request->validate([
            'month' => 'required|string',
            'petitioner' => 'required|string',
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
            'map' => 'nullable|file|mimes:jpeg,jpg,png|max:5120',
        ]);
        
                if ($request->clear_MOVpdf == '1') {
                    if ($MonitoringMB->MOVpdf && Storage::disk('public')->exists($MonitoringMB->MOVpdf)) {
                        Storage::disk('public')->delete($MonitoringMB->MOVpdf);
                    }

                    $this->deleteBackupFile('Minahang_Bayan_Monitoring/MOVpdf', $MonitoringMB->MOVpdf);
                    $validatedData['MOVpdf'] = null;
                }
                elseif ($request->hasFile('MOVpdf')) {
                    if ($MonitoringMB->MOVpdf && Storage::disk('public')->exists($MonitoringMB->MOVpdf)) {
                        Storage::disk('public')->delete($MonitoringMB->MOVpdf);
                    }

                    $this->deleteBackupFile('Minahang_Bayan_Monitoring/MOVpdf', $MonitoringMB->MOVpdf);

                    $file = $request->file('MOVpdf');
                    $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();

                    $validatedData['MOVpdf'] = $file->storeAs('Minahang_Bayan_Monitoring', $fileName, 'public');
                    $this->backupFile($file, 'Minahang_Bayan_Monitoring/MOVpdf', $fileName);
                }
                else {
                    $validatedData['MOVpdf'] = $MonitoringMB->MOVpdf;
                }

                if ($request->clear_map == '1') {
            if ($MonitoringMB->map && Storage::disk('public')->exists($MonitoringMB->map)) {
                Storage::disk('public')->delete($MonitoringMB->map);
            }

            $this->deleteBackupFile('Minahang_Bayan_Monitoring/map', $MonitoringMB->map);
            $validatedData['map'] = null;
        }
        elseif ($request->hasFile('map')) {
            if ($MonitoringMB->map && Storage::disk('public')->exists($MonitoringMB->map)) {
                Storage::disk('public')->delete($MonitoringMB->map);
            }

            $this->deleteBackupFile('Minahang_Bayan_Monitoring/map', $MonitoringMB->map);

            $file = $request->file('map');
            $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();

            $validatedData['map'] = $file->storeAs('Minahang_Bayan_Monitoring', $fileName, 'public');
            $this->backupFile($file, 'Minahang_Bayan_Monitoring/map', $fileName);
        }
        else {
            $validatedData['map'] = $MonitoringMB->map;
        }

        $validatedData['updated_by'] = $request->input('updated_by');
        $MonitoringMB->update($validatedData);
        return response()->json($MonitoringMB, 200);
    }

    public function deleteAll()
    {
        try {

            $files = MonitoringMB::whereNotNull('MOVpdf')->pluck('MOVpdf');

            Storage::disk('public')->delete($files->toArray());

            MonitoringMB::truncate();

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
            \Log::error('MB backup failed: ' . $e->getMessage());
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
