@php $cls = ['pending'=>'badge-warn','confirmed'=>'badge-info','processing'=>'badge-violet','shipped'=>'badge-info','delivered'=>'badge-ok','cancelled'=>'badge-bad'][$status] ?? ''; @endphp
<span class="badge {{ $cls }}">{{ ucfirst($status) }}</span>
