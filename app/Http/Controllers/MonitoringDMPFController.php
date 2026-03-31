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
        // Validate the incoming request data
        $validatedData = $request->validate([
            'month' => 'required|string',
            'dmpf_endorsed' => 'required|string',
            'filing_date' => 'nullable|date',
            'endorsed' => 'nullable|date',
            'transmittal' => 'nullable|date',
            'released' => 'nullable|date',
            'MOVpdf' => 'nullable|mimes:pdf|max:5120', // Ensure the file is a PDF and max size is 5MB
        ]);


        // Check if the request contains a file named 'MOVpdf'
        $filePath = null;

        if ($request->hasFile('MOVpdf')) {
            $filePath = $request->file('MOVpdf')
                ->store('DMPF', 'public');
        }

        // Create a new MonitoringDMPF entry with the validated data
        $MonitoringDMPF = MonitoringDMPF::create(
            array_merge($validatedData, ['MOVpdf' => $filePath])
        );
        // Return the newly created entry as a JSON response
        return response()->json($MonitoringDMPF);
    }

    /**
     * Display a listing of the MonitoringDMPF entries.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        return response()->json(MonitoringDMPF::all());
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
            if ($MonitoringDMPF->MOVpdf) {
                Storage::disk('public')->delete($MonitoringDMPF->MOVpdf);
            }

            $MonitoringDMPF->delete();
            return response()->json(['message' => 'Entry deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to delete entry', 'error' => $e->getMessage()], 500);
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
        // Find the MonitoringDMPF entry by ID
        $MonitoringDMPF = MonitoringDMPF::find($no);
    
        if (!$MonitoringDMPF) {
            return response()->json(['message' => 'Entry not found'], 404);
        }
    
        // Validate the incoming request data
        $validatedData = $request->validate([
            'month' => 'required|string',
            'dmpf_endorsed' => 'required|string',
            'filing_date' => 'nullable|date',
            'endorsed' => 'nullable|date',
            'transmittal' => 'nullable|date',
            'released' => 'nullable|date',
            'MOVpdf' => 'nullable|mimes:pdf|max:5120', // Ensure the file is a PDF and max size is 5MB
        ]);
    
       /*
        |--------------------------------------------------------------------------
        | 1️⃣ DELETE EXISTING FILE (If Checkbox Checked)
        |--------------------------------------------------------------------------
        */
        if ($request->clear_MOVpdf == '1') {
    
            if ($MonitoringDMPF->MOVpdf &&
                Storage::disk('public')->exists($MonitoringDMPF->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringDMPF->MOVpdf);
            }
    
            $validatedData['MOVpdf'] = null;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 2️⃣ HANDLE NEW FILE UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('MOVpdf')) {
    
            if ($MonitoringDMPF->MOVpdf &&
                Storage::disk('public')->exists($MonitoringDMPF->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringDMPF->MOVpdf);
            }
    
            $filePath = $request->file('MOVpdf')
                                ->store('DMPF', 'public');
    
            $validatedData['MOVpdf'] = $filePath;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 3️⃣ KEEP EXISTING FILE IF NOTHING CHANGED
        |--------------------------------------------------------------------------
        */
        if (!$request->hasFile('MOVpdf') && $request->clear_MOVpdf != '1') {
            $validatedData['MOVpdf'] = $MonitoringDMPF->MOVpdf;
        }
    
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
}
