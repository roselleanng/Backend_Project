<?php

namespace App\Http\Controllers;

use App\Models\MonitoringInvestigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Exception;

class MonitoringInvestigationController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'text_field' => 'required|string',
            'complainant' => 'required|string',
            'complaint_received' => 'required|string',
            'province' => 'required|string',
            'city_municipality' => 'required|string',
            'barangay' => 'required|string',
            'sitio' => 'nullable|string',
            'date_acted' => 'nullable|date',
            'report_date' => 'nullable|date',
            'transmittal_date' => 'nullable|date',
            'released_date' => 'nullable|date',
            'mmd_personnel' => 'nullable|string',
            'remarks' => 'nullable|string',
            'HistoricalData' => 'nullable|mimes:pdf|max:5120',
            'MOVpdf' => 'nullable|mimes:pdf|max:5120',
            'coordinates' => 'nullable|string',
        ]);

        $filePath = null;
        $filePath2 = null;

        if ($request->hasFile('MOVpdf')) {
            $file = $request->file('MOVpdf');
            $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();

            $filePath = $file->storeAs('Investigation', $fileName, 'public');
            $this->backupFile($file, 'Investigation/MOVpdf', $fileName);
        }

        if ($request->hasFile('HistoricalData')) {
            $file = $request->file('HistoricalData');
            $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();

            $filePath2 = $file->storeAs('Investigation', $fileName, 'public');
            $this->backupFile($file, 'Investigation/HistoricalData', $fileName);
        }

        $MonitoringInvestigation = MonitoringInvestigation::create([
            'month' => $request->input('month'),
            'text_field' => $request->input('text_field'),
            'complainant' => $request->input('complainant'),
            'complaint_received' => $request->input('complaint_received'),
            'province' => $request->input('province'),
            'city_municipality' => $request->input('city_municipality'),
            'barangay' => $request->input('barangay'),
            'sitio' => $request->input('sitio'),
            'date_acted' => $request->input('date_acted'),
            'report_date' => $request->input('report_date'),
            'transmittal_date' => $request->input('transmittal_date'),
            'released_date' => $request->input('released_date'),
            'mmd_personnel' => $request->input('mmd_personnel'),
            'remarks' => $request->input('remarks'),
            'HistoricalData' => $filePath2,
            'MOVpdf' => $filePath,
            'coordinates' => $request->input('coordinates'),
            'created_by' => $request->input('created_by'),
            'updated_by' => $request->input('created_by'),
        ]);

        return response()->json($MonitoringInvestigation);
    }

    public function index(Request $request)
    {
        $query = MonitoringInvestigation::query();

        if ($request->has('viewer') && $request->viewer == 1 && $request->filled('complainant')) {
            $approvedComplainant = strtolower(trim($request->complainant));
            $query->whereRaw('LOWER(complainant) LIKE ?', ['%' . $approvedComplainant . '%']);
        }

        return response()->json($query->orderByDesc('released_date')->get());
    }

    public function destroy($ID)
    {
        $MonitoringInvestigation = MonitoringInvestigation::find($ID);

        if (!$MonitoringInvestigation) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            if ($MonitoringInvestigation->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInvestigation->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringInvestigation->MOVpdf);
            }

            $this->deleteBackupFile('Investigation/MOVpdf', $MonitoringInvestigation->MOVpdf);

            if ($MonitoringInvestigation->HistoricalData &&
                Storage::disk('public')->exists($MonitoringInvestigation->HistoricalData)) {
                Storage::disk('public')->delete($MonitoringInvestigation->HistoricalData);
            }

            $this->deleteBackupFile('Investigation/HistoricalData', $MonitoringInvestigation->HistoricalData);

            $MonitoringInvestigation->delete();

            return response()->json(['message' => 'Entry deleted successfully']);

        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to delete entry',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($ID)
    {
        $data = MonitoringInvestigation::find($ID);

        if ($data) {
            return response()->json($data);
        }

        return response()->json(['error' => 'Not found'], 404);
    }

    public function update(Request $request, $ID)
    {
        $MonitoringInvestigation = MonitoringInvestigation::find($ID);

        if (!$MonitoringInvestigation) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        $validatedData = $request->validate([
            'month' => 'required|string',
            'text_field' => 'required|string',
            'complainant' => 'required|string',
            'complaint_received' => 'required|string',
            'province' => 'required|string',
            'city_municipality' => 'required|string',
            'barangay' => 'required|string',
            'sitio' => 'nullable|string',
            'date_acted' => 'nullable|date',
            'report_date' => 'nullable|date',
            'transmittal_date' => 'nullable|date',
            'released_date' => 'nullable|date',
            'mmd_personnel' => 'nullable|string',
            'remarks' => 'nullable|string',
            'HistoricalData' => 'nullable|file|mimes:pdf|max:5120',
            'MOVpdf' => 'nullable|file|mimes:pdf|max:5120',
            'coordinates' => 'nullable|string',
        ]);

        if ($request->clear_MOVpdf == '1') {
            if ($MonitoringInvestigation->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInvestigation->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringInvestigation->MOVpdf);
            }

            $this->deleteBackupFile('Investigation/MOVpdf', $MonitoringInvestigation->MOVpdf);
            $validatedData['MOVpdf'] = null;
        }
        elseif ($request->hasFile('MOVpdf')) {
            if ($MonitoringInvestigation->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInvestigation->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringInvestigation->MOVpdf);
            }

            $this->deleteBackupFile('Investigation/MOVpdf', $MonitoringInvestigation->MOVpdf);

            $file = $request->file('MOVpdf');
            $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();

            $validatedData['MOVpdf'] = $file->storeAs('Investigation', $fileName, 'public');
            $this->backupFile($file, 'Investigation/MOVpdf', $fileName);
        }
        else {
            $validatedData['MOVpdf'] = $MonitoringInvestigation->MOVpdf;
        }

        if ($request->clear_HistoricalData == '1') {
            if ($MonitoringInvestigation->HistoricalData &&
                Storage::disk('public')->exists($MonitoringInvestigation->HistoricalData)) {
                Storage::disk('public')->delete($MonitoringInvestigation->HistoricalData);
            }

            $this->deleteBackupFile('Investigation/HistoricalData', $MonitoringInvestigation->HistoricalData);
            $validatedData['HistoricalData'] = null;
        }
        elseif ($request->hasFile('HistoricalData')) {
            if ($MonitoringInvestigation->HistoricalData &&
                Storage::disk('public')->exists($MonitoringInvestigation->HistoricalData)) {
                Storage::disk('public')->delete($MonitoringInvestigation->HistoricalData);
            }

            $this->deleteBackupFile('Investigation/HistoricalData', $MonitoringInvestigation->HistoricalData);

            $file = $request->file('HistoricalData');
            $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '_' . time() . '.' . $file->getClientOriginalExtension();

            $validatedData['HistoricalData'] = $file->storeAs('Investigation', $fileName, 'public');
            $this->backupFile($file, 'Investigation/HistoricalData', $fileName);
        }
        else {
            $validatedData['HistoricalData'] = $MonitoringInvestigation->HistoricalData;
        }

        $validatedData['updated_by'] = $request->input('updated_by');

        $MonitoringInvestigation->update($validatedData);

        return response()->json($MonitoringInvestigation, 200);
    }

    public function deleteAll()
    {
        try {
            $movFiles = MonitoringInvestigation::whereNotNull('MOVpdf')->pluck('MOVpdf');
            $historicalFiles = MonitoringInvestigation::whereNotNull('HistoricalData')->pluck('HistoricalData');

            Storage::disk('public')->delete($movFiles->toArray());
            Storage::disk('public')->delete($historicalFiles->toArray());

            foreach ($movFiles as $file) {
                $this->deleteBackupFile('Investigation/MOVpdf', $file);
            }

            foreach ($historicalFiles as $file) {
                $this->deleteBackupFile('Investigation/HistoricalData', $file);
            }

            MonitoringInvestigation::truncate();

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
            \Log::error('Investigation backup failed: ' . $e->getMessage());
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