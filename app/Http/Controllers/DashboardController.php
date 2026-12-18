<?php

namespace App\Http\Controllers;

use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->toArray();
        if (!Portal::can($user, 'view_own_reports') && !Portal::can($user, 'view_parish_reports') && !Portal::can($user, 'view_community_feed')) {
            return redirect(Portal::home($user['role']));
        }
        if ($request->isMethod('post') && $request->input('action') === 'toggle_upvote') {
            return $this->upvote($request, $user);
        }
        $defaultScope = $user['role'] === 'Local Council'
            ? 'parish'
            : (Portal::can($user, 'view_own_reports') ? 'mine' : 'all');
        $scope = (string) $request->query('scope', $defaultScope);
        if (!in_array($scope, ['mine', 'all', 'parish'], true)
            || ($scope === 'mine' && !Portal::can($user, 'view_own_reports'))
            || ($scope === 'parish' && !Portal::can($user, 'view_parish_reports'))) {
            $scope = $defaultScope;
        }
        $status = (string) $request->query('status', 'All');
        $reports = Portal::rows('SELECT * FROM reports ORDER BY created_at DESC');
        $mine = array_values(array_filter($reports, function ($r) use ($user) {
            return strtolower($r['reported_by_email'] ?? '') === strtolower($user['email'])
                || strtolower($r['reported_by'] ?? '') === strtolower($user['name']);
        }));
        $scoped = $scope === 'mine' ? $mine : $reports;
        $filtered = $status === 'All' ? $scoped : array_values(array_filter($scoped, fn ($r) => $r['status'] === $status));
        $upvoted = DB::table('report_upvotes')->where('user_id', $user['id'])->pluck('report_id')->all();
        return view('dashboard', [
            'user' => $user,
            'scope' => $scope,
            'status' => $status,
            'reports' => $filtered,
            'allCount' => count($reports),
            'mineCount' => count($mine),
            'hero' => Portal::hero($user),
            'upvoted' => $upvoted,
            'notices' => Portal::liveNotices(),
        ]);
    }

    private function upvote(Request $request, array $user)
    {
        if (!Portal::can($user, 'upvote_reports')) {
            return back()->with('error', 'Your role does not endorse resident reports.');
        }
        $id = trim((string) $request->input('report_id'));
        $report = DB::table('reports')->where('id', $id)->first();
        if (!$report) {
            return back();
        }
        if (strtolower((string) $report->reported_by_email) === strtolower($user['email'])) {
            return back()->with('error', 'You cannot endorse your own report.');
        }
        $exists = DB::table('report_upvotes')->where('report_id', $id)->where('user_id', $user['id'])->exists();
        if ($exists) {
            DB::table('report_upvotes')->where('report_id', $id)->where('user_id', $user['id'])->delete();
            DB::table('reports')->where('id', $id)->update(['upvotes' => DB::raw('GREATEST(0, upvotes - 1)')]);
        } else {
            DB::table('report_upvotes')->insert(['report_id' => $id, 'user_id' => $user['id']]);
            DB::table('reports')->where('id', $id)->increment('upvotes');
        }
        return back()->with('status', 'Endorsement updated.');
    }
}
