<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 rounded-full text-sm font-medium text-white bg-red-500/90 hover:bg-red-500 shadow-[inset_0_1.5px_1px_rgba(255,255,255,0.35),0_8px_22px_-6px_rgba(239,68,68,0.5)] focus:outline-none focus:ring-2 focus:ring-red-400/60 transition']) }}>
    {{ $slot }}
</button>
