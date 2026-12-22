<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\OfficeLocation;
use App\Models\Project;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class OfficeLocationController extends Controller
{
    protected function ensureTableExists(): void
    {
        if (!Schema::hasTable('office_locations')) {
            Schema::create('office_locations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id')->nullable();
                $table->string('location_name', 150);
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->index('project_id', 'ol_project_idx');
                $table->index('status', 'ol_status_idx');
                $table->foreign('project_id', 'ol_project_fk')
                    ->references('id')
                    ->on('projects')
                    ->nullOnDelete();
            });
        }
    }

    public function index(Request $request): View
    {
        $this->ensureTableExists();

        $projects = Project::orderByDesc('is_active')->orderBy('name')->get();
        $defaultProjectId = Project::where('is_active', true)->value('id') ?? ($projects->first()?->id);
        $locations = OfficeLocation::with('project')
            ->orderBy('location_name', 'asc')
            ->get();

        $locationsArray = $locations->map(function ($loc) {
            return [
                'id' => $loc->id,
                'project_id' => $loc->project_id ? (string) $loc->project_id : '',
                'project_name' => $loc->project?->name ?? 'All / General',
                'location_name' => $loc->location_name,
                'status' => $loc->status ?? 'active',
                'created_at' => $loc->created_at ? $loc->created_at->format('d-M-Y H:i') : '—',
            ];
        })->values();

        $totalLocations = OfficeLocation::count();
        $activeLocations = OfficeLocation::where('status', 'active')->count();
        $inactiveLocations = OfficeLocation::where('status', 'inactive')->count();

        return view('office-locations.index', compact(
            'projects',
            'defaultProjectId',
            'locations',
            'locationsArray',
            'totalLocations',
            'activeLocations',
            'inactiveLocations'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureTableExists();

        if ($request->input('project_id') === '') {
            $request->merge(['project_id' => null]);
        }

        $validated = $request->validate([
            'project_id' => 'nullable|exists:projects,id',
            'location_name' => 'required|string|max:150',
            'status' => 'nullable|string|in:active,inactive',
        ]);

        $validated['location_name'] = trim($validated['location_name']);
        if (empty($validated['status'])) {
            $validated['status'] = 'active';
        }

        $loc = OfficeLocation::create($validated);

        return redirect()->route('office-locations.index')
            ->with('success', 'Office Location "' . $loc->location_name . '" added successfully.');
    }

    public function update(Request $request, OfficeLocation $officeLocation): RedirectResponse
    {
        $this->ensureTableExists();

        if ($request->input('project_id') === '') {
            $request->merge(['project_id' => null]);
        }

        $validated = $request->validate([
            'project_id' => 'nullable|exists:projects,id',
            'location_name' => 'required|string|max:150',
            'status' => 'required|string|in:active,inactive',
        ]);

        $validated['location_name'] = trim($validated['location_name']);
        $officeLocation->update($validated);

        return redirect()->route('office-locations.index')
            ->with('success', 'Office Location updated successfully.');
    }

    public function toggleStatus(OfficeLocation $officeLocation): RedirectResponse
    {
        $newStatus = strtolower((string) $officeLocation->status) === 'active' ? 'inactive' : 'active';
        $officeLocation->update(['status' => $newStatus]);

        return back()->with('success', 'Office Location status changed to ' . ucfirst($newStatus) . '.');
    }

    public function destroy(OfficeLocation $officeLocation): RedirectResponse
    {
        $name = $officeLocation->location_name;
        $officeLocation->delete();

        return back()->with('success', 'Office Location "' . $name . '" deleted successfully.');
    }
}
