<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        $daftar = AppNotification::where('user_id', $r->user()->id)->latest('id')->limit(50)->get();

        // Ditandai dibaca setelah diambil, supaya yang baru masih terlihat "Baru" sekali.
        AppNotification::where('user_id', $r->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('notifications.index', compact('daftar'));
    }
}
