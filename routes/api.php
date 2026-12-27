<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DailySalesEmailController;
use App\Http\Controllers\Api\EmployeeLogController;
use App\Http\Controllers\Api\DiningSessionController;
use App\Http\Controllers\Api\DiscountController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\EventRegistrationController;
use App\Http\Controllers\Api\EventRegistrationEmailController;
use App\Http\Controllers\Api\EventTimeSlotController;
use App\Http\Controllers\Api\FoodSymbolController;
use App\Http\Controllers\Api\InventoryIngredientController;
use App\Http\Controllers\Api\InventoryMeasurementUnitController;
use App\Http\Controllers\Api\InventorySupplierController;
use App\Http\Controllers\Api\MenuItemController;
use App\Http\Controllers\Api\MenuItemTagController;
use App\Http\Controllers\Api\ModifierController;
use App\Http\Controllers\Api\ModifierGroupController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderTypeController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\PrintJobController;
use App\Http\Controllers\Api\SalesDashboardController;
use App\Http\Controllers\Api\KitchenController;
use App\Http\Controllers\Api\InventoryIntegredientCategoryController;
use App\Http\Controllers\Api\OrderSourceController;
use App\Http\Controllers\Api\PrinterController;
use App\Http\Controllers\Api\RestaurantTableController;
use App\Http\Controllers\Api\SapaadImportController;
use App\Http\Controllers\Api\TablePaymentController;
use App\Http\Controllers\MenuItemModifierGroupController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/api/customer.php';

Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [
    AuthController::class,
    'resetPassword'
]);

Route::get(
    '/print/jobs',
    [PrintJobController::class,'pending']
);


Route::post(
    '/print/jobs/{id}/done',
    [PrintJobController::class,'done']
);

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', [AuthController::class, 'user']);

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/employee-logs', [EmployeeLogController::class, 'index']);
    Route::put('/employee-logs/{user}/suspend', [EmployeeLogController::class, 'suspend']);
    Route::put('/employee-logs/{user}/restore', [EmployeeLogController::class, 'restore']);

    Route::apiResource('roles', RoleController::class);

    Route::apiResource('users', UserController::class);
    
    Route::apiResource('permissions', PermissionController::class);

    Route::apiResource('locations', LocationController::class);

    Route::post(
        '/uploads/image',
        [UploadController::class, 'store']
    );

    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('menu-items', MenuItemController::class)
    ->middlewareFor('index', 'permission:menu.view')
    ->middlewareFor('show', 'permission:menu.view')
    ->middlewareFor('store', 'permission:menu.create')
    ->middlewareFor('update', 'permission:menu.update')
    ->middlewareFor('destroy', 'permission:menu.delete');

     Route::get(
        '/menu-categories',
        [CategoryController::class, 'index']
    );

    Route::get(
        '/menu-items-list',
        [MenuItemController::class,'listMenu']);

    Route::get(
        '/menu-items/{id}',
        [MenuItemController::class, 'show']
    );

    Route::apiResource('modifier-groups', ModifierGroupController::class);
    Route::apiResource('modifiers', ModifierController::class);


    Route::apiResource('menu-item-tags', MenuItemTagController::class);
    Route::apiResource('food-symbols', FoodSymbolController::class);
    Route::apiResource('inventory-measurement-units', InventoryMeasurementUnitController::class);

    Route::get(
        '/inventory-ingredients/{inventoryIngredient}/usage',
        [InventoryIngredientController::class, 'usage']
    )->name('inventory-ingredients.usage');

    Route::apiResource('inventory-ingredients', InventoryIngredientController::class);
    Route::apiResource('inventory-suppliers', InventorySupplierController::class);
    Route::apiResource('inventory-integredient-categories', InventoryIntegredientCategoryController::class)
        ->parameters(['inventory-integredient-categories' => 'inventory_integredient_category']);
    Route::apiResource('inventory-ingredient-categories', InventoryIntegredientCategoryController::class)
        ->parameters(['inventory-ingredient-categories' => 'inventory_integredient_category']);

    Route::put('/account/profile', [AccountController::class, 'updateProfile']);

    Route::put('/account/password', [AccountController::class, 'changePassword']);

    Route::prefix('sales')
        ->group(function () {
            Route::get(
                '/dashboard',
                [SalesDashboardController::class,'index']
            );

        });

    Route::apiResource('order-types', OrderTypeController::class);
    Route::apiResource('orders', OrderController::class);
    Route::apiResource('discounts', DiscountController::class);
    Route::apiResource('payment-methods', PaymentMethodController::class);
    Route::apiResource('order-sources', OrderSourceController::class);
    Route::get(
        '/list-discounts',
        [DiscountController::class,'listDiscounts']
    );
    Route::get(
        '/list-payment-methods',
        [PaymentMethodController::class,'listPaymentMethods']
    );
     Route::get(
        '/list-order-sources',
        [OrderSourceController::class,'listOrderSources']
    );
    Route::patch(
        '/orders/{order}/payment-status',
        [OrderController::class, 'updatePaymentStatus']
    );

    Route::post(
        '/orders/{order}/payments',
        [OrderController::class, 'storePayment']
    );

    Route::post(
        '/orders',
        [OrderController::class, 'store']
    );

    Route::put(
        '/orders/{order}',
        [OrderController::class, 'update']
    )->middleware('permission:orders.update');

    Route::get(
        '/today-orders',
        [OrderController::class, 'getTodayOrders']
    );

    Route::get(
        '/kitchen/orders',
        [KitchenController::class,'index']
    );

    Route::get(
        '/kitchen/orders/{order}',
        [KitchenController::class, 'show']
    );

    Route::patch(
        '/kitchen/orders/{order}/status',
        [KitchenController::class,'updateStatus']
    );
    Route::apiResource('/pos/tables', RestaurantTableController::class);

    Route::post(
        '/pos/dining-sessions',
        [DiningSessionController::class, 'store']
    );

    Route::get(
        '/pos/dining-sessions/{diningSession}',
        [DiningSessionController::class, 'show']
    );
    Route::delete(
        '/pos/dining-sessions/{diningSession}',
        [DiningSessionController::class, 'destroy']
    );
    Route::post(
        '/pos/dining-sessions/{diningSession}/close',
        [DiningSessionController::class, 'close']
    );
    Route::post(
        '/orders/{order}/items',
        [OrderController::class, 'addItems']
    );
    Route::post(
        '/table-payments',
        [TablePaymentController::class, 'store']
    );

    // Route::post(
    //     '/orders/{order}/order-status',
    //     [OrderController::class, 'updateOrderStatus']
    // );
    Route::patch(
        '/pos/dining-sessions/{diningSession}/transfer-table',
        [DiningSessionController::class, 'transferTable']
    );

    Route::patch(
        '/orders/{order}/status',
        [OrderController::class, 'updateStatus']
    );
    Route::post(
        '/orders/{order}/print',
        [OrderController::class, 'print']
    );

    Route::get(
        '/orders/{order}/receipt',
        [OrderController::class, 'downloadReceipt']
    );

    Route::get(
        '/sales/email-settings',
        [DailySalesEmailController::class, 'show']
    );

    Route::put(
        '/sales/email-settings',
        [DailySalesEmailController::class, 'update']
    );

    Route::post(
        '/sales/email-settings/send-now',
        [DailySalesEmailController::class, 'sendNow']
    );

    Route::post(
        '/orders/{order}/assign-table',
        [OrderController::class, 'assignTable']
    );

    Route::get('/printers', [
        PrinterController::class,
        'index'
    ]);

    Route::get(
        'orders/{order}/history',
        [OrderController::class, 'history']
    )->name('orders.history');

    Route::get('/locations-selectors', [
        LocationController::class,
        'getLocationSelectors',
    ]);

    Route::post('/active-location', [
        LocationController::class,
        'select',
    ]);

    Route::patch(
        '/orders/{order}/cancel-confirmed',
        [OrderController::class, 'cancelConfirmed']
    );


    Route::prefix('imports')
    ->group(function () {
        Route::post(
            '/sapaad',
            [SapaadImportController::class, 'store']
        );

        Route::get(
            '/{historicalImport}/validation',
            [SapaadImportController::class, 'validation']
        );

        Route::post(
            '/{historicalImport}/execute',
            [SapaadImportController::class, 'execute']
        );
    });

    Route::prefix('event-registrations')->group(function () {
         Route::get(
            '/export',
            [EventRegistrationController::class, 'export']
        );
        Route::get('/', [ EventRegistrationController::class, 'index', ]);
        Route::get('/{eventRegistration}', [ EventRegistrationController::class, 'show', ]); Route::patch('/{eventRegistration}/status', [ EventRegistrationController::class, 'updateStatus', ]);
        Route::delete('/{eventRegistration}', [ EventRegistrationController::class, 'destroy', ]);

        Route::post(
            '/send-emails',
            [EventRegistrationEmailController::class, 'send']
        );

        Route::patch(
            '/{eventRegistration}/selection-status',
            [EventRegistrationController::class, 'updateSelectionStatus']
        );
       
    });
    
});

Route::get('/events', [EventController::class, 'index']);
Route::post(
    '/event-registrations',
    [EventRegistrationController::class, 'store']
);

Route::get(
    '/events/{event}/time-slots',
    [EventTimeSlotController::class, 'index']
);