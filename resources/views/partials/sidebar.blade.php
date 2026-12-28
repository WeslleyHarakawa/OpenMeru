<aside class="sidebar">
  <a class="side-brand" href="{{ route('login') }}">
    @include('partials.logo', ['class' => 'sm'])
    <span><strong>{{ \App\Support\Brand::wordmark() }}</strong>@if (\App\Support\Brand::product())<span>{{ \App\Support\Brand::product() }}</span>@endif</span>
  </a>
  <div class="side-account" title="{{ $user->email }}"><i class="bi bi-person-circle"></i> {{ $user->email }}</div>
  @if ($withFolders)
    <button class="compose" type="button" data-action="compose"><i class="bi bi-pencil-square"></i> <span data-i18n="compose">{{ __('compose') }}</span></button>
    <div class="nav-scroll" id="nav"></div>
  @else
    <button class="compose" type="button" data-action="compose-window" data-src="{{ route('login', ['window' => 'compose']) }}"><i class="bi bi-pencil-square"></i> <span data-i18n="compose">{{ __('compose') }}</span></button>
    <a class="compose" href="{{ route('login') }}" style="text-decoration:none"><i class="bi bi-arrow-left"></i> <span data-i18n="backToInbox">{{ __('backToInbox') }}</span></a>
    {{-- The settings sections, as the folders are on the mail screen (phones keep the tabs in the card). --}}
    <div class="nav-scroll">
      @foreach (['profile' => ['person', 'profile'], 'password' => ['key', 'password'], 'forwarding' => ['forward', 'forwarding'], 'notify' => ['bell', 'notifications'], 'security' => ['shield-lock', 'security'], 'ai' => ['stars', 'aiTab'], 'delete' => ['trash', 'deleteAccount']] as $tab => [$icon, $label])
        <a class="nav-item side-tab" href="#{{ $tab }}" data-tab="{{ $tab }}" style="text-decoration:none"><i class="bi bi-{{ $icon }}"></i><span data-i18n="{{ $label }}">{{ __($label) }}</span></a>
      @endforeach
    </div>
  @endif
  <div class="side-bottom">
    <a class="nav-item" href="{{ url('/settings') }}#profile"><i class="bi bi-gear"></i><span data-i18n="settings">{{ __('settings') }}</span></a>
    <form method="POST" action="{{ url('/logout') }}">
      @csrf
      <button class="nav-item" type="submit"><i class="bi bi-box-arrow-right"></i><span data-i18n="signOut">{{ __('signOut') }}</span></button>
    </form>
  </div>
</aside>
