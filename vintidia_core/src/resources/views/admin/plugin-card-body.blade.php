@if (! $p)<div class="px-3 pb-3 text-secondary">{{ $why }}</div>
@else @foreach (array_slice($p['blocks'], 0, 4) as $b)
@if ($b['type'] === 'stats')<div class="d-flex flex-wrap gap-4 px-3 pb-3">@foreach (array_slice($b['items'], 0, 4) as $x)<div><div class="text-secondary small">{{ $x['label'] }}</div><div class="fs-2 fw-semibold" style="line-height:1.25"><bdi>{{ $x['value'] }}</bdi></div></div>@endforeach</div>
@elseif ($b['type'] === 'notice')<div class="alert alert-{{ $b['kind'] }} mx-3 mb-3" role="status"><div>{{ $b['text'] }}</div></div>
@elseif ($b['type'] === 'text' || $b['type'] === 'heading')<p class="px-3 pb-3 mb-0" style="white-space:pre-line">{{ $b['text'] }}</p>
@elseif ($b['type'] === 'table')@if (! $b['rows'])<div class="px-3 pb-3 text-secondary">{{ $b['empty']['title'] }}</div>
@else<div class="table-responsive"><table class="table mb-0"><thead><tr>@foreach (array_slice($b['columns'], 0, 4) as $c)<th>{{ $c['label'] }}</th>@endforeach</tr></thead><tbody>@foreach (array_slice($b['rows'], 0, 6) as $r)<tr>@foreach (array_slice($r['cells'], 0, 4) as $i => $v)<td>@if ($i === 0 && $r['to'])<a href="{{ $r['to'] }}"><strong><bdi>{{ $v }}</bdi></strong></a>@else<bdi>{{ $v }}</bdi>@endif</td>@endforeach</tr>@endforeach</tbody></table></div>@endif
@endif
@endforeach @endif
