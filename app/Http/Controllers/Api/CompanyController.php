<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CompanyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        if (!Auth::check()) {
            return response()->json([
                'message' => 'Unauthenticated'
            ], 401);
        }

        // Temporary logo upload debugging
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

        $data = $request->validate([
            'name' => 'required|string',
            'description' => 'required|string',
            'website' => 'nullable|string',
            'address' => 'required|string',
            'company_domain' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
        ]);

        try {
            $company = $this->companyService->createCompany($data);

            return response()->json($company, 201);

        } catch (Exception $e) {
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
     * Get the authenticated user's company.
     */
    public function show()
    {
        $company = $this->companyService->getCompany();

        if (!$company) {
            return response()->json([
                'message' => 'Company not found'
            ], 404);
        }

        return response()->json($company);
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

        $data = $request->validate([
            'name' => 'sometimes|string',
            'description' => 'sometimes|nullable|string',
            'website' => 'nullable|string',
            'address' => 'sometimes|string',
            'company_domain' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
        ]);

        try {
            $company = $this->companyService->updateCompany(
                $company,
                $data
            );

            return response()->json($company);

        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
