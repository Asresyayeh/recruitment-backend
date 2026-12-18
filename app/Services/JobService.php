<?php

namespace App\Services;

use App\Models\Job;
use Illuminate\Http\UploadedFile;

class JobService
{
    public function __construct(
        private CloudinaryService $cloudinary
    ) {}

    /**
     * Get all publicly available jobs.
     */
    public function getAllJobs()
    {
        return Job::with(['company', 'category'])
            ->where('status', 'open')
            ->latest()
            ->get();
    }

    /**
     * Get jobs belonging to the authenticated recruiter.
     */
    public function getRecruiterJobs()
    {
        $user = auth('api')->user();

        if (!$user || !$user->company) {
            abort(403, 'Recruiter company profile not found.');
        }

        return Job::with(['company', 'category'])
            ->where('company_id', $user->company->id)
            ->latest()
            ->get();
    }

    /**
     * Get a single job.
     */
    public function getJobById(Job $job, $forRecruiter = false)
    {
        if ($forRecruiter) {
            return $job->load(['company', 'category', 'applications']);
        }

        if ($job->status !== 'open') {
            abort(404, 'Job not found.');
        }

        return $job->load(['company', 'category']);
    }

    /**
     * Create a new job.
     */
    public function createJob(array $data)
    {
        $user = auth('api')->user();

        if (!$user || !$user->company) {
            abort(403, 'Recruiter company profile not found.');
        }

        $data['company_id'] = $user->company->id;
        $data['status'] = $data['status'] ?? 'open';
        $data['responsibilities'] = $data['responsibilities'] ?? null;
        $data['requirements'] = $data['requirements'] ?? null;
        $data['application_instructions'] = $data['application_instructions'] ?? null;

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $uploaded = $this->cloudinary->upload(
                $data['image'],
                'recruitment/jobs',
                'image'
            );

            $data['image_url'] = $uploaded['url'];
            $data['image_public_id'] = $uploaded['public_id'];
        }

        unset($data['image']);

        return Job::create($data);
    }

    /**
     * Update a job.
     */
    public function updateJob(Job $job, array $data)
    {
        $user = auth('api')->user();

        if (!$user || !$user->company || $job->company_id != $user->company->id) {
            abort(403, 'You are not authorized to update this job.');
        }

        if (isset($data['image']) && $data['image'] instanceof UploadedFile) {
            $uploaded = $this->cloudinary->upload(
                $data['image'],
                'recruitment/jobs',
                'image'
            );

            if ($job->image_public_id) {
                $this->cloudinary->delete($job->image_public_id, 'image');
            }

            $data['image_url'] = $uploaded['url'];
            $data['image_public_id'] = $uploaded['public_id'];
        }

        unset($data['image']);
        $job->update($data);

        return $job->fresh(['company', 'category']);
    }

    /**
     * Delete a job.
     */
    public function deleteJob(Job $job)
    {
        $user = auth('api')->user();

        if (!$user || !$user->company || $job->company_id != $user->company->id) {
            abort(403, 'You are not authorized to delete this job.');
        }

        if ($job->image_public_id) {
            $this->cloudinary->delete($job->image_public_id, 'image');
        }

        return $job->delete();
    }

    /**
     * Get jobs by category.
     */
    public function getJobsByCategory($categoryId)
    {
        return Job::with(['company', 'category'])
            ->where('category_id', $categoryId)
            ->where('status', 'open')
            ->latest()
            ->get();
    }
}
