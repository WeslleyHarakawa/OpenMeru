<!DOCTYPE html>
<html lang="{{ \App\Support\Locales::tag(app()->getLocale()) }}" data-theme="light">
<head>
  @include('partials.head')
  <meta name="theme-color" content="#f3f5f8">
  <title>{{ \App\Support\Brand::name() }}</title>
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" integrity="sha384-ecIckRi4QlKYya/FQUbBUjS4qp65jF/J87Guw5uzTbO1C1Jfa/6kYmd6dXUF6D7i" crossorigin="anonymous" rel="stylesheet">
</head>
<body data-page="inbox" @if (request()->query('window') === 'compose') data-window="compose" @endif data-email="{{ $user->email }}" data-name="{{ $user->name }}" data-admin="{{ $user->is_admin ? 1 : 0 }}" data-oryksa="{{ config('ai.oryksa_signup') }}">
  @includeIf('server-bar')
  @include('partials.impersonating')
  @include('partials.mailbox-bar', ['user' => $user])
  <div class="shell">
    @include('partials.sidebar', ['user' => $user, 'withFolders' => true])
    <header class="topbar">
      <button class="icon-btn menu-btn" type="button" data-action="menu" data-i18n-aria="menu" aria-label="{{ __('menu') }}"><i class="bi bi-list"></i></button>
      <label class="search">
        <i class="bi bi-search"></i>
        <input id="search" type="search" data-i18n-ph="search" placeholder="{{ __('search') }}">
      </label>
      <div class="greeting" id="greeting"></div>
      @include('partials.top-actions', ['user' => $user])
    </header>
    <section class="list">
      <div class="list-tools">
        <button class="tool-btn" type="button" data-action="refresh" data-i18n-aria="refresh" aria-label="{{ __('refresh') }}"><i class="bi bi-arrow-clockwise"></i></button>
        <strong class="list-title" id="listTitle">{{ __('inbox') }}</strong>
        <span class="range" id="range"></span>
      </div>
      <div class="rows" id="rows"></div>
    </section>
    <section class="reader" id="reader"></section>
    <section class="compose-screen" id="composeScreen">
      <form class="compose-form" id="composeForm">
        <div class="compose-head">
          <h2 id="composeHeading">{{ __('newMessage') }}</h2>
          <span class="compose-head-actions">
            <button class="icon-btn" type="button" data-action="minimize-compose" data-i18n-aria="minimize" aria-label="{{ __('minimize') }}"><i class="bi bi-dash-lg"></i></button>
            <button class="icon-btn" type="button" data-action="discard" data-i18n-aria="close" aria-label="{{ __('close') }}"><i class="bi bi-x-lg"></i></button>
          </span>
        </div>
        <label class="compose-line"><span data-i18n="from">{{ __('from') }}</span><input id="composeFrom" type="email" readonly value="{{ $user->email }}"></label>
        <label class="compose-line compose-to"><span data-i18n="to">{{ __('to') }}</span><input id="composeTo" type="text" autocomplete="off" data-i18n-ph="to" placeholder="{{ __('to') }}"><span class="cc-toggles"><button type="button" class="cc-toggle" data-action="show-cc" data-i18n="cc">Cc</button><button type="button" class="cc-toggle" data-action="show-bcc" data-i18n="bcc">{{ __('bcc') }}</button></span></label>
        <label class="compose-line" id="ccLine" hidden><span data-i18n="cc">{{ __('cc') }}</span><input id="composeCc" type="text" autocomplete="off" data-i18n-ph="cc" placeholder="{{ __('cc') }}"></label>
        <label class="compose-line" id="bccLine" hidden><span data-i18n="bcc">{{ __('bcc') }}</span><input id="composeBcc" type="text" autocomplete="off" data-i18n-ph="bcc" placeholder="{{ __('bcc') }}"></label>
        <label class="compose-line"><span data-i18n="subject">{{ __('subject') }}</span><input id="composeSubject" type="text" data-i18n-ph="subject" placeholder="{{ __('subject') }}"></label>
        <textarea id="composeBody" data-i18n-ph="message" placeholder="{{ __('message') }}"></textarea>
        <div class="compose-editor" id="composeEditor" hidden></div>
        <div class="compose-files" id="composeFiles"></div>
        <div class="ai-bar" id="aiBar" hidden>
          <input id="aiInstruction" type="text" autocomplete="off" data-i18n-ph="aiInstructionPh" placeholder="{{ __('aiInstructionPh') }}">
          <button type="button" class="ai-btn" data-action="ai" data-task="write"><i class="bi bi-stars"></i> <span data-i18n="aiWrite">{{ __('aiWrite') }}</span></button>
          <button type="button" class="ai-btn" data-action="ai" data-task="reply" id="aiReplyBtn" hidden><i class="bi bi-reply"></i> <span data-i18n="aiReply">{{ __('aiReply') }}</span></button>
          <button type="button" class="ai-btn" data-action="ai" data-task="forward" id="aiForwardBtn" hidden><i class="bi bi-forward"></i> <span data-i18n="aiForward">{{ __('aiForward') }}</span></button>
          <button type="button" class="ai-btn" data-action="ai" data-task="improve"><i class="bi bi-magic"></i> <span data-i18n="aiImprove">{{ __('aiImprove') }}</span></button>
          <span class="ai-translate"><select id="aiLang" aria-label="{{ __('aiTranslate') }}"></select><button type="button" class="ai-btn" data-action="ai" data-task="translate"><i class="bi bi-translate"></i> <span data-i18n="aiTranslate">{{ __('aiTranslate') }}</span></button></span>
          <span class="ai-status" id="aiStatus" hidden></span>
          <span class="ai-brand" id="aiBrand" hidden><span class="oryksa-mark light" role="img" aria-label="Oryksa"></span> <span data-i18n="aiWithOryksa">{{ __('aiWithOryksa') }}</span></span>
        </div>
        <p id="composeError" class="form-error" role="alert"></p>
        <div class="compose-actions">
          <button class="btn-go" id="sendBtn" type="submit" style="width:auto;height:44px;padding:0 18px"><span data-i18n="send">{{ __('send') }}</span> <i class="bi bi-send"></i></button>
          <label class="btn-quiet" style="cursor:pointer;display:inline-flex;align-items:center;gap:6px"><i class="bi bi-paperclip"></i> <span data-i18n="attach">{{ __('attach') }}</span><input id="composeAttach" type="file" multiple hidden></label>
          <span class="sched-wrap">
            <button class="btn-quiet" type="button" data-action="send-later"><i class="bi bi-clock"></i> <span data-i18n="sendLater">{{ __('sendLater') }}</span></button>
            <span class="sched-pop" id="schedPop" hidden>
              <label data-i18n="sendLaterPick">{{ __('sendLaterPick') }}</label>
              <input type="datetime-local" id="schedAt">
              <span class="sched-actions"><button class="btn-go" type="button" data-action="schedule-confirm" style="width:auto;height:38px;padding:0 14px"><i class="bi bi-clock"></i> <span data-i18n="scheduleConfirm">{{ __('scheduleConfirm') }}</span></button><button class="btn-quiet" type="button" data-action="schedule-cancel" data-i18n="close">{{ __('close') }}</button></span>
              <span class="sched-hint" data-i18n="sendLaterHint">{{ __('sendLaterHint') }}</span>
            </span>
          </span>
          <button class="btn-quiet" type="button" data-action="save-draft" data-i18n="saveDraft">{{ __('saveDraft') }}</button>
          <button class="btn-quiet" type="button" data-action="discard" data-i18n="discard">{{ __('discard') }}</button>
        </div>
      </form>
    </section>
    <div class="ai-pitch" id="aiPitch" hidden role="dialog" aria-modal="true" aria-labelledby="aiPitchTitle">
      <div class="ai-pitch-card">
        <button type="button" class="ai-pitch-close" data-action="ai-pitch-close" aria-label="{{ __('close') }}"><i class="bi bi-x-lg"></i></button>
        <div class="ai-pitch-logo"><span class="oryksa-mark light" role="img" aria-label="Oryksa"></span></div>
        <h3 id="aiPitchTitle" data-i18n="aiPitchTitle">{{ __('aiPitchTitle') }}</h3>
        <p data-i18n="aiPitchText">{{ __('aiPitchText') }}</p>
        <p class="ai-pitch-free" data-i18n="aiPitchFree">{{ __('aiPitchFree') }}</p>
        <p class="ai-pitch-ask" id="aiPitchAsk" data-i18n="aiPitchAsk" hidden>{{ __('aiPitchAsk') }}</p>
        <div class="ai-pitch-actions">
          <a class="btn-go ai-pitch-admin" id="aiPitchAdmin" href="{{ url('/admin/settings') }}#ai" hidden><i class="bi bi-gear"></i> <span data-i18n="aiPitchEnable">{{ __('aiPitchEnable') }}</span></a>
          <a class="btn-quiet" href="{{ config('ai.oryksa_signup') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> <span data-i18n="aiPitchMore">{{ __('aiPitchMore') }}</span></a>
          <button type="button" class="btn-quiet" data-action="ai-pitch-close" data-i18n="close">{{ __('close') }}</button>
        </div>
      </div>
    </div>
    @include('partials.footer')
    <div class="backdrop" id="backdrop"></div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js" integrity="sha384-utBUCeG4SYaCm4m7GQZYr8Hy8Fpy3V4KGjBZaf4WTKOcwhCYpt/0PfeEe3HNlwx8" crossorigin="anonymous"></script>
  <script src="{{ asset('assets/js/mail.js') }}?v={{ filemtime(public_path('assets/js/mail.js')) }}"></script>
</body>
</html>
