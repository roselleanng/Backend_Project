<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CSAGController;
use App\Http\Controllers\ISAGController;
use App\Http\Controllers\QUARRYController;
use App\Http\Controllers\ASCWordController;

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
use App\Http\Controllers\MiningTenementMapsController;
use App\Http\Controllers\MandatoryRequirementTemplateController;
use App\Http\Controllers\MandatoryRequirementsController;
use App\Http\Controllers\ChronologyController;
use App\Http\Controllers\SignaturesController;
use App\Http\Controllers\MtsrStatusController;

use App\Http\Controllers\RenewalRequirementsController;
use App\Http\Controllers\RenewalChronologyController;
use App\Http\Controllers\RenewalSignaturesController;
use App\Http\Controllers\RenewalMtsrStatusController;

use App\Http\Controllers\ViewerAccessRequestController;

use App\Http\Controllers\IsagMapController;
use App\Http\Controllers\ApplicationMapController;

use App\Http\Controllers\FactsheetWordController;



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




// Route::apiResource('Details', DetailsController::class);




// Public authentication route
Route::post('/login', [
    AccountsController::class,
    'login'
]);

// Routes requiring a valid Sanctum token
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/current-user', [
        AccountsController::class,
        'currentUser'
    ]);

    Route::post('/logout', [
        AccountsController::class,
        'logout'
    ]);

    Route::get('/isag-map', [IsagMapController::class, 'index']);

    // Combined ISAG, CSAG, and QUARRY polygons
    Route::get('/application-map', [
        ApplicationMapController::class,
        'index'
    ]);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/add_accounts', [
        AccountsController::class,
        'create'
    ]);

    Route::put('/update_accounts/{id}', [
        AccountsController::class,
        'update'
    ]);

    Route::get('/get_accounts', [
        AccountsController::class,
        'getAccounts'
    ]);

    Route::put('/deactivate_accounts/{id}', [
        AccountsController::class,
        'deactivate'
    ]);

    Route::put('/activate_accounts/{id}', [
        AccountsController::class,
        'activate'
    ]);

    Route::put('/change_password/{id}', [
        AccountsController::class,
        'changePassword'
    ]);

    Route::get('/user_logs', [
        AccountsController::class,
        'getUserLogs'
    ]);

    Route::put('/update_allowed_sections/{id}', [
        AccountsController::class,
        'updateAllowedSections'
    ]);
});

//Route::post('/login', [AccountsController::class, 'login']);
Route::post('/signup_viewer', [AccountsController::class, 'signupViewer']);

 // New dynamic mandatory requirements
Route::get('/mandatory_requirements/{id_reference}', [MandatoryRequirementsController::class, 'index']);
Route::post('/mandatory_requirements/update/{id_reference}', [MandatoryRequirementsController::class, 'update']);
Route::delete('/mandatory-requirement-uploads/{id}', [MandatoryRequirementsController::class, 'deleteUpload']);
// New chronology table
Route::get('/chronology/{id_reference}', [ChronologyController::class, 'index']);
Route::post('/chronology/update/{id_reference}', [ChronologyController::class, 'update']);
Route::delete('/chronology/{id}', [ChronologyController::class, 'destroy']);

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
Route::delete('/renewal-chronology/{id}', [RenewalChronologyController::class, 'destroy']);

// New dynamic renewal signatures
Route::get('/get-renewal-signatures/{id_reference}', [RenewalSignaturesController::class, 'index']);
Route::post('/update_renewal_signatures/{id_reference}', [RenewalSignaturesController::class, 'update']);

// New dynamic renewal overallstatus
Route::post('/update_renewal_mtsrstatus/{id_reference}', [RenewalMtsrStatusController::class, 'update']);
Route::get('/get_renewal_mtsrstatus', [RenewalMtsrStatusController::class, 'index']);

// For viewer access request
Route::post('/viewer-access-requests', [ViewerAccessRequestController::class, 'store']);
Route::get('/viewer-access-requests/{viewerId}', [ViewerAccessRequestController::class, 'myRequests']);
Route::get('/viewer-active-access/{viewerId}', [ViewerAccessRequestController::class, 'activeAccess']);

Route::get('/viewer-access-section/{section}', [ViewerAccessRequestController::class, 'sectionPending']);
Route::put('/viewer-access-requests/{id}/approve', [ViewerAccessRequestController::class, 'approve']);
Route::put('/viewer-access-requests/{id}/deny', [ViewerAccessRequestController::class, 'deny']);

Route::post('/viewer-has-access', [ViewerAccessRequestController::class, 'viewerHasAccess']);

Route::post('/viewer-mtes-data', [DetailsController::class, 'viewerMtesData']);
Route::get('/viewer-access-section-history/{section}', [ViewerAccessRequestController::class, 'sectionHistory']);


Route::post('/csag/import', [CSAGController::class, 'importExcel']);
Route::post('/isag/import', [ISAGController::class, 'importExcel']);
Route::post('/quarry/import', [QUARRYController::class, 'importExcel']);
Route::post('/MOEP/import', [MOEPController::class, 'importExcel']);



Route::get('/mining-tenement-maps', [MiningTenementMapsController::class, 'index']);
Route::post('/mining-tenement-maps', [MiningTenementMapsController::class, 'store']);
Route::post('/mining-tenement-maps/{id}', [MiningTenementMapsController::class, 'update']);
Route::delete('/mining-tenement-maps/{id}', [MiningTenementMapsController::class, 'destroy']);


Route::get(
    '/mandatory-requirement-templates/{applicationType}',
    [MandatoryRequirementTemplateController::class, 'index']
);

Route::post(
    '/mandatory-requirement-templates/{applicationType}',
    [MandatoryRequirementTemplateController::class, 'store']
);



Route::post(
    '/mlss/asc/download-word',
    [ASCWordController::class, 'download']
);


Route::get(
    '/factsheets/{mode}/{applicationType}/{id}/word',
    [FactsheetWordController::class, 'download']
)->where('mode', 'initial|renewal');

// Route to get a specific record by ID
//Route::get('/get_details/{id}', [DetailsController::class, 'getDetailsById']);

//Route::post('/add_details', [DetailsController::class, 'create']);


//Route::delete('/delete_detail/{id}/', [DetailsController::class, 'delete']);



//Route::post('/update_comment', [DetailsController::class, 'updateComment']);