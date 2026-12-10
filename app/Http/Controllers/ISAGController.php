<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\ISAG;
use Illuminate\Support\Str;
use Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\File;

class ISAGController extends Controller
{
    public function index(Request $request)
    {
        $query = ISAG::query();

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
            $file = $request->file('attachment');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('isag', $fileName, 'public');
            $validated['attachment'] = $path; // ✅ ADD THIS
            $this->backupFile($file, 'ISAG/attachment', $fileName);    
        }

        if ($request->hasFile('documents')) {
            $file = $request->file('documents');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('isag', $fileName, 'public');
            $validated['documents'] = $path; 
            $this->backupFile($file, 'ISAG/documents', $fileName);
        }

        if ($request->hasFile('vsheet')) {
            $file = $request->file('vsheet');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('isag', $fileName, 'public');
            $validated['vsheet'] = $path; 
            $this->backupFile($file, 'ISAG/vsheet', $fileName);
        }

        $validated['created_by'] = $request->user_id; // ADD THIS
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

            if ($isag->attachment && Storage::disk('public')->exists($isag->attachment)) {
                Storage::disk('public')->delete($isag->attachment);
            }

            $file = $request->file('attachment');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('isag', $fileName, 'public');
            $validated['attachment'] = $path;
            $this->backupFile($file, 'ISAG/attachment', $fileName);
        }


        if ($request->hasFile('documents')) {

            if ($isag->documents && Storage::disk('public')->exists($isag->documents)) {
                Storage::disk('public')->delete($isag->documents);
            }

            $file = $request->file('documents');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('isag', $fileName, 'public');
             $validated['documents'] = $path;
            $this->backupFile($file, 'ISAG/documents', $fileName);
        }

        if ($request->hasFile('vsheet')) {

            if ($isag->vsheet && Storage::disk('public')->exists($isag->vsheet)) {
                Storage::disk('public')->delete($isag->vsheet);
            }

            $file = $request->file('vsheet');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('isag', $fileName, 'public');
            $validated['vsheet'] = $path;
            $this->backupFile($file, 'ISAG/vsheet', $fileName);
        }

        $validated['updated_by'] = $request->user_id; // ADD THIS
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
                    'river',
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

                foreach (array_slice($rows, 1) as $row) {
                    $rowData = array_combine($headers, $row);

                    if (!$rowData || empty(array_filter($rowData, fn($value) => $value !== null && $value !== ''))) {
                        continue;
                    }

                    ISAG::create([
                        'name' => trim((string)($rowData['name'] ?? '')),
                        'area' => trim((string)($rowData['area'] ?? '')),
                        'province' => trim((string)($rowData['province'] ?? '')),
                        'city_municipality' => trim((string)($rowData['city_municipality'] ?? '')),
                        'barangay' => trim((string)($rowData['barangay'] ?? '')),
                        'sitio' => trim((string)($rowData['sitio'] ?? '')),
                        'river' => trim((string)($rowData['river'] ?? '')),
                        'received' => !empty($rowData['received']) ? date('Y-m-d', strtotime($rowData['received'])) : null,
                        'released' => !empty($rowData['released']) ? date('Y-m-d', strtotime($rowData['released'])) : null,
                        'status' => trim((string)($rowData['status'] ?? '')),
                        'remarks' => trim((string)($rowData['remarks'] ?? '')),
                    ]);

                    $inserted++;
                }

                return response()->json([
                    'message' => "{$inserted} ISAG record(s) imported successfully."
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
            \Log::error('ISAG backup failed: ' . $e->getMessage());
        }
    }
}