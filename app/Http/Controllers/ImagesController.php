<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Images;
use Illuminate\Support\Str; // Import the Str class for UUID generation

class ImagesController extends Controller
{
    public function update(Request $request)
{
    $request->validate([
        'id_reference' => 'required|integer',
        'img1.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        'img2.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        'img3.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        'img4.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        'img5.*' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',

    ]);

    $id = $request->id_reference;

    $imageRecord = Images::firstOrNew([
        'id_reference' => $id
    ]);

    for ($i = 1; $i <= 10; $i++) {

        $imgKey = 'img' . $i;

        if ($request->hasFile($imgKey)) {

            $existingImages = json_decode($imageRecord->$imgKey, true) ?? [];

            foreach ($request->file($imgKey) as $file) {

                $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();

                // ✅ MATCH RENEWAL STRUCTURE
                $folder = "Images/{$id}/requirement_{$i}";

                $path = $file->storeAs($folder, $fileName, 'public');

                $existingImages[] = $path;
            }

            $imageRecord->$imgKey = json_encode($existingImages);
        }
    }

    $imageRecord->save();

    return response()->json([
        'message' => 'Images uploaded successfully'
    ]);
}

public function deleteImage(Request $request)
{
    $request->validate([
        'id_reference' => 'required|integer',
        'requirement_no' => 'required|integer',
        'filename' => 'required|string'
    ]);

    $column = 'img' . $request->requirement_no;

    $image = Images::where('id_reference', $request->id_reference)->first();

    if (!$image || !$image->$column) {
        return response()->json(['message' => 'Image not found'], 404);
    }

    $images = json_decode($image->$column, true) ?? [];

    if (!in_array($request->filename, $images)) {
        return response()->json(['message' => 'Image not found in record'], 404);
    }

    // Remove from array
    $updatedImages = array_values(array_filter($images, function ($file) use ($request) {
        return $file !== $request->filename;
    }));

    // Delete from storage
    Storage::disk('public')->delete($request->filename);

    $image->$column = json_encode($updatedImages);
    $image->save();

    return response()->json([
        'message' => 'Image deleted successfully'
    ]);
}


}
