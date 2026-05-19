<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 btn-primary border border-transparent rounded-md font-semibold text-xs uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
