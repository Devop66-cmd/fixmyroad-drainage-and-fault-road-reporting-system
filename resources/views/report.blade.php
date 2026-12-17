@extends('layouts.app')
@section('content')
<div class="container-medium stack-md">
  <h1 class="page-title">Report a Road or Drainage Fault</h1>
  <p class="page-subtitle">Active pilot geofence: Kansanga, Makindye Division, Kampala only.</p>
  <form method="POST" action="/report" enctype="multipart/form-data" class="card stack-md">
    @csrf
    <label class="form-label">Fault Title</label>
    <input name="title" required class="form-control" value="{{ old('title') }}">
    <div class="grid-2">
      <div>
        <label class="form-label">Category</label>
        <select name="category" class="form-control">
          @foreach(['Pothole','Blocked Drainage','Flooding','Damaged Road','Broken Streetlight','Other'] as $cat)
            <option>{{ $cat }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label">Priority</label>
        <select name="priority" class="form-control">
          @foreach(['Low','Medium','High','Urgent'] as $p)<option {{ $p==='Medium'?'selected':'' }}>{{ $p }}</option>@endforeach
        </select>
      </div>
    </div>
    <label class="form-label">Street / Landmark (Kansanga)</label>
    <input name="location" required class="form-control" value="{{ old('location', 'Ggaba Road, Kansanga, Makindye') }}">
    <label class="form-label">Detailed Description</label>
    <textarea name="description" rows="4" required class="form-control">{{ old('description') }}</textarea>
    <div class="grid-2">
      <div><label class="form-label">Latitude</label><input id="lat" name="lat" class="form-control" value="{{ old('lat', '0.283500') }}"></div>
      <div><label class="form-label">Longitude</label><input id="lng" name="lng" class="form-control" value="{{ old('lng', '32.609500') }}"></div>
    </div>
    <div id="reportMap" style="height:280px;border-radius:12px;"></div>
    <label class="form-label">Evidence Photo</label>
    <input name="photo" type="file" accept="image/jpeg,image/png,image/webp" class="form-control">
    <button class="btn btn-primary" type="submit">Submit Fault Report</button>
  </form>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof L === 'undefined') return;
  var map = L.map('reportMap').setView([0.2835, 32.6095], 15);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
  L.rectangle([[0.272, 32.594], [0.298, 32.624]], { color: '#128a3e', weight: 1.5, fillOpacity: 0.06 }).addTo(map);
  var marker = L.marker([0.2835, 32.6095], { draggable: true }).addTo(map);
  function setPin(lat, lng) {
    document.getElementById('lat').value = lat.toFixed(6);
    document.getElementById('lng').value = lng.toFixed(6);
  }
  marker.on('dragend', function (e) { var p = e.target.getLatLng(); setPin(p.lat, p.lng); });
  map.on('click', function (e) { marker.setLatLng(e.latlng); setPin(e.latlng.lat, e.latlng.lng); });
});
</script>
@endpush
