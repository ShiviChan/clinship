<?php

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
    return view('auth.login');
});
Route::get('/importExcelTest', 'TestController@importExcelTest');
Route::post('/doImportExcelTest', 'TestController@doImportExcelTest');
Route::get('export-drs-closure-report', 'ReportController@exportDrsClosureReport');
Route::get('rtodelaydata', 'ReportController@rtodelaydata');
Route::get('tatbreach', 'ReportController@tatbreach');
Route::get('dailyreport/{id}', 'ReportController@dailyreport');
Route::get('conversionreport', 'ReportController@conversionreport');



Auth::routes();

Route::get('/home', 'HomeController@index');
Route::get('/home/exportExcel', 'HomeController@exportExcel');

Route::get('/aging-reports', 'AgingReportsController@showReports');
Route::get('/aging-reports/exportExcel', 'AgingReportsController@exportExcel');
/*
Route::get('database/clean', 'DatabaseController@clean');
*/
Route::get('consignments/exportExcel', 'ConsignmentController@exportExcel');
Route::get('consignments-aging/exportExcel', 'ConsignmentAgingController@exportExcel');
Route::post('consignments/unlock/{id}', 'ConsignmentController@unlock');
Route::delete('consignments/reset/{id}', 'ConsignmentController@reset');
Route::post('consignments/resetbranch/{id}', 'ConsignmentController@resetbranch');
Route::get('/send-notification', 'ConsignmentController@showNotificationForm');
Route::post('/send-notification', 'ConsignmentController@postNotification');

Route::get('reverse-consignments/exportExcel', 'ReverseConsignmentController@exportExcel');
Route::post('reverse-consignments/repeat/{id}', 'ReverseConsignmentController@repeat');
Route::delete('reverse-consignments/reset/{id}', 'ReverseConsignmentController@reset');
Route::post('reverse-consignments/resetbranch/{id}', 'ReverseConsignmentController@resetbranch');


Route::resource('consignments', 'ConsignmentController');
Route::get('new_consignments/exportxls', 'NewConsignmentController@exportxls');

Route::resource('new_consignments', 'NewConsignmentController');

Route::resource('caller-consignments', 'CallerConsignmentController');
Route::get('misDownload/exportExcel', 'MisController@exportExcel');
Route::resource('mis-download', 'MisController');

Route::get('consignments-aging', 'ConsignmentAgingController@regularConsignments');
Route::get('rto-consignments-aging', 'ConsignmentAgingController@rtoConsignments');
Route::resource('reverse-consignments', 'ReverseConsignmentController');

Route::get('bagging/{id}/editStatus', 'BaggingController@editStatus');
Route::put('/bagging/updateStatus/{id}', 'BaggingController@updateStatus');
Route::get('bagging/{id}/verifyBag', 'BaggingController@verifyBag');
Route::put('/bagging/updateBagVerification/{id}', 'BaggingController@updateBagVerification');
Route::resource('bagging', 'BaggingController');
Route::get('bagging-hub', 'BaggingController@indexToHub');
Route::post('/coloader-intransit', 'BaggingController@coloaderIntransit');
Route::post('/do-coloader-intransit', 'BaggingController@doColoaderIntransit');
Route::resource('/bagging-in', 'BaggingHubController');
Route::get('bagging-in/{id}/verifyBag', 'BaggingHubController@verifyBag');
Route::put('/bagging-in/updateBagVerification/{id}', 'BaggingHubController@updateBagVerification');
Route::get('/bagging-out', 'BaggingHubController@indexHubOutbounds');
Route::get('/bagging-out/{id}', 'BaggingHubController@showMasterBag');

Route::resource('reverse-bagging', 'ReverseBaggingController');
Route::get('reverse-bagging/{id}/verifyBag', 'ReverseBaggingController@verifyBag');
Route::put('/reverse-bagging/updateBagVerification/{id}', 'ReverseBaggingController@updateBagVerification');

Route::get('/ajax-show-bagging', 'AjaxController@showbagging');
Route::resource('customers', 'CustomerController');


Route::resource('reverse-in-scan', 'ReverseInscanController');
// Route::resource('out-scan', 'OutscanController');
Route::resource('out-scan-pod', 'OutscanpodController');

Route::resource('status', 'StatusController');
Route::resource('awbstatus', 'AwbStatusController');
Route::get('rto/listing', 'RtoController@listing');
Route::get('seller/listing', 'SellerPickupController@listing');
Route::post('rto/receive/{id}', 'RtoController@receive');
Route::post('rto/receive-multiple', 'RtoController@receiveMultiple');
Route::post('rto/complete/{id}', 'RtoController@complete');

Route::get('rto/upload', 'RtoController@upload');
Route::post('rto/rto_process', 'RtoController@rto_process');

Route::get('rto/final-status', 'RtoController@final_status');
Route::post('rto/final-status-process', 'RtoController@final_status_process');

Route::resource('rto', 'RtoController');

Route::resource('pickup', 'SellerPickupController');

Route::resource('pod', 'PodController');

Route::resource('reverse-por', 'ReversePorController');
Route::resource('reverse-out-scan-por', 'OutscanporController');
Route::resource('reverse-porsheets', 'PorSheetsController');
Route::get('reverse-final-status', 'ReverseController@final_status');
Route::post('reverse-final-status-process', 'ReverseController@final_status_process');

Route::resource('podsheets', 'PodSheetsController');

Route::resource('bags', 'BagController');
Route::resource('consignment-verification', 'ConsignmentVerificationController');
Route::resource('consignment-verify', 'ConsignmentVerifyController');

Route::get('bagupdate/manage', 'BagUpdateController@manage');
Route::post('bagupdate/dispatchbag', 'BagUpdateController@dispatchbag');
Route::get('bagupdate/verify', 'BagUpdateController@verify');
Route::post('bagupdate/verifybag', 'BagUpdateController@verifybag');
Route::resource('bagupdate', 'BagUpdateController');



Route::match(array('GET', 'POST'), 'tracking/consignment', 'TrackingController@consignment');
Route::post('tracking/exportExcel', 'TrackingController@exportExcel');
Route::post('tracking/reverse_consignments_export', 'TrackingController@reverse_consignments_export');


Route::resource('tracking', 'TrackingController');


Route::get('api/importExport', 'MaatwebsiteDemoController@importExport');
Route::post('api/pickupImportExcel', 'MaatwebsiteDemoController@pickupImportExcel');
Route::get('api/importTemp', 'MaatwebsiteDemoController@importTemp');
Route::post('api/importExcelTemp', 'MaatwebsiteDemoController@importExcelTemp');
Route::get('api/downloadExcel', 'MaatwebsiteDemoController@downloadExcel');
Route::get('api/downloadExcelType', 'MaatwebsiteDemoController@downloadExcelType');
Route::post('api/importExcel', 'MaatwebsiteDemoController@importExcel');
Route::get('import-pincodes', 'MaatwebsiteDemoController@importPincodes');
Route::post('upload-pincodes', 'MaatwebsiteDemoController@uploadPincodes');
Route::get('import-dp-pincodes', 'MaatwebsiteDemoController@importDpPincodes');
Route::post('upload-dp-pincodes', 'MaatwebsiteDemoController@uploadDpPincodes');
Route::get('import-pincodes-tat', 'MaatwebsiteDemoController@importPincodesTat');
Route::post('upload-pincodes-tat', 'MaatwebsiteDemoController@uploadPincodesTat');

Route::get('api/reverseImportExport', 'MaatwebsiteDemoController@reverseImportExport');
Route::post('api/reverseImportExcel', 'MaatwebsiteDemoController@reverseImportExcel');

Route::get('shipment/history', 'ShipmentHistoryController@index');
Route::post('shipment/importExcel', 'ShipmentHistoryController@importExcel');


Route::get('/ajax-search-consignments', 'AjaxController@searchConsignments');
Route::get('/ajax-verify-consignment', 'AjaxController@verifyConsignment');
Route::get('/ajax-shipment-info', 'AjaxController@shipmentInfo');
Route::get('/ajax-search-reverse-consignments', 'AjaxController@searchReverseConsignments');
Route::get('/ajax-search-rto-consignments', 'AjaxController@searchRtoConsignments');
Route::get('/ajax-get-bag', 'AjaxController@getBag');


Route::get('shipmentTracking', 'ShipmentTrackingController@showData');

Route::get('driver/report', 'DriverController@report');
Route::get('driver/exportxls', 'DriverController@exportxls');
Route::resource('hub_drivers', 'HubDriversController');
Route::post('verify_otp', 'HubDriversController@verify_otp');
Route::resource('forword_pickup', 'ForwardPickupController');
Route::resource('forword_pickup_mobile', 'FrowordMobilePickupController');
Route::resource('drivers', 'DriverController');
Route::resource('coloaders', 'CoLoaderController');

// Route::resource('/branchwise-report', 'BranchWiseReportController');
// Route::get('/branchwise-report-details', 'BranchWiseReportController@showDetails');

// Route::post('barcode-generator', 'BarcodeGeneratorController@generateBarcode');
Route::get('/audit', 'AuditController@index');
Route::get('/inventory_not_scanned', 'AuditController@inventory_not_scanned');
Route::get('/inventory_scanned', 'AuditController@inventory_scanned');
Route::get('/branch_sdd_performance', 'BranchSDDPerformanceController@index');
Route::get('/branch_sdd_performance/export', 'BranchSDDPerformanceController@exportxls');
Route::get('/rider_performance', 'RiderPerformanceController@index');
Route::resource('attendances', 'AttendanceController');
Route::get('show-attendance', 'AttendanceController@showAttendance');
Route::post('show-attendance', 'AttendanceController@showAttendance');
Route::get('show-attendance/exportExcel', 'AttendanceController@exportExcel');
Route::get('show-all-attendances', 'AttendanceController@showAllAttendances');
Route::get('show-all-attendances/exportExcel', 'AttendanceController@exportExcelAll');

Route::get('rider_phone_recording', 'RiderPhoneRecordingController@index');
Route::get('shipments_tat_over', 'ShipmentsTATOverController@index');
Route::get('shipments_tat_over/export', 'ShipmentsTATOverController@export');
Route::get('rider_report', 'RiderReportController@index');
Route::get('rider_report/export', 'RiderReportController@export');
Route::get('rider_report/detailed_export', 'RiderReportController@detailed_export');
Route::get('branch_wise_report', 'BranchWiseDataController@index');
Route::get('branch_wise_report/export', 'BranchWiseDataController@export');
Route::get('branch_wise_report/detailed_export', 'BranchWiseDataController@detailed_export');
Route::get('show-attendances-report', 'AttendanceController@attendanceReport');
Route::get('show-attendances-report/exportExcel', 'AttendanceController@exportExcelAttendanceReport');
Route::match(array('GET', 'POST'), 'disable-enable-riders', 'DriverController@disableEnableRidersIndex');
Route::match(array('GET', 'POST'), 'disable-enable-staffs', 'EmployeeController@disableEnableEmployeesIndex');
Route::get('out-scan-v2-partner', 'OutscanToPartnerController@outToPartner');
Route::post('out-scan-v2-partner', 'OutscanToPartnerController@outToPartner');

Route::resource('test', 'TestController');
Route::resource('testByShivam', 'TestControllerByShivam');
Route::post('api/importExcelTest', 'TestController@importExcelTest');
Route::get('change-branch', 'MaatwebsiteDemoController@changeBranch');
Route::post('do-change-branch', 'MaatwebsiteDemoController@doChangeBranch');

Route::get('show-drs-closure-report', 'ReportController@DrsClosureList');

// pickup by shivam
Route::get('FinalStatus', 'SellerPickupController@final_status');
Route::post('pickup/final-status-process', 'SellerPickupController@final_status_process');
Route::get('seller/listing', 'SellerPickupController@listing');
Route::post('seller/receive/{id}', 'SellerPickupController@receive');

Route::get('customerpickup/listing', 'SellerPickupController@customer');
Route::post('customer-pickup', 'SellerPickupController@customerPickup');

Route::resource('pickup', 'SellerPickupController');
Route::resource('out-scan-pickup-pod', 'OutScanPickupPodController');
Route::resource('pickupPod', 'PickupPodController');
Route::get('pickup-tracking/exportPickupExcel', 'PickupTrackingController@exportPickupExcel');
Route::match(array('GET', 'POST'), 'pickup-tracking/consignment', 'PickupTrackingController@consignment');
Route::post('pickup-tracking/exportExcel', 'PickupTrackingController@exportExcel');
Route::resource('pickup-tracking', 'PickupTrackingController');
Route::resource('seller-pickups', 'PickupBranchChangeController');
Route::post('misroute/getMisrouteRemarks', 'MisrouteController@getMisrouteRemarks');
Route::resource('misroute', 'MisrouteController');
// Route::resource('pickup-pod-sheets', 'PickupPodSheetsController');

// for priority
Route::get('/priority', 'MarkPriority@loadPriorityView');
Route::post('/MarkPriority', 'MarkPriority@markPriority');
Route::post('/RemovePriority', 'MarkPriority@removePriority');
Route::post('/priority', 'MarkPriority@filterPriority');

// Lost
Route::get('/lostView', 'MarkLost@View');
Route::get('/rtoView', 'MarkLost@Rtoview');
Route::get('/deliveredToUndelivered', 'MarkLost@deliveredToUndeliveredView');
Route::post('/MarkLost', 'MarkLost@markLost');
Route::post('/MarkRto', 'MarkLost@markRto');
Route::post('/MarkDeliveredToUndelivered', 'MarkLost@MarkDeliveredToUndelivered');
Route::get('/updateDetails', 'UpdateConsignmentsController@index');
Route::post('/updateShipmentDetails', 'UpdateConsignmentsController@updateShipmentDetails');
Route::post('/get_shipment_details', 'AjaxController@get_shipment_details');

Route::get('/rto-bagging/receive', 'RtoBaggingController@rtoInScan');
Route::get('/rto-bagging/create-bag-show', 'RtoBaggingController@create_bag_show');
Route::post('/rto-bagging/create-bag', 'RtoBaggingController@create_bag');
Route::get('/rto-bagging/bag-transit', 'RtoBaggingController@bagTransit');
Route::get('/rto-bagging/make-bag-transit', 'RtoBaggingController@makeBagTransit');
Route::post('rto-bagging/do-transit', 'RtoBaggingController@doTransit');
Route::get('/rto-bagging/{id}/manifest', 'RtoBaggingController@manifest');
Route::resource('rto-bagging', 'RtoBaggingController');
Route::get('/ajax-get-rto-bag', 'AjaxController@getRtoBagCode');
Route::resource('shipment_info', 'ShipmentInfoController');
Route::resource('last-scan', 'LastScanController');
Route::get('/helloUjwall', 'UjController@helloUjwall');

Route::get('ndr/get_ndr', 'NdrController@get_ndr');
Route::match(array('GET', 'POST'), 'ndr/show_tracking_ndr', 'NdrController@show_tracking_ndr');
Route::get('ndr/exportExcel', 'NdrController@exportExcel');
Route::match(array('GET', 'POST'), 'ndr/exportNdrAwbExcel', 'NdrController@exportNdrAwbExcel');
Route::resource('ndr', 'NdrController');
Route::get('sdd-reports-nykaa', 'SddReports@index');
Route::get('sdd-reports-gs', 'SddReports@gsSdd');
Route::get('ndd-reports-nykaa', 'SddReports@nddNykaa');
Route::resource('single-verify', 'SingleConsignmentsVerifyController');
Route::get('/ajax-verify-single-consignment', 'AjaxController@verifySingleConsignment');
Route::resource('multi-bag-transit', 'MultipleBagTransitController');
Route::get('get-sdd', 'GetSDDController@getSdd');
Route::resource('unlock', 'ShipmentUnlockController');
Route::resource('branch-bagging', 'SpecificBranchBaggingController');
Route::get('/ajax-show-specific-branch-bagging', 'AjaxController@showSpecificBranchbagging');
Route::post('/getdata', 'AjaxController@getdata');
Route::get('/exportData', 'ExportController@index');
Route::resource('performance', 'PerformanceChartController');
Route::match(array('GET', 'POST'), 'downloads', 'DownloadImageController@index');
Route::get('/shipments-ageing-report', 'ReportController@shipmentsAgeingReport');
Route::get('/shipments-ageing-report/Export', 'ReportController@shipmentsAgeingReportExport');

Route::get('/ajax_receive_rto', 'AjaxController@ajax_receive_rto');
Route::post('/rto/getReceiveRtoShipments', 'RtoController@getReceiveRtoShipments');
Route::resource('get_shipment_history', 'GetShipmentHistoryController');


//3PL Routes
Route::get('api/importExport3Pl', 'MaatwebsiteDemoController@importExport3Pl');
Route::post('api/importExcel3Pl', 'MaatwebsiteDemoController@importExcel3Pl');
Route::get('assign-delivery-partner', 'DeliveryPartnerController@assignDeliveryPartner');
Route::get('assign-delivery-partner-nimbus', 'DeliveryPartnerController@assignDeliveryPartnerNimbus');
Route::get('assign-delivery-partner-shipway', 'DeliveryPartnerController@assignDeliveryPartnerShipway');
Route::post('do-assign-delivery-partner', 'DeliveryPartnerController@doAssignDeliveryPartner');
Route::post('do-assign-delivery-partner-nimbus', 'DeliveryPartnerController@doAssignDeliveryPartnerNimbus');
Route::post('do-assign-delivery-partner-shipway', 'DeliveryPartnerController@doAssignDeliveryPartnerShipway');
Route::get('upload-excel/{type}', 'MaatwebsiteDemoController@uploadExcel');
Route::post('do-upload-excel', 'MaatwebsiteDemoController@doUploadExcel');
Route::post('do-upload-excel-weight-dimension', 'MaatwebsiteDemoController@doUploadExcelWeightDimension');
Route::match(array('GET', 'POST'), 'tracing/order', 'TrackingOrderController@order');
Route::post('tracing/exportExcel', 'TrackingOrderController@exportExcel');
Route::resource('warehouse', 'WarehouseController');
Route::match(array('GET', 'POST'), 'print-label', 'DeliveryPartnerController@printLabel');
Route::post('do-print-label', 'DeliveryPartnerController@doPrintLabel');
Route::get('test-print-label', 'DeliveryPartnerController@testPrintLabel');
Route::get('/ajax-search-orders', 'AjaxController@searchOrders');
Route::get('orders/exportExcel', 'OrderController@exportExcel');
Route::get('export-excel-assign-partner', 'DeliveryPartnerController@exportExcelAssignPartner');
Route::resource('orders', 'OrderController');
Route::get('/ajax-print-orders', 'AjaxController@printOrders');
Route::get('/list-booked', 'OrderStatesController@listBooked');
Route::get('/list-ready-for-pickup', 'OrderStatesController@listReadyForPickup');
Route::get('/list-in-transit', 'OrderStatesController@listInTransit');
Route::get('/list-out-for-delivery', 'OrderStatesController@listOfd');
Route::get('/list-delivered', 'OrderStatesController@listDelivered');
Route::get('/list-undelivered', 'OrderStatesController@listUndelivered');
Route::get('/order-state-export-excel', 'OrderStatesController@orderStateExportExcel');
Route::get('/bulk-delete', 'OrderController@bulkDelete');
Route::post('do-bulk-delete', 'OrderController@doBulkDelete');
Route::get('/list-manifest', 'OrderController@listManifest');
Route::post('/do-print-manifest', 'OrderController@doPrintManifest');
Route::get('/create-walkin-order', 'OrderController@createWalkinOrder');
Route::post('/store-walkin-order', 'OrderController@storeWalkinOrder');
Route::post('do-print-walkin-receipt', 'OrderController@doPrintWalkinReceipt');
// Route::get('/dashboard3pl', 'Dashboard3plController@index');
Route::match(array('GET', 'POST'), '/order-status-update', 'OrderController@orderStatusUpdate');
Route::get('/show-order-history/{id}', 'OrderController@showOrderHistory');
Route::get('/edit-order-history/{id}', 'OrderController@editOrderHistory');
Route::put('/update-order-history/{id}', 'OrderController@updateOrderHistory');
Route::resource('cod-remit', 'CodRemittanceController');
Route::get('list-cod-remit', 'CodRemittanceController@listCodRemit');
Route::get('show-bank-details', 'CodRemittanceController@showBankDetails');
Route::get('edit-bank-details/{id}', 'CodRemittanceController@editBankDetails');
Route::put('update-bank-details/{id}', 'CodRemittanceController@updateBankDetails');
Route::get('/export-cod-remit/{id}', 'CodRemittanceController@exportCodRemit');
Route::get('list-pending-cod-remit', 'CodRemittanceController@listPendingCodRemit');
Route::get('export-excel-cod-remit-pending', 'CodRemittanceController@exportExcelCodRemitPending');
Route::get('/3pl-dashboard', 'HomeController@orderDashboard');
Route::resource('clients', 'ClientController');
Route::get('/ajax-search-orders-to-assign', 'AjaxController@searchOrdersToAssign');
Route::get('/ajax-search-orders-to-assign-nimbus', 'AjaxController@searchOrdersToAssignNimbus');
Route::get('/ajax-search-orders-to-assign-shipway', 'AjaxController@searchOrdersToAssignShipway');
Route::get('/get-sender-details', 'AjaxController@getSenderDetails');
Route::get('/courier-priority', 'DeliveryPartnerController@courierPriority');
Route::post('/ajax-save-courier-order', 'AjaxController@saveCourierOrder');
Route::match(array('GET', 'POST'), '/label-config', 'DeliveryPartnerController@labelConfig');
Route::get('/nimbus-sync', function () {
    $exitCode = Artisan::call('command:nimbusPostStatusSync');
});
Route::get('/nimbus-sync', function () {
    $exitCode = Artisan::call('command:nimbusPostStatusSync');
});
Route::get('/delhivery-sync', function () {
    $exitCode = Artisan::call('command:delhiveryStatusSync');
});
Route::get('/smartr-sync', function () {
    $exitCode = Artisan::call('command:smartrStatusSync');
});
Route::get('/ecomexp-sync', function () {
    $exitCode = Artisan::call('command:ecomExpressStatusSync');
});
Route::get('/jangoes-sync', function () {
    $exitCode = Artisan::call('command:jangoesStatusSync');
});
