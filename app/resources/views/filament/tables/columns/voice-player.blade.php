{{-- the admin hears every audio, whatever its status; preload="none" so a page of 25 rows doesn't download 25 files --}}
<div style="padding: 0.25rem 0.75rem;">
    <audio
        controls
        preload="none"
        controlslist="nodownload noplaybackrate"
        src="{{ route('admin.voices.file', $getRecord()) }}"
        style="display: block; height: 2.25rem; width: 15rem; min-width: 15rem;"
    ></audio>
</div>
