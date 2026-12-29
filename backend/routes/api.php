<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentServiceController;
use App\Http\Controllers\BranchServiceController;
use App\Http\Controllers\ServiceCategoryController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\UserPermissionController;

use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchBusinessHourController;
use App\Http\Controllers\BranchPackageController;
use App\Http\Controllers\StaffBranchController;

use App\Http\Controllers\CustomerMemberShipController;
use App\Http\Controllers\CustomerTierConttroller;
use App\Http\Controllers\CustomPackageController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentMethodController;
use App\Http\Controllers\SalonPackageController;
use App\Http\Controllers\StylistController;
use App\Http\Controllers\StylistServiceController;
use App\Http\Controllers\WorkingHourController;
use App\Http\Controllers\StaffBreakController;
use App\Http\Controllers\StaffLeaveController;

use App\Http\Controllers\PromotionBranchController;
use App\Http\Controllers\PromotionController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/


// =====================================================
// Authentication
// =====================================================

use App\Http\Controllers\GoogleMailController;

Route::prefix('auth')->group(function () {

    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('/login', [AuthController::class, 'login']);
    // Google Login
    // Google Login
    Route::get('/google', [
        App\Http\Controllers\GoogleAuthController::class,
        'redirectToGoogle'
    ]);

    Route::get('/google/callback', [
        App\Http\Controllers\GoogleAuthController::class,
        'handleGoogleCallback'
    ]);
   
    // Gmail OTP Authorization
    Route::get('/google-mail/redirect', [
        GoogleMailController::class,
        'redirectToGoogle'
    ]);

    Route::get('/google-mail/callback', [
        GoogleMailController::class,
        'handleGoogleCallback'
    ]);
    Route::post('/forgot-password', [
        ForgotPasswordController::class,
        'sendOtp'
    ])->middleware('throttle:3,1');

    // Verify OTP
    Route::post('/verify-forgot-password-otp', [
        ForgotPasswordController::class,
        'verifyOtp'
    ])->middleware('throttle:5,1');

    // Reset password
    Route::post('/reset-password', [
        ForgotPasswordController::class,
        'resetPassword'
    ])->middleware('throttle:5,1');
});

// =====================================================
// Authenticated Routes
// =====================================================
Route::middleware('auth:sanctum')->group(function () {

    /// Authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Branch Selection
    Route::post('/select-branches', [AuthController::class, 'selectBranch']);

    // Dynamic Sidebar
    Route::get('/sidebar', [App\Http\Controllers\MenuController::class, 'sidebar']);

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
    // Menu Management
    // =================================================

    Route::middleware('permission:view-menus')->group(function () {
        Route::get('/menus', [MenuController::class, 'index']);
        Route::get('/menus/{id}', [MenuController::class, 'show']);
    });

    Route::middleware('permission:create-menus')->group(function () {
        Route::post('/menus', [MenuController::class, 'store']);
    });

    Route::middleware('permission:update-menus')->group(function () {
        Route::put('/menus/{id}', [MenuController::class, 'update']);
    });

    Route::middleware('permission:delete-menus')->group(function () {
        Route::delete('/menus/{id}', [MenuController::class, 'destroy']);
    });

    Route::middleware('permission:view-banners')->group(function () {
        Route::get('/banners', [
            BannerController::class,
            'index'
        ]);
    });
    Route::middleware('permission:create-banners')->group(function () {
        Route::post('/banners', [
            BannerController::class,
            'store'
        ]);
    });
    Route::middleware('permission:show-banners')->group(function () {
        Route::get('/banners/{id}', [
            BannerController::class,
            'show'
        ]);
    });
    Route::middleware('permission:update-banners')->group(function () {
        Route::put('/banners/{id}', [
            BannerController::class,
            'update'
        ]);
    });
    Route::middleware('permission:delete-banners')->group(function () {
        Route::delete('/banners/{id}', [
            BannerController::class,
            'destroy'
        ]);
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
    // Service Category Management
    // =================================================
    // Keep each action under its own permission, following the existing convention.
    Route::middleware('permission:view-service-categories')->group(function () {
        Route::get('/servicecategories', [ServiceCategoryController::class, 'index']);
    });

    Route::middleware('permission:show-service-categories')->group(function () {
        Route::get('/servicecategories/{serviceCategory}', [ServiceCategoryController::class, 'show']);
    });

    Route::middleware('permission:create-service-categories')->group(function () {
        Route::post('/servicecategories', [ServiceCategoryController::class, 'store']);
    });

    Route::middleware('permission:update-service-categories')->group(function () {
        Route::put('/servicecategories/{serviceCategory}', [ServiceCategoryController::class, 'update']);
        Route::patch('/servicecategories/{serviceCategory}', [ServiceCategoryController::class, 'update']);
    });

    Route::middleware('permission:delete-service-categories')->group(function () {
        Route::delete('/servicecategories/{serviceCategory}', [ServiceCategoryController::class, 'destroy']);
    });

    // Service Management: each resource action uses its matching permission.
    Route::middleware('permission:view-services')->group(function () {
        Route::get('/services', [ServiceController::class, 'index']);
    });

    Route::middleware('permission:show-services')->group(function () {
        Route::get('/services/{service}', [ServiceController::class, 'show']);
    });

    Route::middleware('permission:create-services')->group(function () {
        Route::post('/services', [ServiceController::class, 'store']);
    });

    Route::middleware('permission:update-services')->group(function () {
        Route::put('/services/{service}', [ServiceController::class, 'update']);
        Route::patch('/services/{service}', [ServiceController::class, 'update']);
    });

    Route::middleware('permission:delete-services')->group(function () {
        Route::delete('/services/{service}', [ServiceController::class, 'destroy']);
    });
    // branchsersvice
    Route::middleware('permission:view-branch-services')->group(function () {
        Route::get('/branch-services', [BranchServiceController::class, 'index']);
    });
    Route::middleware('permission:show-branch-services')->group(function () {
        Route::get('/branch-services/{branchService}', [BranchServiceController::class, 'show']);
    });

    Route::middleware('permission:create-branch-services')->group(function () {
        Route::post('/branch-services', [BranchServiceController::class, 'store']);
    });
    Route::middleware('permission:update-branch-services')->group(function () {
        Route::put('/branch-services/{branchService}', [BranchServiceController::class, 'update']);
        Route::patch('/branch-services/{branchService}', [BranchServiceController::class, 'update']);
    });
    Route::middleware('permission:delete-branch-services')->group(function () {
        Route::delete('/branch-services/{branchService}', [BranchServiceController::class, 'destroy']);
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
    // Promotion Branch Management
    // =================================================

    // =================================================
    // SALON PACKAGE MANAGEMENT (ADMIN CUSTOM)
    // =================================================

    Route::middleware('permission:view-salon-packages')->group(function () {
        Route::get('/admin/salon-packages', [
            SalonPackageController::class,
            'index'
        ]);

        Route::get('/admin/salon-packages/shared', [
            SalonPackageController::class,
            'sharedPackages'
        ]);

        // Price Preview
        Route::post('/admin/salon-packages/price-preview', [
            SalonPackageController::class,
            'pricePreview'
        ]);
    });

    Route::middleware('permission:create-salon-packages')->group(function () {
        Route::post('/admin/salon-packages', [
            SalonPackageController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-salon-packages')->group(function () {
        Route::get('/admin/salon-packages/{id}', [
            SalonPackageController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-salon-packages')->group(function () {
        Route::match(['put', 'post'], '/admin/salon-packages/{id}', [
            SalonPackageController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-salon-packages')->group(function () {
        Route::delete('/admin/salon-packages/{id}', [
            SalonPackageController::class,
            'destroy'
        ]);
    });

    // =========================================
    // Branch Package Management (Admin)
    // =========================================

    Route::middleware('permission:view-branch-packages')->group(function () {
        Route::get('/admin/branch-packages', [
            BranchPackageController::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-branch-packages')->group(function () {
        Route::post('/admin/branch-packages', [
            BranchPackageController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-branch-packages')->group(function () {
        Route::get('/admin/branch-packages/{id}', [
            BranchPackageController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-branch-packages')->group(function () {
        Route::put('/admin/branch-packages/{id}', [
            BranchPackageController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-branch-packages')->group(function () {
        Route::delete('/admin/branch-packages/{id}', [
            BranchPackageController::class,
            'destroy'
        ]);
    });

    // ========================================
    // Custom Package Management (Customer)
    // ========================================
    Route::middleware('permission:view-custom-packages')->group(function () {
        Route::get('/custom-packages', [
            CustomPackageController::class,
            'index'
        ]);
    });

    Route::middleware('permission:create-custom-packages')->group(function () {
        Route::post('/custom-packages', [
            CustomPackageController::class,
            'store'
        ]);
    });

    Route::middleware('permission:show-custom-packages')->group(function () {
        Route::get('/custom-packages/{id}', [
            CustomPackageController::class,
            'show'
        ]);
    });

    Route::middleware('permission:update-custom-packages')->group(function () {
        Route::put('/custom-packages/{id}', [
            CustomPackageController::class,
            'update'
        ]);
    });

    Route::middleware('permission:delete-custom-packages')->group(function () {
        Route::delete('/custom-packages/{id}', [
            CustomPackageController::class,
            'destroy'
        ]);
    });

    // =================================================
    // Appointment Management (Admin / Receptionist)
    // =================================================
    Route::middleware('permission:view-appointment')->group(function () {
        Route::get('/appointments', [
            AppointmentController::class,
            'index'
        ]);
    });

    Route::middleware('permission:view-archived-appointment')->group(function () {
        Route::get('/appointments/archived', [
            AppointmentController::class,
            'archived'
        ]);
    });

    Route::middleware('permission:show-appointment')->group(function () {
        Route::get('/appointments/{appointment}', [
            AppointmentController::class,
            'show'
        ])->whereNumber('appointment');

        Route::get('/appointment/{appointment}/services', [
            AppointmentServiceController::class,
            'index'
        ])->whereNumber('appointment');
    });

    Route::middleware('permission:update-appointment')->group(function () {
        Route::patch('/appointments/{id}', [
            AppointmentController::class,
            'update'
        ])->whereNumber('id');
    });

    Route::middleware('permission:delete-appointment')->group(function () {
        Route::delete('/appointments/{appointment}', [
            AppointmentController::class,
            'destroy'
        ])->whereNumber('appointment');
    });

    Route::middleware('permission:restore-appointment')->group(function () {
        Route::patch('/appointments/{id}/restore', [
            AppointmentController::class,
            'restore'
        ])->whereNumber('id');
    });

    // =================================
    // Appointment Booking (Customer)
    // =================================
    Route::post('/appointments', [
        AppointmentController::class,
        'store'
    ]);

    Route::get('/my-appointments', [
        AppointmentController::class,
        'myAppointments'
    ]);

    Route::get('/my-appointments/{appointment}', [
        AppointmentController::class,
        'showMyAppointment'
    ])->whereNumber('appointment');

    Route::patch('/my-appointments/{id}/notes', [
        AppointmentController::class,
        'updateMyNotes',
    ])->whereNumber('id');


    // =================================================
    // Assigned Appointment Management (Stylist)
    // =================================================
    Route::middleware('permission:view-assigned-appointments')->group(function () {
        Route::get('/assigned-appointments', [
            AppointmentController::class,
            'assignedAppointments'
        ]);
    });

    Route::middleware('permission:show-assigned-appointment')->group(function () {
        Route::get('/assigned-appointments/{appointment}', [
            AppointmentController::class,
            'showAssignedAppointment'
        ])->whereNumber('appointment');
    });


    // =================================================
    // Payment and Promotion Management
    // =================================================


    // Payment Method==========

    Route::middleware('permission:view-payment-methods')->group(function () {
        Route::get('/payment-methods', [PaymentMethodController::class, 'index']);
        Route::get('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'show']);
    });

    Route::middleware('permission:create-payment-methods')->group(function () {
        Route::post('/payment-methods', [PaymentMethodController::class, 'store']);
    });

    Route::middleware('permission:update-payment-methods')->group(function () {
        Route::put('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update']);
    });

    Route::middleware('permission:delete-payment-methods')->group(function () {
        Route::delete('/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy']);
    });

    // Payment ======================================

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

    // Promotion ==============================================================

    Route::middleware('permission:view-promotions')->group(function () {
        Route::get('/promotions/{promotion}/branches', [
            PromotionBranchController::class,
            'index'
        ]);
    });


    Route::middleware('permission:assign-promotions')->group(function () {
        Route::post('/promotions/{promotion}/branches', [
            PromotionBranchController::class,
            'store'
        ]);
    });


    Route::middleware('permission:remove-promotions')->group(function () {
        Route::delete('/promotions/{promotion}/branches/{branch}', [
            PromotionBranchController::class,
            'destroy'
        ]);
    });

    Route::middleware('permission:view-promotions')->group(function () {
        Route::get('/promotions', [PromotionController::class, 'index']);
        Route::get('/promotions/{promotion}', [PromotionController::class, 'show']);
    });

    Route::middleware('permission:create-promotions')->group(function () {
        Route::post('/promotions', [PromotionController::class, 'store']);
    });

    Route::middleware('permission:update-promotions')->group(function () {
        Route::put('/promotions/{promotion}', [PromotionController::class, 'update']);
    });

    Route::middleware('permission:delete-promotions')->group(function () {
        Route::delete('/promotions/{promotion}', [PromotionController::class, 'destroy']);
    });
});

// ================================
// Public Salon Package Browsing
// ================================
Route::get('/salon-packages', [
    SalonPackageController::class,
    'availablePackages'
]);


Route::get('/salon-packages/{id}', [
    SalonPackageController::class,
    'showAvailablePackage'
]);
