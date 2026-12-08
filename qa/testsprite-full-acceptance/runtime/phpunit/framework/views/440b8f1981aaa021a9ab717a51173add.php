<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['name', 'size' => 20]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['name', 'size' => 20]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<svg <?php echo e($attributes->merge(['class' => 'icon'])); ?> width="<?php echo e($size); ?>" height="<?php echo e($size); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <?php switch($name):
        case ('menu'): ?> <path d="M4 7h16M4 12h16M4 17h16"/> <?php break; ?>
        <?php case ('camera'): ?> <path d="M3 7h4l2-3h6l2 3h4v13H3z"/><circle cx="12" cy="13" r="3.5"/> <?php break; ?>
        <?php case ('search'): ?> <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/> <?php break; ?>
        <?php case ('heart'): ?> <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/> <?php break; ?>
        <?php case ('bank'): ?> <path d="M3 9l9-5 9 5M4 10h16M6 12v6m4-6v6m4-6v6m4-6v6M3 21h18"/> <?php break; ?>
        <?php case ('bag'): ?> <path d="M6 8h12l1 13H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/> <?php break; ?>
        <?php case ('user'): ?> <circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/> <?php break; ?>
        <?php case ('close'): ?> <path d="m6 6 12 12M18 6 6 18"/> <?php break; ?>
        <?php case ('chevron-down'): ?> <path d="m6 9 6 6 6-6"/> <?php break; ?>
        <?php case ('arrow-right'): ?> <path d="M5 12h14M13 6l6 6-6 6"/> <?php break; ?>
        <?php case ('arrow-left'): ?> <path d="M19 12H5m6 6-6-6 6-6"/> <?php break; ?>
        <?php case ('filter'): ?> <path d="M4 6h16M7 12h10m-7 6h4"/> <?php break; ?>
        <?php case ('truck'): ?> <path d="M3 6h11v10H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="18" cy="18" r="2"/> <?php break; ?>
        <?php case ('refresh'): ?> <path d="M20 7v5h-5M4 17v-5h5"/><path d="M6.1 8A7 7 0 0 1 18.7 6L20 12M4 12l1.3 6A7 7 0 0 0 17.9 16"/> <?php break; ?>
        <?php case ('shield'): ?> <path d="M12 3 5 6v5c0 4.7 2.8 8.2 7 10 4.2-1.8 7-5.3 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-5"/> <?php break; ?>
        <?php case ('package'): ?> <path d="m12 3 8 4-8 4-8-4 8-4Z"/><path d="m4 7v10l8 4 8-4V7M12 11v10"/> <?php break; ?>
        <?php case ('home'): ?> <path d="m3 11 9-8 9 8"/><path d="M5 10v11h14V10M9 21v-7h6v7"/> <?php break; ?>
        <?php case ('grid'): ?> <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/> <?php break; ?>
        <?php case ('trash'): ?> <path d="M4 7h16M9 7V4h6v3m3 0-1 14H7L6 7M10 11v6m4-6v6"/> <?php break; ?>
        <?php case ('check'): ?> <path d="m5 12 4 4L19 6"/> <?php break; ?>
        <?php case ('star'): ?> <path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2 2 9.3l6.9-1L12 2Z"/> <?php break; ?>
        <?php case ('mail'): ?> <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/> <?php break; ?>
        <?php case ('list'): ?> <path d="M9 5h11M9 12h11M9 19h11M4 5h.1M4 12h.1M4 19h.1"/> <?php break; ?>
        <?php case ('tag'): ?> <path d="M3 4h8l10 10-7 7L3 10V4Z"/><circle cx="7.5" cy="8" r="1"/> <?php break; ?>
        <?php case ('phone'): ?> <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.4 2.1L8.1 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.6 1.9Z"/> <?php break; ?>
        <?php default: ?> <circle cx="12" cy="12" r="9"/>
    <?php endswitch; ?>
</svg>
<?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/components/icon.blade.php ENDPATH**/ ?>