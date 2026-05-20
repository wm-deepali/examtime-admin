<?php

namespace App\Http\Controllers\Admin;
use App\JobOpening;
use App\Http\Controllers\Controller; 
use Illuminate\Http\Request;

class JobOpeningController extends Controller
{
    public function index()
    {
        $jobOpenings = JobOpening::all();
        return view('admin.job_openings.index', compact('jobOpenings'));
    }

    public function create()
    {
        return view('admin.job_openings.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'post_name' => 'required|string|max:255',
            'number_of_openings' => 'required|integer',
            'job_location' => 'required|in:Office,Remote',
            'job_type' => 'required|in:Full Time,Freelancers,Guest Faculty',
            'opening_at' => 'required|date',
            'min_salary' => 'required|numeric|min:0',
            'max_salary' => 'required|numeric|min:0',
            'interview_method' => 'nullable|string|max:255',
            'educational_qualification' => 'nullable|string|max:255',
            'min_experience' => 'nullable|integer|min:0',
            'job_description' => 'nullable|string',
        ]);

        JobOpening::create($request->all());

        return redirect()->route('admin.job-openings.index')
                         ->with('success', 'Job opening added successfully.');
    }

    public function edit($id)
    {
        $jobOpening = JobOpening::findOrFail($id);
        return view('admin.job_openings.edit', compact('jobOpening'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'post_name' => 'required|string|max:255',
            'number_of_openings' => 'required|integer',
            'job_location' => 'required|in:Office,Remote',
            'job_type' => 'required|in:Full Time,Freelancers,Guest Faculty',
            'opening_at' => 'required|date',
            'min_salary' => 'required|numeric|min:0',
            'max_salary' => 'required|numeric|min:0',
            'interview_method' => 'nullable|string|max:255',
            'educational_qualification' => 'nullable|string|max:255',
            'min_experience' => 'nullable|integer|min:0',
            'job_description' => 'nullable|string',
        ]);

        $jobOpening = JobOpening::findOrFail($id);
        $jobOpening->update($request->all());

        return redirect()->route('admin.job-openings.index')
                         ->with('success', 'Job opening updated successfully.');
    }

    public function destroy($id)
    {
        $jobOpening = JobOpening::findOrFail($id);
        $jobOpening->delete();

        return redirect()->route('admin.job-openings.index')
                         ->with('success', 'Job opening deleted successfully.');
    }
    public function review($id)
    {
        $jobOpening = JobOpening::findOrFail($id);
        $status = $jobOpening->status == "Open" ? "Closed" : "Open";
       
        $jobOpening->update(['status' => $status]);

        return redirect()->route('admin.job-openings.index')->with('success', 'Job Status Changed successfully.');
    }

}
