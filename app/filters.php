<?php

/**
 * Theme filters.
 */

namespace App;

/**
 * Add "… Continued" to the excerpt.
 *
 * @return string
 */
add_filter('excerpt_more', function () {
    return sprintf(' &hellip; <a href="%s">%s</a>', get_permalink(), __('Continued', 'sage'));
});

/**
 * WooCommerce only enqueues its cart-fragments script (the one that listens
 * for add/remove events and refreshes fragments via AJAX) from inside the
 * classic [Cart] widget - see WC_Widget_Cart::__construct()/widget(), the
 * only place core calls wp_enqueue_script('wc-cart-fragments'). This theme
 * doesn't place that widget anywhere, so the script - and the header cart
 * badges below that depend on it - never received live updates, most
 * noticeably when removing an item on the cart page (which only fires an
 * 'updated_wc_div' event that nothing was listening for). Enqueue it
 * ourselves; WooCommerce's own localize_printed_scripts() picks up the
 * enqueue and adds the wc_cart_fragments_params it needs automatically.
 */
add_action('wp_enqueue_scripts', function () {
    if (! is_admin()) {
        wp_enqueue_script('wc-cart-fragments');
    }
});

/**
 * Web fonts from Google: Bebas Neue and DM Mono (the --font-display/-mono
 * theme tokens in app.css). DM Sans is self-hosted from app.css instead -
 * see the @font-face there.
 */
add_action('wp_enqueue_scripts', function () {
    // null version: a ?ver= query would change Google's URL for nothing.
    wp_enqueue_style(
        'usctdp-fonts',
        'https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Mono:wght@400;500&display=swap',
        [],
        null
    );
});

add_filter('wp_resource_hints', function (array $urls, string $relation) {
    if ($relation === 'preconnect') {
        $urls[] = ['href' => 'https://fonts.googleapis.com'];
        $urls[] = ['href' => 'https://fonts.gstatic.com', 'crossorigin'];
    }
    return $urls;
}, 10, 2);

/**
 * Update Cart Count via AJAX
 *
 * Markup here must stay byte-for-byte structurally in sync with the desktop
 * (.js-cart-badge-desktop) and mobile (.js-cart-badge-mobile) badges in
 * header.blade.php - these fragments replaceWith() those elements directly.
 */
add_filter('woocommerce_add_to_cart_fragments', function ($fragments) {
    $count = WC()->cart?->get_cart_contents_count() ?? 0;
    // Not `inline-flex ... hidden` together: both set `display`, and with
    // equal specificity Tailwind's generated stylesheet order (not the
    // order of classes here) decides the winner - `hidden` isn't reliably
    // hidden when paired with a display utility on the same element. Swap
    // the display utility itself instead.
    $displayClass = $count > 0 ? 'inline-flex' : 'hidden';

    ob_start();
    ?>
    <span
        class="js-cart-badge-desktop absolute top-0 right-0 items-center justify-center px-2 py-1 text-[10px] font-black leading-none text-white transform translate-x-1/2 -translate-y-1/2 bg-red-600 rounded-full border-2 border-[#5c88da] <?php echo $displayClass; ?>">
        <?php echo $count; ?>
    </span>
    <?php
    $fragments['span.js-cart-badge-desktop'] = ob_get_clean();

    ob_start();
    ?>
    <span class="js-cart-badge-mobile inline-flex items-center justify-center">
        <?php if ($count > 0) : ?>
            <span
                class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1 text-[11px] font-black leading-none text-white bg-[#dc2626] rounded-full">
                <?php echo $count; ?>
            </span>
        <?php else : ?>
            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path d="M9 5l7 7-7 7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        <?php endif; ?>
    </span>
    <?php
    $fragments['span.js-cart-badge-mobile'] = ob_get_clean();

    return $fragments;
});


/**
 * Ensure the login page is always accessible during Coming Soon mode.
 * wp-login.php itself is never gated (Coming Soon only hooks
 * template_include, which core's login screen doesn't go through) - but
 * WooCommerce redirects wp-login.php to /my-account/ for its own themed
 * login form, and that page IS subject to the same template_include gate
 * as everything else. woocommerce_coming_soon_exclude is the filter
 * ComingSoonRequestHandler::should_show_coming_soon() actually checks; an
 * earlier version of this hooked woocommerce_is_coming_soon instead, which
 * doesn't exist anywhere in WooCommerce and silently did nothing.
 */
add_filter('woocommerce_coming_soon_exclude', function ($excluded) {
    if (is_account_page()) {
        return true;
    }
    return $excluded;
});

/**
 * Force our own coming-soon.php (resources/views/coming-soon.blade.php) to
 * be used instead of WooCommerce's own registered "coming-soon" block
 * template. WooCommerce calls add_theme_support('block-templates') right
 * before resolving this template (ComingSoonRequestHandler::handle_template_include()),
 * specifically so its own block template works on classic themes like this
 * one - but that also makes locate_block_template() prefer its block
 * template over our classic PHP file, even though the classic file exists
 * and would otherwise win. This is the last filter get_query_template()
 * applies before returning, so it has the final say.
 */
add_filter('coming-soon_template', function ($template) {
    return locate_template('coming-soon.php') ?: $template;
});

/**
 * Require an account to purchase. This gates both the add-to-cart button
 * rendered by WooCommerce templates and WC_Cart::add_to_cart() itself, so
 * it also blocks direct ?add-to-cart= requests and AJAX/API calls from
 * logged-out users, not just the UI.
 */
add_filter('woocommerce_is_purchasable', function ($is_purchasable) {
    if (!is_user_logged_in()) {
        return false;
    }
    return $is_purchasable;
});

/**
 * Contact Form 7 normally runs its form markup through wpautop, wrapping every
 * field in <p>/<br> tags. Our contact form template already provides its own
 * layout wrappers, so autop is only disabled for form rendering (not for the
 * mail body, which still needs it if HTML mail is ever turned on).
 */
add_filter('wpcf7_autop_or_not', function ($autop, $options = '') {
    if (($options['for'] ?? '') === 'form') {
        return false;
    }
    return $autop;
}, 10, 2);

/**
 * Always generate the WooCommerce account username from the customer's email
 * instead of collecting one at registration, regardless of the "Automatically
 * generate username from customer email" admin toggle (WooCommerce > Settings
 * > Accounts & Privacy). Keeps this enforced in code so it can't drift back
 * via the admin UI.
 */
add_filter('pre_option_woocommerce_registration_generate_username', function () {
    return 'yes';
});

/**
 * Always generate the account password too and email the customer a link to
 * set it, rather than collecting one at registration. Same rationale and
 * same drift-proofing as the username filter above.
 */
add_filter('pre_option_woocommerce_registration_generate_password', function () {
    return 'yes';
});

/**
 * Drop the product title from the single-product summary body - the page's
 * own title area above it already renders the product name.
 */
remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);

/**
 * Prompt logged-out visitors to log in where the add-to-cart button would be.
 */
add_action('woocommerce_single_product_summary', function () {
    if (is_user_logged_in()) {
        return;
    }
    ?>
    <p class="woocommerce-info">
        <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>"><?php esc_html_e('Log in', 'sage'); ?></a>
        <?php esc_html_e('to purchase this item.', 'sage'); ?>
    </p>
    <?php
}, 25);
