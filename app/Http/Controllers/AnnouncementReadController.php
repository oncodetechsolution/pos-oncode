<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AnnouncementReadController extends Controller
{
    public function markRead(Announcement $announcement)
    {
        $tenantId = Auth::user()->tenant_id;

        AnnouncementRead::updateOrCreate(
            [
                'announcement_id' => $announcement->id,
                'tenant_id' => $tenantId,
                'user_id' => Auth::id(),
            ],
            ['read_at' => now()]
        );

        return back();
    }
}
