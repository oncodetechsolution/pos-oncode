<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Announcement;

class NotificationController extends Controller
{
    /**
     * Display the dedicated notifications page for the tenant.
     * It will show ALL active announcements, regardless of read status.
     */
    public function index()
    {
        // The global scope on the Announcement model already filters for active
        // and currently visible announcements, so we can just fetch all of them.
        // We are intentionally NOT filtering out read announcements here.
        $announcements = Announcement::all();

        return view('pages.notifications', compact('announcements'));
    }
}
