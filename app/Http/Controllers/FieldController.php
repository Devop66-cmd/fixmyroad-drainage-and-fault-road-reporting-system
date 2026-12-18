<?php

namespace App\Http\Controllers;

use App\Support\Portal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FieldController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->toArray();
        $allCrews = in_array($user['role'], ['Supervisor', 'Administrator'], true);
        if ($request->isMethod('post')) {
            return $this->update($request, $user, $allCrews);
        }
        if ($allCrews) {
            $orders = Portal::rows("SELECT * FROM reports WHERE status IN ('Pending','In Progress') ORDER BY created_at DESC");
            $tasks = Portal::rows("SELECT * FROM maintenance_tasks WHERE status <> 'Completed' ORDER BY next_due_date ASC");
        } else {
            $orders = Portal::rows("SELECT * FROM reports WHERE status IN ('Pending','In Progress') AND LOWER(assigned_officer) = LOWER(?) ORDER BY created_at DESC", [$user['name']]);
            $tasks = Portal::rows("SELECT * FROM maintenance_tasks WHERE status <> 'Completed' AND LOWER(assigned_officer) = LOWER(?) ORDER BY next_due_date ASC", [$user['name']]);
        }
        return view('field', ['user' => $user, 'orders' => $orders, 'tasks' => $tasks, 'allCrews' => $allCrews]);
    }

    private function update(Request $request, array $user, bool $allCrews)
    {
        $action = (string) $request->input('action');
        if ($action === 'update_work_order') {
            $id = trim((string) $request->input('report_id'));
            $assigned = (string) DB::table('reports')->where('id', $id)->value('assigned_officer');
            if (!$allCrews && strcasecmp(trim($assigned), trim($user['name'])) !== 0) {
                return back()->with('error', 'This work order is not assigned to you.');
            }
            $status = (string) $request->input('status', 'In Progress');
            if (!in_array($status, ['Pending', 'In Progress', 'Resolved'], true)) {
                $status = 'In Progress';
            }
            $payload = ['status' => $status];
            if ($status === 'Resolved') {
                $payload['resolved_at'] = now();
                $payload['confirmation_state'] = 'awaiting_confirmation';
                $payload['confirmation_expires_at'] = now()->addHours(48);
            }
            DB::table('reports')->where('id', $id)->update($payload);
            DB::table('report_updates')->insert([
                'report_id' => $id,
                'timestamp_label' => date('Y-m-d H:i'),
                'text' => trim((string) $request->input('progress_note', 'Field update.')),
                'author' => $user['name'].' ('.$user['role'].')',
                'update_type' => $status === 'Resolved' ? 'resolved' : 'work_progress',
            ]);
            Portal::audit($user['name'], $user['role'], 'Updated Field Work Order', $id, "Status set to $status.", 'status');
            return back()->with('status', "Work order $id updated to $status.");
        }
        if ($action === 'complete_maintenance') {
            $taskId = trim((string) $request->input('task_id'));
            $assigned = (string) DB::table('maintenance_tasks')->where('id', $taskId)->value('assigned_officer');
            if (!$allCrews && strcasecmp(trim($assigned), trim($user['name'])) !== 0) {
                return back()->with('error', 'This maintenance cycle is not assigned to you.');
            }
            $kg = max(0, (int) $request->input('silt_cleared_kg', 0));
            DB::table('maintenance_tasks')->where('id', $taskId)->update([
                'status' => 'Completed',
                'last_completed_date' => now()->toDateString(),
                'next_due_date' => now()->addDays(30)->toDateString(),
                'silt_cleared_kg' => DB::raw('silt_cleared_kg + '.$kg),
                'notes' => trim((string) $request->input('notes')),
            ]);
            return back()->with('status', "Preventive maintenance cycle $taskId logged ($kg kg cleared).");
        }
        return back()->with('error', 'Unknown field action.');
    }
}
