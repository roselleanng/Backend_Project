<?php

namespace App\Http\Controllers;

use App\Models\MiningTenementMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MiningTenementMapsController extends Controller
{
    public function index()
    {
        return response()->json(
            MiningTenementMap::orderByDesc('year')
                ->orderByRaw("
                    FIELD(month,
                        'JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE',
                        'JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'
                    )
                ")
                ->get()
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'month' => 'required|string|max:50',
            'year' => 'required|integer',
            'map_file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'created_by' => 'nullable|integer',
            'updated_by' => 'nullable|integer',
        ]);

        $filePath = null;

        if ($request->hasFile('map_file')) {
            $file = $request->file('map_file');
            $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('MiningTenementMaps', $fileName, 'public');
        }

        $entry = MiningTenementMap::create([
            'month' => strtoupper(trim($request->month)),
            'year' => $request->year,
            'map_file' => $filePath,
            'created_by' => $request->created_by,
            'updated_by' => $request->created_by,
        ]);

        return response()->json($entry);
    }

    public function update(Request $request, $id)
    {
        $entry = MiningTenementMap::find($id);

        if (!$entry) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        $request->validate([
            'month' => 'required|string|max:50',
            'year' => 'required|integer',
            'map_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'updated_by' => 'nullable|integer',
        ]);

        $data = [
            'month' => strtoupper(trim($request->month)),
            'year' => $request->year,
            'updated_by' => $request->updated_by,
        ];

        if ($request->delete_map_file == '1') {
            if ($entry->map_file && Storage::disk('public')->exists($entry->map_file)) {
                Storage::disk('public')->delete($entry->map_file);
            }
            $data['map_file'] = null;
        }

        if ($request->hasFile('map_file')) {
            if ($entry->map_file && Storage::disk('public')->exists($entry->map_file)) {
                Storage::disk('public')->delete($entry->map_file);
            }

            $file = $request->file('map_file');
            $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $data['map_file'] = $file->storeAs('MiningTenementMaps', $fileName, 'public');
        }

        $entry->update($data);

        return response()->json($entry);
    }

    public function destroy($id)
    {
        $entry = MiningTenementMap::find($id);

        if (!$entry) {
            return response()->json(['message' => 'Entry not found'], 404);
        }

        if ($entry->map_file && Storage::disk('public')->exists($entry->map_file)) {
            Storage::disk('public')->delete($entry->map_file);
        }

        $entry->delete();

        return response()->json(['message' => 'Entry deleted successfully']);
    }
}