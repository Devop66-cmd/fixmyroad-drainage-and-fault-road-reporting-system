@extends('layouts.app')
@section('content')
<div class="container stack-lg">
  <div class="page-header">
    <div>
      <div class="text-mono text-xs font-bold text-primary">{{ $report['id'] }} · {{ $report['category'] }}</div>
      <h1 class="page-title">{{ $report['title'] }}</h1>
      <p class="page-subtitle">{{ $report['location'] }} · Reported by {{ $report['reported_by'] }}</p>
    </div>
    <a href="{{ $user ? \App\Support\Portal::home($user['role']) : '/' }}" class="btn btn-outline">Back</a>
  </div>
  @php
    $open = $report['status'] === 'Resolved' && $report['confirmation_state'] === 'awaiting_confirmation' && !empty($report['confirmation_expires_at']) && strtotime($report['confirmation_expires_at']) > time();
  @endphp
  @if($isOwner && $open)
    <div class="grid-2">
      <form method="POST" action="/track?id={{ urlencode($report['id']) }}" class="card stack-sm">
        @csrf
        <input type="hidden" name="action" value="confirm_fix">
        <input name="confirm_note" class="form-control" placeholder="Repair note">
        <button class="btn btn-success" type="submit">Confirm Fix</button>
      </form>
      <form method="POST" action="/track?id={{ urlencode($report['id']) }}" class="card stack-sm">
        @csrf
        <input type="hidden" name="action" value="reopen_fix">
        <input name="reopen_reason" required minlength="5" class="form-control" placeholder="Why it needs follow-up">
        <button class="btn btn-danger" type="submit">Reopen Ticket</button>
      </form>
    </div>
  @endif
  <div class="card stack-sm">
    <h2 class="section-title">Updates</h2>
    @foreach($updates as $u)
      <p class="text-xs"><strong>{{ $u['author'] }}</strong> · {{ $u['text'] }}</p>
    @endforeach
    <p class="text-xs">SLA: {{ $sla['label'] }} · Crew: {{ $report['assigned_officer'] ?: 'Unassigned' }}</p>
  </div>
  <div class="card stack-md">
    <h2 class="section-title">Citizen–Officer Public Q&A</h2>
    @foreach($comments as $c)
      <div class="card-muted stack-sm">
        <strong>{{ $c['author_name'] }} · {{ $c['author_role'] }}</strong>
        <p class="text-xs">@if(!empty($c['hidden'])) <em>Hidden from residents.</em> @endif{{ $c['text'] }}</p>
        @if($canModerate && empty($c['hidden']))
          <form method="POST" action="/track?id={{ urlencode($report['id']) }}">@csrf<input type="hidden" name="action" value="hide_comment"><input type="hidden" name="comment_id" value="{{ $c['id'] }}"><button class="btn btn-danger-outline btn-sm" type="submit">Hide comment</button></form>
        @elseif($canModerate)
          <form method="POST" action="/track?id={{ urlencode($report['id']) }}">@csrf<input type="hidden" name="action" value="restore_comment"><input type="hidden" name="comment_id" value="{{ $c['id'] }}"><button class="btn btn-outline btn-sm" type="submit">Restore comment</button></form>
        @endif
      </div>
    @endforeach
    @if($user)
      <form method="POST" action="/track?id={{ urlencode($report['id']) }}" class="stack-sm">
        @csrf
        <input type="hidden" name="action" value="add_comment">
        <textarea name="comment_text" required class="form-control" rows="2"></textarea>
        @if(\App\Support\Portal::can($user, 'post_official_comments'))
          <label class="text-xs"><input type="checkbox" name="is_official_question" value="1"> Mark as Official Clarification</label>
        @endif
        <button class="btn btn-dark" type="submit">Post Comment</button>
      </form>
    @endif
  </div>
  @if($isOwner && $report['status'] === 'Resolved' && empty($report['feedback_rating']) && \App\Support\Portal::can($user, 'submit_feedback'))
    <form method="POST" action="/track?id={{ urlencode($report['id']) }}" class="card stack-sm">
      @csrf
      <input type="hidden" name="action" value="submit_feedback">
      <select name="rating" class="form-control">@for($i=5;$i>=1;$i--)<option value="{{ $i }}">{{ $i }} stars</option>@endfor</select>
      <textarea name="feedback_comment" required class="form-control"></textarea>
      <button class="btn btn-primary" type="submit">Save rating</button>
    </form>
  @endif
</div>
@endsection
