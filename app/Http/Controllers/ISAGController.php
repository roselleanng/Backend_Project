<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\ISAG;
use Illuminate\Support\Str;
use Exception;

class ISAGController extends Controller
{
    public function index()
    {
        return response()->json(ISAG::all(), 200);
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
            'river' => 'required|string|max:255',
            'received' => 'required|date',
            'released' => 'required|date',
            'status' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|mimes:pdf|max:5120',
            'documents' => 'nullable|mimes:pdf|max:5120',
            'vsheet' => 'nullable|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);
        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('isag', 'public');
            $validated['attachment'] = $path; // MUST be isag/filename.pdf
        }

        if ($request->hasFile('documents')) {
            $path = $request->file('documents')->store('isag', 'public');
            $validated['documents'] = $path; // MUST be isag/filename.pdf
        }

        if ($request->hasFile('vsheet')) {
            $path = $request->file('vsheet')->store('isag', 'public');
            $validated['vsheet'] = $path; // MUST be isag/filename.pdf
        }

        $isag = ISAG::create($validated);

        $data = $isag->toArray();
        $data = array_map(function ($value) {
            return $value === null ? '' : $value;
        }, $data);

        return response()->json($data, 201);
    }

    public function update(Request $request, $id)
    {
        $isag = ISAG::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'area' => 'sometimes|required|string|max:255',
            'province' => 'sometimes|required|string|max:255',
            'city_municipality' => 'sometimes|required|string|max:255',
            'barangay' => 'sometimes|required|string|max:255',
            'sitio' => 'nullable|string|max:255',
            'river' => 'sometimes|required|string|max:255',
            'received' => 'sometimes|required|date',
            'released' => 'sometimes|required|date',
            'status' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf|max:5120',
            'documents' => 'nullable|file|mimes:pdf|max:5120',
            'vsheet' => 'nullable|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);

        // ✅ Handle attachment update
        if ($request->hasFile('attachment')) {

            // delete old file if exists
            if ($isag->attachment && Storage::disk('public')->exists($isag->attachment)) {
                Storage::disk('public')->delete($isag->attachment);
            }

            // store new file
            $path = $request->file('attachment')
                            ->store('isag', 'public');

            $validated['attachment'] = $path;
        }


        if ($request->hasFile('documents')) {

            // delete old file if exists
            if ($isag->documents && Storage::disk('public')->exists($isag->documents)) {
                Storage::disk('public')->delete($isag->documents);
            }

            // store new file
            $path = $request->file('documents')
                            ->store('isag', 'public');

            $validated['documents'] = $path;
        }

        if ($request->hasFile('vsheet')) {

            // delete old file if exists
            if ($isag->vsheet && Storage::disk('public')->exists($isag->vsheet)) {
                Storage::disk('public')->delete($isag->vsheet);
            }

            // store new file
            $path = $request->file('vsheet')
                            ->store('isag', 'public');

            $validated['vsheet'] = $path;
        }

        $isag->update($validated);

        $data = $isag->toArray();
        $data = array_map(function ($value) {
            return $value === null ? '' : $value;
        }, $data);
        
        return response()->json($data, 200);
        
    }

        // 🔹 DESTROY
    public function destroy($id)
    {
        $isag = ISAG::findOrFail($id);
        $isag->delete();

        return response()->json(['message' => 'ISAG record deleted successfully'], 200);
    }
}