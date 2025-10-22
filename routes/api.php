<?php

use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:api')->get('/user', function (Request $request) {
   return $request->user();
});

/*Forward Consignment Api Code*/

//Route::group(['middleware' => ['auth:api']], function () {
Route::post('/pushData', 'MaatwebsiteDemoController@pushData');
// });

// get list of tasks
Route::get('getconsignment', 'WebserviceController@index');
// get specific task
Route::get('getaconsignment/{awb}', 'WebserviceController@showAwb');
Route::get('getaorder/{awb}', 'WebserviceController@showOrder');
Route::get('fetchconsignment/{awb}', 'WebserviceController@fetchAwb');
Route::get('fetchconsignmenthistory/{awb}', 'WebserviceController@fetchAwbHistory');
Route::get('getMultipleSearchConsignment/', 'WebserviceController@multiSearch')->name('getMultipleSearchConsignment');
Route::get('getconsignment/{id}', 'WebserviceController@show');
Route::get('trackMultipleConsignment', 'WebserviceController@multiTrack')->name('trackMultipleConsignment');
// delete a task
//Route::delete('deleteconsignments/{id}','WebserviceController@destroy');
// update existing task
Route::put('updateconsignment', 'WebserviceController@store');
Route::post('cancel-consignment', 'WebserviceController@cancelConsignment');
Route::post('cancelOrder', 'WebserviceController@cancelOrder');
// create new task
Route::post('addconsignment', 'WebserviceController@store');
Route::post('addorder', 'WebserviceController@addOrder');
Route::post('addMultipleConsignmentPackets', 'WebserviceController@addMultipleConsignmentPackets');
Route::post('trackMultipleConsignmentPackets', 'WebserviceController@trackMultipleConsignmentPackets');


Route::post('uploadconsignment', 'WebserviceController@uploadconsignment');

Route::post('setconsvolweight', 'WebserviceController@setConsVolWeight');

Route::post('upload-consignments', 'WebserviceController@uploadConsignmentsClient');

Route::get('get-serviceable-pincode', 'WebserviceController@getServiceablePincode');
/*Reverse Consignment Api Code*/

//Route::group(['middleware' => ['auth:api']], function () {
Route::post('/pushReverseData', 'MaatwebsiteDemoController@pushReverseData');
// });

// get list of tasks
Route::get('getreverseconsignments', 'WebserviceController@indexReverse');
// get specific task
Route::get('getreverseconsignment/{id}', 'WebserviceController@showReverse');
// delete a task
//Route::delete('deletereverseconsignments/{id}','WebserviceController@destroyReverse');
// update existing task
Route::put('updatereverseconsignment', 'WebserviceController@storeReverse');
// create new task
Route::post('addreverseconsignment', 'WebserviceController@storeReverse');


/*Club Factory API routes STARTS from here*/

Route::post('push-consignments', 'WebserviceController@uploadConsignmentsClubFactory');

/*Club Factory API routes ENDS here*/

Route::post('update-ndr-client', 'WebserviceController@updateNdrClient');
Route::post('send_ndr', 'ClientNdrController@index');
Route::post('do-pickup', 'WebserviceController@doPickup');
Route::post('get-del-tat', 'WebserviceController@getDeliveryTat');
Route::post('/get-label', 'WebserviceController@getModifiedLabel');
Route::get('/invoice/{awb}', 'WebserviceController@showInvoice')->name('invoice.show');
Route::post('/update-shipment-status', 'WebserviceController@handleAmazonShipmentUpdate'); // WEBHOOK DISABLED
// Route::post('/update-shipment-ndr-status', 'WebserviceController@handleAmazonShipmentNdrUpdate'); // WEBHOOK DISABLED
