<?php

namespace App\Http\Controllers;

use App\Models\MonitoringOSTC;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str; // Add this for generating random strings

use Exception;

class MonitoringOSTCController extends Controller
{
    /**
     * Store a newly created MonitoringOSTC entry in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        
        // Validate the incoming request data
        $validatedData = $request->validate([
            'client' => 'required|string',
            'certification_no' => 'required|string',
            'kind_of_sample' => 'required|string',
            'weight' => 'required|string',
            'source_origin' => 'required|string',
            'destination' => 'required|string',
            'received_ord' => 'nullable|date',
            'received_mmd' => 'nullable|date',
            'payment_date' => 'nullable|date',
            'sample_inspection' => 'nullable|date',
            'issued' => 'required|date',
            'mmd_personnel' => 'nullable|string',
            'MOVpdf' => 'nullable|mimes:pdf|max:5120', // Ensure the file is a PDF and max size is 5MB
        ]);

        // Initialize the file path variable
        //$filePath = '';

        // Check if the request contains a file named 'MOVpdf'
        //if ($request->hasFile('MOVpdf')) {
           // $file = $request->file('MOVpdf');
            //$filePath = $file->store('public/OSTC');
        //}

        $filePath = null;

        if ($request->hasFile('MOVpdf')) {
            $file = $request->file('MOVpdf');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $fileName = $originalName . '_' . time() . '.' . $extension;

            $filePath = $file->storeAs('OSTC', $fileName, 'public');

            $this->backupFile($file, 'OSTC/MOVpdf', $fileName);
        }

        $validatedData['created_by'] = $request->user()->id ?? $request->input('created_by');
        $validatedData['updated_by'] = $request->user()->id ?? $request->input('created_by');

        $MonitoringOSTC = MonitoringOSTC::create(array_merge($validatedData, [
            'MOVpdf' => $filePath
        ]));

        // Return the newly created entry as a JSON response
        return response()->json($MonitoringOSTC);
    }

    /**
     * Display a listing of the MonitoringOSTC entries.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = MonitoringOSTC::query();

        if ($request->has('viewer') && $request->viewer == 1 && $request->filled('client')) {
            $approvedName = strtolower(trim($request->client));
            $query->whereRaw('LOWER(client) LIKE ?', ['%' . $approvedName . '%']);
        }

        return response()->json(
            $query->orderByDesc('issued')->get()
        );
    }

    /**
     * Remove the specified MonitoringOSTC entry from storage.
     *
     * @param  int  $no
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($no)
    {
        $MonitoringOSTC = MonitoringOSTC::find($no);

        if (!$MonitoringOSTC) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            if ($MonitoringOSTC->MOVpdf && Storage::disk('public')->exists($MonitoringOSTC->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringOSTC->MOVpdf);
            }

            $this->deleteBackupFile('OSTC/MOVpdf', $MonitoringOSTC->MOVpdf);

            $MonitoringOSTC->delete();

            return response()->json(['message' => 'Entry deleted successfully']);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Failed to delete entry',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified MonitoringOSTC entry.
     *
     * @param  int  $no
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($no)
    {
        $data = MonitoringOSTC::find($no);
        if ($data) {
            return response()->json($data);
        } else {
            return response()->json(['error' => 'Not found'], 404);
        }
    }

    /**
     * Update the specified MonitoringOSTC entry in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $no
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $no)
    {
        $MonitoringOSTC = MonitoringOSTC::find($no);

        if (!$MonitoringOSTC) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        $request->merge([
            'received_ord' => $request->received_ord ?: null,
            'received_mmd' => $request->received_mmd ?: null,
            'payment_date' => $request->payment_date ?: null,
            'sample_inspection' => $request->sample_inspection ?: null,
            'mmd_personnel' => $request->mmd_personnel ?: null,
        ]);

        $validatedData = $request->validate([
            'client' => 'required|string',
            'certification_no' => 'required|string',
            'kind_of_sample' => 'required|string',
            'weight' => 'required|string',
            'source_origin' => 'required|string',
            'destination' => 'required|string',
            'received_ord' => 'nullable|date',
            'received_mmd' => 'nullable|date',
            'payment_date' => 'nullable|date',
            'sample_inspection' => 'nullable|date',
            'issued' => 'required|date',
            'mmd_personnel' => 'nullable|string',
            'MOVpdf' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        // DELETE existing file
        if ($request->clear_MOVpdf == '1') {
            if ($MonitoringOSTC->MOVpdf && Storage::disk('public')->exists($MonitoringOSTC->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringOSTC->MOVpdf);
            }

            $this->deleteBackupFile('OSTC/MOVpdf', $MonitoringOSTC->MOVpdf);

            $validatedData['MOVpdf'] = null;
        }

        // REPLACE with new file
        elseif ($request->hasFile('MOVpdf')) {
            if ($MonitoringOSTC->MOVpdf && Storage::disk('public')->exists($MonitoringOSTC->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringOSTC->MOVpdf);
            }

            $this->deleteBackupFile('OSTC/MOVpdf', $MonitoringOSTC->MOVpdf);

            $file = $request->file('MOVpdf');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $fileName = $originalName . '_' . time() . '.' . $extension;

            $filePath = $file->storeAs('OSTC', $fileName, 'public');

            $this->backupFile($file, 'OSTC/MOVpdf', $fileName);

            $validatedData['MOVpdf'] = $filePath;
        }

        // KEEP existing file
        else {
            $validatedData['MOVpdf'] = $MonitoringOSTC->MOVpdf;
        }

        $validatedData['updated_by'] = $request->user()->id ?? $request->input('updated_by');

        $MonitoringOSTC->update($validatedData);

        return response()->json($MonitoringOSTC);
    }

    public function deleteAll()
    {
        try {
    
            $files = MonitoringOSTC::whereNotNull('MOVpdf')->pluck('MOVpdf');
    
            Storage::disk('public')->delete($files->toArray());
    
            MonitoringOSTC::truncate();
    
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
