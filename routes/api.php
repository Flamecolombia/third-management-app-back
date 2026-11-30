<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    AuthController,
    RoleController,
    PermissionController,
    UserController,
    ThirdController,
    AuditGroupController,
    DynamicListController,
    FormController,
    SupportController,
    ThirdCheckController,
    ThirdRegistrationController,
    ThirdTypeController,
    TnsThirdTypeColumnController,
    DatabaseTableController,
    ThirdDataEntryProcessController,
};

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::get('/health', function (Request $request) {
    return 'Health... API v1.0';
});

Route::group(["prefix" => "/auth"], function () {
    Route::get('/get-active-token', [AuthController::class, 'getActiveToken'])->name('auth.getActiveToken');
    Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
    Route::post('/thirdLogin', [AuthController::class, 'thirdLogin'])->name('auth.thirdLogin');
    Route::middleware(['middleware' => 'auth:api'])->post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/role"], function () {
    Route::get('/list/{role}/{displayAll}/{getSpecific}', [RoleController::class, 'list'])->middleware('permission:role.list')->name('role.list');
    Route::post('/create', [RoleController::class, 'create'])->middleware('permission:role.create')->name('role.create');
    Route::put('/update/{id}', [RoleController::class, 'update'])->middleware('permission:role.update')->name('role.update');
    Route::delete('/delete/{id}', [RoleController::class, 'delete'])->middleware('permission:role.delete')->name('role.delete');
    Route::get('/get/{id}', [RoleController::class, 'get'])->middleware('permission:role.get')->name('role.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/permission"], function () {
    Route::get('/list', [PermissionController::class, 'list'])->name('permission.list');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/user"], function () {
    Route::get('/list/{user}/{displayAll}/{getSpecific}', [UserController::class, 'list'])->middleware('permission:user.list')->name('user.list');
    Route::post('/create', [UserController::class, 'create'])->middleware('permission:user.create')->name('user.create');
    Route::put('/update/{id}', [UserController::class, 'update'])->middleware('permission:user.update')->name('user.update');
    Route::delete('/delete/{id}', [UserController::class, 'delete'])->middleware('permission:user.delete')->name('user.delete');
    Route::get('/get/{id}', [UserController::class, 'get'])->middleware('permission:user.get')->name('user.get');
    Route::put('/updateProfile/{id}', [UserController::class, 'updateProfile'])->middleware('permission:user.updateProfile')->name('user.updateProfile');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/third"], function () {
    Route::get('/list/{displayAll}/{type}/{third}/{origin}/{startDate}/{finalDate}', [ThirdController::class, 'list'])->middleware('permission:third.list')->name('third.list');
    Route::post('/create', [ThirdController::class, 'create'])->middleware('permission:third.create')->name('third.create');
    Route::post('/createInBatch', [ThirdController::class, 'createInBatch'])->middleware('permission:third.createInBatch')->name('third.createInBatch');
    Route::put('/update/{id}', [ThirdController::class, 'update'])->middleware('permission:third.update')->name('third.update');
    Route::delete('/delete/{id}', [ThirdController::class, 'delete'])->middleware('permission:third.delete')->name('third.delete');
    Route::get('/get/{id}', [ThirdController::class, 'get'])->middleware('permission:third.get')->name('third.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/support"], function () {
    Route::get('/list/{support}/{displayAll}/{getSpecific}', [SupportController::class, 'list'])->middleware('permission:support.list')->name('support.list');
    Route::post('/create', [SupportController::class, 'create'])->middleware('permission:support.create')->name('support.create');
    Route::put('/update/{id}', [SupportController::class, 'update'])->middleware('permission:support.update')->name('support.update');
    Route::delete('/delete/{id}', [SupportController::class, 'delete'])->middleware('permission:support.delete')->name('support.delete');
    Route::get('/get/{id}', [SupportController::class, 'get'])->middleware('permission:support.get')->name('support.get');
    Route::get('/downloadTemplate', [SupportController::class, 'downloadTemplate'])->name('support.downloadTemplate');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/tnsThirdTypeColumn"], function () {
    Route::get('/list/{ids}/{displayAll}/{getSpecific}', [TnsThirdTypeColumnController::class, 'list'])->name('tnsThirdTypeColumn.list');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/thirdType"], function () {
    Route::get('/list/{thirdType}/{displayAll}/{getSpecific}/{getSupports}/{getForms}/{getThirdChecks}', [ThirdTypeController::class, 'list'])->middleware('permission:thirdType.list')->name('thirdType.list');
    Route::post('/create', [ThirdTypeController::class, 'create'])->middleware('permission:thirdType.create')->name('thirdType.create');
    Route::put('/update/{id}', [ThirdTypeController::class, 'update'])->middleware('permission:thirdType.update')->name('thirdType.update');
    Route::delete('/delete/{id}', [ThirdTypeController::class, 'delete'])->middleware('permission:thirdType.delete')->name('thirdType.delete');
    Route::get('/get/{id}', [ThirdTypeController::class, 'get'])->middleware('permission:thirdType.get')->name('thirdType.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/auditGroup"], function () {
    Route::get('/list/{auditGroup}/{displayAll}/{getSpecific}', [AuditGroupController::class, 'list'])->middleware('permission:auditGroup.list')->name('auditGroup.list');
    Route::post('/create', [AuditGroupController::class, 'create'])->middleware('permission:auditGroup.create')->name('auditGroup.create');
    Route::put('/update/{id}', [AuditGroupController::class, 'update'])->middleware('permission:auditGroup.update')->name('auditGroup.update');
    Route::delete('/delete/{id}', [AuditGroupController::class, 'delete'])->middleware('permission:auditGroup.delete')->name('auditGroup.delete');
    Route::get('/get/{id}', [AuditGroupController::class, 'get'])->middleware('permission:auditGroup.get')->name('auditGroup.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/thirdManagement"], function () {
    Route::get('/list/{auditGroup}/{displayAll}/{getSpecific}', [AuditGroupController::class, 'list'])/*->middleware('permission:auditGroup.list')*/->name('auditGroup.list');
    Route::post('/create', [AuditGroupController::class, 'create'])/*->middleware('permission:auditGroup.create')*/->name('auditGroup.create');
    Route::put('/update/{id}', [AuditGroupController::class, 'update'])/*->middleware('permission:auditGroup.update')*/->name('auditGroup.update');
    Route::delete('/delete/{id}', [AuditGroupController::class, 'delete'])/*->middleware('permission:auditGroup.delete')*/->name('auditGroup.delete');
    Route::get('/get/{id}', [AuditGroupController::class, 'get'])/*->middleware('permission:auditGroup.get')*/->name('auditGroup.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/form"], function () {
    Route::get('/list/{form}/{displayAll}/{getSpecific}', [FormController::class, 'list'])->middleware('permission:form.list')->name('form.list');
    Route::post('/create', [FormController::class, 'create'])->middleware('permission:form.create')->name('form.create');
    Route::put('/update/{id}', [FormController::class, 'update'])->middleware('permission:form.update')->name('form.update');
    Route::delete('/delete/{id}', [FormController::class, 'delete'])->middleware('permission:form.delete')->name('form.delete');
    Route::get('/get/{id}', [FormController::class, 'get'])->middleware('permission:form.get')->name('form.get');
});
//se extrae para la validacionde ambos middlewares
Route::get('/form/get/{id}', [FormController::class, 'get'])->middleware('auth.api.or.client')->name('form.get');

Route::group(['middleware' => 'auth:api' , "prefix" => "/thirdRegistration"], function () {
    Route::get('/list/{form}/{displayAll}/{getSpecific}', [ThirdRegistrationController::class, 'list'])->middleware('permission:thirdRegistration.list')->name('thirdRegistration.list');
    Route::post('/create', [ThirdRegistrationController::class, 'create'])->middleware('permission:thirdRegistration.create')->name('thirdRegistration.create');
    Route::put('/update/{id}', [ThirdRegistrationController::class, 'update'])->middleware('permission:thirdRegistration.update')->name('thirdRegistration.update');
    Route::delete('/delete/{id}', [ThirdRegistrationController::class, 'delete'])->middleware('permission:thirdRegistration.delete')->name('thirdRegistration.delete');
    Route::get('/get/{id}', [ThirdRegistrationController::class, 'get'])->middleware('permission:thirdRegistration.get')->name('thirdRegistration.get');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/thirdCheck"], function () {
    Route::get('/list/{form}/{displayAll}/{getSpecific}/{getSupports}/{getForms}', [ThirdCheckController::class, 'list'])->middleware('permission:thirdCheck.list')->name('thirdCheck.list');
    Route::post('/create', [ThirdCheckController::class, 'create'])->middleware('permission:thirdCheck.create')->name('thirdCheck.create');
    Route::put('/update/{id}', [ThirdCheckController::class, 'update'])->middleware('permission:thirdCheck.update')->name('thirdCheck.update');
    Route::delete('/delete/{id}', [ThirdCheckController::class, 'delete'])->middleware('permission:thirdCheck.delete')->name('thirdCheck.delete');
    Route::get('/get/{id}', [ThirdCheckController::class, 'get'])->middleware('permission:thirdCheck.get')->name('thirdCheck.get');
});
Route::get('/thirdCheck/getDocument/{id}', [ThirdCheckController::class, 'getDocument'])->middleware('auth.api.or.client')->name('thirdCheck.getDocument');

Route::group(['middleware' => 'auth:api' , "prefix" => "/databaseTable"], function () {
    Route::get('/list/{databaseTable}/{displayAll}/{getSpecific}', [DatabaseTableController::class, 'list'])->name('databaseTables.list');
});

Route::group(['middleware' => 'auth:api' , "prefix" => "/dynamicList"], function () {
    Route::get('/list/{dynamicList}/{displayAll}/{getSpecific}/{getFilters}', [DynamicListController::class, 'list'])->middleware('permission:dynamicList.list')->name('dynamicList.list');
    Route::post('/create', [DynamicListController::class, 'create'])->middleware('permission:dynamicList.create')->name('dynamicList.create');
    Route::put('/update/{id}', [DynamicListController::class, 'update'])->middleware('permission:dynamicList.update')->name('dynamicList.update');
    Route::delete('/delete/{id}', [DynamicListController::class, 'delete'])->middleware('permission:dynamicList.delete')->name('dynamicList.delete');
    Route::get('/get/{id}', [DynamicListController::class, 'get'])->middleware('permission:dynamicList.get')->name('dynamicList.get');
    Route::post('/getCustomList', [DynamicListController::class, 'getCustomList'])->name('dynamicList.getCustomList');
});
Route::post('/dynamicList/getCustomList', [DynamicListController::class, 'getCustomList'])->middleware('auth.api.or.client')->name('dynamicList.getCustomList');

Route::group(['middleware' => 'client.auth' , "prefix" => "/thirdDataEntryProcess"], function () {
    Route::get('/getData/{nit}/{code}', [ThirdDataEntryProcessController::class, 'getData'])->name('thirdDataEntryProcess.getData');
});
//route to brevo hook
//Route::post('/webhooks/brevo', [BrevoWebhookController::class, 'handle']);