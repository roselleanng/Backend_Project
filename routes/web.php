<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;

use App\Models\Details;
use App\Models\Accounts;
use App\Http\Controllers\DetailsController;


use App\Http\Controllers\AccountsController;

use App\Http\Controllers\ImagesController;
use App\Http\Controllers\CSAGController;
use App\Http\Controllers\ISAGController;
use App\Http\Controllers\QUARRYController;
use App\Http\Controllers\MOEPController;
use App\Http\Controllers\MonitoringOSTCController;
use App\Http\Controllers\MonitoringInventoryController;
use App\Http\Controllers\MonitoringWPMController;
use App\Http\Controllers\MonitoringMBController;
use App\Http\Controllers\MonitoringInvestigationController;
use App\Http\Controllers\MonitoringPCMRBController;
use App\Http\Controllers\MonitoringDMPFController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});
Route::get('/status', function () {
    return view('status');
});

// MODEL DAPAT DIRI
Route::get('/get_details', function () {
    // Example: Retrieve all records from the "tabledetails" table
    $details = Details::all();

    // Example: Return the retrieved records as JSON
    return response()->json($details);
});





Route::get('/get_accounts', function () {
    // Example: Retrieve all records from the "tabledetails" table
    $accounts = Accounts::all();

    // Example: Return the retrieved records as JSON
    return response()->json($accounts);
});

Route::post('/update_images/{id_reference}', [ImagesController::class, 'update']);

//csag
Route::get('/api/csag', [CSAGController::class, 'index']);
Route::post('/api/csag', [CSAGController::class, 'store']);
Route::post('/api/csag/{id}', [CSAGController::class, 'update']);
Route::delete('/api/csag/{id}', [CSAGController::class, 'destroy']);

//isag
Route::get('/api/isag', [ISAGController::class, 'index']);
Route::post('/api/isag', [ISAGController::class, 'store']);
Route::post('/api/isag/{id}', [ISAGController::class, 'update']);
Route::delete('/api/isag/{id}', [ISAGController::class, 'destroy']);
//quarry
Route::get('/api/quarry', [QUARRYController::class, 'index']);
Route::post('/api/quarry', [QUARRYController::class, 'store']);
Route::post('/api/quarry/{id}', [QUARRYController::class, 'update']);
Route::delete('/api/quarry/{id}', [QUARRYController::class, 'destroy']);

//moep
Route::get('/api/MOEP', [MOEPController::class, 'index']);
Route::post('/api/MOEP', [MOEPController::class, 'store']);
Route::post('/api/MOEP/{id}', [MOEPController::class, 'update']);
Route::delete('/api/MOEP/{id}', [MOEPController::class, 'destroy']);

//MonitoringOSTC
Route::get('/api/MonitoringOSTC', [MonitoringOSTCController::class, 'index']);
Route::post('/api/MonitoringOSTC', [MonitoringOSTCController::class, 'store']);
Route::post('/api/MonitoringOSTC/{no}', [MonitoringOSTCController::class, 'update']);

Route::delete('/api/MonitoringOSTC/{no}', [MonitoringOSTCController::class, 'destroy']);

//MonitoringInventory
Route::get('/api/MonitoringInventory', [MonitoringInventoryController::class, 'index']);
Route::post('/api/MonitoringInventory', [MonitoringInventoryController::class, 'store']);
Route::post('/api/MonitoringInventory/{id}', [MonitoringInventoryController::class, 'update']);
Route::delete('/api/MonitoringInventory/{id}', [MonitoringInventoryController::class, 'destroy']);

//MonitoringWPM
Route::get('/api/MonitoringWPM', [MonitoringWPMController::class, 'index']);
Route::post('/api/MonitoringWPM', [MonitoringWPMController::class, 'store']);
Route::post('/api/MonitoringWPM/{ID}', [MonitoringWPMController::class, 'update']);
Route::delete('/api/MonitoringWPM/{ID}', [MonitoringWPMController::class, 'destroy']);

//MonitoringMB
Route::get('/api/MonitoringMB', [MonitoringMBController::class, 'index']);
Route::post('/api/MonitoringMB', [MonitoringMBController::class, 'store']);
Route::post('/api/MonitoringMB/{ID}', [MonitoringMBController::class, 'update']);
Route::delete('/api/MonitoringMB/{ID}', [MonitoringMBController::class, 'destroy']);

//MonitoringInvestigation
Route::get('/api/MonitoringInvestigation', [MonitoringInvestigationController::class, 'index']);
Route::post('/api/MonitoringInvestigation', [MonitoringInvestigationController::class, 'store']);
Route::post('/api/MonitoringInvestigation/{ID}', [MonitoringInvestigationController::class, 'update']);
Route::delete('/api/MonitoringInvestigation/{ID}', [MonitoringInvestigationController::class, 'destroy']);



//MonitoringAnti-Illegal

//MonitoringDMPF
Route::get('/api/MonitoringDMPF', [MonitoringDMPFController::class, 'index']);
Route::post('/api/MonitoringDMPF', [MonitoringDMPFController::class, 'store']);
Route::post('/api/MonitoringDMPF/{no}', [MonitoringDMPFController::class, 'update']);
Route::delete('/api/MonitoringDMPF/{no}', [MonitoringDMPFController::class, 'destroy']);

//MonitoringPCMRB
Route::get('/api/MonitoringPCMRB', [MonitoringPCMRBController::class, 'index']);
Route::post('/api/MonitoringPCMRB', [MonitoringPCMRBController::class, 'store']);
Route::post('/api/MonitoringPCMRB/{ID}', [MonitoringPCMRBController::class, 'update']);
Route::delete('/api/MonitoringPCMRB/{ID}', [MonitoringPCMRBController::class, 'destroy']);

// Route to get a specific record by ID
Route::get('/get_details/{id}', [DetailsController::class, 'getDetailsById']);

Route::post('/add_details', [DetailsController::class, 'create']);


Route::delete('/delete_detail/{id}/', [DetailsController::class, 'delete']);



Route::post('/update_comment', [DetailsController::class, 'updateComment']);


Route::post('/add_accounts', [AccountsController::class, 'create']);
Route::post('/update_accounts/{id}/', [AccountsController::class, 'update']); 









// Route::post('/add_images', [ImagesController::class, 'store']);

// Route to serve files
Route::get('/storage/{folder}/{filename}', function ($folder, $filename) {
    // Define the base storage path
    $basePath = storage_path('app/public/');

    // List of allowed folders
    $allowedFolders = [
        'mandatory_requirements',
        'Inventory',
        'Investigation',
        'Minahang_Bayan_Monitoring',
        'MOEP',
        'OSTC',
        'Word_Program_Monitoring',
        'MandatoryRequirements',
        'Renewal',
        'PCMRB_Monitoring',
        'Images',
        'upload',
        'csag',
        'isag',
        'quarry',
    ];

    // Check if the requested folder is allowed
    if (!in_array($folder, $allowedFolders)) {
        abort(404);
    }

    // Construct the full path to the file
    $path = $basePath . $folder . '/' . $filename;

    // Check if the file exists
    if (!File::exists($path)) {
        abort(404);
    }

    // Get the file content and MIME type
    $file = File::get($path);
    $type = File::mimeType($path);

    // Return the file as a response
    return Response::make($file, 200)->header("Content-Type", $type);
});

// Route to serve files
Route::get('/storage/{folder}/{subfolder}/{filename}', function ($folder, $subfolder, $filename) {
    // Define the base storage path
    $basePath = storage_path('app/public/');

    // List of allowed folders
    $allowedFolders = [
        'mandatory_requirements',
        'Inventory',
        'Investigation',
        'Minahang_Bayan_Monitoring',
        'MOEP',
        'OSTC',
        'Word_Program_Monitoring',
        'MandatoryRequirements',
        'Renewal',
        'PCMRB_Monitoring',
        'Images',
        'upload',
        'csag',
        'isag',
        'quarry',
    ];

    // Check if the requested folder is allowed
    if (!in_array($folder, $allowedFolders)) {
        abort(404);
    }

    // Construct the full path to the file
    $path = $basePath . $folder . '/' . $subfolder . '/' . $filename;

    // Check if the file exists
    if (!File::exists($path)) {
        abort(404);
    }

    // Get the file content and MIME type
    $file = File::get($path);
    $type = File::mimeType($path);

    // Return the file as a response
    return Response::make($file, 200)->header("Content-Type", $type);
});