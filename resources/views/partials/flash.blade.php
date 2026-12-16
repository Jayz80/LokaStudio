@if (session('status') || session('error'))
    <div class="wrap flashes" data-flashes>
        @if (session('status'))
            <div class="flash flash-ok" role="status"><x-ico name="check"/><span>{{ session('status') }}</span><button type="button" data-dismiss aria-label="Tutup pesan"><x-ico name="close"/></button></div>
        @endif
        @if (session('error'))
            <div class="flash flash-err" role="alert"><x-ico name="alert"/><span>{{ session('error') }}</span><button type="button" data-dismiss aria-label="Tutup pesan"><x-ico name="close"/></button></div>
        @endif
    </div>
@endif
