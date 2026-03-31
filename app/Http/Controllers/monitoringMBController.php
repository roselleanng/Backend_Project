<?php

namespace App\Http\Controllers;

use App\Models\MonitoringMB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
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

        if ($request->hasFile('MOVpdf')) {
            $file_a = $request->file('MOVpdf');
            $filePath_a = $file_a->store('Minahang_Bayan_Monitoring', 'public');
        }

        if ($request->hasFile('map')) {
            $file_b = $request->file('map');
            $filePath_b = $file_b->store('Minahang_Bayan_Monitoring', 'public');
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
        ]);

        return response()->json($MonitoringMB, 201);
    }

    public function index()
    {
        return response()->json(MonitoringMB::all(), 200);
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
    
            if ($MonitoringMB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringMB->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringMB->MOVpdf);
            }
    
            if ($MonitoringMB->map &&
                Storage::disk('public')->exists($MonitoringMB->map)) {
    
                Storage::disk('public')->delete($MonitoringMB->map);
            }
    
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

        /*
        |--------------------------------------------------------------------------
        | 1️⃣ DELETE EXISTING MOV
        |--------------------------------------------------------------------------
        */
        if ($request->clear_MOVpdf == '1') {

            if ($MonitoringMB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringMB->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringMB->MOVpdf);
            }

            $validatedData['MOVpdf'] = null;
        }

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ DELETE EXISTING MAP
        |--------------------------------------------------------------------------
        */
        if ($request->clear_map == '1') {

            if ($MonitoringMB->map &&
                Storage::disk('public')->exists($MonitoringMB->map)) {

                Storage::disk('public')->delete($MonitoringMB->map);
            }

            $validatedData['map'] = null;
        }

        /*
        |--------------------------------------------------------------------------
        | 3️⃣ HANDLE MOV UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('MOVpdf')) {

            if ($MonitoringMB->MOVpdf &&
                Storage::disk('public')->exists($MonitoringMB->MOVpdf)) {

                Storage::disk('public')->delete($MonitoringMB->MOVpdf);
            }

            $validatedData['MOVpdf'] =
                $request->file('MOVpdf')
                        ->store('Minahang_Bayan_Monitoring', 'public');
        }

        /*
        |--------------------------------------------------------------------------
        | 4️⃣ HANDLE MAP UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('map')) {

            if ($MonitoringMB->map &&
                Storage::disk('public')->exists($MonitoringMB->map)) {

                Storage::disk('public')->delete($MonitoringMB->map);
            }

            $validatedData['map'] =
                $request->file('map')
                        ->store('Minahang_Bayan_Monitoring', 'public');
        }

        /*
        |--------------------------------------------------------------------------
        | 5️⃣ KEEP EXISTING FILES IF UNCHANGED
        |--------------------------------------------------------------------------
        */
        if (!$request->hasFile('MOVpdf') && $request->clear_MOVpdf != '1') {
            $validatedData['MOVpdf'] = $MonitoringMB->MOVpdf;
        }

        if (!$request->hasFile('map') && $request->clear_map != '1') {
            $validatedData['map'] = $MonitoringMB->map;
        }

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

}
