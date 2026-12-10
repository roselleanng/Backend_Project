<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RenewalChronology;

class RenewalChronologyController extends Controller
{
    public function index($id_reference)
    {
        $rows = RenewalChronology::where('id_reference', $id_reference)
            ->orderBy('sort_order')
            ->get();

        return response()->json($rows);
    }

    public function update(Request $request, $id_reference)
    {
        try {
            $request->validate([
                'chronology' => 'required|array'
            ]);

            $rows = $request->input('chronology', []);
            $savedIds = [];

            foreach ($rows as $index => $row) {
                $chronologyDate = $row['chronology_date'] ?? null;
                $chronologyRemarks = $row['chronology_remarks'] ?? null;

                if ($chronologyDate === '') {
                    $chronologyDate = null;
                }

                if ($chronologyRemarks === '') {
                    $chronologyRemarks = null;
                }

                $chronology = RenewalChronology::updateOrCreate(
                    [
                        'id' => $row['id'] ?? null
                    ],
                    [
                        'id_reference' => $id_reference,
                        'chronology_date' => $chronologyDate,
                        'chronology_remarks' => $chronologyRemarks,
                        'sort_order' => $row['sort_order'] ?? ($index + 1),
                    ]
                );

                $savedIds[] = $chronology->id;
            }

            RenewalChronology::where('id_reference', $id_reference)
                ->when(!empty($savedIds), function ($query) use ($savedIds) {
                    $query->whereNotIn('id', $savedIds);
                })
                ->delete();

            return response()->json([
                'message' => 'Renewal chronologies updated successfully'
            ], 200);

        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to update renewal chronologies',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $row = RenewalChronology::findOrFail($id);
            $row->delete();

            return response()->json([
                'message' => 'Chronology deleted successfully'
            ], 200);

        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Delete failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}