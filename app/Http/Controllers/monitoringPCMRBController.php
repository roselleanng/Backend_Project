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
            
            // Check if the file is indeed a valid instance of UploadedFile
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $filePath = $file->store('PCMRB_Monitoring', 'public');
            } else {
                return response()->json(['message' => 'Uploaded file is not valid'], 400);
            }
        }

        $MonitoringPCMRB = MonitoringPCMRB::create([
            'month' => $request->input('month'),
            'meetings_conducted' => $request->input('meetings_conducted'),
            'province_huc' => $request->input('province_huc'),
            'meeting_date' => $request->input('meeting_date'),
            'MOVpdf' => $filePath,
        ]);

        return response()->json($MonitoringPCMRB);
    }

    public function index()
    {
        return response()->json(MonitoringPCMRB::all());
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
            if ($MonitoringPCMRB->MOVpdf) {
                Storage::delete($MonitoringPCMRB->MOVpdf);
            }

            $MonitoringPCMRB->delete();
            return response()->json(['message' => 'Entry deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to delete entry', 'error' => $e->getMessage()], 500);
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
        
            // Validate the incoming request data
            $validatedData = $request->validate([
                'month' => 'required|string',
                'meetings_conducted' => 'required|string',
                'province_huc' => 'required|string',
                'meeting_date' => 'nullable|date',
                'MOVpdf' => 'nullable|file|mimes:pdf|max:5120',
               
            ]);
        
        /*
        |--------------------------------------------------------------------------
        | 1️⃣ DELETE EXISTING FILE (If Checkbox Checked)
        |--------------------------------------------------------------------------
        */
        if ($request->clear_MOVpdf == '1') {
    
            if ($MonitoringPCMRB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringPCMRB->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringPCMRB->MOVpdf);
            }
    
            $validatedData['MOVpdf'] = null;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 2️⃣ HANDLE NEW FILE UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('MOVpdf')) {
    
            if ($MonitoringPCMRB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringPCMRB->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringPCMRB->MOVpdf);
            }
    
            $filePath = $request->file('MOVpdf')
                                ->store('WPCMRB_Monitoring', 'public');
    
            $validatedData['MOVpdf'] = $filePath;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 3️⃣ KEEP EXISTING FILE IF NOTHING CHANGED
        |--------------------------------------------------------------------------
        */
        if (!$request->hasFile('MOVpdf') && $request->clear_MOVpdf != '1') {
            $validatedData['MOVpdf'] = $MonitoringPCMRB->MOVpdf;
        }
    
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
}