<?php

namespace App\Http\Controllers;

use App\Models\MOEP;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class MOEPController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'applicant' => 'required|string',
            'moep_no' => 'required|string',
            'permit_no' => 'required|string',
            'issued' => 'required|date',
            'validated' => 'required|date',
            'reportPDF' => 'nullable|mimes:pdf|max:10240',
        ]);

        $filePath = null;

        if ($request->hasFile('reportPDF')) {
            $file = $request->file('reportPDF');
            
            // Check if the file is indeed a valid instance of UploadedFile
            if ($file instanceof \Illuminate\Http\UploadedFile) {
                $filePath = $file->store('MOEP', 'public');
            } else {
                return response()->json(['message' => 'Uploaded file is not valid'], 400);
            }
        }

        $MOEP = MOEP::create([
            'applicant' => $request->input('applicant'),
            'moep_no' => $request->input('moep_no'),
            'permit_no' => $request->input('permit_no'),
            'issued' => $request->input('issued'),
            'validated' => $request->input('validated'),
            'reportPDF' => $filePath,
        ]);

        return response()->json($MOEP);
    }

    public function index()
    {
        return response()->json(MOEP::all());
    }

    public function update(Request $request, $id)
    {
        $MOEP = MOEP::find($id);
    
        if (!$MOEP) {
            return response()->json(['message' => 'Entry not found'], 404);
        }
    
        $validatedData = $request->validate([
            'applicant' => 'required|string',
            'moep_no' => 'required|string',
            'permit_no' => 'required|string',
            'issued' => 'required|date',
            'validated' => 'required|date',
            'reportPDF' => 'nullable|mimes:pdf|max:10240',
        ]);
    
        /*
        |--------------------------------------------------------------------------
        | 1️⃣ DELETE EXISTING FILE (If Checkbox Checked)
        |--------------------------------------------------------------------------
        */
        if ($request->deleteReport == '1') {
    
            if ($MOEP->reportPDF && Storage::disk('public')->exists($MOEP->reportPDF)) {
                Storage::disk('public')->delete($MOEP->reportPDF);
            }
    
            $validatedData['reportPDF'] = null;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 2️⃣ HANDLE NEW FILE UPLOAD
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('reportPDF')) {
    
            // Delete old file first (if exists)
            if ($MOEP->reportPDF && Storage::disk('public')->exists($MOEP->reportPDF)) {
                Storage::disk('public')->delete($MOEP->reportPDF);
            }
    
            $filePath = $request->file('reportPDF')->store('MOEP', 'public');
            $validatedData['reportPDF'] = $filePath;
        }
    
        /*
        |--------------------------------------------------------------------------
        | 3️⃣ KEEP EXISTING FILE IF NOTHING CHANGED
        |--------------------------------------------------------------------------
        */
        if (!$request->hasFile('reportPDF') && $request->deleteReport != '1') {
            $validatedData['reportPDF'] = $MOEP->reportPDF;
        }
    
        $MOEP->update($validatedData);
    
        return response()->json($MOEP);
    }
    
    
    public function destroy($id)
    {
        $MOEP = MOEP::find($id);

        if (!$MOEP) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        try {
            if ($MOEP->reportPDF) {
                Storage::delete($MOEP->reportPDF);
            }

            $MOEP->delete();
            return response()->json(['message' => 'Entry deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to delete entry', 'error' => $e->getMessage()], 500);
        }
    }
}