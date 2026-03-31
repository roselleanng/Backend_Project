<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Signatures;

class SignaturesController extends Controller
{
    public function index($id_reference)
    {
        $rows = Signatures::where('id_reference', $id_reference)
            ->orderBy('signature_type')
            ->orderBy('id')
            ->get();

        return response()->json($rows);
    }

    public function update(Request $request, $id_reference)
    {
        $request->validate([
            'signatures' => 'nullable|array'
        ]);

        $rows = $request->input('signatures', []);
        $savedIds = [];

        foreach ($rows as $row) {
            $signature = Signatures::updateOrCreate(
                ['id' => $row['id'] ?? null],
                [
                    'id_reference' => $id_reference,
                    'signature_type' => $row['signature_type'],
                    'name' => $row['name'] ?? '',
                    'designation' => $row['designation'] ?? null,
                ]
            );

            $savedIds[] = $signature->id;
        }

        $query = Signatures::where('id_reference', $id_reference);

        if (!empty($savedIds)) {
            $query->whereNotIn('id', $savedIds);
        }

        $query->delete();

        return response()->json(['message' => 'Signatures updated successfully']);
    }
}