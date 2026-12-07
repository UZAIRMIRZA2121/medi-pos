<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>MediPos POS — Medical Store Management</title>
<link rel="manifest" href="{{ asset('manifest.json') }}">
<meta name="theme-color" content="#ffffff">
<link rel="stylesheet" href="{{ asset('assets/vendor/fonts/dm-sans-mono.css') }}"/>
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
<link href="{{ asset('assets/vendor/tom-select/tom-select.css') }}" rel="stylesheet">
<script>
    if (localStorage.getItem('sidebar-collapsed') === 'true') {
        document.documentElement.classList.add('sidebar-collapsed-html'); // To style body if needed early
    }
</script>
</head>
<body class="{{ request()->routeIs('pos.index') ? 'pos-fullscreen' : '' }}">
<script>
    if (localStorage.getItem('sidebar-collapsed') === 'true') {
        document.body.classList.add('sidebar-collapsed');
    }
</script>

    @include('partials.sidebar')
    
    <!-- OVERLAY -->
    <div class="overlay" id="overlay"></div>
    
    <!-- MAIN -->
    <div class="main-wrapper" style="position: relative;">
        @include('partials.topbar')
        
        @yield('content')
        {{ $slot ?? '' }}
        
        <!-- Global Page Loader HTML -->
        <div id="globalPageLoader" class="global-page-loader hidden">
            <div class="spinner"></div>
        </div>
    </div>
    
    @include('partials.modals')

    @if (!empty($licenseWatermark))
        <div class="license-watermark" style="position:fixed; right:8px; bottom:4px; font-size:10px; color:#9ca3af; opacity:.7; z-index:1; pointer-events:none;">Licensed: {{ $licenseWatermark }}</div>
    @endif
    
<div class="toast-container" id="toastContainer"></div>

@php
    $printSetting = null;
    $businessSetting = null;
    if (Auth::check()) {
        $printSetting = \App\Models\PrintSetting::first();
        $businessSetting = Auth::user()->businessSetting;
    }
@endphp
<script>
    window.printSettings = {
        name: @json($printSetting->name ?? 'MediPos Pharmacy'),
        desc: @json($printSetting->desc ?? "Shop #12, Main Market"),
        address: @json($printSetting->address ?? "Faisalabad, Punjab, Pakistan\nPh: 041-1234567"),
        heading: @json($printSetting->heading ?? 'INVOICE'),
        footer: @json($printSetting->footer ?? "*** Thank You! ***\nGet well soon. Visit again."),
        logo: @json($printSetting->logo ?? null),
        qr_code: @json($businessSetting->payment_qr_code ?? null),
        dosage_card_lang: @json($printSetting->dosage_card_lang ?? 'urdu'),
        license_code: @json($licenseWatermark ?? null)
    };

    window.businessSettings = {
        purchase_discount: @json($businessSetting->purchase_discount ?? 0)
    };

    document.addEventListener('DOMContentLoaded', function() {
        const desktopCollapseBtn = document.getElementById('desktopSidebarCollapseBtn');
        if (desktopCollapseBtn) {
            desktopCollapseBtn.addEventListener('click', function() {
                document.body.classList.toggle('sidebar-collapsed');
                if (document.body.classList.contains('sidebar-collapsed')) {
                    localStorage.setItem('sidebar-collapsed', 'true');
                } else {
                    localStorage.setItem('sidebar-collapsed', 'false');
                }
            });
        }
    });
</script>

<!-- WhatsApp Floating Button -->
@if(!request()->routeIs('pos.index'))
<a href="https://wa.me/923086452242?text={{ urlencode('Hello MediPOS Support Team, I need some help.') }}" 
   target="_blank" 
   class="whatsapp-float-btn" 
   aria-label="Chat with us on WhatsApp">
    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" viewBox="0 0 16 16">
        <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.005-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
    </svg>
</a>
@endif

<style>
.whatsapp-float-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background-color: #25d366;
    color: white;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4);
    z-index: 9999;
    text-decoration: none;
    transition: all 0.3s ease;
    opacity: 0.5;
    animation: pulse-whatsapp 2.5s infinite;
}
.whatsapp-float-btn:hover {
    background-color: #128c7e;
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 6px 20px rgba(37, 211, 102, 0.6);
    opacity: 1;
    animation: none;
}
@keyframes pulse-whatsapp {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}
/* If it's on pos screen (which is fullscreen), you might want to adjust or hide it */
body.pos-fullscreen .whatsapp-float-btn {
    bottom: 20px;
    right: 20px;
    width: 50px;
    height: 50px;
}
body.pos-fullscreen .whatsapp-float-btn svg {
    width: 24px;
    height: 24px;
}

/* Global Page Loader */
.global-page-loader {
    position: absolute;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(255, 255, 255, 0.5);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 100000;
    display: flex;
    justify-content: center;
    align-items: center;
    transition: opacity 0.3s ease;
}
.global-page-loader.hidden {
    display: none;
    opacity: 0;
}
.global-page-loader .spinner {
    width: 50px;
    height: 50px;
    border: 5px solid rgba(0, 0, 0, 0.1);
    border-top-color: var(--primary, #3B82F6);
    border-radius: 50%;
    animation: spin 1s linear infinite;
}
[data-theme="dark"] .global-page-loader {
    background: rgba(0, 0, 0, 0.5);
}
[data-theme="dark"] .global-page-loader .spinner {
    border: 5px solid rgba(255, 255, 255, 0.1);
    border-top-color: var(--primary, #3B82F6);
}
@keyframes spin {
    to { transform: rotate(360deg); }
}
</style>

<script src="{{ asset('assets/vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('assets/vendor/tom-select/tom-select.complete.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/jsbarcode/JsBarcode.all.min.js') }}"></script>
    <!-- Core JS -->
    <script src="{{ asset('assets/js/script.js') }}?v={{ time() }}"></script>
    @stack('scripts')
    <script>
        // Global Loader Logic
        document.addEventListener('DOMContentLoaded', function() {
            const loader = document.getElementById('globalPageLoader');
            
            // Show loader when navigating away
            window.addEventListener('beforeunload', function() {
                if (loader) loader.classList.remove('hidden');
            });

            // Fast triggering on link clicks
            document.body.addEventListener('click', function(e) {
                const link = e.target.closest('a');
                if (link) {
                    const href = link.getAttribute('href');
                    const target = link.getAttribute('target');
                    
                    // Ignore empty links, hash links, js links, new tabs, and download links
                    if (href && !href.startsWith('#') && !href.startsWith('javascript:') && target !== '_blank' && !link.hasAttribute('download')) {
                        if (loader) loader.classList.remove('hidden');
                    }
                }
            });

            // Fast triggering on form submissions
            document.body.addEventListener('submit', function(e) {
                const target = e.target.getAttribute('target');
                if (target !== '_blank') {
                    if (loader) loader.classList.remove('hidden');
                }
            });
        });
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('/sw.js').then(function(registration) {
                    console.log('ServiceWorker registration successful');
                }, function(err) {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
    </script>
</body>
</html>
