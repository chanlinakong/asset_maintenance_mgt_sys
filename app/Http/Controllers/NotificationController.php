<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(15);

        return view(
            'notifications.index',
            compact('notifications')
        );
    }

    public function read(
        Request $request,
        string $notification
    ): RedirectResponse {

        $item = $request->user()
            ->notifications()
            ->where('id', $notification)
            ->firstOrFail();

        $item->markAsRead();

        if (!empty($item->data['schedule_id'])) {
            return redirect()->route(
                'maintenance-schedules.show',
                $item->data['schedule_id']
            );
        }

        return redirect()->route('notifications.index');
    }

    public function readAll(
        Request $request
    ): RedirectResponse {

        $request->user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        return back()
            ->with(
                'success',
                'All notifications marked as read.'
            );
    }
}