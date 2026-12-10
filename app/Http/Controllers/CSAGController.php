<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\CSAG;
use Illuminate\Support\Str;
use Exception;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use DateTimeImmutable;
use DateTimeInterface;

use Illuminate\Support\Facades\File;


class CSAGController extends Controller
{
    public function index(Request $request)
    {
        $query = CSAG::query();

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
            'status' => 'nullable|string|max:255',
            'received' => 'required|date',
            'released' => 'nullable|date',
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

            $path = $file->storeAs('csag', $fileName, 'public');
            $validated['attachment'] = $path; // ✅ ADD THIS
            $this->backupFile($file, 'CSAG/attachment', $fileName);
        }

        if ($request->hasFile('documents')) {
            $file = $request->file('documents');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('csag', $fileName, 'public');
            $validated['documents'] = $path; 
            $this->backupFile($file, 'CSAG/documents', $fileName);
        }

        if ($request->hasFile('vsheet')) {
            $file = $request->file('vsheet');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('csag', $fileName, 'public');
            $validated['vsheet'] = $path; 
            $this->backupFile($file, 'CSAG/vsheet', $fileName);
        }

        $validated['created_by'] = $request->user_id; // ADD THIS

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
            'status' => 'nullable|string|max:255',
            'received' => 'required|date',
            'released' => 'nullable|date',
            'remarks' => 'nullable|string|max:1000',
            'attachment' => 'nullable|file|mimes:pdf|max:5120',
            'documents' => 'nullable|file|mimes:pdf|max:5120',
            'vsheet' => 'nullable|mimes:pdf,jpg,jpeg,png,webp|max:5120',
        ]);

        // ✅ Handle attachment update
        if ($request->hasFile('attachment')) {
            if ($csag->attachment && Storage::disk('public')->exists($csag->attachment)) {
                Storage::disk('public')->delete($csag->attachment);
            }

            $file = $request->file('attachment');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('csag', $fileName, 'public');
            $validated['attachment'] = $path;
            $this->backupFile($file, 'CSAG/attachment', $fileName);
        }

        if ($request->hasFile('documents')) {

            // delete old file if exists
            if ($csag->documents && Storage::disk('public')->exists($csag->documents)) {
                Storage::disk('public')->delete($csag->documents);
            }

            $file = $request->file('documents');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('csag', $fileName, 'public');
             $validated['documents'] = $path;
            $this->backupFile($file, 'CSAG/documents', $fileName);
        }

        if ($request->hasFile('vsheet')) {

            // delete old file if exists
            if ($csag->vsheet && Storage::disk('public')->exists($csag->vsheet)) {
                Storage::disk('public')->delete($csag->vsheet);
            }

            $file = $request->file('vsheet');

            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();

            $fileName = $originalName . '_' . time() . '.' . $extension;

            $path = $file->storeAs('csag', $fileName, 'public');
            $validated['vsheet'] = $path;
            $this->backupFile($file, 'CSAG/vsheet', $fileName);
        }

        $validated['updated_by'] = $request->user_id; // ADD THIS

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

        
    public function importExcel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid file upload.',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            $file = $request->file('file');
            $spreadsheet = IOFactory::load($file->getPathname());
            $sheet = $spreadsheet->getActiveSheet();

            // Keep raw Excel values. Real Excel dates stay as serial numbers,
            // which prevents ambiguous formatted strings from becoming 1970.
            $rows = $sheet->toArray(null, true, false, false);

            if (count($rows) < 2) {
                DB::rollBack();

                return response()->json([
                    'message' => 'Excel file is empty.',
                ], 422);
            }

            $headers = array_map(
                fn ($header) => $this->normalizeImportHeader($header),
                $rows[0]
            );

            // These must exist in the spreadsheet. Nullable fields may still
            // contain blank cell values in individual rows.
            $requiredHeaders = [
                'name',
                'area',
                'province',
                'city_municipality',
                'barangay',
                'sitio',
                'river',
                'status',
                'received',
                'released',
                'remarks',
            ];

            foreach ($requiredHeaders as $requiredHeader) {
                if (!in_array($requiredHeader, $headers, true)) {
                    DB::rollBack();

                    return response()->json([
                        'message' => "Missing required column: {$requiredHeader}",
                    ], 422);
                }
            }

            $inserted = 0;
            $columnCount = count($headers);

            foreach (array_slice($rows, 1) as $row) {

                $row = array_slice(array_pad($row, $columnCount, null), 0, $columnCount);
                $rowData = array_combine($headers, $row);

                if (!$rowData || empty(array_filter(
                    $rowData,
                    fn ($value) => $value !== null && trim((string) $value) !== ''
                ))) {
                    continue;
                }

                $data = [
                    'name' => $this->requiredImportText($rowData['name'] ?? null),
                    'area' => $this->requiredImportText($rowData['area'] ?? null),
                    'province' => $this->requiredImportText($rowData['province'] ?? null),
                    'city_municipality' => $this->requiredImportText($rowData['city_municipality'] ?? null),
                    'barangay' => $this->requiredImportText($rowData['barangay'] ?? null),
                    'sitio' => $this->nullableImportText($rowData['sitio'] ?? null),
                    'river' => $this->requiredImportText($rowData['river'] ?? null),
                    'status' => $this->nullableImportText($rowData['status'] ?? null),
                    'received' => $this->parseImportedDate($rowData['received'] ?? null),
                    'released' => $this->parseImportedDate($rowData['released'] ?? null),
                    'remarks' => $this->nullableImportText($rowData['remarks'] ?? null),
                    'created_by' => $request->filled('user_id') ? $request->user_id : null,
                ];

                // No row-level validation or invalid-row skipping.
                // Any partially filled row is imported. Blank or unrecognized dates become NULL.

                CSAG::create($data);
                $inserted++;
            }

            DB::commit();

            $message = "{$inserted} CSAG record(s) imported successfully.";


            return response()->json([
                'message' => $message,
                'inserted' => $inserted,
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Import failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function normalizeImportHeader($header): string
    {
        $header = strtolower(trim((string) $header));
        $header = preg_replace('/[^a-z0-9]+/', '_', $header);

        return trim(preg_replace('/_+/', '_', $header), '_');
    }

    private function requiredImportText($value): string
    {
        return trim((string) ($value ?? ''));
    }

    private function nullableImportText($value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }

    private function parseImportedDate($value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        // Raw Excel dates are serial numbers such as 43894.
        if (is_numeric($value) && (float) $value > 1000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        $text = trim((string) $value);

        // ISO input: 2020-03-04 or 2020-03-04 00:00:00.
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $text, $matches)) {
            $year = (int) $matches[1];
            $month = (int) $matches[2];
            $day = (int) $matches[3];

            return checkdate($month, $day, $year)
                ? sprintf('%04d-%02d-%02d', $year, $month, $day)
                : null;
        }

        // Supports both 03/04/20 and 22/01/2020.
        // When both first values are 12 or below, month/day is used because
        // the workbook mainly follows the US-style display format.
        if (preg_match('/^(\d{1,2})[\/.-](\d{1,2})[\/.-](\d{2}|\d{4})$/', $text, $matches)) {
            $first = (int) $matches[1];
            $second = (int) $matches[2];
            $year = (int) $matches[3];

            if ($year < 100) {
                $year += $year <= 69 ? 2000 : 1900;
            }

            if ($first > 12) {
                $day = $first;
                $month = $second;
            } else {
                $month = $first;
                $day = $second;
            }

            return checkdate($month, $day, $year)
                ? sprintf('%04d-%02d-%02d', $year, $month, $day)
                : null;
        }

        // Last-resort parser. Never pass false into date(), because that
        // silently produces 1970-01-01.
        $timestamp = strtotime($text);

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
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
