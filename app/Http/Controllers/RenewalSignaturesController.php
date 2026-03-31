<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RenewalSignatures;

class RenewalSignaturesController extends Controller
{
    public function index($id_reference)
    {
        try {
            $rows = RenewalSignatures::where('id_reference', $id_reference)
                ->orderBy('signature_type')
                ->orderBy('id')
                ->get();

            return response()->json($rows);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to fetch signatures',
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
                'signatures' => 'nullable|array'
            ]);

            $rows = $request->input('signatures', []);
            $savedIds = [];

            foreach ($rows as $row) {
                $signature = RenewalSignatures::updateOrCreate(
                    ['id' => $row['id'] ?? null],
                    [
                        'id_reference' => $id_reference,
                        'signature_type' => $row['signature_type'] ?? null,
                        'name' => $row['name'] ?? '',
                        'designation' => $row['designation'] ?? null,
                    ]
                );

                $savedIds[] = $signature->id;
            }

            $query = RenewalSignatures::where('id_reference', $id_reference);

            if (!empty($savedIds)) {
                $query->whereNotIn('id', $savedIds);
            }

            $query->delete();

            return response()->json([
                'message' => 'Signatures updated successfully'
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to update signatures',
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ], 500);
        }
    }
}