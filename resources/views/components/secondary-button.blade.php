<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-glass glass-panel focus:outline-none focus:ring-2 focus:ring-primary/50 disabled:opacity-40']) }}>
    {{ $slot }}
</button>
