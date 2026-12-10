<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IsagMapController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'province' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
            'mmdis_id' => ['nullable', 'integer'],
        ]);

        $query = DB::table('isag_parcels as parcel')
            ->join('i_s_a_g_s as application', function ($join) {
                $join->on('application.id', '=', 'parcel.isag_id');
            })
            ->select([
                'parcel.id as parcel_id',
                'parcel.isag_id as mmdis_id',
                'parcel.parcel_no',
                'parcel.parcel_key',
                'parcel.gis_area_ha',
                'parcel.geometry',

                'application.name',
                'application.area as declared_area_sqm',
                'application.province',
                'application.city_municipality',
                'application.barangay',
                'application.sitio',
                'application.river',
                'application.received as date_received',
                'application.released as date_released',
                'application.status',
                'application.remarks',
            ]);

        if (!empty($validated['year'])) {
            $query->whereYear(
                'application.released',
                $validated['year']
            );
        }

        if (!empty($validated['province'])) {
            $query->where(
                'application.province',
                $validated['province']
            );
        }

        if (!empty($validated['status'])) {
            $query->where(
                'application.status',
                $validated['status']
            );
        }

        if (!empty($validated['mmdis_id'])) {
            $query->where(
                'parcel.isag_id',
                $validated['mmdis_id']
            );
        }

        $records = $query
            ->orderBy('parcel.isag_id')
            ->orderBy('parcel.parcel_no')
            ->get();

        $features = $records->map(function ($record) {
            $geometry = is_string($record->geometry)
                ? json_decode($record->geometry, true)
                : $record->geometry;

            return [
                'type' => 'Feature',
                'id' => $record->parcel_key,
                'geometry' => $geometry,
                'properties' => [
                    'parcel_id' => $record->parcel_id,
                    'mmdis_id' => $record->mmdis_id,
                    'parcel_no' => $record->parcel_no,
                    'parcel_key' => $record->parcel_key,
                    'gis_area_ha' => $record->gis_area_ha,

                    'name' => $record->name,
                    'declared_area_sqm' => $record->declared_area_sqm,
                    'province' => $record->province,
                    'city_municipality' => $record->city_municipality,
                    'barangay' => $record->barangay,
                    'sitio' => $record->sitio,
                    'river' => $record->river,
                    'date_received' => $record->date_received,
                    'date_released' => $record->date_released,
                    'status' => $record->status,
                    'remarks' => $record->remarks,
                ],
            ];
        })->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
            'metadata' => [
                'applications' => $records
                    ->pluck('mmdis_id')
                    ->unique()
                    ->count(),
                'parcels' => $features->count(),
            ],
        ]);
    }
}