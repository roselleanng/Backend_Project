<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RenewalMtsrStatus;

class RenewalMtsrStatusController extends Controller
{
    public function index()
    {
        $mtsrstatus = RenewalMtsrStatus::all();
        return response()->json($mtsrstatus, 200);
    }

    public function create(Request $request)
    {
        $validatedData = $request->validate([
            'id_reference' => 'required',
            'overallstatus' => 'nullable',
        ]);

        foreach ($validatedData as $key => $value) {
            if ($value === '') {
                $validatedData[$key] = null;
            }
        }

        $mtsr = new RenewalMtsrStatus();
        $mtsr->fill($validatedData);
        $mtsr->save();

        return response()->json(['message' => 'Record created successfully'], 201);
    }

    public function update(Request $request, $id_reference)
    {
        try {
            $validatedData = $request->validate([
                'overallstatus' => 'nullable',
            ]);
    
            foreach ($validatedData as $key => $value) {
                if ($value === '') {
                    $validatedData[$key] = null;
                }
            }
    
            $mtsr = RenewalMtsrStatus::updateOrCreate(
                ['id_reference' => $id_reference],
                ['overallstatus' => $validatedData['overallstatus'] ?? null]
            );
    
            return response()->json([
                'message' => 'Record updated successfully',
                'data' => $mtsr
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to update record',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
    }
}