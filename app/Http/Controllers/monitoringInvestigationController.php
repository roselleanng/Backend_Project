<?php

namespace App\Http\Controllers;

use App\Models\MonitoringInvestigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str; // Add this for generating random strings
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
            
            // Check if the file is indeed a valid instance of UploadedFile
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $filePath = $file->store('public/Investigation');
            } else {
                return response()->json(['message' => 'Uploaded file is not valid'], 400);
            }
        }

        if ($request->hasFile('HistoricalData')) {
            $file = $request->file('HistoricalData');
            
            // Check if the file is indeed a valid instance of UploadedFile
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $filePath2 = $file->store('public/Investigation');
            } else {
                return response()->json(['message' => 'Uploaded file is not valid'], 400);
            }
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
        ]);

        return response()->json($MonitoringInvestigation);
    }

    public function index()
    {
        return response()->json(MonitoringInvestigation::all());
    }

    /**
     * Remove the specified MonitoringInvestigation entry from storage.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($ID)
    {
        $MonitoringInvestigation = MonitoringInvestigation::find($ID);

        if (!$MonitoringInvestigation) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            if ($MonitoringInvestigation->MOVpdf) {
                Storage::delete($MonitoringInvestigation->MOVpdf);
            }
            if ($MonitoringInvestigation->HistoricalData) {
                Storage::delete($MonitoringInvestigation->HistoricalData);
            }

            $MonitoringInvestigation->delete();
            return response()->json(['message' => 'Entry deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to delete entry', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified MonitoringInvestigation entry.
     *
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($ID)
    {
        $data = MonitoringInvestigation::find($ID);
        if ($data) {
            return response()->json($data);
        } else {
            return response()->json(['error' => 'Not found'], 404);
        }
    }

    /**
     * Update the specified MonitoringInvestigation entry in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $ID)
    {
        // Find the MonitoringInvestigation entry by ID
        $MonitoringInvestigation = MonitoringInvestigation::find($ID);
    
        if (!$MonitoringInvestigation) {
            return response()->json(['message' => 'Entry not found'], 404);
        }
    
        // Validate the incoming request data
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

       /*
        |--------------------------------------------------------------------------
        | 1️⃣ DELETE EXISTING MOV
        |--------------------------------------------------------------------------
        */
        if ($request->clear_MOVpdf == '1') {

            if ($MonitoringInvestigation->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInvestigation->MOVpdf)) {
                Storage::disk('public')->delete($MonitoringInvestigation->MOVpdf);
            }

            $validatedData['MOVpdf'] = null;
        }

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ DELETE EXISTING Historical Data
        |--------------------------------------------------------------------------
        */
        if ($request->clear_HistoricalData == '1') {

            if ($MonitoringInvestigation->map &&
                Storage::disk('public')->exists($MonitoringInvestigation->HistoricalData)) {

                Storage::disk('public')->delete($MonitoringInvestigation->HistoricalData);
            }

            $validatedData['HistoricalData'] = null;
        }

        /*
        |--------------------------------------------------------------------------
        | 3️⃣ HANDLE MOV UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('MOVpdf')) {

            if ($MonitoringInvestigation->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInvestigation->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringInvestigation->MOVpdf);
            }

            $validatedData['MOVpdf'] =
                $request->file('MOVpdf')
                        ->store('Investigation', 'public');
        }

        /*
        |--------------------------------------------------------------------------
        | 4️⃣ HANDLE Historical Data
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('HistoricalData')) {

            if ($MonitoringInvestigation->map &&
                Storage::disk('public')->exists($MonitoringInvestigation->HistoricalData)) {

                Storage::disk('public')->delete($MonitoringInvestigation->HistoricalData);
            }

            $validatedData['HistoricalData'] =
                $request->file('HistoricalData')
                        ->store('Investigation', 'public');
        }

        /*
        |--------------------------------------------------------------------------
        | 5️⃣ KEEP EXISTING FILES IF UNCHANGED
        |--------------------------------------------------------------------------
        */
        if (!$request->hasFile('MOVpdf') && $request->clear_MOVpdf != '1') {
            $validatedData['MOVpdf'] = $MonitoringInvestigation->MOVpdf;
        }

        if (!$request->hasFile('HistoricalData') && $request->clear_HistoricalData != '1') {
            $validatedData['HistoricalData'] = $MonitoringInvestigation->map;
        }

        $MonitoringInvestigation->update($validatedData);

        return response()->json($MonitoringInvestigation, 200);
    }

    public function deleteAll()
    {
        try {
    
            $files = MonitoringInvestigation::whereNotNull('MOVpdf')->pluck('MOVpdf');
    
            Storage::disk('public')->delete($files->toArray());
    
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
}