<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-primary focus:outline-none focus:ring-2 focus:ring-primary/50 focus:ring-offset-2 focus:ring-offset-transparent']) }}>
    {{ $slot }}
</button>
