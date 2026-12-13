<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CompanyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Exception;

class CompanyController extends Controller
{
    protected CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    /**
     * Create a new company.
     */
    public function store(Request $request)
    {
        // Check JWT authentication
        try {
            $user = auth('api')->user();

            if (!$user) {
                return response()->json([
                    'message' => 'Unauthenticated'
                ], 401);
            }
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Authentication failed',
                'error' => $e->getMessage()
            ], 401);
        }

        // Debug logo upload
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');

            logger()->info('Company logo upload debug', [
                'valid' => $file->isValid(),
                'upload_error' => $file->getError(),
                'upload_error_message' => $file->getErrorMessage(),
                'size' => $file->getSize(),
                'mime' => $file->getMimeType(),
                'original_name' => $file->getClientOriginalName(),
            ]);
        } else {
            logger()->warning('Company logo was not received', [
                'content_type' => $request->header('Content-Type'),
                'content_length' => $request->header('Content-Length'),
            ]);
        }

        // Validate request
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'description' => 'required|string',
            'website' => 'nullable|string',
            'address' => 'required|string',
            'company_domain' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $company = $this->companyService->createCompany(
                $validator->validated()
            );

            return response()->json([
                'message' => 'Company created successfully',
                'company' => $company,
            ], 201);

        } catch (Exception $e) {
            logger()->error('Company creation failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Verify company email.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|numeric',
        ]);

        return response()->json(
            $this->companyService->verifyCompany($request->code)
        );
    }

    /**
     * Get authenticated user's company.
     */
    public function show()
    {
        try {
            $user = auth('api')->user();

            if ($user && $user->role === 'admin') {
                $companies = $this->companyService->getCompanies();

                return response()->json([
                    'companies' => $companies,
                ]);
            }

            $company = $this->companyService->getCompany();

            if (!$company) {
                return response()->json([
                    'message' => 'Company not found'
                ], 404);
            }

            return response()->json($company);
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 403);
        }
    }

    /**
     * Update company details.
     */
    public function update(Request $request)
    {
        $company = $this->companyService->getCompany();

        if (!$company) {
            return response()->json([
                'message' => 'Company not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string',
            'description' => 'sometimes|nullable|string',
            'website' => 'nullable|string',
            'address' => 'sometimes|string',
            'company_domain' => 'nullable|string',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $company = $this->companyService->updateCompany(
                $company,
                $validator->validated()
            );

            return response()->json([
                'message' => 'Company updated successfully',
                'company' => $company,
            ]);

        } catch (Exception $e) {
            logger()->error('Company update failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
