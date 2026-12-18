<?php

namespace App\Http\Controllers;

use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PageController extends Controller
{
    public function map(Request $request)
    {
        $user = $request->user();
        if ($request->isMethod('post')) {
            if ($request->input('action') === 'mark_all_read') {
                DB::table('notifications')->where(function ($q) use ($user) {
                    $q->where('target_role', 'All')->orWhere('target_role', $user->role);
                })->update(['is_read' => 1]);
                return back()->with('status', 'All alerts marked as read.');
            }
            if ($request->input('action') === 'mark_read') {
                DB::table('notifications')
                    ->where('id', (int) $request->input('notif_id'))
                    ->where(function ($q) use ($user) {
                        $q->where('target_role', 'All')->orWhere('target_role', $user->role);
                    })->update(['is_read' => 1]);
                return back();
            }
        }
        $status = (string) $request->query('status', 'All');
        $reports = Portal::rows('SELECT * FROM reports ORDER BY created_at DESC');
        if ($status !== 'All') {
            $reports = array_values(array_filter($reports, fn ($r) => $r['status'] === $status));
        }
        $notes = Portal::rows(
            "SELECT * FROM notifications WHERE target_role = 'All' OR target_role = ? ORDER BY created_at DESC LIMIT 30",
            [$user->role]
        );
        return view('map', [
            'reports' => $reports,
            'notes' => $notes,
            'status' => $status,
            'hasUnread' => count(array_filter($notes, fn ($note) => !(int) ($note['is_read'] ?? 0))) > 0,
        ]);
    }

    public function ledger(Request $request)
    {
        $status = (string) $request->query('status', 'All');
        $category = (string) $request->query('category', 'All');
        $search = strtolower(trim((string) $request->query('q', '')));
        $reports = Portal::rows('SELECT * FROM reports ORDER BY created_at DESC');
        $filtered = array_values(array_filter($reports, function ($r) use ($status, $category, $search) {
            if ($status !== 'All' && $r['status'] !== $status) return false;
            if ($category !== 'All' && $r['category'] !== $category) return false;
            if ($search !== '' && !str_contains(strtolower($r['id'].' '.$r['title'].' '.$r['location']), $search)) return false;
            return true;
        }));
        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($filtered) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Ticket ID', 'Title', 'Category', 'Location', 'Priority', 'Status', 'Assigned Crew', 'Reported Date', 'Upvotes']);
                foreach ($filtered as $r) {
                    fputcsv($out, [$r['id'], $r['title'], $r['category'], $r['location'], $r['priority'], $r['status'], $r['assigned_officer'] ?? 'Unassigned', $r['report_date'], $r['upvotes']]);
                }
                fclose($out);
            }, 'fixmyroad_kansanga_public_ledger.csv', ['Content-Type' => 'text/csv']);
        }
        $resolved = count(array_filter($reports, fn ($r) => $r['status'] === 'Resolved'));
        $total = count($reports);
        return view('public', [
            'reports' => $filtered,
            'total' => $total,
            'resolved' => $resolved,
            'rate' => $total ? (int) round($resolved / $total * 100) : 0,
            'status' => $status,
            'category' => $category,
            'search' => $request->query('q', ''),
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        if ($request->isMethod('post') && $request->input('action') === 'update_profile') {
            $name = trim((string) $request->input('name'));
            if ($name === '') {
                return back()->with('error', 'Full name cannot be empty.');
            }
            $user->name = $name;
            $user->phone = trim((string) $request->input('phone'));
            $user->division = trim((string) $request->input('division', 'Kansanga (Makindye)'));
            $user->street_address = trim((string) $request->input('street_address'));
            $user->save();
            return back()->with('status', 'Profile details saved.');
        }
        if ($request->isMethod('post') && $request->input('action') === 'change_password') {
            if (!Hash::check((string) $request->input('current_password'), (string) $user->password_hash)) {
                return back()->with('error', 'Current password is incorrect.');
            }
            $next = (string) $request->input('new_password');
            if (strlen($next) < 6 || $next !== (string) $request->input('confirm_password')) {
                return back()->with('error', 'New password must be at least 6 characters and match the confirmation.');
            }
            $user->password_hash = Hash::make($next);
            $user->save();
            return back()->with('status', 'Password updated successfully.');
        }
        return view('profile', ['user' => $user->toArray(), 'hero' => Portal::hero($user->toArray())]);
    }
}
