<?php

namespace App\Services;

use App\Models\Job;
use Illuminate\Http\UploadedFile;

class JobService
{
    public function __construct(private CloudinaryService $cloudinary) {}

    public function getAllJobs()
    {
        return Job::with('company')
            ->latest()
            ->get();
    }


    public function getRecruiterJobs()
    {
        $user = auth('api')->user();

        if (!$user || !$user->company) {
            abort(403, 'Unauthorized');
        }

        return Job::with('company')
            ->where('company_id', $user->company->id)
            ->latest()
            ->get();
    }


    public function getJobById(Job $job, $forRecruiter = false)
    {
        if ($forRecruiter) {
            // Only load applications for recruiters
            return $job->load('company', 'applications');
        }

        // For job seekers: only company info, no applications
        return $job->load('company');
    }
    /**
     * Create a new job (Recruiter only)
     */
    public function createJob(array $data)
    {
        $user = auth('api')->user();

        if (!$user || !$user->company) {
            abort(401, 'Unauthenticated');
        }

        $data['company_id'] = $user->company->id;

        if (!empty($data['image']) && $data['image'] instanceof UploadedFile) {
            $uploaded = $this->cloudinary->upload($data['image'], 'recruitment/jobs', 'image');
            $data['image_url'] = $uploaded['url'];
            $data['image_public_id'] = $uploaded['public_id'];
            unset($data['image']);
        }

        return Job::create($data);
    }

    /**
     * Update a job
     */
    public function updateJob(Job $job, array $data)
    {
        $user = auth('api')->user();

        if (!$user || $job->company_id !== $user->company->id) {
            abort(403, 'Unauthorized');
        }

        // Handle file uploads
        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $uploaded = $this->cloudinary->upload($data['image'], 'recruitment/jobs', 'image');
            $this->cloudinary->delete($job->image_public_id, 'image');
            $data['image_url'] = $uploaded['url'];
            $data['image_public_id'] = $uploaded['public_id'];
        }
        unset($data['image']);

        $job->update($data);

        return $job;
    }

    /**
     * Delete a job
     */
    public function deleteJob(Job $job)
    {
        $user = auth('api')->user();

        if (!$user || $job->company_id !== $user->company->id) {
            abort(403, 'Unauthorized');
        }

        // Delete the image from Cloudinary
        $this->cloudinary->delete($job->image_public_id, 'image');

        return $job->delete();
    }
   public function getJobsByCategory($categoryId)
{
    return Job::where('category', $categoryId)  // use 'category' not 'category_id'
              ->orderBy('created_at', 'desc')
              ->get();
}
}
