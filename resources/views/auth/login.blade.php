@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<section class="section register min-vh-100 d-flex flex-column align-items-center justify-content-center py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-4 col-md-6 d-flex flex-column align-items-center justify-content-center">

        <div class="d-flex justify-content-center py-4">
          <a href="{{ url('/') }}" class="logo d-flex align-items-center w-auto">
            <span class="brand-logo"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="d-none d-lg-block ms-2">{{ config('app.name') }}</span>
          </a>
        </div><!-- End Logo -->

        <div class="card mb-3">

          <div class="card-body">

            <div class="pt-4 pb-2">
              <h5 class="card-title text-center pb-0 fs-4">Masuk ke Akun Anda</h5>
              <p class="text-center small">Masukkan username &amp; password untuk login</p>
            </div>

            @if (session('status'))
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>
            @endif

            <form class="row g-3" method="POST" action="{{ route('login') }}">
              @csrf

              <div class="col-12">
                <label for="username" class="form-label">Username</label>
                <div class="input-group has-validation">
                  <span class="input-group-text" id="inputGroupPrepend">@</span>
                  <input type="text" name="username" value="{{ old('username') }}" class="form-control @error('username') is-invalid @enderror" id="username" required autofocus autocomplete="username">
                  <div class="invalid-feedback">{{ $errors->first('username') ?: 'Username wajib diisi.' }}</div>
                </div>
              </div>

              <div class="col-12">
                <label for="password" class="form-label">Password</label>
                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" id="password" required autocomplete="current-password">
                <div class="invalid-feedback">{{ $errors->first('password') ?: 'Password wajib diisi.' }}</div>
              </div>

              <div class="col-12">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="remember" value="1" id="rememberMe" {{ old('remember') ? 'checked' : '' }}>
                  <label class="form-check-label" for="rememberMe">Ingat saya</label>
                </div>
              </div>

              <div class="col-12">
                <button class="btn btn-primary w-100" type="submit">Login</button>
              </div>
            </form>

          </div>
        </div>

        <div class="credits">
          Designed by <a href="https://bootstrapmade.com/">BootstrapMade</a>
        </div>

      </div>
    </div>
  </div>

</section>
@endsection
