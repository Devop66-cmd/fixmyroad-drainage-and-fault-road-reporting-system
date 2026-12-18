@extends('layouts.app')
@section('content')
<div class="portal-layout">
  <aside class="sidebar">
    <div class="sidebar-header"><div class="sidebar-role sidebar-role--admin">{{ $user['role'] }}</div><div class="sidebar-user">{{ $user['name'] }}</div></div>
    <nav class="sidebar-nav">
      @foreach(['dashboard'=>'Overview & Analytics','reports'=>'Reports Registry','notices'=>'Official Notices','maintenance'=>'Preventive Schedules','workload'=>'Officer Workload','staff'=>'Staff & Users','sla'=>'SLA & Escalations','support'=>'Hotline Settings','audit'=>'System Audit Log'] as $key => $label)
        @if(in_array($key, $tabs, true))
          <a class="sidebar-link {{ $tab===$key?'active':'' }}" href="/admin?tab={{ $key }}">{{ $label }}</a>
        @endif
      @endforeach
    </nav>
    <div class="sidebar-footer">
      @if(\App\Support\Portal::can($user, 'view_community_feed'))
        <a class="btn btn-outline btn-full" href="/dashboard?scope=all">View Citizen Feed</a>
      @endif
      @if(in_array($user['role'], ['Administrator','Supervisor'], true))
        <a class="btn btn-outline btn-full" href="/field">Field Officer View</a>
      @endif
    </div>
  </aside>
  <div class="portal-main stack-lg">
    @if($tab === 'dashboard')
      <h1 class="page-title">Kansanga Municipal Operations Overview</h1>
      <div class="flex-wrap-gap">
        @if(\App\Support\Portal::can($user, 'manage_notices'))<a class="btn btn-dark" href="/admin?tab=notices">+ Post Official Notice</a>@endif
        @if(\App\Support\Portal::can($user, 'configure_sla'))<a class="btn btn-danger" href="/admin?tab=sla">SLA Sweep ({{ $overdue }} Overdue)</a>@endif
      </div>
      <h2 class="section-title">Fault density by place</h2>
      @foreach($zones as $zone => $count)
        <div class="row-between"><span>{{ $zone }}</span><strong>{{ $count }}</strong></div>
      @endforeach
    @elseif($tab === 'reports')
      <h1 class="page-title">Reports Registry</h1>
      <form method="POST" action="/admin" id="bulkForm" class="card flex-wrap-gap">
        @csrf
        <input type="hidden" name="action" value="bulk_update_reports">
        <input type="hidden" name="return_tab" value="reports">
        <select name="status" class="form-control" style="width:auto;">@foreach(['Pending','In Progress','Resolved','Rejected'] as $st)<option>{{ $st }}</option>@endforeach</select>
        <button class="btn btn-dark btn-sm" type="submit">Apply to selected</button>
      </form>
      @foreach($reports as $r)
        <div class="card stack-sm">
          <label><input form="bulkForm" type="checkbox" name="report_ids[]" value="{{ $r['id'] }}"> {{ $r['id'] }} · {{ $r['title'] }}</label>
          <form method="POST" action="/admin" class="grid-2">
            @csrf
            <input type="hidden" name="action" value="update_report">
            <input type="hidden" name="return_tab" value="reports">
            <input type="hidden" name="report_id" value="{{ $r['id'] }}">
            <select name="status" class="form-control">@foreach(['Pending','In Progress','Resolved','Rejected'] as $st)<option {{ $r['status']===$st?'selected':'' }}>{{ $st }}</option>@endforeach</select>
            <select name="assigned_officer" class="form-control">
              <option value="">Unassigned</option>
              @foreach($officers as $off)<option value="{{ $off['name'] }}" {{ ($r['assigned_officer']??'')===$off['name']?'selected':'' }}>{{ $off['name'] }}</option>@endforeach
            </select>
            <label class="text-xs"><input type="checkbox" name="escalated" value="1" {{ (int)$r['escalated']?'checked':'' }}> Escalated</label>
            <input name="escalation_reason" class="form-control" value="{{ $r['escalation_reason'] }}">
            <button class="btn btn-primary" type="submit">Save Dispatch</button>
          </form>
          @if($r['status']==='Resolved' && \App\Support\Portal::can($user, 'delete_resolved_reports'))
            <form method="POST" action="/admin">@csrf<input type="hidden" name="action" value="delete_report"><input type="hidden" name="return_tab" value="reports"><input type="hidden" name="report_id" value="{{ $r['id'] }}"><button class="btn btn-danger-outline btn-sm" type="submit">Delete Resolved Record</button></form>
          @endif
        </div>
      @endforeach
    @elseif($tab === 'notices')
      <h1 class="page-title">Official Notices</h1>
      <form method="POST" action="/admin" class="card stack-sm">
        @csrf
        <input type="hidden" name="action" value="create_notice">
        <input name="title" required class="form-control" placeholder="Notice title">
        <select name="category" class="form-control"><option>General Announcement</option><option>Maintenance</option><option>Emergency</option></select>
        <textarea name="message" required class="form-control"></textarea>
        <input type="date" name="expires_at" class="form-control">
        <button class="btn btn-primary" type="submit">Publish notice</button>
      </form>
      @foreach($notices as $n)
        <div class="card stack-sm">
          <strong>{{ $n['id'] }} · {{ $n['title'] }}</strong>
          <div class="text-xs">{{ $n['status'] }} · {{ $n['message'] }}</div>
          <form method="POST" action="/admin">@csrf<input type="hidden" name="action" value="toggle_notice_archive"><input type="hidden" name="notice_id" value="{{ $n['id'] }}"><input type="hidden" name="target_state" value="{{ $n['status']==='archived'?'active':'archived' }}"><button class="btn btn-outline btn-sm" type="submit">{{ $n['status']==='archived'?'Restore Active':'Archive' }}</button></form>
          <form method="POST" action="/admin" class="flex-wrap-gap">@csrf<input type="hidden" name="action" value="update_notice_expiry"><input type="hidden" name="notice_id" value="{{ $n['id'] }}"><input type="date" name="expires_at" value="{{ $n['expires_at'] }}" class="form-control" style="width:auto;"><button class="btn btn-dark btn-sm" type="submit">Update Date</button></form>
        </div>
      @endforeach
    @elseif($tab === 'maintenance')
      <h1 class="page-title">Preventive Maintenance Schedules</h1>
      <form method="POST" action="/admin" class="card stack-sm">
        @csrf
        <input type="hidden" name="action" value="create_maintenance">
        <input name="title" required class="form-control" placeholder="Task title">
        <input name="corridor" required class="form-control" placeholder="Corridor">
        <select name="assigned_officer" class="form-control">@foreach($officers as $off)<option>{{ $off['name'] }}</option>@endforeach</select>
        <input type="date" name="next_due_date" class="form-control" value="{{ now()->addDays(14)->toDateString() }}">
        <button class="btn btn-primary" type="submit">Create Preventive Task</button>
      </form>
      @foreach($tasks as $pm)
        <div class="text-sm">{{ $pm['id'] }} · {{ $pm['title'] }} · {{ $pm['status'] }} · {{ $pm['assigned_officer'] }}</div>
      @endforeach
    @elseif($tab === 'workload')
      <h1 class="page-title">Officer Workload</h1>
      @foreach($officers as $off)
        @php $load = count(array_filter($reports, fn($r) => ($r['assigned_officer']??'') === $off['name'] && in_array($r['status'], ['Pending','In Progress'], true))); @endphp
        <div class="card">{{ $off['name'] }} · {{ $off['specialty'] }} · open tickets {{ $load }}</div>
      @endforeach
    @elseif($tab === 'staff')
      <h1 class="page-title">Staff & Users</h1>
      <form method="POST" action="/admin" class="card stack-sm">
        @csrf
        <input type="hidden" name="action" value="create_staff">
        <input name="name" required class="form-control" placeholder="Name">
        <input name="email" type="email" required class="form-control" placeholder="Email">
        <input name="password" class="form-control" placeholder="Temporary password">
        <select name="role" class="form-control">@foreach(\App\Support\Portal::ROLES as $role)<option>{{ $role }}</option>@endforeach</select>
        <button class="btn btn-primary" type="submit">Create account</button>
      </form>
      @foreach($users as $u)
        <div class="card stack-sm">
          <strong>{{ $u['name'] }}</strong> · {{ $u['email'] }} · {{ $u['role'] }} · {{ $u['account_status'] }}
          @if(\App\Support\Portal::protectedAccount($u, $user))
            <div class="text-xs text-muted">This protected account cannot be changed here.</div>
          @else
            <form method="POST" action="/admin" class="flex-wrap-gap">
              @csrf
              <input type="hidden" name="action" value="change_user_role">
              <input type="hidden" name="user_id" value="{{ $u['id'] }}">
              <select name="new_role" class="form-control" style="width:auto;">@foreach(\App\Support\Portal::ROLES as $role)<option {{ $u['role']===$role?'selected':'' }}>{{ $role }}</option>@endforeach</select>
              <button class="btn btn-dark btn-sm" type="submit">Change Role</button>
            </form>
            <form method="POST" action="/admin">@csrf<input type="hidden" name="action" value="toggle_user_status"><input type="hidden" name="user_id" value="{{ $u['id'] }}"><button class="btn btn-outline btn-sm" type="submit">{{ $u['account_status']==='active'?'Block':'Activate' }}</button></form>
          @endif
        </div>
      @endforeach
    @elseif($tab === 'sla')
      <h1 class="page-title">SLA Policy & Auto-Escalation Engine</h1>
      <form method="POST" action="/admin" class="card stack-sm">
        @csrf
        <input type="hidden" name="action" value="save_sla_settings">
        <input name="sla_urgent_days" value="{{ $settings['sla_urgent_days'] }}" class="form-control">
        <input name="sla_high_days" value="{{ $settings['sla_high_days'] }}" class="form-control">
        <input name="sla_medium_days" value="{{ $settings['sla_medium_days'] }}" class="form-control">
        <input name="sla_low_days" value="{{ $settings['sla_low_days'] }}" class="form-control">
        <button class="btn btn-dark" type="submit">Save SLA Thresholds</button>
      </form>
      <form method="POST" action="/admin">@csrf<input type="hidden" name="action" value="run_sla_sweep"><button class="btn btn-danger" type="submit">Execute SLA Escalation Sweep Now</button></form>
    @elseif($tab === 'support')
      <h1 class="page-title">Hotline Settings</h1>
      <form method="POST" action="/admin" class="card stack-sm">
        @csrf
        <input type="hidden" name="action" value="save_support_settings">
        <input name="support_toll_free" value="{{ $settings['support_toll_free'] }}" class="form-control">
        <input name="support_city_line" value="{{ $settings['support_city_line'] }}" class="form-control">
        <input name="support_dispatch_email" value="{{ $settings['support_dispatch_email'] }}" class="form-control">
        <label class="text-xs"><input type="checkbox" name="luganda_enabled" value="1" {{ ($settings['luganda_enabled']??'0')==='1'?'checked':'' }}> Show the Luganda language switch</label>
        <button class="btn btn-primary" type="submit">Save support settings</button>
      </form>
    @elseif($tab === 'audit')
      <h1 class="page-title">System Audit Log</h1>
      <a class="btn btn-success" href="/admin?export=audit_csv">Export audit CSV</a>
      @foreach($audits as $a)
        <div class="text-xs">{{ $a['created_at'] }} · {{ $a['actor_name'] }} · {{ $a['action'] }} · {{ $a['details'] }}</div>
      @endforeach
    @endif
  </div>
</div>
@endsection
