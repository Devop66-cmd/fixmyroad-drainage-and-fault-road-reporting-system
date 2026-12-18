@extends('layouts.app')
@section('content')
<div class="container stack-lg">
  <div class="page-header">
    <h1 class="page-title">Live Kansanga Map & Alerts</h1>
    @if($hasUnread)
      <form method="POST" action="/map">@csrf<input type="hidden" name="action" value="mark_all_read"><button class="btn btn-dark" type="submit">Mark all read</button></form>
    @endif
  </div>
  <div class="flex-wrap-gap">
    <span><span class="map-dot" style="background:#111;"></span> Pending</span>
    <span><span class="map-dot" style="background:#128a3e;"></span> In Progress</span>
    <span><span class="map-dot" style="background:#fff;border:1px solid #111;"></span> Resolved</span>
  </div>
  <div id="kansangaLiveMap" style="height:420px;border-radius:16px;"></div>
  @foreach($notes as $n)
    <div class="text-xs">{{ $n['title'] }} @if(!$n['is_read'])<form method="POST" action="/map" style="display:inline;">@csrf<input type="hidden" name="action" value="mark_read"><input type="hidden" name="notif_id" value="{{ $n['id'] }}"><button class="btn btn-sm" type="submit">Mark read</button></form>@endif</div>
  @endforeach
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof L === 'undefined') return;
  var map = L.map('kansangaLiveMap').setView([0.2835, 32.6095], 15);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
  L.rectangle([[0.272,32.594],[0.298,32.624]], { color:'#128a3e', weight:1.5, fillOpacity:0.04 }).addTo(map);
  var markers = @json($reports);
  markers.forEach(function (m) {
    var color = m.status === 'Resolved' ? '#ffffff' : (m.status === 'In Progress' ? '#128a3e' : '#111111');
    L.circleMarker([m.lat, m.lng], { radius: 8, color: '#0a0a0a', weight: 2, fillColor: color, fillOpacity: 0.95 }).addTo(map).bindPopup('<strong>'+m.id+'</strong><br>'+m.title);
  });
});
</script>
@endpush
