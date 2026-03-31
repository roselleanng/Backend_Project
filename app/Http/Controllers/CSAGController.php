<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\CSAG;
use Illuminate\Support\Str;
use Exception;

class CSAGController extends Controller
{
    public function index()
    {
        return response()->json(CSAG::all(), 200);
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
            'released' => 'nullable|date',
            'status' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|mimes:pdf|max:5120',
            'documents' => 'nullable|mimes:pdf|max:5120',
            'vsheet' => 'nullable|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);
        


        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('csag', 'public');
            $validated['attachment'] = $path; // MUST be csag/filename.pdf
        }

        if ($request->hasFile('documents')) {
            $path = $request->file('documents')->store('csag', 'public');
            $validated['documents'] = $path; // MUST be csag/filename.pdf
        }

        if ($request->hasFile('vsheet')) {
            $path = $request->file('vsheet')->store('csag', 'public');
            $validated['vsheet'] = $path; // MUST be csag/filename.pdf
        }



        $csag = CSAG::create($validated);
        return response()->json($csag, 201);
    }

    public function update(Request $request, $id)
    {
        $csag = CSAG::findOrFail($id);
    
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'area' => 'required|string|max:255',
            'province' => 'required|string|max:255',
            'city_municipality' => 'required|string|max:255',
            'barangay' => 'required|string|max:255',
            'sitio' => 'nullable|string|max:255',
            'river' => 'required|string|max:255',
            'received' => 'required|date',
            'released' => 'nullable|date',
            'status' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf|max:5120',
            'documents' => 'nullable|file|mimes:pdf|max:5120',
            'vsheet' => 'nullable|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);
    
        // ✅ Handle attachment update
        if ($request->hasFile('attachment')) {

            // delete old file if exists
            if ($csag->attachment && Storage::disk('public')->exists($csag->attachment)) {
                Storage::disk('public')->delete($csag->attachment);
            }

            // store new file
            $path = $request->file('attachment')
                            ->store('csag', 'public');

            $validated['attachment'] = $path;
        }


        if ($request->hasFile('documents')) {

            // delete old file if exists
            if ($csag->documents && Storage::disk('public')->exists($csag->documents)) {
                Storage::disk('public')->delete($csag->documents);
            }

            // store new file
            $path = $request->file('documents')
                            ->store('csag', 'public');

            $validated['documents'] = $path;
        }

        if ($request->hasFile('vsheet')) {

            // delete old file if exists
            if ($csag->vsheet && Storage::disk('public')->exists($csag->vsheet)) {
                Storage::disk('public')->delete($csag->vsheet);
            }

            // store new file
            $path = $request->file('vsheet')
                            ->store('csag', 'public');

            $validated['vsheet'] = $path;
        }

        $csag->update($validated);

        // Replace null values with empty strings in the response to avoid displaying "null"
        $data = $csag->toArray();
        $data = array_map(function ($value) {
        return $value === null ? '' : $value;
        }, $data);

        return response()->json($data, 200);
    }

        // 🔹 DESTROY
        public function destroy($id)
        {
            $csag = CSAG::findOrFail($id);
        
            // delete attachment if exists
            if ($csag->attachment && Storage::disk('public')->exists($csag->attachment)) {
                Storage::disk('public')->delete($csag->attachment);
            }

            if ($csag->documents && Storage::disk('public')->exists($csag->documents)) {
                Storage::disk('public')->delete($csag->documents);
            }

            if ($csag->vsheet && Storage::disk('public')->exists($csag->vsheet)) {
                Storage::disk('public')->delete($csag->vsheet);
            }
        
            $csag->delete();
        
            return response()->json([
                'message' => 'CSAG record deleted successfully'
            ], 200);
        }
}