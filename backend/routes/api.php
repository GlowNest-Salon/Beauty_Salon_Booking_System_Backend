<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\UserPermissionController;

use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchBusinessHourController;
use App\Http\Controllers\StaffBranchController;

use App\Http\Controllers\CustomerMemberShipController;
use App\Http\Controllers\CustomerTierConttroller;

use App\Http\Controllers\StylistController;
use App\Http\Controllers\StylistServiceController;
use App\Http\Controllers\WorkingHourController;
use App\Http\Controllers\StaffBreakController;
use App\Http\Controllers\StaffLeaveController;

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentMethodController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/


// =====================================================
// Authentication
// =====================================================

Route::prefix('auth')->group(function () {

    Route::post('/register', [AuthController::class, 'register']);

    Route::post('/login', [AuthController::class, 'login']);

    Route::post('/google', [
        App\Http\Controllers\GoogleAuthController::class,
        'redirectToGoogle'
    ]);

});


// =====================================================
// Authenticated Routes
// =====================================================

Route::middleware('auth:sanctum')->group(function () {

    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/select-branches', [AuthController::class, 'selectBranch']);


    // =================================================
    // Profile Management
    // =================================================

    Route::get('/profile', [UserPermissionController::class, 'profile']);

    Route::put('/profile', [UserPermissionController::class, 'updateProfile']);


    // =================================================
    // Role Management
    // =================================================

    Route::middleware('permission:view-roles')->group(function () {
        Route::get('/roles', [RoleController::class, 'index']);
    });

    Route::middleware('permission:create-roles')->group(function () {
        Route::post('/roles', [RoleController::class, 'store']);
    });

    Route::middleware('permission:update-roles')->group(function () {
        Route::put('/roles/{id}', [RoleController::class, 'update']);
    });

    Route::middleware('permission:delete-roles')->group(function () {
        Route::delete('/roles/{id}', [RoleController::class, 'destroy']);
    });


    // =================================================
    // User Management
    // =================================================

    Route::middleware('permission:view-users')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
    });

    Route::middleware('permission:create-users')->group(function () {
        Route::post('/users', [UserController::class, 'store']);
    });

    Route::middleware('permission:update-users')->group(function () {
        Route::put('/users/{id}', [UserController::class, 'update']);
    });

    Route::middleware('permission:delete-users')->group(function () {
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
    });


    // =================================================
    // Permission Management
    // =================================================

    Route::middleware('permission:view-permissions')->group(function () {
        Route::get('/permissions', [PermissionController::class, 'index']);
    });

    Route::middleware('permission:create-permissions')->group(function () {
        Route::post('/permissions', [PermissionController::class, 'store']);
    });

    Route::middleware('permission:update-permissions')->group(function () {
        Route::put('/permissions/{id}', [PermissionController::class, 'update']);
    });

    Route::middleware('permission:delete-permissions')->group(function () {
        Route::delete('/permissions/{id}', [PermissionController::class, 'destroy']);
    });


    // =================================================
    // Role Permission Management
    // =================================================

    Route::middleware('permission:view-permissions')->group(function () {
        Route::get('/roles/{roleId}/permissions', [
            RolePermissionController::class,
            'index'
        ]);
    });

    Route::middleware('permission:assign-permissions')->group(function () {
        Route::post('/roles/{roleId}/permissions', [
            RolePermissionController::class,
            'assignPermissionRole'
        ]);
    });

    Route::middleware('permission:remove-permissions')->group(function () {
        Route::delete('/roles/{roleId}/permissions/{permissionId}', [
            RolePermissionController::class,
            'removePermissionRole'
        ]);
    });


    // =================================================
    // User Permission Management
    // =================================================

    Route::middleware('permission:view-permissions')->group(function () {
        Route::get('/users/{userId}/permissions', [
            UserPermissionController::class,
            'index'
        ]);
    });

    Route::middleware('permission:assign-permissions')->group(function () {
        Route::post('/users/{userId}/permissions', [
            UserPermissionController::class,
            'assignPermissionUser'
        ]);
    });

    Route::middleware('permission:remove-permissions')->group(function () {
        Route::delete('/users/{userId}/permissions/{permissionId}', [
            UserPermissionController::class,
            'removePermissionUser'
        ]);
    });


    // =================================================
    // Branch Management
    // =================================================

    Route::middleware('permission:view-branches')->group(function () {
        Route::get('/branches', [BranchController::class, 'index']);
    });

    Route::middleware('permission:create-branches')->group(function () {
        Route::post('/branches', [BranchController::class, 'store']);
    });

    Route::middleware('permission:update-branches')->group(function () {
        Route::put('/branches/{branch}', [BranchController::class, 'update']);
    });

    Route::middleware('permission:delete-branches')->group(function () {
        Route::delete('/branches/{branch}', [BranchController::class, 'destroy']);
    });


    // =================================================
    // Branch Business Hours
    // =================================================

    Route::middleware('permission:view-branches-business-hours')->group(function () {
        Route::get('/branches-business-hours', [
            BranchBusinessHourController::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-branches-business-hours')->group(function () {
        Route::post('/branches-business-hours', [
            BranchBusinessHourController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-branches-business-hours')->group(function () {
        Route::get('/branches-business-hours/{hour}', [
            BranchBusinessHourController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-branches-business-hours')->group(function () {
        Route::put('/branches-business-hours/{hour}', [
            BranchBusinessHourController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-branches-business-hours')->group(function () {
        Route::delete('/branches-business-hours/{hour}', [
            BranchBusinessHourController::class,
            'destroy'
        ]);
    });


    // =================================================
    // Staff Branch Management
    // =================================================

    Route::middleware('permission:view-staff-branches')->group(function () {
        Route::get('/staff-branches', [StaffBranchController::class, 'index']);
    });

    Route::middleware('permission:create-staff-branches')->group(function () {
        Route::post('/staff-branches', [StaffBranchController::class, 'store']);
    });

    Route::middleware('permission:show-staff-branches')->group(function () {
        Route::get('/staff-branches/{id}', [StaffBranchController::class, 'show']);
    });

    Route::middleware('permission:update-staff-branches')->group(function () {
        Route::put('/staff-branches/{id}', [StaffBranchController::class, 'update']);
    });

    Route::middleware('permission:delete-staff-branches')->group(function () {
        Route::delete('/staff-branches/{id}', [StaffBranchController::class, 'destroy']);
    });


    // =================================================
    // Customer Tier Management
    // =================================================

    Route::middleware('permission:view-customer-tiers')->group(function () {
        Route::get('/customer-tiers', [
            CustomerTierConttroller::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-customer-tiers')->group(function () {
        Route::post('/customer-tiers', [
            CustomerTierConttroller::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-customer-tiers')->group(function () {
        Route::get('/customer-tiers/{id}', [
            CustomerTierConttroller::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-customer-tiers')->group(function () {
        Route::put('/customer-tiers/{id}', [
            CustomerTierConttroller::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-customer-tiers')->group(function () {
        Route::delete('/customer-tiers/{id}', [
            CustomerTierConttroller::class,
            'destroy'
        ]);
    });


    // =================================================
    // Customer Membership Management
    // =================================================

    Route::middleware('permission:view-customer-memberships')->group(function () {
        Route::get('/customer-memberships', [
            CustomerMemberShipController::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-customer-memberships')->group(function () {
        Route::post('/customer-memberships', [
            CustomerMemberShipController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-customer-memberships')->group(function () {
        Route::get('/customer-memberships/{id}', [
            CustomerMemberShipController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-customer-memberships')->group(function () {
        Route::put('/customer-memberships/{id}', [
            CustomerMemberShipController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-customer-memberships')->group(function () {
        Route::delete('/customer-memberships/{id}', [
            CustomerMemberShipController::class,
            'destroy'
        ]);
    });


    // =================================================
    // Stylist Management
    // =================================================

    Route::middleware('permission:view-stylist')->group(function () {
        Route::get('/stylists', [StylistController::class, 'index']);
    });

    Route::middleware('permission:create-stylist')->group(function () {
        Route::post('/stylists', [StylistController::class, 'store']);
    });

    Route::middleware('permission:show-stylist')->group(function () {
        Route::get('/stylists/{id}', [StylistController::class, 'show']);
    });

    Route::middleware('permission:update-stylist')->group(function () {
        Route::put('/stylists/{id}', [StylistController::class, 'update']);
    });

    Route::middleware('permission:delete-stylist')->group(function () {
        Route::delete('/stylists/{id}', [StylistController::class, 'destroy']);
    });


    // =================================================
    // Stylist Service Management
    // =================================================

    Route::middleware('permission:view-stylist-services')->group(function () {
        Route::get('/stylist-services', [
            StylistServiceController::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-stylist-services')->group(function () {
        Route::post('/stylist-services', [
            StylistServiceController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-stylist-services')->group(function () {
        Route::get('/stylist-services/{id}', [
            StylistServiceController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-stylist-services')->group(function () {
        Route::put('/stylist-services/{id}', [
            StylistServiceController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-stylist-services')->group(function () {
        Route::delete('/stylist-services/{id}', [
            StylistServiceController::class,
            'destroy'
        ]);
    });


    // =================================================
    // Working Hours Management
    // =================================================

    Route::middleware('permission:view-working-hours')->group(function () {
        Route::get('/working-hours', [
            WorkingHourController::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-working-hours')->group(function () {
        Route::post('/working-hours', [
            WorkingHourController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-working-hours')->group(function () {
        Route::get('/working-hours/{id}', [
            WorkingHourController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-working-hours')->group(function () {
        Route::put('/working-hours/{id}', [
            WorkingHourController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-working-hours')->group(function () {
        Route::delete('/working-hours/{id}', [
            WorkingHourController::class,
            'destroy'
        ]);
    });


    // =================================================
    // Staff Break Management
    // =================================================

    Route::middleware('permission:view-staff-breaks')->group(function () {
        Route::get('/staff-breaks', [
            StaffBreakController::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-staff-breaks')->group(function () {
        Route::post('/staff-breaks', [
            StaffBreakController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-staff-breaks')->group(function () {
        Route::get('/staff-breaks/{id}', [
            StaffBreakController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-staff-breaks')->group(function () {
        Route::put('/staff-breaks/{id}', [
            StaffBreakController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-staff-breaks')->group(function () {
        Route::delete('/staff-breaks/{id}', [
            StaffBreakController::class,
            'destroy'
        ]);
    });


    // =================================================
    // Staff Leave Management
    // =================================================

    Route::middleware('permission:view-staff-leaves')->group(function () {
        Route::get('/staff-leaves', [
            StaffLeaveController::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-staff-leaves')->group(function () {
        Route::post('/staff-leaves', [
            StaffLeaveController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-staff-leaves')->group(function () {
        Route::get('/staff-leaves/{id}', [
            StaffLeaveController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-staff-leaves')->group(function () {
        Route::put('/staff-leaves/{id}', [
            StaffLeaveController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-staff-leaves')->group(function () {
        Route::delete('/staff-leaves/{id}', [
            StaffLeaveController::class,
            'destroy'
        ]);
    });


    // =================================================
    // Payment Management
    // =================================================

    // Payment Methods
    Route::middleware('permission:view-payments')->group(function () {
        Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
        Route::get('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'show']);
    });

    Route::middleware('permission:create-payments')->group(function () {
        Route::post('/payment-methods', [PaymentMethodController::class, 'store']);
    });

    Route::middleware('permission:update-payments')->group(function () {
        Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update']);
    });

    Route::middleware('permission:delete-payments')->group(function () {
        Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy']);
    });


    // Payments
    Route::middleware('permission:view-payments')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index']);
        Route::get('/payments/summary', [PaymentController::class, 'summary']);
        Route::get('/payments/{payment}', [PaymentController::class, 'show']);
    });

    Route::middleware('permission:create-payments')->group(function () {
        Route::post('/payments', [PaymentController::class, 'store']);
    });

    Route::middleware('permission:update-payments')->group(function () {
        Route::put('/payments/{payment}', [PaymentController::class, 'update']);
        Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund']);
    });

    Route::middleware('permission:delete-payments')->group(function () {
        Route::delete('/payments/{payment}', [PaymentController::class, 'destroy']);
    });

    
});