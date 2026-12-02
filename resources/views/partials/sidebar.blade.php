<!-- ======= Sidebar ======= -->
<aside id="sidebar" class="sidebar">

  <ul class="sidebar-nav" id="sidebar-nav">
    @foreach (config('menu.items') as $item)
      @continue(! auth()->user()->hasRole(...$item['roles']))
      @continue(! Route::has($item['route']))

      @php
        $pendingIzin = 0;
        if ($item['route'] === 'admin.leave-requests.index' || $item['route'] === 'guru.leave-requests.index') {
          $user = auth()->user();
          if ($user->hasRole('admin')) {
            $pendingIzin = \App\Models\LeaveRequest::where('status', 'pending')->count();
          } elseif ($user->hasRole('guru')) {
            $wali = $user->teacher ? $user->teacher->homeroomClasses()->first() : null;
            if ($wali) {
              $pendingIzin = \App\Models\LeaveRequest::whereHas('student', function ($q) use ($wali) {
                $q->where('class_id', $wali->id);
              })->where('status', 'pending')->count();
            }
          }
        }
        $isActive = request()->routeIs($item['route']);
        $hasChildren = ! empty($item['children']);
      @endphp

      <li class="nav-item">
        <a class="nav-link {{ $isActive ? '' : 'collapsed' }}" href="{{ route($item['route']) }}">
          <i class="bi {{ $item['icon'] }}"></i>
          <span>{{ $item['label'] }}</span>
          @if ($pendingIzin > 0)
            <span class="badge bg-danger rounded-pill ms-auto">{{ $pendingIzin }}</span>
          @endif
        </a>
        @if ($hasChildren)
          <ul class="list-unstyled ms-4 mb-2">
            @foreach ($item['children'] as $child)
              @continue(! auth()->user()->hasRole(...$child['roles']))
              @continue(! Route::has($child['route']))
              <li>
                <a class="nav-link py-1 {{ request()->routeIs($child['route']) ? '' : 'collapsed' }}" href="{{ route($child['route']) }}">
                  <i class="bi {{ $child['icon'] }}"></i>
                  <span>{{ $child['label'] }}</span>
                </a>
              </li>
            @endforeach
          </ul>
        @endif
      </li>
    @endforeach
  </ul>

</aside><!-- End Sidebar-->
