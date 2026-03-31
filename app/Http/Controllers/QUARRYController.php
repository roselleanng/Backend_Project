<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\QUARRY;
use Illuminate\Support\Str;
use Exception;

class QUARRYController extends Controller
{
    public function index()
    {
        return response()->json(QUARRY::all(), 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'area' => 'required|string|max:255',
            'province' => 'required|string|max:255',
            'city_municipality' => 'required|string|max:255',
            'barangay' => 'required|string|max:255',
            'sitio' => 'nullable|string|max:255',
            'lot_no' => 'required|string|max:255',
            'survey_no' => 'required|string|max:255',
            'received' => 'required|date',
            'released' => 'required|date',
            'status' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|mimes:pdf|max:5120',
            'documents' => 'nullable|mimes:pdf|max:5120',
            'vsheet' => 'nullable|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('quarry', 'public');
            $validated['attachment'] = $path; // MUST be quarry/filename.pdf
        }

        if ($request->hasFile('documents')) {
            $path = $request->file('documents')->store('quarry', 'public');
            $validated['documents'] = $path; // MUST be quarry/filename.pdf
        }

        if ($request->hasFile('vsheet')) {
            $path = $request->file('vsheet')->store('quarry', 'public');
            $validated['vsheet'] = $path; // MUST be quarry/filename.pdf
        }

        $quarry = QUARRY::create($validated);
  
        return response()->json($quarry, 201);
    }

    public function update(Request $request, $id)
    {
        $quarry = QUARRY::findOrFail($id);


        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'area' => 'required|string|max:255',
            'province' => 'required|string|max:255',
            'city_municipality' => 'required|string|max:255',
            'barangay' => 'required|string|max:255',
            'sitio' => 'nullable|string|max:255',
            'lot_no' => 'required|string|max:255',
            'survey_no' => 'required|string|max:255',
            'received' => 'required|date',
            'released' => 'required|date',
            'status' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf|max:5120',
            'documents' => 'nullable|file|mimes:pdf|max:5120',
            'vsheet' => 'nullable|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);

        // ✅ Handle attachment update
        if ($request->hasFile('attachment')) {

            // delete old file if exists
            if ($quarry->attachment && Storage::disk('public')->exists($quarry->attachment)) {
                Storage::disk('public')->delete($quarry->attachment);
            }

            // store new file
            $path = $request->file('attachment')
                            ->store('quarry', 'public');

            $validated['attachment'] = $path;
        }


        if ($request->hasFile('documents')) {

            // delete old file if exists
            if ($quarry->documents && Storage::disk('public')->exists($quarry->documents)) {
                Storage::disk('public')->delete($quarry->documents);
            }

            // store new file
            $path = $request->file('documents')
                            ->store('quarry', 'public');

            $validated['documents'] = $path;
        }

        if ($request->hasFile('vsheet')) {
 
            // delete old file if exists
            if ($quarry->vsheet && Storage::disk('public')->exists($quarry->vsheet)) {
                Storage::disk('public')->delete($quarry->vsheet);
            }

            // store new file
            $path = $request->file('vsheet')
                            ->store('quarry', 'public');

            $validated['vsheet'] = $path;
        }

        $quarry->update($validated);

        // Replace null values with empty strings in the response to avoid displaying "null"
        $data = $quarry->toArray();
        $data = array_map(function ($value) {
        return $value === null ? '' : $value;
        }, $data);

        return response()->json($data, 200);
    }

        // 🔹 DESTROY
        public function destroy($id)
        {
            $quarry = QUARRY::findOrFail($id);

            if ($quarry->attachment && Storage::disk('public')->exists($quarry->attachment)) {
                Storage::disk('public')->delete($quarry->attachment);
            }

            $quarry->delete();

            return response()->json([
                'message' => 'Quarry record deleted successfully'
            ], 200);
        }
}