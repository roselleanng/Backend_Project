<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ApplicationMapController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'province' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
            'mmdis_id' => ['nullable', 'integer'],
            'application_type' => ['nullable', 'in:ISAG,CSAG,QUARRY'],
        ]);

        // APPLICATION DATABASE CONFIGURATIONS
        $sources = [
            'ISAG' => [
                'parcel_table' => 'isag_parcels',
                'application_table' => 'i_s_a_g_s',
                'foreign_key' => 'isag_id',
            ],

            'CSAG' => [
                'parcel_table' => 'csag_parcels',
                'application_table' => 'c_s_a_g_s',
                'foreign_key' => 'csag_id',
            ],

            'QUARRY' => [
                'parcel_table' => 'quarry_parcels',
                'application_table' => 'q_u_a_r_r_y_s',
                'foreign_key' => 'quarry_id',
            ],
        ];

        $features = [];
        $applicationIds = [];
        $unavailableSources = [];

        $summary = [
            'ISAG' => [
                'applications' => 0,
                'parcels' => 0,
            ],
            'CSAG' => [
                'applications' => 0,
                'parcels' => 0,
            ],
            'QUARRY' => [
                'applications' => 0,
                'parcels' => 0,
            ],
        ];

        foreach ($sources as $type => $source) {

            // FILTER BY APPLICATION TYPE
            if (
                !empty($validated['application_type']) &&
                $validated['application_type'] !== $type
            ) {
                continue;
            }

            $parcelTable = $source['parcel_table'];
            $applicationTable = $source['application_table'];
            $foreignKey = $source['foreign_key'];

            // CHECK IF DATABASE TABLES EXIST
            if (
                !Schema::hasTable($parcelTable) ||
                !Schema::hasTable($applicationTable)
            ) {
                $unavailableSources[] = $type;
                continue;
            }

            // COMMON APPLICATION COLUMNS
            $query = DB::table($parcelTable . ' as parcel')
                ->join(
                    $applicationTable . ' as application',
                    'application.id',
                    '=',
                    'parcel.' . $foreignKey
                )
                ->select([
                    'parcel.id as parcel_id',
                    'parcel.' . $foreignKey . ' as mmdis_id',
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

                    'application.received as date_received',
                    'application.released as date_released',
                    'application.status',
                    'application.remarks',
                ]);

            // APPLICATION-SPECIFIC COLUMNS
            if ($type === 'QUARRY') {
                $query->addSelect([
                    DB::raw('NULL as river'),
                    'application.lot_no',
                    'application.survey_no',
                ]);
            } else {
                $query->addSelect([
                    'application.river',
                    DB::raw('NULL as lot_no'),
                    DB::raw('NULL as survey_no'),
                ]);
            }

            // FILTER BY RELEASED YEAR
            if (!empty($validated['year'])) {
                $query->whereYear(
                    'application.released',
                    $validated['year']
                );
            }

            // FILTER BY PROVINCE
            if (!empty($validated['province'])) {
                $query->where(
                    'application.province',
                    $validated['province']
                );
            }

            // FILTER BY STATUS
            if (!empty($validated['status'])) {
                $query->where(
                    'application.status',
                    $validated['status']
                );
            }

            // FILTER BY MMDIS APPLICATION ID
            if (!empty($validated['mmdis_id'])) {
                $query->where(
                    'parcel.' . $foreignKey,
                    $validated['mmdis_id']
                );
            }

            // RETRIEVE PARCEL RECORDS
            $records = $query
                ->orderBy('parcel.' . $foreignKey)
                ->orderBy('parcel.parcel_no')
                ->get();

            foreach ($records as $record) {

                $geometry = is_string($record->geometry)
                    ? json_decode($record->geometry, true)
                    : $record->geometry;

                // SKIP MISSING OR UNSUPPORTED GEOMETRIES
                if (
                    !$geometry ||
                    !in_array(
                        $geometry['type'] ?? null,
                        ['Polygon', 'MultiPolygon'],
                        true
                    ) ||
                    empty($geometry['coordinates'])
                ) {
                    continue;
                }

                // UNIQUE APPLICATION IDENTIFIER
                $uniqueApplicationId =
                    $type . '-' . $record->mmdis_id;

                $applicationIds[$uniqueApplicationId] = true;

                // CREATE GEOJSON FEATURE
                $features[] = [
                    'type' => 'Feature',

                    'id' => $type . ':' . $record->parcel_key,

                    'geometry' => $geometry,

                    'properties' => [

                        // APPLICATION CATEGORY
                        'application_type' => $type,

                        // PARCEL INFORMATION
                        'parcel_id' => $record->parcel_id,
                        'mmdis_id' => $record->mmdis_id,
                        'parcel_no' => $record->parcel_no,
                        'parcel_key' => $record->parcel_key,
                        'gis_area_ha' => $record->gis_area_ha,

                        // APPLICATION INFORMATION
                        'name' => $record->name,
                        'declared_area_sqm' =>
                            $record->declared_area_sqm,

                        // LOCATION INFORMATION
                        'province' => $record->province,
                        'city_municipality' =>
                            $record->city_municipality,

                        'barangay' => $record->barangay,
                        'sitio' => $record->sitio,

                        // ISAG AND CSAG INFORMATION
                        'river' => $record->river,

                        // QUARRY INFORMATION
                        'lot_no' => $record->lot_no,
                        'survey_no' => $record->survey_no,

                        // APPLICATION STATUS
                        'date_received' => $record->date_received,
                        'date_released' => $record->date_released,
                        'status' => $record->status,
                        'remarks' => $record->remarks,
                    ],
                ];

                $summary[$type]['parcels']++;
            }
        }

        // COUNT UNIQUE APPLICATIONS PER CATEGORY
        foreach (array_keys($applicationIds) as $key) {
            $type = explode('-', $key, 2)[0];

            $summary[$type]['applications']++;
        }

        // RETURN COMBINED GEOJSON RESPONSE
        return response()->json([
            'type' => 'FeatureCollection',

            'features' => $features,

            'metadata' => [
                'applications' => count($applicationIds),
                'parcels' => count($features),
                'summary' => $summary,
                'unavailable_sources' => $unavailableSources,
            ],
        ]);
    }
}