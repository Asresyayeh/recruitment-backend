<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\JobService;
use App\Models\Job;
use Illuminate\Http\Request;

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

    
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'location' => 'required|string',
            'type' => 'required|string',
            'salary' => 'nullable|string',
            'category' => 'required|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $data['image'] = $request->file('image');
        }

        return response()->json(
            $this->jobService->createJob($data),
            201
        );
    }


    public function show(Job $job)
    {
        $user = auth('api')->user();
        $forRecruiter = $user && $user->role === 'recruiter';

        return response()->json($this->jobService->getJobById($job, $forRecruiter));
    }

    public function update(Request $request, Job $job)
    {
        $data = $request->validate([
            'title' => 'sometimes|string',
            'description' => 'sometimes|string',
            'location' => 'sometimes|string',
            'type' => 'sometimes|string',
            'salary' => 'sometimes|nullable|string',
            'category' => 'sometimes|string|max:255',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('image') && $request->file('image')->isValid()) {
            $data['image'] = $request->file('image');
        }

        return response()->json(
            $this->jobService->updateJob($job, $data)
        );
    }

   
    public function destroy(Job $job)
    {
        $this->jobService->deleteJob($job);

        return response()->json([
            'message' => 'Job deleted successfully'
        ]);
    }
    public function jobsByCategory($category)
    {
        return $this->jobService->getJobsByCategory($category);
    }
}
