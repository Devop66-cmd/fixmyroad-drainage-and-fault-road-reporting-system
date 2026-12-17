<?php

namespace App\Http\Controllers;

use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->toArray();
        if ($request->isMethod('post')) {
            return $this->act($request, $user);
        }
        if ($request->query('export') === 'audit_csv') {
            return $this->csv($user);
        }
        $tabs = Portal::tabs($user['role']);
        $tab = (string) $request->query('tab', $tabs[0] ?? 'dashboard');
        if (!in_array($tab, $tabs, true)) {
            $tab = $tabs[0];
        }
        $reports = Portal::rows('SELECT * FROM reports ORDER BY created_at DESC');
        $zones = [];
        foreach ($reports as $report) {
            $zone = Portal::zone($report['location'] ?? '');
            $zones[$zone] = ($zones[$zone] ?? 0) + 1;
        }
        arsort($zones);
        return view('admin', [
            'user' => $user,
            'tab' => $tab,
            'tabs' => $tabs,
            'reports' => $reports,
            'zones' => $zones,
            'officers' => Portal::rows('SELECT * FROM officers ORDER BY name'),
            'notices' => Portal::rows('SELECT * FROM official_notices ORDER BY created_at DESC'),
            'tasks' => Portal::rows('SELECT * FROM maintenance_tasks ORDER BY next_due_date'),
            'users' => Portal::rows('SELECT * FROM users ORDER BY created_at'),
            'audits' => Portal::rows('SELECT * FROM audit_logs ORDER BY created_at DESC, id DESC LIMIT 200'),
            'settings' => Portal::settings(),
            'overdue' => count(array_filter($reports, fn ($r) => Portal::slaStatus($r)['overdue'])),
        ]);
    }

    private function act(Request $request, array $user)
    {
        $action = (string) $request->input('action');
        $tab = (string) $request->input('return_tab', $request->input('tab', 'dashboard'));
        if (!Portal::actionAllowed($user['role'], $action)) {
            return redirect('/admin?tab='.urlencode($tab))->with('error', 'Your role cannot perform that action.');
        }
        $back = fn (string $message, string $type = 'status') => redirect('/admin?tab='.urlencode($tab))->with($type, $message);

        if ($action === 'update_report') {
            $id = trim((string) $request->input('report_id'));
            $status = (string) $request->input('status', 'Pending');
            $officer = trim((string) $request->input('assigned_officer'));
            $existing = DB::table('reports')->where('id', $id)->first();
            if ($existing) {
                $payload = [
                    'status' => $status,
                    'assigned_officer' => $officer !== '' ? $officer : null,
                    'escalated' => $request->has('escalated') ? 1 : 0,
                    'escalation_reason' => $request->input('escalation_reason'),
                ];
                if ($status === 'Resolved' && $existing->status !== 'Resolved') {
                    $payload['resolved_at'] = now();
                    $payload['confirmation_state'] = 'awaiting_confirmation';
                    $payload['confirmation_expires_at'] = now()->addHours(48);
                }
                DB::table('reports')->where('id', $id)->update($payload);
                Portal::audit($user['name'], $user['role'], 'Updated Report Dispatch', $id, "Status: $status", 'assignment');
            }
            return $back("Report $id updated successfully.");
        }

        if ($action === 'bulk_update_reports') {
            $ids = (array) $request->input('report_ids', []);
            $status = (string) $request->input('status', 'Pending');
            foreach ($ids as $id) {
                DB::table('reports')->where('id', $id)->update(['status' => $status]);
            }
            return $back('Bulk update applied to '.count($ids).' report(s).');
        }

        if ($action === 'delete_report') {
            $id = trim((string) $request->input('report_id'));
            $row = DB::table('reports')->where('id', $id)->first();
            if (!$row) {
                return $back('Report not found.', 'error');
            }
            if ($row->status !== 'Resolved') {
                return $back('Only Resolved reports can be deleted from the registry.', 'error');
            }
            DB::table('reports')->where('id', $id)->delete();
            return $back("Resolved report $id deleted.");
        }

        if ($action === 'create_notice') {
            $title = trim((string) $request->input('title'));
            $message = trim((string) $request->input('message'));
            if ($title === '' || $message === '') {
                return $back('Notice title and message are required.', 'error');
            }
            $id = Portal::nextId('official_notices', '#NTC-');
            DB::table('official_notices')->insert([
                'id' => $id,
                'title' => $title,
                'message' => $message,
                'category' => $request->input('category', 'General Announcement'),
                'status' => 'active',
                'expires_at' => $request->input('expires_at') ?: null,
                'posted_by' => $user['name'],
                'posted_by_id' => $user['id'],
            ]);
            return $back("Official notice $id published.");
        }

        if ($action === 'toggle_notice_archive') {
            $id = trim((string) $request->input('notice_id'));
            $state = $request->input('target_state') === 'archived' ? 'archived' : 'active';
            DB::table('official_notices')->where('id', $id)->update([
                'status' => $state,
                'archived_at' => $state === 'archived' ? now() : null,
            ]);
            return $back($state === 'archived' ? "Notice $id archived." : "Notice $id restored.");
        }

        if ($action === 'update_notice_expiry') {
            $id = trim((string) $request->input('notice_id'));
            DB::table('official_notices')->where('id', $id)->update(['expires_at' => $request->input('expires_at') ?: null]);
            return $back("Updated expiry schedule for $id.");
        }

        if ($action === 'delete_notice') {
            $id = trim((string) $request->input('notice_id'));
            DB::table('official_notices')->where('id', $id)->delete();
            return $back("Notice $id permanently deleted.");
        }

        if ($action === 'create_maintenance') {
            $title = trim((string) $request->input('title'));
            $corridor = trim((string) $request->input('corridor'));
            if ($title === '' || $corridor === '') {
                return $back('Maintenance title and corridor are required.', 'error');
            }
            $id = Portal::nextId('maintenance_tasks', '#PM-');
            DB::table('maintenance_tasks')->insert([
                'id' => $id,
                'title' => $title,
                'task_type' => $request->input('task_type', 'Culvert Clearing'),
                'division' => $request->input('division', 'Kansanga (Makindye)'),
                'corridor' => $corridor,
                'frequency' => $request->input('frequency', 'Monthly'),
                'status' => 'Scheduled',
                'assigned_officer' => $request->input('assigned_officer', 'David Mukasa'),
                'next_due_date' => $request->input('next_due_date', now()->addDays(7)->toDateString()),
                'estimated_hours' => (float) $request->input('estimated_hours', 4),
                'notes' => '',
                'created_by' => $user['name'],
            ]);
            return $back("Preventive maintenance schedule $id created.");
        }

        if ($action === 'update_maintenance_status') {
            $id = trim((string) $request->input('task_id'));
            DB::table('maintenance_tasks')->where('id', $id)->update(['status' => $request->input('status', 'Scheduled')]);
            return $back("Maintenance task $id updated.");
        }

        if ($action === 'run_sla_sweep') {
            $count = 0;
            foreach (DB::table('reports')->whereNotIn('status', ['Resolved', 'Rejected'])->where('escalated', 0)->get() as $rep) {
                $deadline = strtotime($rep->sla_deadline ?? '');
                if ($deadline && $deadline < time()) {
                    DB::table('reports')->where('id', $rep->id)->update([
                        'escalated' => 1,
                        'escalation_reason' => 'Exceeded SLA deadline.',
                    ]);
                    $count++;
                }
            }
            Portal::saveSettings(['sla_last_sweep' => date('Y-m-d H:i:s')]);
            return $back("SLA Sweep complete: $count overdue fault(s) escalated.");
        }

        if ($action === 'save_sla_settings') {
            Portal::saveSettings([
                'sla_urgent_days' => (string) $request->input('sla_urgent_days', '1'),
                'sla_high_days' => (string) $request->input('sla_high_days', '3'),
                'sla_medium_days' => (string) $request->input('sla_medium_days', '7'),
                'sla_low_days' => (string) $request->input('sla_low_days', '14'),
            ]);
            return $back('SLA response policy saved.');
        }

        if ($action === 'save_support_settings') {
            Portal::saveSettings([
                'support_toll_free' => (string) $request->input('support_toll_free'),
                'support_city_line' => (string) $request->input('support_city_line'),
                'support_dispatch_email' => (string) $request->input('support_dispatch_email'),
                'luganda_enabled' => $request->has('luganda_enabled') ? '1' : '0',
            ]);
            return $back('Support settings updated.');
        }

        if ($action === 'change_user_role') {
            $target = (array) DB::table('users')->where('id', $request->input('user_id'))->first();
            $role = (string) $request->input('new_role');
            if (!$target || !in_array($role, Portal::ROLES, true)) {
                return $back('Account not found.', 'error');
            }
            if (Portal::protectedAccount($target, $user)) {
                return $back('Protected primary Administrator cannot be removed from that role.', 'error');
            }
            DB::table('users')->where('id', $target['id'])->update(['role' => $role]);
            Portal::audit($user['name'], $user['role'], 'Changed User Role', $target['id'], "Set to $role.", 'auth');
            return $back($target['name'].' is now '.$role.'.');
        }

        if ($action === 'toggle_user_status') {
            $target = (array) DB::table('users')->where('id', $request->input('user_id'))->first();
            if (!$target) {
                return $back('Account not found.', 'error');
            }
            if (Portal::protectedAccount($target, $user)) {
                return $back('Protected primary Administrator cannot be blocked.', 'error');
            }
            $next = $target['account_status'] === 'active' ? 'blocked' : 'active';
            DB::table('users')->where('id', $target['id'])->update([
                'account_status' => $next,
                'blocked_reason' => $next === 'blocked' ? 'Suspended by Administrator.' : null,
            ]);
            return $back("Account {$target['name']} is now $next.");
        }

        if ($action === 'delete_user') {
            $target = (array) DB::table('users')->where('id', $request->input('user_id'))->first();
            if (!$target) {
                return $back('Account not found.', 'error');
            }
            if (Portal::protectedAccount($target, $user)) {
                return $back('That account cannot be deleted.', 'error');
            }
            DB::table('users')->where('id', $target['id'])->delete();
            return $back('Account deleted.');
        }

        if ($action === 'create_staff') {
            $email = strtolower(trim((string) $request->input('email')));
            $name = trim((string) $request->input('name'));
            $role = (string) $request->input('role', 'Field Officer');
            if ($name === '' || $email === '' || !in_array($role, Portal::ROLES, true)) {
                return $back('Name, email, and a valid role are required.', 'error');
            }
            $id = 'usr-'.bin2hex(random_bytes(4));
            DB::table('users')->insert([
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'password_hash' => Hash::make((string) $request->input('password', 'password123')),
                'phone' => (string) $request->input('phone', ''),
                'role' => $role,
                'division' => 'Kansanga (Makindye)',
                'street_address' => 'Kansanga Works Outpost',
                'account_status' => 'active',
            ]);
            return $back("$role account created for $name.");
        }

        return $back('Unknown action.', 'error');
    }

    private function csv(array $user): StreamedResponse
    {
        if (!Portal::can($user, 'export_audit_csv')) {
            abort(403);
        }
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['When', 'Actor', 'Role', 'Action', 'Target', 'Details']);
            foreach (DB::table('audit_logs')->orderByDesc('id')->limit(500)->get() as $row) {
                fputcsv($out, [$row->created_at, $row->actor_name, $row->actor_role, $row->action, $row->target_id, $row->details]);
            }
            fclose($out);
        }, 'fixmyroad_audit.csv', ['Content-Type' => 'text/csv']);
    }
}
