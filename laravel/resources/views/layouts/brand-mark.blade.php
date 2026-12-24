@if ($brand->logo_path)
    <img class="brand-mark brand-image" src="{{ route('site.logo', ['v' => $brand->updated_at->timestamp]) }}" alt="">
@else
    <span class="brand-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($brand->name, 0, 1)) }}</span>
@endif
