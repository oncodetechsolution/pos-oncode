<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::orderBy('created_at', 'desc')->get();
        return view('admin.announcements.index', compact('announcements'));
    }

    public function create()
    {
        return view('admin.announcements.form');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'level' => 'required|in:info,warning,critical',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            // 'is_active' => 'sometimes|boolean',
             // ✅ STEP 1: Simplify the validation rule.
            'is_active' => 'nullable',
        ]);

        // ✅ STEP 2: Manually set the boolean value. This is the core of the fix.
        // The $request->has() method correctly checks if the checkbox was checked.
        $data['is_active'] = $request->has('is_active');

        Announcement::create($data);
        return redirect()->route('announcements.index')->with('success', 'Announcement created.');
    }

    public function edit(Announcement $announcement)
    {
        return view('admin.announcements.form', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'level' => 'required|in:info,warning,critical',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            // 'is_active' => 'sometimes|boolean',
            // ✅ STEP 1: Simplify the validation rule.
            'is_active' => 'nullable',
        ]);

        // ✅ STEP 2: Manually set the boolean value for the update method as well.
        $data['is_active'] = $request->has('is_active');

        $announcement->update($data);
        return redirect()->route('announcements.index')->with('success', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();
        return back()->with('success', 'Announcement deleted.');
    }
}
