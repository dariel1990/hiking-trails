{{-- "Photos with Santa" button, switched on in Settings → Events.
     In the apps it opens the SmugMug gallery, or pops up a playful "still processing" message while no URL is set.
     On the website, with "app only" on, it pops up a "get the app" message with store buttons instead, and the
     gallery URL is never written into the page. --}}
@if(setting('santa_button_enabled'))
    @php
        $platform = visitor_mobile_platform();
        $appStoreUrl = config('services.ios_app.app_store_url');
        $playStoreUrl = config('services.android_app.play_store_url');
        $showAppStore = $appStoreUrl && $platform !== 'android';
        $showPlayStore = $playStoreUrl && $platform !== 'ios';
        $santaNeedsApp = setting('santa_gallery_app_only') && ! visitor_in_native_app() && ($showAppStore || $showPlayStore);
        $santaGalleryUrl = $santaNeedsApp ? null : setting('santa_gallery_url');
        $santaButtonIcon = trim((string) setting('santa_button_icon')) ?: '🎅';
        $santaButtonClass = 'group relative inline-flex w-full max-w-sm flex-col items-center justify-center gap-2 overflow-hidden rounded-2xl border-2 border-dashed border-accent-500 bg-sand-100 px-8 py-4 text-lg font-bold text-forest-900 shadow-2xl shadow-black/30 ring-4 ring-sand-100/30 transition-all duration-300 hover:scale-105 hover:bg-white hover:ring-sand-100/50 focus:outline-none focus:ring-white sm:w-auto';
    @endphp
    <div class="mt-8 flex justify-center px-4" x-data="{ popup: false }" @keydown.escape.window="popup = false">
        @if($santaGalleryUrl)
            <a href="{{ $santaGalleryUrl }}" target="_blank" rel="noopener noreferrer" class="{{ $santaButtonClass }}">
                @include('partials.santa-button-content')
            </a>
        @else
            <button type="button" @click="popup = true" class="{{ $santaButtonClass }}">
                @include('partials.santa-button-content')
            </button>

            {{-- Teleported to <body>: on iOS (WebKit) a fixed overlay inside the hero is
                 clipped to the hero's box while a Mapbox canvas is in it. --}}
            <template x-teleport="body">
            <div x-show="popup" x-cloak
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click.self="popup = false"
                 class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 p-6 backdrop-blur-sm"
                 role="dialog" aria-modal="true" aria-labelledby="santa-popup-title">
                <div x-show="popup"
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 scale-90"
                     x-transition:enter-end="opacity-100 scale-100"
                     class="relative w-full max-w-sm rounded-3xl border-2 border-dashed border-accent-500 bg-sand-100 p-6 text-center shadow-2xl">
                    <button type="button" @click="popup = false"
                            class="absolute -right-3 -top-3 flex h-10 w-10 items-center justify-center rounded-full bg-forest-900 text-white shadow-lg ring-2 ring-white transition hover:bg-forest-700"
                            aria-label="Close">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                    <span class="santa-wiggle mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-white text-5xl leading-none shadow-md ring-2 ring-accent-500/40" aria-hidden="true">{{ $santaButtonIcon }}</span>

                    @if($santaNeedsApp)
                        <p id="santa-popup-title" class="mt-4 text-xl font-bold text-forest-900">📱 Get the app to see them!</p>
                        <p class="mt-2 text-base leading-relaxed text-forest-800">{{ setting('santa_gallery_app_message') }}</p>
                        <div class="mt-5 flex flex-col items-center justify-center gap-3">
                            @if($showAppStore)
                                <a href="{{ $appStoreUrl }}" target="_blank" rel="noopener"
                                   aria-label="Download the Xplore Smithers app on the App Store"
                                   class="inline-flex w-full max-w-[15rem] items-center justify-center gap-3 rounded-xl bg-black px-4 py-2.5 shadow-lg transition hover:bg-gray-900">
                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="#fff" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M17.564 12.75c-.024-2.51 2.05-3.717 2.143-3.775-1.166-1.706-2.98-1.94-3.624-1.966-1.544-.156-3.013.91-3.797.91-.782 0-1.99-.887-3.272-.863-1.684.025-3.235.978-4.1 2.484-1.747 3.03-.447 7.52 1.254 9.98.83 1.204 1.82 2.558 3.122 2.51 1.253-.05 1.726-.81 3.24-.81 1.514 0 1.94.81 3.266.785 1.348-.024 2.203-1.228 3.03-2.437.955-1.398 1.348-2.75 1.372-2.82-.03-.013-2.633-1.01-2.66-4.01zM15.09 5.39c.69-.836 1.157-2 1.03-3.157-.995.04-2.2.662-2.914 1.497-.64.74-1.2 1.923-1.05 3.057 1.11.086 2.243-.564 2.934-1.397z"/>
                                    </svg>
                                    <span class="flex flex-col items-start leading-tight">
                                        <span class="text-[10px] uppercase tracking-wider text-gray-300">Download on the</span>
                                        <span class="text-base font-semibold text-white">App Store</span>
                                    </span>
                                </a>
                            @endif
                            @if($showPlayStore)
                                <a href="{{ $playStoreUrl }}" target="_blank" rel="noopener"
                                   aria-label="Get the Xplore Smithers app on Google Play"
                                   class="inline-flex w-full max-w-[15rem] items-center justify-center gap-3 rounded-xl bg-black px-4 py-2.5 shadow-lg transition hover:bg-gray-900">
                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M3.609 1.814L13.792 12 3.61 22.186a.996.996 0 0 1-.61-.92V2.734a1 1 0 0 1 .609-.92z" fill="#34A853"/>
                                        <path d="M16.81 15.013L6.05 21.21l8.13-8.131 2.63 1.934z" fill="#EA4335"/>
                                        <path d="M20.16 10.81a1 1 0 0 1 0 1.74l-3.35 1.93-2.63-2.48 2.63-2.48 3.35 1.29z" fill="#FBBC04"/>
                                        <path d="M14.18 12l-8.13-8.13L16.81 8.97l-2.63 3.03z" fill="#4285F4"/>
                                    </svg>
                                    <span class="flex flex-col items-start leading-tight">
                                        <span class="text-[10px] uppercase tracking-wider text-gray-300">Get it on</span>
                                        <span class="text-base font-semibold text-white">Google Play</span>
                                    </span>
                                </a>
                            @endif
                        </div>
                    @else
                        <p id="santa-popup-title" class="mt-4 flex items-center justify-center gap-2 text-xl font-bold text-forest-900">
                            <span class="santa-hammer" aria-hidden="true">🔨</span>
                            Elves at work…
                        </p>
                        <p class="mt-2 text-base leading-relaxed text-forest-800">{{ setting('santa_gallery_pending_message') }}</p>
                        <div class="mt-4 flex items-center justify-center gap-1.5" aria-hidden="true">
                            <span class="santa-dot h-2.5 w-2.5 rounded-full bg-accent-500"></span>
                            <span class="santa-dot h-2.5 w-2.5 rounded-full bg-accent-500" style="animation-delay: .2s"></span>
                            <span class="santa-dot h-2.5 w-2.5 rounded-full bg-accent-500" style="animation-delay: .4s"></span>
                        </div>
                        <button type="button" @click="popup = false"
                                class="mt-5 inline-flex w-full items-center justify-center rounded-full bg-forest-600 px-6 py-3 font-semibold text-white shadow-lg transition hover:bg-forest-700">
                            OK, I'll check back!
                        </button>
                    @endif
                </div>
            </div>
            </template>
            <style>
                @keyframes santa-wiggle { 0%, 100% { transform: rotate(0); } 25% { transform: rotate(-8deg); } 75% { transform: rotate(8deg); } }
                @keyframes santa-hammer { 0%, 100% { transform: rotate(0); } 50% { transform: rotate(-35deg); } }
                @keyframes santa-dot { 0%, 80%, 100% { opacity: .25; transform: translateY(0); } 40% { opacity: 1; transform: translateY(-4px); } }
                .santa-wiggle { animation: santa-wiggle .8s ease-in-out infinite; transform-origin: bottom center; }
                .santa-hammer { display: inline-block; animation: santa-hammer .5s ease-in-out infinite; transform-origin: bottom right; }
                .santa-dot { animation: santa-dot 1.2s ease-in-out infinite; }
                @media (prefers-reduced-motion: reduce) { .santa-wiggle, .santa-hammer, .santa-dot { animation: none; } }
            </style>
        @endif
    </div>
@endif
