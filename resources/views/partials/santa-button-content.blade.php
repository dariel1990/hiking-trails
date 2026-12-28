<span class="pointer-events-none absolute inset-y-0 -left-1/2 w-1/3 -skew-x-12 bg-white/60 blur-sm transition-transform duration-700 group-hover:translate-x-[400%]" aria-hidden="true"></span>
<span class="flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-full bg-white text-4xl leading-none shadow-md ring-2 ring-accent-500/40 transition-transform duration-300 group-hover:rotate-12" aria-hidden="true">{{ $santaButtonIcon }}</span>
<span class="inline-flex items-center gap-2">
    {{ trim(str_replace($santaButtonIcon, '', setting('santa_gallery_label'))) }}
    <i class="fas fa-arrow-right text-base text-accent-600 transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true"></i>
</span>
