<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /** Tandai dibaca lalu arahkan ke halaman terkait. */
    public function read(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = (string) ($notification->data['url'] ?? '');

        // Hanya tautan internal yang boleh diikuti (anti open-redirect).
        return redirect()->to(str_starts_with($url, url('/')) ? $url : route($request->user()->role->homeRoute()));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
