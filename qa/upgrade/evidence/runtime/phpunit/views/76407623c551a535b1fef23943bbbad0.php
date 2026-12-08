<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['user', 'large' => false]));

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

foreach (array_filter((['user', 'large' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['account-avatar', 'account-avatar--large' => $large]); ?>" aria-hidden="true">
    <?php echo e(mb_strtoupper(mb_substr($user->name, 0, 1))); ?>

    <?php if($user->avatar_path): ?><img src="<?php echo e(route('profile.avatar')); ?>" alt="" data-avatar-image><?php endif; ?>
</span>
<?php /**PATH C:\laragon\www\LTMNM_WebBanGiay-main\resources\views/components/account-avatar.blade.php ENDPATH**/ ?>