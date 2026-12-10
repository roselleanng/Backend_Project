<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\QUARRY;
use Illuminate\Support\Str;
use Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;


class QUARRYController extends Controller
{
    public function index(Request $request)
    {
        $query = QUARRY::query();

        if ($request->has('viewer') && $request->viewer == 1 && $request->filled('name')) {
            $approvedName = strtolower(trim($request->name));

            $query->whereRaw('LOWER(name) LIKE ?', ['%' . $approvedName . '%']);
        }

        return response()->json($query->get(), 200);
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
            'lot_no' => 'nullable|string|max:255',
            'survey_no' => 'nullable|string|max:255',
            'received' => 'required|date',
            'released' => 'required|date',
            'status' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|mimes:pdf|max:5120',
            'documents' => 'nullable|mimes:pdf|max:5120',
            'vsheet' => 'nullable|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('quarry', $fileName, 'public');
            $validated['attachment'] = $path; // ✅ ADD THIS
            $this->backupFile($file, 'QUARRY/attachment', $fileName);
        }

        if ($request->hasFile('documents')) {
            $file = $request->file('documents');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('quarry', $fileName, 'public');
            $validated['documents'] = $path; 
            $this->backupFile($file, 'QUARRY/documents', $fileName);
        }

        if ($request->hasFile('vsheet')) {
            $file = $request->file('vsheet');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('quarry', $fileName, 'public');
            $validated['vsheet'] = $path; 
            $this->backupFile($file, 'quarry/vsheet', $fileName);
        }

        $validated['created_by'] = $request->user_id; // ADD THIS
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
            'lot_no' => 'nullable|string|max:255',
            'survey_no' => 'nullable|string|max:255',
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

            $file = $request->file('attachment');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('quarry', $fileName, 'public');
            $validated['attachment'] = $path;
            $this->backupFile($file, 'QUARRY/attachment', $fileName);
        }


        if ($request->hasFile('documents')) {

            // delete old file if exists
            if ($quarry->documents && Storage::disk('public')->exists($quarry->documents)) {
                Storage::disk('public')->delete($quarry->documents);
            }

            $file = $request->file('documents');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('quarry', $fileName, 'public');
             $validated['documents'] = $path;
            $this->backupFile($file, 'QUARRY/documents', $fileName);
        }

        if ($request->hasFile('vsheet')) {
 
            // delete old file if exists
            if ($quarry->vsheet && Storage::disk('public')->exists($quarry->vsheet)) {
                Storage::disk('public')->delete($quarry->vsheet);
            }


            $file = $request->file('vsheet');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('quarry', $fileName, 'public');
            $validated['vsheet'] = $path;
            $this->backupFile($file, 'QUARRY/vsheet', $fileName);
        }
        
        $validated['updated_by'] = $request->user_id; // ADD THIS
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
                'name',
                'area',
                'province',
                'city_municipality',
                'barangay',
                'sitio',
                'lot_no',
                'survey_no',
                'received',
                'released',
                'status',
                'remarks',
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
                    'name' => trim((string)($rowData['name'] ?? '')),
                    'area' => trim((string)($rowData['area'] ?? '')),
                    'province' => trim((string)($rowData['province'] ?? '')),
                    'city_municipality' => trim((string)($rowData['city_municipality'] ?? '')),
                    'barangay' => trim((string)($rowData['barangay'] ?? '')),
                    'sitio' => trim((string)($rowData['sitio'] ?? '')),
                    'lot_no' => trim((string)($rowData['lot_no'] ?? '')),
                    'survey_no' => trim((string)($rowData['survey_no'] ?? '')),
                    'received' => !empty($rowData['received']) ? date('Y-m-d', strtotime($rowData['received'])) : null,
                    'released' => !empty($rowData['released']) ? date('Y-m-d', strtotime($rowData['released'])) : null,
                    'status' => trim((string)($rowData['status'] ?? '')),
                    'remarks' => trim((string)($rowData['remarks'] ?? '')),
                ];

                $rowValidator = Validator::make($data, [
                    'name' => 'required|string|max:255',
                    'area' => 'required|string|max:255',
                    'province' => 'required|string|max:255',
                    'city_municipality' => 'required|string|max:255',
                    'barangay' => 'required|string|max:255',
                    'sitio' => 'nullable|string|max:255',
                    'lot_no' => 'nullable|string|max:255',
                    'survey_no' => 'nullable|string|max:255',
                    'received' => 'required|date',
                    'released' => 'required|date',
                    'status' => 'nullable|string|max:255',
                    'remarks' => 'nullable|string|max:1000',
                ]);

                if ($rowValidator->fails()) {
                    $errors[] = [
                        'row' => $index + 2,
                        'errors' => $rowValidator->errors()->all()
                    ];
                    continue;
                }

                QUARRY::create($data);
                $inserted++;
            }

            return response()->json([
                'message' => "{$inserted} QUARRY record(s) imported successfully.",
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
            \Log::error('CSAG backup failed: ' . $e->getMessage());
        }
    }
}