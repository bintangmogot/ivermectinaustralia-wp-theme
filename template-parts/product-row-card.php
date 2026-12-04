<?php
/**
 * Homepage product card: photo with the strength capsule, pack-size buttons, live price and price per tablet,
 * then Add to Cart for the chosen pack and a link to the product page.
 * $args['product'] is a WC_Product.
 */

defined('ABSPATH') || exit;

$product = $args['product'] ?? null;
if (!is_a($product, 'WC_Product') || !$product->is_visible()) {
    return;
}

$link        = $product->get_permalink();
$title       = $product->get_name();
$image_id    = $product->get_image_id();
$strength    = function_exists('ivermectin_get_product_strength') ? ivermectin_get_product_strength($product) : '';
$option      = static fn(string $name): string => function_exists('ivermectin_get_product_presentation_option') ? ivermectin_get_product_presentation_option($name) : '';
$qty_heading = $option('quantity_heading');
$labels      = [
    'in_stock'     => $option('in_stock_label'),
    'out_of_stock' => $option('out_of_stock_label'),
    'add_to_cart'  => $option('add_to_cart_label'),
    'details'      => $option('details_label'),
];
$tab_label   = trim((string) get_field('product_badge', $product->get_id()));
if ($tab_label === '' && $product->is_featured() && function_exists('ivermectin_get_product_presentation_option')) {
    $tab_label = $option('best_seller_label');
}

$review_summary  = function_exists('ivermectin_get_product_review_summary') ? ivermectin_get_product_review_summary($product->get_id()) : null;
$review_count    = (int) ($review_summary['review_count'] ?? 0);
$average_rating  = $review_summary['average_rating'] ?? null;
$no_reviews_text = $option('product_no_reviews_text') ?: 'Customer reviews';

$is_variable = $product->is_type('variable');
$first_price = wc_price((float) wc_get_price_to_display($product));
$cart_url    = $product->is_purchasable() && !$is_variable ? $product->add_to_cart_url() : '';
if ($is_variable) {
    $variations = $product->get_available_variations();
    if (function_exists('ivermectin_sort_product_variations')) {
        ivermectin_sort_product_variations($variations, $product);
    }
    if ($variations) {
        $first       = $variations[0];
        $first_price = wc_price($first['display_price']);
        $cart_url    = add_query_arg(array_merge(
            ['add-to-cart' => $product->get_id(), 'variation_id' => $first['variation_id']],
            array_map('rawurlencode', array_filter($first['attributes']))
        ), wc_get_cart_url());
    }
}

$dose = $unit = '';
if ($strength !== '' && preg_match('/^\s*([\d.]+)\s*([a-z]+)\s*$/i', $strength, $parts)) {
    $dose = $parts[1];
    $unit = $parts[2];
}
?>
<article class="iva-prow group" data-iva-qcard>
    <a href="<?= esc_url($link) ?>" class="iva-prow-media" tabindex="-1" aria-hidden="true">
        <?php if ($tab_label !== '') : ?><span class="iva-prow-flag"><?= esc_html($tab_label) ?></span><?php endif; ?>
        <?php if ($image_id) : ?>
            <?= wp_get_attachment_image($image_id, 'woocommerce_thumbnail', false, ['class' => 'h-full w-full object-contain transition-transform duration-300 group-hover:scale-105', 'alt' => '']) ?>
        <?php else : ?>
            <img src="<?= esc_url(wc_placeholder_img_src()) ?>" alt="" class="h-full w-full object-contain">
        <?php endif; ?>
        <?php if ($dose !== '') : ?>
            <span class="iva-capsule iva-capsule-float" aria-label="<?= esc_attr($strength) ?>"><span class="iva-capsule-dose"><?= esc_html($dose) ?></span><span class="iva-capsule-unit"><?= esc_html($unit) ?></span></span>
        <?php endif; ?>
    </a>

    <div class="iva-prow-body flex min-w-0 flex-1 flex-col">
        <div class="iva-prow-head flex items-start justify-between gap-3">
            <h3 class="iva-card-title font-heading text-[0.9375rem] font-bold leading-snug text-primary sm:text-lg md:text-xl"><a href="<?= esc_url($link) ?>" class="hover:text-link"><?= str_replace('/', '/<wbr>', esc_html($title)) ?></a></h3>
            <?php if ($product->is_in_stock() && $labels['in_stock'] !== '') : ?><span class="mt-1 inline-flex shrink-0 items-center gap-1.5 text-xs font-bold text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span><?= esc_html($labels['in_stock']) ?></span><?php endif; ?>
        </div>

        <?php if ($is_variable) : ?>
            <div class="mt-3">
                <?php if ($qty_heading !== '') : ?><p class="mb-2 text-xs font-bold text-muted-foreground"><?= esc_html($qty_heading) ?></p><?php endif; ?>
                <?php get_template_part('template-parts/quantity-picker', null, ['product' => $product]); ?>
            </div>
        <?php endif; ?>

        <div class="iva-prow-price mt-auto flex items-end justify-between gap-3 border-t border-dashed border-border pt-3">
            <span class="font-heading text-[1.375rem] font-extrabold leading-none text-primary sm:text-[1.75rem]" data-iva-price><?= wp_kses_post($first_price) ?></span>
            <a href="<?= esc_url($link . '#product-reviews') ?>" class="inline-flex flex-wrap items-center justify-start gap-x-1.5 gap-y-0.5 text-xs font-semibold text-primary transition-colors hover:text-link md:justify-end" data-product-card-reviews>
                <span class="inline-flex items-center gap-0.5 shrink-0" role="img" aria-label="<?= esc_attr($average_rating !== null ? sprintf(__('%s out of 5 stars', 'ivermectin-australia'), number_format_i18n($average_rating, 1)) : __('Customer reviews', 'ivermectin-australia')) ?>">
                    <?php for ($star = 1; $star <= 5; $star++) :
                        $fill_pct = $average_rating !== null ? max(0, min(1, $average_rating - $star + 1)) * 100 : 0;
                    ?>
                    <span class="relative inline-block h-3.5 w-3.5">
                        <svg class="h-3.5 w-3.5 text-slate-300 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 2.9 6.2 6.8 1-4.9 4.8L18 21l-6-3.2L5.9 21l1.2-7-5-4.8 6.9-1L12 2Z"/></svg>
                        <?php if ($fill_pct > 0) : ?>
                        <span class="absolute inset-0 overflow-hidden text-amber-500" style="width: <?= esc_attr($fill_pct) ?>%">
                            <svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2 2.9 6.2 6.8 1-4.9 4.8L18 21l-6-3.2L5.9 21l1.2-7-5-4.8 6.9-1L12 2Z"/></svg>
                        </span>
                        <?php endif; ?>
                    </span>
                    <?php endfor; ?>
                </span>
                <?php if ($review_count > 0 && $average_rating !== null) : ?>
                    <span class="font-bold text-foreground"><?= esc_html(number_format_i18n($average_rating, 1)) ?></span>
                    <span class="text-muted-foreground underline underline-offset-2">(<?= esc_html(sprintf(_n('%s review', '%s reviews', $review_count, 'ivermectin-australia'), number_format_i18n($review_count))) ?>)</span>
                <?php else : ?>
                    <span class="text-muted-foreground underline underline-offset-2"><?= esc_html($no_reviews_text) ?></span>
                <?php endif; ?>
            </a>
        </div>

        <div class="mt-3 flex flex-col gap-2 lg:grid lg:grid-cols-[1fr_auto]">
            <?php if ($product->is_in_stock() && $cart_url !== '') : ?>
                <a href="<?= esc_url($cart_url) ?>" class="btn-navy w-full justify-center rounded-full py-2.5 text-sm lg:w-auto" data-iva-cart rel="nofollow">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6h15l-1.5 9h-12z"/><path d="M6 6 5 3H2"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg>
                    <?= esc_html($labels['add_to_cart']) ?>
                </a>
            <?php else : ?>
                <span class="grid place-items-center rounded-full bg-destructive-soft py-2.5 text-sm font-bold text-destructive"><?= esc_html($labels['out_of_stock']) ?></span>
            <?php endif; ?>
            <a href="<?= esc_url($link) ?>" target="_blank" rel="noopener noreferrer" class="hidden w-full items-center justify-center rounded-full border-2 border-primary px-4 py-2 font-heading md:inline-flex text-sm font-bold text-primary transition-colors hover:bg-primary hover:text-white lg:w-auto"><?= esc_html($labels['details']) ?></a>
        </div>
    </div>
</article>
