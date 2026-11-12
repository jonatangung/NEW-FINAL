@props(['label', 'value', 'icon' => 'bi-card-list', 'variant' => 'sales', 'sub' => null, 'href' => null])

<div class="card info-card {{ $variant }}-card">
  <div class="card-body">
    <h5 class="card-title">{{ $label }}</h5>
    <div class="d-flex align-items-center">
      <div class="card-icon d-flex align-items-center justify-content-center">
        <i class="bi {{ $icon }}"></i>
      </div>
      <div class="ps-3">
        @if ($href)
          <a href="{{ $href }}" class="text-decoration-none"><h6>{{ $value }}</h6></a>
        @else
          <h6>{{ $value }}</h6>
        @endif
        @if ($sub)
          <span class="small text-muted">{{ $sub }}</span>
        @endif
      </div>
    </div>
  </div>
</div>
