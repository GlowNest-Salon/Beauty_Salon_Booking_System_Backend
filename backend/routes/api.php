<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchBusinessHourController;
use App\Http\Controllers\CustomerMemberShipController;
use App\Http\Controllers\CustomerTierConttroller;
use App\Http\Controllers\StaffBranchController;
use App\Http\Controllers\UserPermissionController;
use App\Models\BranchBusinessHour;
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
    Route::post('/select-branches', [App\Http\Controllers\AuthController::class, 'selectBranch']);
    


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
    //check permission for view branches
    Route::middleware('permission:view-branches')->group(function(){
        Route::get('/branches', [App\Http\Controllers\BranchController::class, 'index']);
    });
    //check permission for create branch 
    Route::middleware('permission:create-branches')->group(function(){
        Route::post('/branches', [App\Http\Controllers\BranchController::class, 'store']);
    });
    //check permission for update branch
    Route::middleware('permission:update-branches')->group(function(){
        Route::put('/branches/{branch}', [App\Http\Controllers\BranchController::class, 'update']);

    });
    
    //check permission for delete branch
    Route::middleware('permission:delete-branches')->group(function(){
        Route::delete('/branches/{branch}', [App\Http\Controllers\BranchController::class, 'destroy']);
    });


     //check permission for view customer tiers
    //check permission for view Permission of user
    Route::middleware('permission:view-customer-tiers')->group(function(){
        Route::get('/customer-tiers', [App\Http\Controllers\CustomerTierConttroller::class, 'index']);
    }); 
    Route::middleware('permission:create-customer-tiers')->group(function(){
        Route::post('/customer-tiers', [App\Http\Controllers\CustomerTierConttroller::class, 'store']);
    }); 
    Route::middleware('permission:show-customer-tiers')->group(function(){
        Route::get('/customer-tiers', [App\Http\Controllers\CustomerTierConttroller::class, 'show']);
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
        Route::get('/customer-memberships', [App\Http\Controllers\CustomerMemberShipController::class, 'show']);
    }); 
    Route::middleware('permission:update-customer-memberships')->group(function(){
        Route::put('/customer-memberships/{id}', [App\Http\Controllers\CustomerMemberShipController::class, 'update']);
    }); 
    Route::middleware('permission:delete-customer-memberships')->group(function(){
        Route::delete('/customer-memberships/{id}', [App\Http\Controllers\CustomerMemberShipController::class, 'destroy']);
    });
    //check permission for view branches
    Route::middleware('permission:view-branches-business-hours')->group(function(){
        Route::get('/branches-business-hours', [App\Http\Controllers\BranchBusinessHourController::class, 'index']);
    });
    //check permission for create branches business hours
    Route::middleware('permission:create-branches-business-hours')->group(function(){
        Route::post('/branches-business-hours', [App\Http\Controllers\BranchBusinessHourController::class, 'store']);
    });
    
    Route::middleware('permission:show-branches-business-hours')->group(function(){
        Route::get('/branches-business-hours', [App\Http\Controllers\BranchBusinessHourController::class, 'show']);
    });

//check permission for update branches business hours
    Route::middleware('permission:update-branches-business-hours')->group(function(){
        Route::put('/branches-business-hours/{hour}', [App\Http\Controllers\BranchBusinessHourController::class, 'update']);
    });
    // check permission for delete branches business hours
    Route::middleware('permission:delete-branches-business-hours')->group(function(){
        Route::delete('/branches-business-hours/{hour}', [App\Http\Controllers\BranchBusinessHourController::class, 'destroy']);
    });
    // check permission for view staff branches
    Route::middleware('permission:view-staff-branches')->group(function(){
        Route::get('/staff-branches', [App\Http\Controllers\StaffBranchController::class, 'index']);
    });
    // check permission for create staff branches
    Route::middleware('permission:create-staff-branches')->group(function(){
        Route::post('/staff-branches', [App\Http\Controllers\StaffBranchController::class, 'store']);
    });
    // check permission for show staff branches
    Route::middleware('permission:show-staff-branches')->group(function(){
        Route::get('/staff-branches/{id}', [App\Http\Controllers\StaffBranchController::class, 'show']);
    });
    // check permission for update staff branches
    Route::middleware('permission:update-staff-branches')->group(function(){
        Route::put('/staff-branches/{id}', [App\Http\Controllers\StaffBranchController::class, 'update']);
    });
    // check permission for delete staff branches
    Route::middleware('permission:delete-staff-branches')->group(function(){
        Route::delete('/staff-branches/{id}', [App\Http\Controllers\StaffBranchController::class, 'destroy']);
    });


});  


   

