<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminProjectController extends Controller
{
    /**
     * Display all projects for admin
     */
    public function index()
    {
        $projects = Project::latest()->paginate(15);
        return response()->json($projects);
    }

    /**
     * Store a new project
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:500',
            'content' => 'required|string',
            'image_url' => 'nullable|url',
            'status' => 'required|in:draft,published',
            'featured' => 'boolean',
        ]);

        if (empty($validated['slug'] ?? null)) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        if ($validated['status'] === 'published') {
            $validated['published_at'] = now();
        }

        $project = Project::create($validated);

        return response()->json([
            'message' => 'Project created successfully',
            'project' => $project,
        ], 201);
    }

    /**
     * Get single project
     */
    public function show(Project $project)
    {
        return response()->json($project);
    }

    /**
     * Update project
     */
    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|max:500',
            'content' => 'sometimes|string',
            'image_url' => 'nullable|url',
            'status' => 'sometimes|in:draft,published',
            'featured' => 'boolean',
        ]);

        if (isset($validated['title']) && !isset($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        if ($validated['status'] === 'published' && $project->status !== 'published') {
            $validated['published_at'] = now();
        }

        $project->update($validated);

        return response()->json([
            'message' => 'Project updated successfully',
            'project' => $project,
        ]);
    }

    /**
     * Publish a project
     */
    public function publish(Project $project)
    {
        $project->update([
            'status' => 'published',
            'published_at' => now(),
        ]);

        return response()->json([
            'message' => 'Project published successfully',
            'project' => $project,
        ]);
    }

    /**
     * Unpublish a project
     */
    public function unpublish(Project $project)
    {
        $project->update([
            'status' => 'draft',
        ]);

        return response()->json([
            'message' => 'Project unpublished successfully',
            'project' => $project,
        ]);
    }

    /**
     * Delete project
     */
    public function destroy(Project $project)
    {
        $project->delete();

        return response()->json([
            'message' => 'Project deleted successfully',
        ]);
    }
}
