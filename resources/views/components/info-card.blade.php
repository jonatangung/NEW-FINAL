@props(['label', 'value', 'icon' => 'bi-card-list', 'variant' => 'sales', 'sub' => null, 'href' => null])

<?php $valueClass = is_string($value) && strlen($value) > 12 ? 'info-value-long' : ''; ?>

<div class="card info-card {{ $variant }}-card">
  <div class="card-body">
    <h5 class="card-title">{{ $label }}</h5>
    <div class="d-flex align-items-center">
      <div class="card-icon d-flex align-items-center justify-content-center">
        <i class="bi {{ $icon }}"></i>
      </div>
      <div class="ps-3">
        <?php if ($href): ?>
          <a href="{{ $href }}" class="text-decoration-none"><h6 class="{{ $valueClass }}">{{ $value }}</h6></a>
        <?php else: ?>
          <h6 class="{{ $valueClass }}">{{ $value }}</h6>
        <?php endif; ?>
        <?php if ($sub): ?>
          <span class="small text-muted">{{ $sub }}</span>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
