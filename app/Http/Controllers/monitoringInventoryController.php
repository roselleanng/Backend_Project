<?php

namespace App\Http\Controllers;

use App\Models\MonitoringInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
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
                $filePath = $file->store('public/Inventory');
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
        ]);

        return response()->json($MonitoringInventory);
    }

    /**
     * Display a listing of the MonitoringInventory entries.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        return response()->json(MonitoringInventory::all());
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
            if ($MonitoringInventory->MOVpdf) {
                Storage::delete($MonitoringInventory->MOVpdf);
            }

            $MonitoringInventory->delete();
            return response()->json(['message' => 'Entry deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to delete entry', 'error' => $e->getMessage()], 500);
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
    
        /*
        |--------------------------------------------------------------------------
        | 1️⃣ DELETE EXISTING FILE (If Checkbox Checked)
        |--------------------------------------------------------------------------
        */
        if ($request->clear_MOVpdf == '1') {
    
            if ($MonitoringInventory->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInventory->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringInventory->MOVpdf);
            }
    
            $validatedData['MOVpdf'] = null;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 2️⃣ HANDLE NEW FILE UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('MOVpdf')) {
    
            // delete old first
            if ($MonitoringInventory->MOVpdf &&
                Storage::disk('public')->exists($MonitoringInventory->MOVpdf)) {
    
                Storage::disk('public')->delete($MonitoringInventory->MOVpdf);
            }
    
            $filePath = $request->file('MOVpdf')->store('Inventory', 'public');
            $validatedData['MOVpdf'] = $filePath;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 3️⃣ KEEP EXISTING FILE IF NOTHING CHANGED
        |--------------------------------------------------------------------------
        */
        if (!$request->hasFile('MOVpdf') && $request->clear_MOVpdf != '1') {
            $validatedData['MOVpdf'] = $MonitoringInventory->MOVpdf;
        }
    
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
}
