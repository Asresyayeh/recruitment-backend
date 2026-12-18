<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\JobService;
use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Models\Category;

class JobController extends Controller
{
    protected JobService $jobService;

    public function __construct(JobService $jobService)
    {
        $this->jobService = $jobService;
    }

    public function index()
    {
        return $this->jobService->getAllJobs();
    }

    public function recruiterJobs()
    {
        return $this->jobService->getRecruiterJobs();
    }

    /**
     * Create a new job.
     */
    public function store(Request $request)
    {
        if (!$request->has('category_id') && $request->has('categoryId')) {
            $request->merge(['category_id' => $request->input('categoryId')]);
        }

        $data = $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'responsibilities' => 'nullable|string',
            'requirements' => 'nullable|string',
            'application_instructions' => 'nullable|string',
            'location' => 'required|string',
            'type' => 'required|string',
            'salary' => 'nullable|string',
            'category_id' => 'required_without:category|nullable|integer|exists:categories,id',
            'category' => 'required_without:category_id|nullable',
            'status' => 'sometimes|in:open,closed',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $data['image'] = $request->file('image');
        }

        if (!empty($data['category'] ?? null) && empty($data['category_id'] ?? null)) {
            $categoryValue = $data['category'];
            $category = ctype_digit((string) $categoryValue)
                ? Category::find($categoryValue)
                : Category::where('name', $categoryValue)->first();

            if (!$category) {
                throw ValidationException::withMessages([
                    'category_id' => 'The selected category is invalid.',
                ]);
            }

            $data['category_id'] = $category->id;
        }

        unset($data['category']);

        return response()->json(
            $this->jobService->createJob($data),
            201
        );
    }

    /**
     * Get a single job.
     */
    public function show(Job $job)
    {
        $user = auth('api')->user();
        $forRecruiter = $user && $user->role === 'recruiter';

        return response()->json(
            $this->jobService->getJobById($job, $forRecruiter)
        );
    }

    /**
     * Update an existing job.
     */
    public function update(Request $request, Job $job)
    {
        if (!$request->has('category_id') && $request->has('categoryId')) {
            $request->merge(['category_id' => $request->input('categoryId')]);
        }

        $data = $request->validate([
            'title' => 'sometimes|string',
            'description' => 'sometimes|string',
            'responsibilities' => 'sometimes|nullable|string',
            'requirements' => 'sometimes|nullable|string',
            'application_instructions' => 'sometimes|nullable|string',
            'location' => 'sometimes|string',
            'type' => 'sometimes|string',
            'salary' => 'sometimes|nullable|string',
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
            'category' => 'sometimes|nullable',
            'status' => 'sometimes|in:open,closed',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $data['image'] = $request->file('image');
        }

        if (!empty($data['category'] ?? null) && empty($data['category_id'] ?? null)) {
            $categoryValue = $data['category'];
            $category = ctype_digit((string) $categoryValue)
                ? Category::find($categoryValue)
                : Category::where('name', $categoryValue)->first();

            if (!$category) {
                throw ValidationException::withMessages([
                    'category_id' => 'The selected category is invalid.',
                ]);
            }

            $data['category_id'] = $category->id;
        }

        unset($data['category']);

        return response()->json(
            $this->jobService->updateJob($job, $data)
        );
    }

    /**
     * Delete a job.
     */
    public function destroy(Job $job)
    {
        $this->jobService->deleteJob($job);

        return response()->json([
            'message' => 'Job deleted successfully'
        ]);
    }

    /**
     * Get jobs by category.
     */
    public function jobsByCategory($category)
    {
        return $this->jobService->getJobsByCategory($category);
    }
}
