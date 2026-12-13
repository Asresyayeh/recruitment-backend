<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\JobController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\CandidateController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Api\ApplicationController;

/*
|--------------------------------------------------------------------------
| Public routes (no login needed)
|--------------------------------------------------------------------------
*/

Route::post('register', [UserController::class, 'register']);
Route::post('login', [UserController::class, 'login']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{id}/jobs', [CategoryController::class, 'jobs']);

// Keep the category route before /jobs/{job}
Route::get('/jobs/category/{category}', [JobController::class, 'jobsByCategory']);
Route::get('/jobs/{job}', [JobController::class, 'show']);

/*
|--------------------------------------------------------------------------
| Protected routes (login required)
|--------------------------------------------------------------------------
*/

Route::middleware(['jwt.auth'])->group(function () {

    // Auth
    Route::get('me', [UserController::class, 'me']);
    Route::post('logout', [UserController::class, 'logout']);

    // Categories (manage)
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    // Jobs (recruiter)
    Route::post('/jobs', [JobController::class, 'store']);
    Route::put('/jobs/{job}', [JobController::class, 'update']);
    Route::delete('/jobs/{job}', [JobController::class, 'destroy']);
    Route::get('/recruiter/jobs', [JobController::class, 'recruiterJobs']);

    // Companies
    Route::post('companies', [CompanyController::class, 'store']);
    Route::get('companies', [CompanyController::class, 'show']);
    Route::get('admin/companies', [CompanyController::class, 'show']);
    Route::put('companies', [CompanyController::class, 'update']);
    Route::post('companies/verify', [CompanyController::class, 'verify']);

    // Candidate profile
    Route::get('/candidate', [CandidateController::class, 'show']);
    Route::post('/candidate', [CandidateController::class, 'store']);
    Route::put('/candidate/{id}', [CandidateController::class, 'update']);
    Route::delete('/candidate/{id}', [CandidateController::class, 'destroy']);

    // Applications
    Route::post('/applications', [ApplicationController::class, 'store']);
    Route::get('/jobs/{job}/applications', [ApplicationController::class, 'applicationsByJob']);
    Route::put('/applications/{application}/status', [ApplicationController::class, 'updateStatus']);
    Route::get('/my/applications', [ApplicationController::class, 'myApplications']);

    // Admin - Users
    Route::get('admin/users', [UserController::class, 'index']);
    Route::get('admin/users/{id}', [UserController::class, 'show']);
    Route::put('admin/users/{id}', [UserController::class, 'update']);
    Route::delete('admin/users/{id}', [UserController::class, 'destroy']);
});

/*
|--------------------------------------------------------------------------
| Health check
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return response()->json(['message' => 'API is working']);
});