{{-- The Hallway "H" in the browser tab and on phone home screens. The ?v= makes browsers
     fetch it again after a change, since they keep tab icons for a long time. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon.png') }}?v=2">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=2">
{{-- Lets students add Hallway to their phone's home screen, where it opens like an app. --}}
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="#4F46E5">
