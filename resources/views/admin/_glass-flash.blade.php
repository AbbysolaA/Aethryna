{{-- Flash and validation messages, as glass cards, for screens on the stage. --}}
@if (session('success') || session('status'))
    <div class="gl-card gl-flash gl-reveal" role="status" style="border-left:4px solid var(--gl-green)">
        <i class="fas fa-circle-check" style="color:var(--gl-green)" aria-hidden="true"></i>
        {{ session('success') ?? session('status') }}
    </div>
@endif
@if (session('error'))
    <div class="gl-card gl-flash gl-reveal" role="alert" style="border-left:4px solid var(--gl-red)">
        <i class="fas fa-triangle-exclamation" style="color:var(--gl-red)" aria-hidden="true"></i>
        {{ session('error') }}
    </div>
@endif
@if ($errors->any())
    <div class="gl-card gl-flash gl-reveal" role="alert" style="border-left:4px solid var(--gl-red)">
        @foreach ($errors->all() as $message)
            <div>{{ $message }}</div>
        @endforeach
    </div>
@endif
