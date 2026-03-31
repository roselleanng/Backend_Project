<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Chronology;

class ChronologyController extends Controller
{
    public function index($id_reference)
    {
        try {
            $rows = Chronology::where('id_reference', $id_reference)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            return response()->json($rows);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Chronology fetch failed',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
    }

    public function update(Request $request, $id_reference)
    {
        try {
            $request->validate([
                'chronology' => 'required|array'
            ]);

            $savedIds = [];

            foreach ($request->chronology as $index => $row) {
                if (!empty($row['id'])) {
                    $chronology = Chronology::where('id', $row['id'])
                        ->where('id_reference', $id_reference)
                        ->first();

                    if (!$chronology) {
                        $chronology = new Chronology();
                    }
                } else {
                    $chronology = new Chronology();
                }

                $chronology->id_reference = $id_reference;
                $chronology->chronology_date = $row['chronology_date'] ?? null;
                $chronology->chronology_remarks = $row['chronology_remarks'] ?? null;
                $chronology->sort_order = $row['sort_order'] ?? ($index + 1);
                $chronology->save();

                $savedIds[] = $chronology->id;
            }

            Chronology::where('id_reference', $id_reference)
                ->whereNotIn('id', $savedIds)
                ->delete();

            return response()->json(['message' => 'Chronology updated successfully']);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Chronology update failed',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
    }
}