<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CSAGController;
use App\Http\Controllers\ISAGController;
use App\Http\Controllers\QUARRYController;
use App\Http\Controllers\MOEPController;
use App\Http\Controllers\MonitoringOSTCController;
use App\Http\Controllers\MonitoringInventoryController;
use App\Http\Controllers\MonitoringWPMController;
use App\Http\Controllers\MonitoringMBController;
use App\Http\Controllers\MonitoringPCMRBController;
use App\Http\Controllers\MonitoringInvestigationController;
use App\Http\Controllers\MonitoringDMPFController;
use App\Http\Controllers\DetailsController;
use App\Http\Controllers\AccountsController;


use App\Http\Controllers\MandatoryRequirementsController;
use App\Http\Controllers\ChronologyController;
use App\Http\Controllers\SignaturesController;
use App\Http\Controllers\MtsrStatusController;

use App\Http\Controllers\RenewalRequirementsController;
use App\Http\Controllers\RenewalChronologyController;
use App\Http\Controllers\RenewalSignaturesController;
use App\Http\Controllers\RenewalMtsrStatusController;


Route::apiResource('csag', CSAGController::class);
Route::apiResource('isag', ISAGController::class);
Route::apiResource('quarry', QUARRYController::class);
Route::apiResource('MOEP', MOEPController::class);

Route::delete('MonitoringOSTC/deleteAllRecords', [MonitoringOSTCController::class, 'deleteAll']); // Delete all OSTC records
Route::delete('MonitoringInventory/deleteAllRecords', [MonitoringInventoryController::class, 'deleteAll']); // Delete all Inventory records
Route::delete('MonitoringWPM/deleteAllRecords', [MonitoringWPMController::class, 'deleteAll']); // Delete all Inventory records
Route::delete('MonitoringMB/deleteAllRecords', [MonitoringMBController::class, 'deleteAll']); // Delete all Inventory records
Route::delete('MonitoringInvestigation/deleteAllRecords', [MonitoringInvestigationController::class, 'deleteAll']); // Delete all Investigation records
Route::delete('MonitoringDMPF/deleteAllRecords', [MonitoringDMPFController::class, 'deleteAll']); // Delete all DMPF records
Route::delete('MonitoringPCMRB/deleteAllRecords', [MonitoringPCMRBController::class, 'deleteAll']); // Delete all DMPF records

Route::apiResource('MonitoringOSTC', MonitoringOSTCController::class); //MTSS Ore Sample Transport Certificate (OSTC)
Route::apiResource('MonitoringInventory', MonitoringInventoryController::class); //MTSS Inventory
Route::apiResource('MonitoringWPM', MonitoringWPMController::class); //MTSS Work Program Monitoring
Route::apiResource('MonitoringMB', MonitoringMBController::class); //MTSS Minahang Bayan Monitoring
Route::apiResource('MonitoringInvestigation', MonitoringInvestigationController::class); //MTSS Investigation

//MTSS Anti-Illegal
Route::apiResource('MonitoringDMPF', MonitoringDMPFController::class); //MTSS DMPF
Route::apiResource('MonitoringPCMRB',MonitoringPCMRBController::class); //MTSS PCMRB

Route::get('get_accounts', [AccountsController::class, 'getAccounts']);

Route::delete('/delete_upload', [UploadsController::class, 'deleteUpload']);
Route::delete('/delete_image', [ImagesController::class, 'deleteImage']);


//RENEWAL PART FOR ISSUED PERMITS
Route::post('/add_renewal_remarks', [RenewalRemarksController::class, 'create']);
Route::post('/update_renewal_remarks/{id_reference}', [RenewalRemarksController::class, 'update']);


Route::post('/add_renewal_recommendation', [RenewalRecommendationController::class, 'create']);
Route::post('/update_renewal_recommendation/{id_reference}', [RenewalRecommendationController::class, 'update']);

Route::post('/add_renewal_uploads', [RenewalUploadsController::class, 'create']);
Route::post('/update_renewal_uploads/{id_reference}', [RenewalUploadsController::class, 'update']);

Route::post('/add_renewal_images', [RenewalImagesController::class, 'create']);
Route::post('/update_renewal_images/{id_reference}', [RenewalImagesController::class, 'update']);


// Route::apiResource('Details', DetailsController::class);


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});







 // New dynamic mandatory requirements
Route::get('/mandatory_requirements/{id_reference}', [MandatoryRequirementsController::class, 'index']);
Route::post('/mandatory_requirements/update/{id_reference}', [MandatoryRequirementsController::class, 'update']);
Route::delete('/mandatory-requirement-uploads/{id}', [MandatoryRequirementsController::class, 'deleteUpload']);
// New chronology table
Route::get('/chronology/{id_reference}', [ChronologyController::class, 'index']);
Route::post('/chronology/update/{id_reference}', [ChronologyController::class, 'update']);

// New signatures table
Route::get('/signatures/{id_reference}', [SignaturesController::class, 'index']);
Route::post('/signatures/update/{id_reference}', [SignaturesController::class, 'update']);   

Route::post('/update_mtsrstatus/{id_reference}', [MtsrStatusController::class, 'update']);
Route::get('/get_mtsrstatus', [MtsrStatusController::class, 'index']);

Route::post('/update_details/{id}/', [DetailsController::class, 'update']);
Route::post('/update_status/{id}', [DetailsController::class, 'updateStatus']) ->name('update_status');


// New dynamic renewal requirements
Route::get('/get_renewal_requirements/{id_reference}', [RenewalRequirementsController::class, 'index']);
Route::post('/update_renewal_requirements/{id_reference}', [RenewalRequirementsController::class, 'update']);
Route::delete('/renewal-requirement-uploads/{id}', [RenewalRequirementsController::class, 'deleteUpload']);

// New dynamic renewal chronology
Route::get('/get_renewal_chronologies/{id_reference}', [RenewalChronologyController::class, 'index']);
Route::post('/update_renewal_chronologies/{id_reference}', [RenewalChronologyController::class, 'update']);

// New dynamic renewal signatures
Route::get('/get-renewal-signatures/{id_reference}', [RenewalSignaturesController::class, 'index']);
Route::post('/update_renewal_signatures/{id_reference}', [RenewalSignaturesController::class, 'update']);

// New dynamic renewal overallstatus
Route::post('/update_renewal_mtsrstatus/{id_reference}', [RenewalMtsrStatusController::class, 'update']);
Route::get('/get_renewal_mtsrstatus', [RenewalMtsrStatusController::class, 'index']);