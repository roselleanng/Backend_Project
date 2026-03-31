<?php

namespace App\Http\Controllers;

use App\Models\MonitoringOSTC;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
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
            $filePath = $request->file('MOVpdf')->store('OSTC', 'public');
        }

        // Create a new MonitoringOSTC entry with the validated data
        $MonitoringOSTC = MonitoringOSTC::create(array_merge($validatedData, ['MOVpdf' => $filePath]));

        // Return the newly created entry as a JSON response
        return response()->json($MonitoringOSTC);
    }

    /**
     * Display a listing of the MonitoringOSTC entries.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        return response()->json(MonitoringOSTC::all());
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
    
            if ($MonitoringOSTC->MOVpdf && 
                Storage::disk('public')->exists($MonitoringOSTC->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringOSTC->MOVpdf);
            }
    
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
    
        // Convert empty date strings to null
        $request->merge([
            'received_ord' => $request->received_ord ?: null,
            'received_mmd' => $request->received_mmd ?: null,
            'payment_date' => $request->payment_date ?: null,
            'sample_inspection' => $request->sample_inspection ?: null,
            'mmd_personnel' => $request->sample_inspection ?: null,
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
    
        /*
        |--------------------------------------------------------------------------
        | 1️⃣ DELETE EXISTING FILE (If Checkbox Checked)
        |--------------------------------------------------------------------------
        */
        if ($request->clear_MOVpdf == '1') {
    
            if ($MonitoringOSTC->MOVpdf && Storage::disk('public')->exists($MonitoringOSTC->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringOSTC->MOVpdf);
            }
    
            $validatedData['MOVpdf'] = null;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 2️⃣ HANDLE NEW FILE UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('MOVpdf')) {
    
            // Delete old file first
            if ($MonitoringOSTC->MOVpdf && Storage::disk('public')->exists($MonitoringOSTC->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringOSTC->MOVpdf);
            }
    
            $filePath = $request->file('MOVpdf')->store('OSTC', 'public');
            $validatedData['MOVpdf'] = $filePath;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 3️⃣ KEEP EXISTING FILE IF NOTHING CHANGED
        |--------------------------------------------------------------------------
        */
        if (!$request->hasFile('MOVpdf') && $request->clear_MOVpdf != '1') {
            $validatedData['MOVpdf'] = $MonitoringOSTC->MOVpdf;
        }
    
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
}
