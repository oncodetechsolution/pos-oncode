<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Notification;

class NotificationController extends Controller
{
    // public function index()
    // {
    //     $notifications = Notification::orderBy('created_at', 'desc')->get();

    //     return view('admin.notifications', compact('notifications'));
    // }

    public function index()
    {
        // Mark all unread notifications as read when visiting the notifications page
        Notification::where('is_read', false)->update(['is_read' => true]);

        $notifications = Notification::orderBy('created_at', 'desc')->get();

        return view('admin.notifications', compact('notifications'));
    }


    public function markAsRead($id)
    {
        Notification::where('id', $id)->update(['is_read' => true]);
        return response()->json(['success' => true]);
    }
}
