<?php

namespace App\Http\Controllers;

use App\Models\MonitoringWPM;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str; // Add this for generating random strings
use Exception;

class MonitoringWPMController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'text_field' => 'required|string',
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
                //$filePath = $file->store('public/Work_Program_Monitoring');
                $filePath = $request->file('MOVpdf')->store('Work_Program_Monitoring', 'public');
            } else {
                return response()->json(['message' => 'Uploaded file is not valid'], 400);
            }
        }

        $MonitoringWPM = MonitoringWPM::create([
            'month' => $request->input('month'),
            'text_field' => $request->input('text_field'),
            'travel_date_from' => $request->travel_date_from ?: null,
            'travel_date_to' => $request->travel_date_to ?: null,
            'report_date' => $request->report_date ?: null,
            'transmittal_date' => $request->transmittal_date ?: null,
            'released_date' => $request->released_date ?: null,
            'mmd_personnel' => $request->input('mmd_personnel'),
            'MOVpdf' => $filePath,
        ]);

        return response()->json($MonitoringWPM);
    }

    public function index()
    {
        return response()->json(MonitoringWPM::all());
    }

    /**
     * Remove the specified MonitoringWPM entry from storage.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($ID)
    {
        $MonitoringWPM = MonitoringWPM::find($ID);

        if (!$MonitoringWPM) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            if ($MonitoringWPM->MOVpdf &&
            Storage::disk('public')->exists($MonitoringWPM->MOVpdf)) {
        
            Storage::disk('public')->delete($MonitoringWPM->MOVpdf);
        }

            $MonitoringWPM->delete();
            return response()->json(['message' => 'Entry deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to delete entry', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified MonitoringWPM entry.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($ID)
    {
        $data = MonitoringWPM::find($ID);
        if ($data) {
            return response()->json($data);
        } else {
            return response()->json(['error' => 'Not found'], 404);
        }
    }

    /**
     * Update the specified MonitoringWPM entry in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $ID)
    {
        $MonitoringWPM = MonitoringWPM::find($ID);
    
        if (!$MonitoringWPM) {
            return response()->json(['message' => 'Entry not found'], 404);
        }
    
        $validatedData = $request->validate([
            'month' => 'required|string',
            'text_field' => 'required|string',
            'travel_date_from' => 'nullable|date',
            'travel_date_to' => 'nullable|date',
            'report_date' => 'nullable|date',
            'transmittal_date' => 'nullable|date',
            'released_date' => 'nullable|date',
            'mmd_personnel' => 'nullable|string',
            'MOVpdf' => 'nullable|file|mimes:pdf|max:5120',
        ]);
        
        $validatedData['travel_date_from'] = $validatedData['travel_date_from'] ?? null;
        $validatedData['travel_date_to'] = $validatedData['travel_date_to'] ?? null;
        $validatedData['report_date'] = $validatedData['report_date'] ?? null;
        $validatedData['transmittal_date'] = $validatedData['transmittal_date'] ?? null;
        $validatedData['released_date'] = $validatedData['released_date'] ?? null;
    
        /*
        |--------------------------------------------------------------------------
        | 1️⃣ DELETE EXISTING FILE (If Checkbox Checked)
        |--------------------------------------------------------------------------
        */
        if ($request->clear_MOVpdf == '1') {
    
            if ($MonitoringWPM->MOVpdf &&
                Storage::disk('public')->exists($MonitoringWPM->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringWPM->MOVpdf);
            }
    
            $validatedData['MOVpdf'] = null;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 2️⃣ HANDLE NEW FILE UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('MOVpdf')) {
    
            if ($MonitoringWPM->MOVpdf &&
                Storage::disk('public')->exists($MonitoringWPM->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringWPM->MOVpdf);
            }
    
            $filePath = $request->file('MOVpdf')
                                ->store('Work_Program_Monitoring', 'public');
    
            $validatedData['MOVpdf'] = $filePath;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 3️⃣ KEEP EXISTING FILE IF NOTHING CHANGED
        |--------------------------------------------------------------------------
        */
        if (!$request->hasFile('MOVpdf') && $request->clear_MOVpdf != '1') {
            $validatedData['MOVpdf'] = $MonitoringWPM->MOVpdf;
        }
    
        $MonitoringWPM->update($validatedData);
    
        return response()->json($MonitoringWPM);
    }

    public function deleteAll()
    {
        try {
    
            $files = MonitoringWPM::whereNotNull('MOVpdf')->pluck('MOVpdf');
    
            Storage::disk('public')->delete($files->toArray());
    
            MonitoringWPM::truncate();
    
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
}