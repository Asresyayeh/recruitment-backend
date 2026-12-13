<?php

namespace App\Services;

use App\Models\Company;
use App\Mail\VerificationMail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tymon\JWTAuth\Facades\JWTAuth;
use Exception;
use Illuminate\Database\Eloquent\Collection;

class CompanyService
{
    public function __construct(private CloudinaryService $cloudinary) {}

    public function createCompany(array $data): Company
    {
        try {

            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) {
                throw new Exception("Unauthenticated user.");
            }

            // Recruiter can create only one company
            if ($user->company) {
                throw new Exception("You already have a company.");
            }

            /*
            | Logo Upload
            */
            $logoUrl = null;
            $logoPublicId = null;

            if (!empty($data['logo']) && $data['logo'] instanceof UploadedFile) {
                $uploaded = $this->cloudinary->upload($data['logo'], 'recruitment/company-logos', 'image');
                $logoUrl = $uploaded['url'];
                $logoPublicId = $uploaded['public_id'];
            }

            /*
            | Verification Code
            */
            $verificationCode = rand(100000, 999999);

            /*
            | Create Company
            */
            $company = Company::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'website' => $data['website'] ?? null,
                'address' => $data['address'] ?? null,
                'logo' => $logoUrl,
                'logo_public_id' => $logoPublicId,
                'company_domain' => $data['company_domain'] ?? null,
                'verification_code' => $verificationCode,
                'verification_expiry' => now()->addMinutes(10),
                'is_verified' => false,
                'verification_status' => 'pending'
            ]);

            /*
            | Send Verification Email
            */
            Mail::to($user->email)->send(
                new VerificationMail($verificationCode)
            );

            return $company;
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }
    
    public function verifyCompany($code)
    {
        $user = JWTAuth::parseToken()->authenticate();

        $company = Company::where('user_id', $user->id)
            ->where('verification_code', $code)
            ->first();

        if (!$company) {
            throw new Exception("Invalid verification code.");
        }

        // ⭐ Expiry check
        if (now()->greaterThan($company->verification_expiry)) {
            throw new Exception("Verification code expired.");
        }

        // ⭐ Already verified check
        if ($company->is_verified) {
            return [
                'message' => 'Company already verified'
            ];
        }

        // ⭐ Update company verification status
        $company->update([
            'is_verified' => true,
            'verification_status' => 'approved'
        ]);

        return [
            'message' => 'Company verified successfully'
        ];
    }

    public function getCompany(): ?Company
    {
        $user = JWTAuth::parseToken()->authenticate();

        return $user?->company;
    }

    public function getCompanies(): Collection
    {
        $user = JWTAuth::parseToken()->authenticate();

        if (!$user || !$user->isAdmin()) {
            throw new Exception("Only admins can view all companies.");
        }

        return Company::with('owner')->get();
    }

    public function updateCompany(Company $company, array $data): Company
    {
        $user = JWTAuth::parseToken()->authenticate();

        if (!$company) {
            throw new Exception("Company not found.");
        }

        if ($company->user_id !== $user->id) {
            throw new Exception("Unauthorized company update.");
        }

        if (!empty($data['logo']) && $data['logo'] instanceof UploadedFile) {
            $uploaded = $this->cloudinary->upload($data['logo'], 'recruitment/company-logos', 'image');
            $this->cloudinary->delete($company->logo_public_id, 'image');
            $data['logo'] = $uploaded['url'];
            $data['logo_public_id'] = $uploaded['public_id'];
        }

        $company->update($data);

        return $company;
    }
}
