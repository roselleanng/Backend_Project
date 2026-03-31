<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MtsrStatus;

class MtsrStatusController extends Controller
{
    public function index()
    {
        $mtsrstatus = MtsrStatus::all();
        return response()->json($mtsrstatus, 200);
    }

    public function create(Request $request)
    {
        $request->validate([
            'id_reference' => 'required',
            'overallstatus' => 'nullable',
        ]);

        $mtsr = new MtsrStatus();
        $mtsr->fill($request->all());
        $mtsr->save();

        return response()->json(['message' => 'Record created successfully'], 201);
    }

    public function update(Request $request)
    {
        $id_reference = $request->input('id_reference');

        $mtsr = MtsrStatus::where('id_reference', $id_reference)->first();

        if ($mtsr) {
            $validatedData = $request->validate([
                'id_reference' => 'required',
                'overallstatus' => 'nullable',
            ]);

            foreach ($validatedData as $key => $value) {
                if ($value === '') {
                    $validatedData[$key] = null;
                }
            }

            $mtsr->update($validatedData);

            return response()->json(['message' => 'Record updated successfully'], 200);
        } else {
            $validatedData = $request->validate([
                'id_reference' => 'required',
                'overallstatus' => 'nullable',
            ]);

            foreach ($validatedData as $key => $value) {
                if ($value === '') {
                    $validatedData[$key] = null;
                }
            }

            $newMtsr = new MtsrStatus();
            $newMtsr->fill($validatedData);
            $newMtsr->save();

            return response()->json(['message' => 'New record created successfully'], 200);
        }
    }
}