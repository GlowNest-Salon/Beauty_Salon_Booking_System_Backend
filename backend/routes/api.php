<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerMemberShipController;
use App\Http\Controllers\CustomerTierConttroller;
use App\Http\Controllers\StaffBreakController;
use App\Http\Controllers\StaffLeaveController;
use App\Http\Controllers\StylistController;
use App\Http\Controllers\StylistServiceController;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\WorkingHourController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
Route::prefix('auth')->group(function () {
    Route::post('/register', [App\Http\Controllers\AuthController::class, 'register']);
    Route::post('/login', [App\Http\Controllers\AuthController::class, 'login']);
    Route::post('/google', [App\Http\Controllers\GoogleAuthController::class, 'redirectToGoogle']);
});

Route::middleware('auth:sanctum')->group(function(){
    Route::post('/logout', [AuthController::class,'logout']);
    Route::get('/profile',[UserPermissionController::class,'profile']);
    Route::put('/profile',[UserPermissionController::class,'updateProfile']);
    


    //permission for role management
    Route::middleware('permission:view-roles')->group(function(){
        Route::get('/roles', [App\Http\Controllers\RoleController::class, 'index']);
    }); 
    Route::middleware('permission:create-roles')->group(function(){
        Route::post('/roles', [App\Http\Controllers\RoleController::class, 'store']);
    }); 
    Route::middleware('permission:update-roles')->group(function(){
        Route::put('/roles/{id}', [App\Http\Controllers\RoleController::class, 'update']);
    }); 
    Route::middleware('permission:delete-roles')->group(function(){
        Route::delete('/roles/{id}', [App\Http\Controllers\RoleController::class, 'destroy']);
    });

    //check permission for user management
    Route::middleware('permission:view-users')->group(function(){
        Route::get('/users', [App\Http\Controllers\UserController::class, 'index']);
    });
    Route::middleware('permission:create-users')->group(function(){
        Route::post('/users', [App\Http\Controllers\UserController::class, 'store']);
    });
    Route::middleware('permission:update-users')->group(function(){
        Route::put('/users/{id}', [App\Http\Controllers\UserController::class, 'update']);
    });
    Route::middleware('permission:delete-users')->group(function(){
        Route::delete('/users/{id}', [App\Http\Controllers\UserController::class, 'destroy']);
    });  
    
    //check permission for permission management
    Route::middleware('permission:view-permissions')->group(function(){
        Route::get('/permissions', [App\Http\Controllers\PermissionController::class, 'index']);
    });
    Route::middleware('permission:create-permissions')->group(function(){
        Route::post('/permissions', [App\Http\Controllers\PermissionController::class, 'store']);
    });
    Route::middleware('permission:update-permissions')->group(function(){
        Route::put('/permissions/{id}', [App\Http\Controllers\PermissionController::class, 'update']);
    });
    Route::middleware('permission:delete-permissions')->group(function(){
        Route::delete('/permissions/{id}', [App\Http\Controllers\PermissionController::class, 'destroy']);
    });
    //check permission for view Permission of role
    Route::middleware('permission:view-permissions')->group(function(){
        Route::get('/roles/{roleId}/permissions', [App\Http\Controllers\RolePermissionController::class, 'index']);
    });
    //check permission for assign Permission To role
    Route::middleware('permission:assign-permissions')->group(function(){
        Route::post('/roles/{roleId}/permissions', [App\Http\Controllers\RolePermissionController::class, 'assignPermissionRole']);
    });
    //check permission for remove Permission From role
    Route::middleware('permission:remove-permissions')->group(function(){
        Route::delete('/roles/{roleId}/permissions/{permissionId}', [App\Http\Controllers\RolePermissionController::class, 'removePermissionRole']);
    });

    //check permission for view Permission of user
    Route::middleware('permission:view-permissions')->group(function(){
        Route::get('/users/{userId}/permissions', [App\Http\Controllers\UserPermissionController::class, 'index']);
    });
    //check permission for assign Permission To user
    Route::middleware('permission:assign-permissions')->group(function(){
        Route::post('/users/{userId}/permissions', [App\Http\Controllers\UserPermissionController::class, 'assignPermissionUser']);
    });
    //check permission for remove Permission From user
    Route::middleware('permission:remove-permissions')->group(function(){
        Route::delete('/users/{userId}/permissions/{permissionId}', [App\Http\Controllers\UserPermissionController::class, 'removePermissionUser']);
    });

    //check permission for view customer tiers
    Route::middleware('permission:view-customer-tiers')->group(function(){
        Route::get('/customer-tiers', [App\Http\Controllers\CustomerTierConttroller::class, 'index']);
    }); 
    Route::middleware('permission:create-customer-tiers')->group(function(){
        Route::post('/customer-tiers', [App\Http\Controllers\CustomerTierConttroller::class, 'store']);
    }); 
    Route::middleware('permission:show-customer-tiers')->group(function(){
        Route::get('/customer-tiers/{id}', [App\Http\Controllers\CustomerTierConttroller::class, 'show']);
    }); 
    Route::middleware('permission:update-customer-tiers')->group(function(){
        Route::put('/customer-tiers/{id}', [App\Http\Controllers\CustomerTierConttroller::class, 'update']);
    }); 
    Route::middleware('permission:delete-customer-tiers')->group(function(){
        Route::delete('/customer-tiers/{id}', [App\Http\Controllers\CustomerTierConttroller::class, 'destroy']);
    }); 
    Route::middleware('permission:view-customer-memberships')->group(function(){
        Route::get('/customer-memberships', [App\Http\Controllers\CustomerMemberShipController::class, 'index']);
    });
    Route::middleware('permission:create-customer-memberships')->group(function(){
        Route::post('/customer-memberships', [App\Http\Controllers\CustomerMemberShipController::class, 'store']);
    });
    Route::middleware('permission:show-customer-memberships')->group(function(){
        Route::get('/customer-memberships/{id}', [App\Http\Controllers\CustomerMemberShipController::class, 'show']);
    }); 
    Route::middleware('permission:update-customer-memberships')->group(function(){
        Route::put('/customer-memberships/{id}', [App\Http\Controllers\CustomerMemberShipController::class, 'update']);
    }); 
    Route::middleware('permission:delete-customer-memberships')->group(function(){
        Route::delete('/customer-memberships/{id}', [App\Http\Controllers\CustomerMemberShipController::class, 'destroy']);
    });

    //check permission for view Stylists
    Route::middleware('permission:view-stylist')->group(function(){
        Route::get('/stylists', [StylistController::class,'index']);
    });
    Route::middleware('permission:create-stylist')->group(function(){
        Route::post('/stylists', [StylistController::class,'store']);
    });
    Route::middleware('permission:show-stylist')->group(function(){
        Route::get('/stylists/{id}', [StylistController::class,'show']);
    });
    Route::middleware('permission:update-stylist')->group(function(){
        Route::put('/stylists/{id}', [StylistController::class,'update']);
    });
    Route::middleware('permission:delete-stylist')->group(function(){
        Route::delete('/stylists/{id}', [StylistController::class,'destroy']);
    });

    //check permission for view Stylist-Services
    Route::middleware('permission:view-stylist-services')->group(function(){
        Route::get('/stylist-services', [StylistServiceController::class,'index']);
    });
     Route::middleware('permission:create-stylist-services')->group(function(){
        Route::post('/stylist-services', [StylistServiceController::class,'store']);
    });
     Route::middleware('permission:show-stylist-services')->group(function(){
        Route::get('/stylist-services/{id}', [StylistServiceController::class,'show']);
    });
     Route::middleware('permission:update-stylist-services')->group(function(){
        Route::put('/stylist-services/{id}', [StylistServiceController::class,'update']);
    });
     Route::middleware('permission:delete-stylist-services')->group(function(){
        Route::delete('/stylist-services/{id}', [StylistServiceController::class,'destroy']);
    });

    //check permission for view Wroking-Hours
    Route::middleware('permission:view-working-hours')->group(function(){
        Route::get('/working-hours', [WorkingHourController::class,'index']);
    });
    Route::middleware('permission:create-working-hours')->group(function(){
        Route::post('/working-hours', [WorkingHourController::class,'store']);
    });
    Route::middleware('permission:show-working-hours')->group(function(){
        Route::get('/working-hours/{id}', [WorkingHourController::class,'show']);
    });
    Route::middleware('permission:update-working-hours')->group(function(){
        Route::put('/working-hours/{id}', [WorkingHourController::class,'update']);
    });
    Route::middleware('permission:delete-working-hours')->group(function(){
        Route::delete('/working-hours', [WorkingHourController::class,'destroy']);
    });

    //check permission for view Staff View
    Route::middleware('permission:view-staff-breaks')->group(function(){
        Route::get('/staff-breaks', [StaffBreakController::class,'index']);
    });
     Route::middleware('permission:create-staff-breaks')->group(function(){
        Route::post('/staff-breaks', [StaffBreakController::class,'store']);
    });
     Route::middleware('permission:show-staff-breaks')->group(function(){
        Route::get('/staff-breaks/{id}', [StaffBreakController::class,'show']);
    });
     Route::middleware('permission:update-staff-breaks')->group(function(){
        Route::put('/staff-breaks', [StaffBreakController::class,'update']);
    });
     Route::middleware('permission:delete-staff-breaks')->group(function(){
        Route::get('/staff-breaks/{id}', [StaffBreakController::class,'destroy']);
    });

    //check permission for view Staff View
    Route::middleware('permission:view-staff-leaves')->group(function(){
        Route::get('/staff-leaves', [StaffBreakController::class,'index']);
    });
    Route::middleware('permission:create-staff-leaves')->group(function(){
        Route::post('/staff-leaves', [StaffBreakController::class,'store']);
    });
    Route::middleware('permission:show-staff-leaves')->group(function(){
        Route::get('/staff-leaves/{id}', [StaffBreakController::class,'show']);
    });
    Route::middleware('permission:update-staff-leaves')->group(function(){
        Route::put('/staff-leaves/{id}', [StaffBreakController::class,'update']);
    });
    Route::middleware('permission:delete-staff-leaves')->group(function(){
        Route::delete('/staff-leaves/{id}', [StaffBreakController::class,'destroy']);
    });










}); 