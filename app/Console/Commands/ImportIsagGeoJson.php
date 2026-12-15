<?php

namespace App\Console\Commands;

use App\Models\IsagParcel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;

class ImportIsagGeoJson extends Command
{
    protected $signature = 'isag:import-geojson {file}';

    protected $description = 'Import ISAG parcel polygons from a GeoJSON file';

    public function handle(): int
    {
        $filename = basename($this->argument('file'));
        $path = storage_path('app/imports/' . $filename);

        if (!File::exists($path)) {
            $this->error("GeoJSON file not found: {$path}");

            return self::FAILURE;
        }

        try {
            $geojson = json_decode(
                File::get($path),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            $this->error('Invalid GeoJSON: ' . $exception->getMessage());

            return self::FAILURE;
        }

        if (($geojson['type'] ?? null) !== 'FeatureCollection') {
            $this->error('The file is not a valid GeoJSON FeatureCollection.');

            return self::FAILURE;
        }

        $features = $geojson['features'] ?? [];

        if (empty($features)) {
            $this->error('The GeoJSON file does not contain any features.');

            return self::FAILURE;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($features as $index => $feature) {
            $rowNumber = $index + 1;

            $properties = array_change_key_case(
                $feature['properties'] ?? [],
                CASE_UPPER
            );

            $geometry = $feature['geometry'] ?? null;

            $isagId = isset($properties['MMDIS_ID'])
                ? (int) $properties['MMDIS_ID']
                : null;

            $parcelNo = isset($properties['PARCEL_NO'])
                ? (int) $properties['PARCEL_NO']
                : null;

            $parcelKey = trim(
                (string) ($properties['PARCEL_KEY'] ?? '')
            );

            $gisAreaHa = isset($properties['GIS_AREA_HA'])
                && is_numeric($properties['GIS_AREA_HA'])
                    ? round((float) $properties['GIS_AREA_HA'], 4)
                    : null;

            if (!$isagId || !$parcelNo || !$geometry) {
                $this->warn(
                    "Feature {$rowNumber} skipped: missing MMDIS_ID, " .
                    'PARCEL_NO, or geometry.'
                );

                $skipped++;
                continue;
            }

            if (!in_array(
                $geometry['type'] ?? null,
                ['Polygon', 'MultiPolygon'],
                true
            )) {
                $this->warn(
                    "Feature {$rowNumber} skipped: geometry is not a polygon."
                );

                $skipped++;
                continue;
            }

            $applicationExists = DB::table('i_s_a_g_s')
                ->where('id', $isagId)
                ->exists();

            if (!$applicationExists) {
                $this->warn(
                    "Feature {$rowNumber} skipped: application ID " .
                    "{$isagId} does not exist in i_s_a_g_s."
                );

                $skipped++;
                continue;
            }

            if ($parcelKey === '') {
                $this->warn(
                    "Feature {$rowNumber} skipped: missing PARCEL_KEY."
                );

                $skipped++;
                continue;
            }

            $parcel = IsagParcel::updateOrCreate(
                [
                    'isag_id' => $isagId,
                    'parcel_no' => $parcelNo,
                ],
                [
                    'parcel_key' => $parcelKey,
                    'gis_area_ha' => $gisAreaHa,
                    'geometry' => $geometry,
                ]
            );

            if ($parcel->wasRecentlyCreated) {
                $created++;
            } else {
                $updated++;
            }
        }

        $this->newLine();
        $this->info('ISAG GeoJSON import completed.');
        $this->table(
            ['Result', 'Count'],
            [
                ['Created', $created],
                ['Updated', $updated],
                ['Skipped', $skipped],
                ['Total GeoJSON features', count($features)],
            ]
        );

        return self::SUCCESS;
    }
}