<?php

namespace App\Http\Controllers;

use App\Models\MOEP;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;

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
                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $extension = $file->getClientOriginalExtension();
                $fileName = $originalName . '_' . time() . '.' . $extension;

                $filePath = $file->storeAs('moep', $fileName, 'public');

                $this->backupFile($file, 'MOEP/reportPDF', $fileName);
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

            'created_by' => $request->user_id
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


            // 🔴 DELETE BACKUP ALSO
            if ($MOEP->reportPDF) {
                $backupPath = env('MLSS_BACKUP_PATH') . DIRECTORY_SEPARATOR . 'MOEP/reportPDF/' . basename($MOEP->reportPDF);

                if (file_exists($backupPath)) {
                    unlink($backupPath);
                }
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
            if ($MOEP->reportPDF) {
                $backupPath = env('MLSS_BACKUP_PATH') . DIRECTORY_SEPARATOR . 'MOEP/reportPDF/' . basename($MOEP->reportPDF);

                if (file_exists($backupPath)) {
                    unlink($backupPath);
                }
            }
    
            $file = $request->file('reportPDF');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $fileName = $originalName . '_' . time() . '.' . $extension;

            $filePath = $file->storeAs('moep', $fileName, 'public');

            $this->backupFile($file, 'MOEP/reportPDF', $fileName);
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
        
        $validatedData['updated_by'] = $request->user_id;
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
    
    public function importExcel(Request $request)
    {
    $validator = Validator::make($request->all(), [
        'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'message' => 'Invalid file upload.',
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        $file = $request->file('file');
        $spreadsheet = IOFactory::load($file->getPathname());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray();

        if (count($rows) < 2) {
            return response()->json([
                'message' => 'Excel file is empty.'
            ], 422);
        }

        $headers = array_map(function ($header) {
            return strtolower(trim((string) $header));
        }, $rows[0]);

        $requiredHeaders = [
            'applicant',
            'moep_no',
            'permit_no',
            'issued',
            'validated',
        ];

        foreach ($requiredHeaders as $requiredHeader) {
            if (!in_array($requiredHeader, $headers)) {
                return response()->json([
                    'message' => "Missing required column: {$requiredHeader}"
                ], 422);
            }
        }

        $inserted = 0;
        $errors = [];

        foreach (array_slice($rows, 1) as $index => $row) {
            $rowData = array_combine($headers, $row);

            if (
                !$rowData ||
                empty(array_filter($rowData, fn($value) => $value !== null && $value !== ''))
            ) {
                continue;
            }

            $data = [
                'applicant' => trim((string)($rowData['applicant'] ?? '')),
                'moep_no' => trim((string)($rowData['moep_no'] ?? '')),
                'permit_no' => trim((string)($rowData['permit_no'] ?? '')),
                'issued' => !empty($rowData['issued']) ? date('Y-m-d', strtotime($rowData['issued'])) : null,
                'validated' => !empty($rowData['validated']) ? date('Y-m-d', strtotime($rowData['validated'])) : null,
            ];

            $rowValidator = Validator::make($data, [
                'applicant' => 'required|string',
                'moep_no' => 'required|string',
                'permit_no' => 'required|string',
                'issued' => 'required|date',
                'validated' => 'required|date',
            ]);

            if ($rowValidator->fails()) {
                $errors[] = [
                    'row' => $index + 2,
                    'errors' => $rowValidator->errors()->all()
                ];
                continue;
            }

            MOEP::create($data);
            $inserted++;
        }

        return response()->json([
            'message' => "{$inserted} MOEP record(s) imported successfully.",
            'errors' => $errors
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'message' => 'Import failed.',
            'error' => $e->getMessage()
        ], 500);
    }
    }

    private function backupFile($file, $folder, $fileName)
    {
        try {
            $backupRoot = env('MLSS_BACKUP_PATH');

            if (!$backupRoot) {
                return;
            }

            $backupFolder = $backupRoot . DIRECTORY_SEPARATOR . $folder;

            if (!File::exists($backupFolder)) {
                File::makeDirectory($backupFolder, 0775, true);
            }

            File::copy($file->getRealPath(), $backupFolder . DIRECTORY_SEPARATOR . $fileName);

        } catch (\Throwable $e) {
            \Log::error('MOEP backup failed: ' . $e->getMessage());
        }
    }
}