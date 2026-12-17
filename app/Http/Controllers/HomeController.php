<?php

namespace App\Http\Controllers;

use App\Support\Portal;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $reports = Portal::rows('SELECT id, title, category, location, status, priority, upvotes, report_date FROM reports ORDER BY created_at DESC LIMIT 4');
        return view('home', [
            'total' => (int) DB::table('reports')->count(),
            'resolved' => (int) DB::table('reports')->where('status', 'Resolved')->count(),
            'active' => (int) DB::table('reports')->where('status', 'In Progress')->count(),
            'recent' => $reports,
            'notices' => array_slice(Portal::liveNotices(), 0, 3),
        ]);
    }
}
