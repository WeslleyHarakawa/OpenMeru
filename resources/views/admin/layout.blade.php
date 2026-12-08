<!DOCTYPE html>
<html lang="{{ \App\Support\Locales::tag(app()->getLocale()) }}" data-theme="light">
<head>
  @include('partials.head')
  <title>@yield('title') · Admin · {{ \App\Support\Brand::name() }}</title>
  <style>
    body { background: var(--bg); color: var(--ink); min-height: 100vh; display:flex; flex-direction:column; }
    .admin-top { display:flex; align-items:center; gap:16px; padding:14px 24px; background:var(--surface); border-bottom:1px solid var(--line); flex-wrap:wrap; }
    .admin-top .brand-mini { display:flex; align-items:center; gap:10px; font-weight:700; font-size:18px; color:var(--ink); text-decoration:none; }
    .admin-top .brand-mini .brand-text { display:flex; flex-direction:column; line-height:1.1; }
    .admin-top .brand-mini .logo-mark { width:44px; height:44px; flex:0 0 44px; border-radius:10px; object-fit:contain; }
    .admin-top .brand-mini .ver { font-weight:500; font-size:11px; color:var(--muted); letter-spacing:.02em; margin-top:3px; }
    .admin-top nav { display:flex; gap:6px; flex-wrap:wrap; }
    .admin-top nav a { padding:8px 14px; border-radius:10px; color:var(--muted); text-decoration:none; font-weight:500; }
    .admin-top nav a.active, .admin-top nav a:hover { background:var(--brand-soft); color:var(--brand); }
    .admin-top .spacer { flex:1; }
    .admin-main { max-width:1100px; width:100%; margin:0 auto; padding:28px 16px 40px; flex:1; }
    .app-footer { max-width:1100px; width:100%; margin:0 auto; display:grid; grid-template-columns:1fr auto 1fr; align-items:center; gap:8px 18px; padding:18px 16px 28px; color:var(--muted); font-size:13px; }
    .app-footer .foot-center { text-align:center; }
    .app-footer .foot-right { display:flex; gap:18px; justify-content:flex-end; }
    @media (max-width:760px) { .app-footer { grid-template-columns:1fr; text-align:center; } .app-footer .foot-right { justify-content:center; } }
    .app-footer a { color:var(--muted); text-decoration:underline; text-underline-offset:3px; }
    .app-footer a:hover { color:var(--ink); }
    .panel { background:var(--surface); border:1px solid var(--line); border-radius:var(--radius); box-shadow:var(--shadow); padding:22px; margin-bottom:22px; }
    .panel h2 { font-size:18px; font-weight:600; margin:0 0 16px; }
    .panel .hint { color:var(--muted); font-size:13px; }
    .form-control, .form-select { background-color:var(--surface); color:var(--ink); border-color:var(--line); border-radius:10px; }
    /* Keep Bootstrap's chevron on selects, visible in both themes. */
    .form-select { background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e"); background-repeat:no-repeat; background-position:right .75rem center; background-size:16px 12px; padding-right:2.25rem; appearance:none; }
    .form-label { font-size:13px; color:var(--muted); font-weight:500; }
    .btn-primary { background:var(--brand); border-color:var(--brand); border-radius:10px; }
    .btn-primary:hover { background:var(--brand-dark); border-color:var(--brand-dark); }
    .table { --bs-table-bg: transparent; color:var(--ink); }
    .table td, .table th { border-color:var(--line); vertical-align:middle; }
    .pill { display:inline-block; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:600; }
    .pill.on { background:#dcfce7; color:#166534; } .pill.off { background:#fee2e2; color:#991b1b; } .pill.admin { background:var(--brand-soft); color:var(--brand); }
    code.copy { background:var(--bg); padding:3px 8px; border-radius:6px; word-break:break-all; }
    .domain-addon { background:var(--bg); color:var(--muted); border-color:var(--line); }
    .settings-layout { display:grid; grid-template-columns:230px 1fr; gap:22px; align-items:start; }
    .settings-nav { position:sticky; top:16px; display:flex; flex-direction:column; gap:4px; background:var(--surface); border:1px solid var(--line); border-radius:var(--radius); padding:10px; }
    .settings-nav a { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:10px; color:var(--muted); text-decoration:none; font-weight:500; }
    .settings-nav a.active, .settings-nav a:hover { background:var(--brand-soft); color:var(--brand); }
    .settings-panes .panel[hidden] { display:none; }
    .settings-panes .logo-mark { width:44px; height:44px; border-radius:12px; object-fit:contain; }
    .file-pick { display:flex; align-items:center; gap:10px; cursor:pointer; margin:0; }
    .color-pick { display:flex; align-items:center; gap:8px; margin:0; cursor:pointer; }
    .color-pick input[type=color] { width:42px; height:36px; border:1px solid var(--line); border-radius:10px; padding:2px; background:var(--surface); cursor:pointer; }
    .asset-thumb { width:44px; height:44px; object-fit:contain; border-radius:10px; border:1px solid var(--line); background:var(--bg); }
    .asset-thumb.background { width:72px; object-fit:cover; }
    .asset-thumb.favicon { width:32px; height:32px; }
    .file-pick .btn { border-radius:10px; }
    @media (max-width: 820px) { .settings-layout { grid-template-columns:1fr; } .settings-nav { position:static; flex-direction:row; flex-wrap:wrap; } }
  </style>
</head>
<body data-page="admin">
  @include('partials.demo-bar')
  <header class="admin-top">
    <a class="brand-mini" href="{{ url('/admin') }}">
      @if (\App\Support\Brand::isCustom())
        {{-- A branded install shows only its own identity, here too. --}}
        @include('partials.logo', ['class' => 'sm'])
        <span class="brand-text"><span>{{ \App\Support\Brand::name() }} Admin</span></span>
      @else
        @include('partials.logo', ['class' => 'sm', 'product' => true])
        <span class="brand-text"><span>OpenMeru Admin</span><span class="ver" title="OpenMeru Mail {{ \App\Support\Version::current() }}">v{{ \App\Support\Version::current() }}</span></span>
      @endif
    </a>
    <nav>
      <a href="{{ route('admin.accounts') }}" class="{{ request()->routeIs('admin.accounts') ? 'active' : '' }}"><i class="bi bi-people"></i> {{ __('admin.accounts') }}</a>
      <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings') ? 'active' : '' }}"><i class="bi bi-gear"></i> {{ __('admin.smtp') }}</a>
      <a href="{{ route('login') }}"><i class="bi bi-envelope"></i> {{ __('admin.myMailbox') }}</a>
    </nav>
    <span class="spacer"></span>
    <span class="hint" style="color:var(--muted)">{{ auth()->user()->email }}</span>
    @include('partials.lang-menu')
    <button class="icon-btn" type="button" data-action="theme" aria-label="{{ __('admin.theme') }}"><i class="bi bi-moon"></i></button>
    <form method="POST" action="{{ url('/logout') }}">@csrf<input type="hidden" name="next" value="/admin"><button class="btn btn-sm btn-outline-secondary" type="submit">{{ __('signOut') }}</button></form>
  </header>
  <main class="admin-main">
    @if (session('status'))
      <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if (session('error'))
      <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @unless (auth()->user()->is_demo)
      @include('admin.update-banner')
    @endunless
    @yield('content')
  </main>
  @include('partials.footer')
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script src="{{ asset('assets/js/mail.js') }}?v={{ filemtime(public_path('assets/js/mail.js')) }}"></script>
  <script>
    (function () {
      document.querySelectorAll("[data-reveal]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          var input = document.getElementById(btn.getAttribute("data-reveal"));
          var show = input.type === "password";
          input.type = show ? "text" : "password";
          btn.querySelector("i").className = show ? "bi bi-eye-slash" : "bi bi-eye";
        });
      });
    })();
  </script>
</body>
</html>
