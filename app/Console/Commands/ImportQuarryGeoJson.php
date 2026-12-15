<?php

namespace App\Console\Commands;

use App\Models\QuarryParcel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use JsonException;

class ImportQuarryGeoJson extends Command
{
    protected $signature = 'quarry:import-geojson {file}';

    protected $description = 'Import Quarry parcel polygons from a GeoJSON file';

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

        // AUTOMATIC PARCEL NUMBERING PER APPLICATION
        $parcelCounters = [];


        foreach ($features as $index => $feature) {
            $rowNumber = $index + 1;

            $properties = array_change_key_case(
                $feature['properties'] ?? [],
                CASE_UPPER
            );

            $geometry = $feature['geometry'] ?? null;

            $quarryId = isset($properties['MMDIS_ID'])
                ? (int) $properties['MMDIS_ID']
                : null;



            $gisAreaHa = isset($properties['GIS_AREA_HA'])
                && is_numeric($properties['GIS_AREA_HA'])
                    ? round((float) $properties['GIS_AREA_HA'], 4)
                    : null;

            if ($quarryId < 1 || empty($geometry)) {
                $this->warn(
                    "Feature {$rowNumber} skipped: missing or invalid MMDIS_ID or geometry."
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

            $applicationExists = DB::table('q_u_a_r_r_y_s')
                ->where('id', $quarryId)
                ->exists();

            if (!$applicationExists) {
                $this->warn(
                    "Feature {$rowNumber} skipped: application ID " .
                    "{$quarryId} does not exist in q_u_a_r_r_y_s."
                );

                $skipped++;
                continue;
            }
            
            // AUTOMATIC PARCEL NUMBER
            $parcelCounters[$quarryId] =
                ($parcelCounters[$quarryId] ?? 0) + 1;

            $parcelNo = $parcelCounters[$quarryId];

            if ($parcelNo > 255) {
                $this->error("Too many parcels for MMDIS_ID {$quarryId}.");
                return self::FAILURE;
            }

            // AUTOMATIC PARCEL KEY
            $parcelKey = sprintf(
                'QUARRY-%d-P%02d',
                $quarryId,
                $parcelNo
            );

            $parcel = QuarryParcel::updateOrCreate(
                [
                    'quarry_id' => $quarryId,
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
        $this->info('QUARRY GeoJSON import completed.');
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

