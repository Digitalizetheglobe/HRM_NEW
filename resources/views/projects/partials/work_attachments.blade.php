@php
    $attList = is_array($attachments ?? null) ? array_values(array_filter($attachments, fn($a) => is_array($a) && !empty($a['path']))) : [];
@endphp
@if(count($attList) > 0)
<div class="d-flex flex-wrap gap-2 mt-2">
    @foreach($attList as $att)
        @php
            $attUrl = asset('storage/' . ltrim($att['path'], '/'));
            $attName = $att['name'] ?? basename($att['path']);
            $attExt = strtolower(pathinfo($attName, PATHINFO_EXTENSION));
            $isImg = in_array($attExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || str_starts_with((string)($att['mime'] ?? ''), 'image/');
        @endphp
        <a href="{{ $attUrl }}" target="_blank" rel="noopener noreferrer"
           title="{{ $attName }}"
           style="display:inline-flex; align-items:center; gap:6px; padding:3px 9px 3px {{ $isImg ? '4px' : '9px' }}; border-radius:8px; background:#f8fafc; border:1px solid #cbd5e1; color:#1e293b; font-size:0.74rem; font-weight:600; text-decoration:none; max-width:210px;">
            @if($isImg)
                <img src="{{ $attUrl }}" alt="{{ $attName }}" style="width:22px; height:22px; border-radius:5px; object-fit:cover; flex-shrink:0;">
            @else
                <i class="ti ti-file-type-pdf" style="color:#dc2626; font-size:1rem; flex-shrink:0;"></i>
            @endif
            <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ \Illuminate\Support\Str::limit($attName, 24) }}</span>
        </a>
    @endforeach
</div>
@endif
