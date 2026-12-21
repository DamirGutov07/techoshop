<?php
  if ( !defined( 'ABSPATH' ) )exit;

// Базовые настройки дочерней темы (цвета, шрифты, сайдбары)
function technoshop_settings( $values ) {

    $values[ 'primary_color' ] = '#E80505';
    $values[ 'secondary_color' ] = '#ffdc00';
    $values[ 'heading_font' ] = 'Jost';
    $values[ 'body_font' ] = 'Inter';

    $values[ 'woo_bar_color' ] = '#000';
    $values[ 'woo_bar_bg_color' ] = '#ffffff';
    $values[ 'woo_category_title' ] = esc_html__( 'Все категории', "technoshop" );

    $values[ 'preloader_enabled' ] = false;

    $values[ 'logo_width' ] = 300;
    $values[ 'layout_width' ] = 1280;

    $values[ 'header_layout' ] = 'woocommerce-bar';
    $values[ 'menu_layout' ] = 'default';
    $values[ 'enable_search' ] = false;
    $values[ 'ed_social_links' ] = true;

    $values[ 'subscription_shortcode' ] = '';

    $values[ 'enable_top_bar' ] = true;
    $values[ 'top_bar_left_content' ] = 'menu';
    $values[ 'top_bar_left_text' ] = esc_html__( 'edit top bar text', "technoshop" );
    $values[ 'top_bar_right_content' ] = 'menu_social';
    $values[ 'enable_top_bar' ] = true;
    $values[ 'topbar_bg_color' ] = '#e83535';
    $values[ 'topbar_text_color' ] = '#e7e7e7';

$values[ 'footer_text_color' ] = '#000000';
    $values[ 'footer_color' ] = '#F4F4F4';
    $values[ 'footer_link' ] = 'https://gradientthemes.com/';
    $values[ 'footer_copyright' ] = esc_html__( 'A theme by Damir Gutov', "technoshop" );

    $values[ 'page_sidebar_layout' ] = 'no-sidebar';
    $values[ 'post_sidebar_layout' ] = 'right-sidebar';
    $values[ 'layout_style' ] = 'right-sidebar';
    $values[ 'woo_sidebar_layout' ] = 'left-sidebar';

    return $values;

  }

add_filter( 'best_shop_settings', 'technoshop_settings' );

// Поддержка шапки и RSS-ленты
function technoshop_header_style() {
    add_theme_support(
      'custom-header',
      apply_filters(
        'technoshop_custom_header_args',
        array(
          'default-text-color' => '#000000',
          'width' => 1920,
          'height' => 760,
          'flex-height' => true,
          'video' => true,
          'wp-head-callback' => 'technoshop_header_style',
        )
      )
    );
    add_theme_support( 'automatic-feed-links' );
  }

  add_action( 'after_setup_theme', 'technoshop_header_style' );

if ( !function_exists( 'technoshop_cfg_locale_css' ) ):
    function technoshop_cfg_locale_css( $uri ) {
      if ( empty( $uri ) && is_rtl() && file_exists( get_template_directory() . '/rtl.css' ) )
        $uri = get_template_directory_uri() . '/rtl.css';
      return $uri;
    }
  endif;

  add_filter( 'locale_stylesheet_uri', 'technoshop_cfg_locale_css' );

  if ( !function_exists( 'technoshop_cfg_parent_css' ) ):
    function technoshop_cfg_parent_css() {
      wp_enqueue_style( 'technoshop_cfg_parent', trailingslashit( get_template_directory_uri() ) . 'style.css', array() );
    }
  endif;

  add_action( 'wp_enqueue_scripts', 'technoshop_cfg_parent_css', 10 );

// Сброс кэша style.css по времени изменения файла
function technoshop_bust_child_style_cache( $src ) {
    $child_uri  = get_stylesheet_directory_uri() . '/style.css';
    $child_path = get_stylesheet_directory() . '/style.css';
    if ( false !== strpos( $src, $child_uri ) && file_exists( $child_path ) ) {
      $src = add_query_arg( 'ver', (string) filemtime( $child_path ), remove_query_arg( 'ver', $src ) );
    }
    return $src;
  }
  add_filter( 'style_loader_src', 'technoshop_bust_child_style_cache', 20 );

  // Подключение скриптов слайдера и счётчика корзины
  function technoshop_custom_scripts() {
    wp_enqueue_script( "technoshop", get_stylesheet_directory_uri() . '/assests/preloader.js', array( 'jquery' ), '', true );

    $slider_js_path = get_stylesheet_directory() . '/assets/slider.js';
    $slider_js_ver  = file_exists( $slider_js_path ) ? (string) filemtime( $slider_js_path ) : '1.0.3';

    wp_enqueue_script(
      'technoshop-slider',
      get_stylesheet_directory_uri() . '/assets/slider.js',
      array(),
      $slider_js_ver,
      true
    );

    if ( class_exists( 'WooCommerce' ) ) {
      wp_enqueue_script(
        'technoshop-cart-controls',
        get_stylesheet_directory_uri() . '/assets/cart-controls.js',
        array( 'jquery' ),
        '1.0.0',
        true
      );

      wp_localize_script(
        'technoshop-cart-controls',
        'technoshopCartData',
        array(
          'ajaxUrl' => admin_url( 'admin-ajax.php' ),
          'nonce'   => wp_create_nonce( 'technoshop_cart_nonce' ),
          'cartUrl' => wc_get_cart_url(),
          'items'   => technoshop_get_cart_items_map(),
        )
      );
    }
  }

  add_action( 'wp_enqueue_scripts', 'technoshop_custom_scripts' );

// Карта товаров в корзине (id => количество)
function technoshop_get_cart_items_map() {
    $items = array();
    if ( function_exists( 'WC' ) && WC()->cart ) {
      foreach ( WC()->cart->get_cart() as $cart_item ) {
        $product_id = isset( $cart_item['product_id'] ) ? absint( $cart_item['product_id'] ) : 0;
        $quantity   = isset( $cart_item['quantity'] ) ? absint( $cart_item['quantity'] ) : 0;
        if ( $product_id > 0 && $quantity > 0 ) {
          $items[ $product_id ] = isset( $items[ $product_id ] ) ? $items[ $product_id ] + $quantity : $quantity;
        }
      }
    }
    return $items;
  }

function technoshop_ajax_update_cart_qty() {
    check_ajax_referer( 'technoshop_cart_nonce', 'nonce' );

    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
      wp_send_json_error( array( 'message' => 'Cart unavailable' ) );
    }

    $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    $quantity   = isset( $_POST['quantity'] ) ? intval( $_POST['quantity'] ) : 0;

    if ( $product_id <= 0 ) {
      wp_send_json_error( array( 'message' => 'Invalid product ID' ) );
    }

    $found_key = null;
    foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
      if ( isset( $cart_item['product_id'] ) && absint( $cart_item['product_id'] ) === $product_id && empty( $cart_item['variation_id'] ) ) {
        $found_key = $cart_item_key;
        break;
      }
    }

    if ( $quantity <= 0 ) {
      if ( $found_key ) {
        WC()->cart->remove_cart_item( $found_key );
      }
    } else {
      if ( $found_key ) {
        WC()->cart->set_quantity( $found_key, $quantity, true );
      } else {
        WC()->cart->add_to_cart( $product_id, $quantity );
      }
    }

    WC()->cart->calculate_totals();

    ob_start();
    woocommerce_mini_cart();
    $mini_cart = ob_get_clean();

    $fragments = apply_filters(
      'woocommerce_add_to_cart_fragments',
      array(
        'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>',
      )
    );

    wp_send_json_success(
      array(
        'items'     => technoshop_get_cart_items_map(),
        'fragments' => $fragments,
      )
    );
  }

  add_action( 'wp_ajax_technoshop_update_cart_qty', 'technoshop_ajax_update_cart_qty' );
  add_action( 'wp_ajax_nopriv_technoshop_update_cart_qty', 'technoshop_ajax_update_cart_qty' );

// Разметка переключателя количества и кнопки перехода в корзину
function technoshop_render_cart_controls_html( $product_id, $qty ) {
    $cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '/cart/';
    $arrow    = '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M3.333 8h9.334M8.667 4l4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    return sprintf(
      '<div class="technoshop-cart-controls" data-product-id="%1$d">' .
        '<div class="technoshop-qty-stepper">' .
          '<button type="button" class="technoshop-qty-btn technoshop-qty-minus" aria-label="Уменьшить количество">−</button>' .
          '<span class="technoshop-qty-value">%2$d</span>' .
          '<button type="button" class="technoshop-qty-btn technoshop-qty-plus" aria-label="Увеличить количество">+</button>' .
        '</div>' .
        '<a href="%3$s" class="technoshop-go-cart-btn"><span>Корзина</span>%4$s</a>' .
      '</div>',
      absint( $product_id ),
      absint( $qty ),
      esc_url( $cart_url ),
      $arrow
    );
  }

// Показываем счётчик сразу, если товар уже в корзине
function technoshop_filter_loop_add_to_cart_link( $html, $product ) {
    if ( ! $product instanceof \WC_Product ) {
      return $html;
    }

    if ( strpos( $html, 'ajax_add_to_cart' ) === false || $product->is_type( 'variable' ) || $product->is_type( 'grouped' ) || $product->is_type( 'external' ) ) {
      return $html;
    }

    $items      = technoshop_get_cart_items_map();
    $product_id = $product->get_id();
    $qty        = isset( $items[ $product_id ] ) ? absint( $items[ $product_id ] ) : 0;

    if ( $qty <= 0 ) {
      return $html;
    }

    $controls = technoshop_render_cart_controls_html( $product_id, $qty );

    if ( strpos( $html, 'wc-block-components-product-button' ) !== false ) {
      $html = preg_replace(
        '/class="([^"]*wc-block-components-product-button__button[^"]*)"/',
        'class="$1 technoshop-hidden-btn"',
        $html,
        1
      );
      $last_div = strrpos( $html, '</div>' );
      if ( $last_div !== false ) {
        $html = substr_replace( $html, $controls . '</div>', $last_div, 6 );
      }
      return $html;
    }

    $html = preg_replace(
      '/class="([^"]*add_to_cart_button[^"]*)"/',
      'class="$1 technoshop-hidden-btn"',
      $html,
      1
    );

    return $html . $controls;
  }

  add_filter( 'woocommerce_loop_add_to_cart_link', 'technoshop_filter_loop_add_to_cart_link', 20, 2 );

// Логотип сайта из папки темы
function technoshop_custom_logo_html() {
    $logo_url = get_stylesheet_directory_uri() . '/assets/logo.svg';
    $home_url = esc_url( home_url( '/' ) );
    $alt      = esc_attr( get_bloginfo( 'name' ) ?: 'TechnoShop' );

    return sprintf(
      '<a href="%1$s" class="custom-logo-link" rel="home" itemprop="url"><img src="%2$s" class="custom-logo technoshop-logo" alt="%3$s" decoding="async" /></a>',
      $home_url,
      esc_url( $logo_url ),
      $alt
    );
  }

  add_filter( 'has_custom_logo', '__return_true' );
  add_filter( 'get_custom_logo', 'technoshop_custom_logo_html' );

function best_shop_site_branding() {
    ?>
    <div class="site-branding" itemscope itemtype="https://schema.org/Organization">
      <?php echo technoshop_custom_logo_html(); ?>
    </div><!-- .site-branding -->
    <?php
  }

function technoshop_slider_shortcode( $atts ) {
    $atts = shortcode_atts(
      array(
        'ids' => '',
      ),
      $atts,
      'technoshop_slider'
    );

    $shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
    $slides_html = '';
    $slide_count = 0;

    if ( ! empty( $atts['ids'] ) ) {
      $ids = array_filter( array_map( 'absint', explode( ',', $atts['ids'] ) ) );
      foreach ( $ids as $img_id ) {
        $img_url = wp_get_attachment_image_url( $img_id, 'full' );
        if ( $img_url ) {
          $slide_count++;
          $slides_html .= sprintf(
            '<a class="technoshop-slide technoshop-slide--image" href="%1$s"><img src="%2$s" alt="%3$s" /></a>',
            esc_url( $shop_url ),
            esc_url( $img_url ),
            esc_attr( get_the_title( $img_id ) ?: 'Акция TechnoShop' )
          );
        }
      }
    }

    if ( 0 === $slide_count ) {
      $slider_products = array();
      if ( function_exists( 'wc_get_products' ) ) {
        $sale_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
        if ( ! empty( $sale_ids ) ) {
          $slider_products = wc_get_products(
            array(
              'include' => array_slice( $sale_ids, 0, 4 ),
              'status'  => 'publish',
              'limit'   => 4,
            )
          );
        }
        if ( count( $slider_products ) < 4 ) {
          $more_products = wc_get_products(
            array(
              'status'  => 'publish',
              'limit'   => 4 - count( $slider_products ),
              'exclude' => wp_list_pluck( $slider_products, 'id' ),
              'orderby' => 'popularity',
            )
          );
          $slider_products = array_merge( $slider_products, $more_products );
        }
      }

      $headlines = array(
        'За крутыми скидками!',
        'Топовая техника в наличии',
        'Выгодное предложение дня',
        'Хит продаж в TechnoShop',
      );
      $themes = array( 'sky', 'dark', 'warm', 'blue' );

      if ( ! empty( $slider_products ) ) {
        foreach ( $slider_products as $idx => $product ) {
          if ( ! $product instanceof \WC_Product ) {
            continue;
          }
          $slide_count++;
          $theme       = $themes[ $idx % count( $themes ) ];
          $headline    = $headlines[ $idx % count( $headlines ) ];
          $regular     = (float) $product->get_regular_price();
          $sale        = (float) $product->get_sale_price();
          $discount    = ( $product->is_on_sale() && $regular > 0 && $sale > 0 && $sale < $regular )
            ? round( ( ( $regular - $sale ) / $regular ) * 100 )
            : 0;
          $discount_badge = $discount > 0
            ? '<div class="technoshop-slide-tag"><span class="technoshop-slide-tag-small">до</span>-' . esc_html( $discount ) . '%</div>'
            : '<div class="technoshop-slide-tag technoshop-slide-tag--hit">ХИТ</div>';

          $price_html = '';
          if ( $product->is_on_sale() && $product->get_regular_price() ) {
            $price_html .= '<del class="technoshop-slide-old-price">' . wc_price( $product->get_regular_price() ) . '</del>';
            $price_html .= '<span class="technoshop-slide-new-price">' . wc_price( $product->get_price() ) . '</span>';
          } else {
            $price_html .= '<span class="technoshop-slide-new-price">' . wc_price( $product->get_price() ) . '</span>';
          }

          $image_html = $product->get_image( 'large', array( 'class' => 'technoshop-slide-product-img' ) );

          $slides_html .= sprintf(
            '<a class="technoshop-slide technoshop-slide--%1$s" href="%2$s">' .
              '<div class="technoshop-slide-content">' .
                '<h2 class="technoshop-slide-title">%3$s</h2>' .
                '<div class="technoshop-slide-product-name">%4$s</div>' .
                '<div class="technoshop-slide-prices">%5$s</div>' .
                '<span class="technoshop-slide-btn">Смотреть товар</span>' .
              '</div>' .
              '<div class="technoshop-slide-visual">' .
                '%6$s' .
                '<div class="technoshop-slide-img-wrap">%7$s</div>' .
              '</div>' .
            '</a>',
            esc_attr( $theme ),
            esc_url( $product->get_permalink() ),
            esc_html( $headline ),
            esc_html( $product->get_name() ),
            $price_html,
            $discount_badge,
            $image_html
          );
        }
      }
    }

    $dots_html = '';
    for ( $i = 0; $i < $slide_count; $i++ ) {
      $dots_html .= sprintf(
        '<button type="button" class="technoshop-slider-dot%s" aria-label="Слайд %d"></button>',
        0 === $i ? ' is-active' : '',
        $i + 1
      );
    }

    return sprintf(
      '<div class="technoshop-slider">' .
        '<div class="technoshop-slider-track">%1$s</div>' .
        '<button type="button" class="technoshop-slider-nav technoshop-slider-prev" aria-label="Предыдущий слайд">&#10094;</button>' .
        '<button type="button" class="technoshop-slider-nav technoshop-slider-next" aria-label="Следующий слайд">&#10095;</button>' .
        '<div class="technoshop-slider-dots">%2$s</div>' .
      '</div>',
      $slides_html,
      $dots_html
    );
  }

  add_shortcode( 'technoshop_slider', 'technoshop_slider_shortcode' );

// Корректные ссылки при открытии сайта с телефона по локальному IP
function technoshop_dynamic_host_url( $url ) {
    if ( ! empty( $_SERVER['HTTP_HOST'] ) ) {
      $scheme = is_ssl() ? 'https://' : 'http://';
      $host   = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
      return preg_replace( '#^https?://[^/]+#', $scheme . $host, $url );
    }
    return $url;
  }

  add_filter( 'option_home', 'technoshop_dynamic_host_url' );
  add_filter( 'option_siteurl', 'technoshop_dynamic_host_url' );

if ( !function_exists( 'technoshop_customize_register' ) ):
    
    function technoshop_customize_register( $wp_customize ) {

      $wp_customize->add_section(
        'subscription_settings',
        array(
          'title' => esc_html__( 'Email Subscription', "technoshop" ),
          'priority' => 199,
          'capability' => 'edit_theme_options',
          'panel' => 'theme_options',
          'description' => __( 'Add email subscription plugin shortcode.', "technoshop" ),

        )
      );

$wp_customize->add_setting(
        'subscription_shortcode',
        array(
          'default' => best_shop_default_settings( 'subscription_shortcode' ),
          'sanitize_callback' => 'sanitize_text_field',
          'transport' => 'postMessage'
        )
      );

      $wp_customize->add_control(
        'subscription_shortcode',
        array(
          'label' => esc_html__( 'Subscription Plugin Shortcode', "technoshop" ),
          'section' => 'subscription_settings',
          'type' => 'text',
        )
      );

      $wp_customize->add_section(
        'preloader_settings',
        array(
          'title' => esc_html__( 'Preloader', "technoshop" ),
          'priority' => 200,
          'capability' => 'edit_theme_options',
          'panel' => 'theme_options',

        )
      );

      $wp_customize->add_setting(
        'preloader_enabled',
        array(
          'default' => best_shop_default_settings( 'preloader_enabled' ),
          'sanitize_callback' => 'best_shop_sanitize_checkbox',
          'transport' => 'refresh'
        )
      );

      $wp_customize->add_control(
        'preloader_enabled',
        array(
          'label' => esc_html__( 'Enable Preloader', "technoshop" ),
          'section' => 'preloader_settings',
          'type' => 'checkbox',
        )
      );

}
  endif;
  add_action( 'customize_register', 'technoshop_customize_register' );

// Избранное
function technoshop_get_wishlist_url() {
    $pages = get_pages();
    foreach ( $pages as $page ) {
        if ( has_shortcode( $page->post_content, 'technoshop_wishlist' ) ) {
            return get_permalink( $page->ID );
        }
    }
    return home_url( '/wishlist/' );
}

function technoshop_enqueue_wishlist_script() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    wp_enqueue_script(
        'technoshop-wishlist',
        get_stylesheet_directory_uri() . '/assets/wishlist.js',
        array(),
        '1.0.0',
        true
    );

    wp_localize_script(
        'technoshop-wishlist',
        'technoshopWishlistData',
        array(
            'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
            'wishlistUrl' => technoshop_get_wishlist_url(),
            'shopUrl'     => wc_get_page_permalink( 'shop' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'technoshop_enqueue_wishlist_script' );

function technoshop_wishlist_shortcode() {
    return '<div id="technoshop-wishlist-page" class="technoshop-wishlist-page"><p>Загрузка избранного...</p></div>';
}
add_shortcode( 'technoshop_wishlist', 'technoshop_wishlist_shortcode' );

// Загрузка карточек избранных товаров по AJAX
function technoshop_ajax_get_wishlist_products() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        wp_send_json_error();
    }

    $raw_ids = isset( $_POST['ids'] ) ? sanitize_text_field( wp_unslash( $_POST['ids'] ) ) : '';
    $ids     = array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) );

    if ( empty( $ids ) ) {
        wp_send_json_success( array( 'html' => '' ) );
    }

    ob_start();
    echo '<div class="technoshop-wishlist-grid">';
    foreach ( $ids as $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product || ! $product->is_visible() ) {
            continue;
        }
        ?>
        <div class="technoshop-wishlist-card" data-product-id="<?php echo esc_attr( $product_id ); ?>">
            <button type="button" class="technoshop-wishlist-remove" data-product-id="<?php echo esc_attr( $product_id ); ?>" title="Удалить из избранного">&times;</button>
            <a class="technoshop-wishlist-thumb" href="<?php echo esc_url( $product->get_permalink() ); ?>">
                <?php echo $product->get_image( 'woocommerce_thumbnail' ); ?>
            </a>
            <a class="technoshop-wishlist-title" href="<?php echo esc_url( $product->get_permalink() ); ?>">
                <?php echo esc_html( $product->get_name() ); ?>
            </a>
            <div class="technoshop-wishlist-price">
                <?php echo $product->get_price_html(); ?>
            </div>
            <a class="technoshop-wishlist-open" href="<?php echo esc_url( $product->get_permalink() ); ?>">Открыть товар</a>
        </div>
        <?php
    }
    echo '</div>';
    $html = ob_get_clean();

    wp_send_json_success( array( 'html' => $html ) );
}
add_action( 'wp_ajax_technoshop_get_wishlist_products', 'technoshop_ajax_get_wishlist_products' );
add_action( 'wp_ajax_nopriv_technoshop_get_wishlist_products', 'technoshop_ajax_get_wishlist_products' );

// Вывод кода товара (артикула/ID) в корзине
function technoshop_show_product_code_in_cart( $item_data, $cart_item ) {
    if ( ! empty( $cart_item['product_id'] ) ) {
        $product_id = absint( $cart_item['product_id'] );
        $sku        = isset( $cart_item['data'] ) && is_object( $cart_item['data'] ) ? $cart_item['data']->get_sku() : '';
        $code       = $sku ? $sku : '#' . $product_id;

        $item_data[] = array(
            'key'   => 'Код товара',
            'value' => $code,
        );
    }
    return $item_data;
}
add_filter( 'woocommerce_get_item_data', 'technoshop_show_product_code_in_cart', 10, 2 );

// Поиск товаров по ID и артикулу (SKU)
function technoshop_search_by_product_id_or_sku( $search, $query ) {
    global $wpdb;

    if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
        return $search;
    }

    $term = trim( $query->get( 's' ) );
    if ( '' === $term ) {
        return $search;
    }

    $clean_id = absint( ltrim( $term, '#' ) );
    $like     = '%' . $wpdb->esc_like( $term ) . '%';

    $extra_or = $wpdb->prepare(
        " OR EXISTS (
            SELECT 1 FROM {$wpdb->postmeta} pm
            WHERE pm.post_id = {$wpdb->posts}.ID
              AND pm.meta_key = '_sku'
              AND pm.meta_value LIKE %s
        )",
        $like
    );

    if ( $clean_id > 0 && ctype_digit( ltrim( $term, '#' ) ) ) {
        $extra_or .= $wpdb->prepare( " OR {$wpdb->posts}.ID = %d", $clean_id );
    }

    if ( ! empty( $search ) ) {
        $search = preg_replace( '/^\s*AND\s*\(/', ' AND ((', $search, 1 );
        $search = $search . $extra_or . ')';
    }

    return $search;
}
add_filter( 'posts_search', 'technoshop_search_by_product_id_or_sku', 10, 2 );

// Блок популярных категорий на главной ([technoshop_popular_categories])
function technoshop_popular_categories_shortcode() {
    $items = array(
        array(
            'title'  => 'Ноутбуки',
            'slugs'  => array( 'noutbuki', 'laptops', 'notebooks' ),
            'search' => 'Ноутбук',
            'svg'    => '<svg viewBox="0 0 80 56" width="76" height="54" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<defs><linearGradient id="tsLapScr" x1="16" y1="8" x2="64" y2="38" gradientUnits="userSpaceOnUse"><stop stop-color="#1e293b"/><stop offset="1" stop-color="#0f172a"/></linearGradient>'
                . '<linearGradient id="tsCopper" x1="0" y1="0" x2="80" y2="56" gradientUnits="userSpaceOnUse"><stop stop-color="#f28c52"/><stop offset="1" stop-color="#c9561e"/></linearGradient></defs>'
                . '<rect x="15" y="7" width="50" height="32" rx="3.5" fill="url(#tsLapScr)" stroke="url(#tsCopper)" stroke-width="2.2"/>'
                . '<path d="M18 10h44v26H18z" fill="#1e293b"/>'
                . '<path d="M18 36L46 10h16v26H18z" fill="#e0672b" fill-opacity="0.28"/>'
                . '<path d="M8 40.5h64l-3.5 5.5H11.5L8 40.5z" fill="url(#tsCopper)"/>'
                . '<rect x="34" y="40.5" width="12" height="1.8" rx="0.9" fill="#1e293b"/>'
                . '</svg>',
        ),
        array(
            'title'  => 'Смартфоны',
            'slugs'  => array( 'smartfony', 'smartphones', 'telefony' ),
            'search' => 'Смартфон',
            'svg'    => '<svg viewBox="0 0 80 56" width="76" height="54" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<defs><linearGradient id="tsPhBack" x1="20" y1="6" x2="46" y2="50" gradientUnits="userSpaceOnUse"><stop stop-color="#f2955e"/><stop offset="1" stop-color="#c4511a"/></linearGradient></defs>'
                . '<rect x="21" y="6" width="23" height="43" rx="4" transform="rotate(-6 21 6)" fill="url(#tsPhBack)" stroke="#9a3b0e" stroke-width="1.2"/>'
                . '<rect x="24" y="10" width="7" height="11" rx="2" transform="rotate(-6 24 10)" fill="#1e293b"/>'
                . '<circle cx="27.2" cy="13" r="1.6" fill="#f2955e"/><circle cx="27.8" cy="17.5" r="1.6" fill="#f2955e"/>'
                . '<rect x="38" y="6" width="23" height="43" rx="4" transform="rotate(5 38 6)" fill="#0f172a" stroke="#e0672b" stroke-width="1.8"/>'
                . '<path d="M40.5 9.5l18 1.5-2.8 33-18-1.5 2.8-33z" fill="#1e293b"/>'
                . '<path d="M40.5 9.5l18 1.5-14 31.5-4-33z" fill="#e0672b" fill-opacity="0.35"/>'
                . '</svg>',
        ),
        array(
            'title'  => 'Телевизоры',
            'slugs'  => array( 'televizory', 'tv' ),
            'search' => 'Телевизор',
            'svg'    => '<svg viewBox="0 0 80 56" width="76" height="54" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<rect x="11" y="7" width="58" height="35" rx="3" fill="#0f172a" stroke="#d96226" stroke-width="2.2"/>'
                . '<rect x="14" y="10" width="52" height="29" fill="#1e293b"/>'
                . '<path d="M14 39L50 10h16v29H14z" fill="#e0672b" fill-opacity="0.26"/>'
                . '<path d="M26 48l5-6m23 6l-5-6m-25 6h32" stroke="#d96226" stroke-width="2.4" stroke-linecap="round"/>'
                . '</svg>',
        ),
        array(
            'title'  => 'Холодильники',
            'slugs'  => array( 'holodilniki', 'kholodilniki', 'fridges' ),
            'search' => 'Холодильник',
            'svg'    => '<svg viewBox="0 0 80 56" width="76" height="54" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<defs><linearGradient id="tsFridge" x1="25" y1="4" x2="55" y2="52" gradientUnits="userSpaceOnUse"><stop stop-color="#f6ad82"/><stop offset="1" stop-color="#c95a22"/></linearGradient></defs>'
                . '<rect x="25" y="4" width="30" height="47" rx="3.5" fill="url(#tsFridge)" stroke="#9a3b0e" stroke-width="1.6"/>'
                . '<line x1="25" y1="22" x2="55" y2="22" stroke="#7c2d12" stroke-width="1.8"/>'
                . '<line x1="30" y1="11" x2="30" y2="18" stroke="#1e293b" stroke-width="2.4" stroke-linecap="round"/>'
                . '<line x1="30" y1="26" x2="30" y2="37" stroke="#1e293b" stroke-width="2.4" stroke-linecap="round"/>'
                . '<rect x="44" y="11" width="6" height="4" rx="1" fill="#1e293b"/>'
                . '</svg>',
        ),
        array(
            'title'  => 'Комплектующие ПК',
            'slugs'  => array( 'komplektuyushchie-pk', 'komplektuyushchie', 'pc-parts' ),
            'search' => 'ПК',
            'svg'    => '<svg viewBox="0 0 80 56" width="76" height="54" fill="none" xmlns="http://www.w3.org/2000/svg">'
                . '<path d="M10 14v28" stroke="#94a3b8" stroke-width="2.6" stroke-linecap="round"/>'
                . '<rect x="12" y="15" width="56" height="26" rx="4" fill="#1e293b" stroke="#e0672b" stroke-width="2.2"/>'
                . '<rect x="20" y="41" width="22" height="3" rx="1" fill="#e0672b"/>'
                . '<circle cx="24" cy="28" r="7.5" fill="#0f172a" stroke="#f28c52" stroke-width="1.8"/>'
                . '<circle cx="40" cy="28" r="7.5" fill="#0f172a" stroke="#f28c52" stroke-width="1.8"/>'
                . '<circle cx="56" cy="28" r="7.5" fill="#0f172a" stroke="#f28c52" stroke-width="1.8"/>'
                . '<circle cx="24" cy="28" r="2.2" fill="#e0672b"/><circle cx="40" cy="28" r="2.2" fill="#e0672b"/><circle cx="56" cy="28" r="2.2" fill="#e0672b"/>'
                . '</svg>',
        ),
    );

    $cards_html = '';

    foreach ( $items as $item ) {
        $found_term = get_term_by( 'name', $item['title'], 'product_cat' );
        if ( ! $found_term ) {
            foreach ( $item['slugs'] as $slug ) {
                $found_term = get_term_by( 'slug', $slug, 'product_cat' );
                if ( $found_term ) {
                    break;
                }
            }
        }

        $url = add_query_arg( array( 's' => $item['search'], 'post_type' => 'product' ), home_url( '/' ) );
        if ( $found_term && ! is_wp_error( $found_term ) ) {
            $term_link = get_term_link( $found_term );
            if ( ! is_wp_error( $term_link ) ) {
                $url = $term_link;
            }
        }

        $cards_html .= sprintf(
            '<a class="technoshop-popcat-card" href="%1$s">' .
                '<div class="technoshop-popcat-media">%2$s</div>' .
                '<div class="technoshop-popcat-name"><span>%3$s</span> <span class="technoshop-popcat-arrow">&rarr;</span></div>' .
            '</a>',
            esc_url( $url ),
            $item['svg'],
            esc_html( $item['title'] )
        );
    }

    return '<section class="technoshop-popcats">' .
        '<div class="technoshop-popcats-header"><h2 class="technoshop-popcats-title">Популярные категории</h2></div>' .
        '<div class="technoshop-popcats-grid">' . $cards_html . '</div>' .
    '</section>';
}
add_shortcode( 'technoshop_popular_categories', 'technoshop_popular_categories_shortcode' );

// Рекурсивное дерево категорий для выпадающего списка
function technoshop_build_category_options_tree( $children_map, $parent_id, $depth, $current_id ) {
    if ( empty( $children_map[ $parent_id ] ) ) {
        return '';
    }

    $html   = '';
    $indent = str_repeat( '&nbsp;&nbsp;&nbsp;', $depth );

    foreach ( $children_map[ $parent_id ] as $term ) {
        $term_link = get_term_link( $term );
        if ( is_wp_error( $term_link ) ) {
            continue;
        }

        $tid   = absint( $term->term_id );
        $html .= sprintf(
            '<option value="%1$s"%2$s>%3$s%4$s (%5$d)</option>',
            esc_url( $term_link ),
            selected( $current_id, $tid, false ),
            $indent,
            esc_html( $term->name ),
            absint( $term->count )
        );

        if ( ! empty( $children_map[ $tid ] ) ) {
            $html .= technoshop_build_category_options_tree( $children_map, $tid, $depth + 1, $current_id );
        }
    }

    return $html;
}

// Фильтры каталога
function technoshop_render_category_dropdown_filter() {
    static $rendered = false;
    if ( $rendered ) {
        return;
    }

    if ( ! taxonomy_exists( 'product_cat' ) ) {
        return;
    }

    $terms = get_terms(
        array(
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
            'orderby'    => 'name',
            'order'      => 'ASC',
        )
    );

    if ( is_wp_error( $terms ) || empty( $terms ) ) {
        return;
    }

    $valid_terms = array();
    $valid_ids   = array();

    foreach ( $terms as $term ) {
        $slug_lower = strtolower( (string) $term->slug );
        $name_lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $term->name, 'UTF-8' ) : strtolower( (string) $term->name );
        if ( 'uncategorized' === $slug_lower || 'misc' === $slug_lower || 'misc' === $name_lower ) {
            continue;
        }

        $tid                 = absint( $term->term_id );
        $valid_terms[ $tid ] = $term;
        $valid_ids[ $tid ]   = true;
    }

    if ( empty( $valid_terms ) ) {
        return;
    }

    $children_map = array();
    foreach ( $valid_terms as $term ) {
        $parent_id = absint( $term->parent );
        if ( $parent_id > 0 && ! isset( $valid_ids[ $parent_id ] ) ) {
            $parent_id = 0;
        }
        $children_map[ $parent_id ][] = $term;
    }

    $shop_url       = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
    $current_cat_id = ( function_exists( 'is_product_category' ) && is_product_category() ) ? absint( get_queried_object_id() ) : 0;

    $options_html  = sprintf(
        '<option value="%1$s"%2$s>%3$s</option>',
        esc_url( $shop_url ),
        selected( 0, $current_cat_id, false ),
        esc_html__( 'Все категории', 'technoshop' )
    );
    $options_html .= technoshop_build_category_options_tree( $children_map, 0, 0, $current_cat_id );

    $rendered = true;

    echo '<section class="widget technoshop-catalog-filter-widget">';
    echo '<h2 class="widget-title">' . esc_html__( 'Категория', 'technoshop' ) . '</h2>';
    echo '<select class="technoshop-category-select" aria-label="' . esc_attr__( 'Фильтр по категории', 'technoshop' ) . '" onchange="if(this.value){window.location.href=this.value;}">';
    echo $options_html;
    echo '</select>';
    echo '</section>';
}

// Скрываем фильтры по цвету, памяти и хранилищу
function technoshop_is_hidden_attribute_filter( $attribute, $title = '' ) {
    $raw      = trim( $attribute . ' ' . $title );
    $haystack = function_exists( 'mb_strtolower' ) ? mb_strtolower( $raw, 'UTF-8' ) : strtolower( $raw );

    return (bool) preg_match( '/(цвет|color|colour|cvet|tsvet|память|memory|pamyat|ram|ozu|озу|хранилищ|storage|hranilish|rom|ssd|hdd|накопител)/u', $haystack );
}

// Вставляем список категорий сразу после фильтра цены
function technoshop_filter_sidebar_widgets_display( $instance, $widget, $args ) {
    if ( $widget instanceof \WC_Widget_Price_Filter ) {
        ob_start();
        $widget->widget( $args, $instance );
        echo ob_get_clean();

        if ( empty( $args['id'] ) || 'woo-sidebar' === $args['id'] ) {
            technoshop_render_category_dropdown_filter();
        }

        return false;
    }

    if ( $widget instanceof \WC_Widget_Layered_Nav ) {
        $attr_slug = isset( $instance['attribute'] ) ? (string) $instance['attribute'] : '';
        $title     = isset( $instance['title'] ) ? (string) $instance['title'] : '';

        if ( technoshop_is_hidden_attribute_filter( $attr_slug, $title ) ) {
            return false;
        }
    }

    return $instance;
}
add_filter( 'widget_display_callback', 'technoshop_filter_sidebar_widgets_display', 20, 3 );

// Перевод текста пустой корзины на русский
function technoshop_translate_empty_cart_content( $content ) {
    if ( false !== stripos( $content, 'Your cart is' ) ) {
        $content = str_ireplace(
            array( 'Your cart is currently empty!', 'Your cart is currently empty', 'Your cart is empty!', 'Your cart is empty' ),
            'Ваша корзина пуста',
            $content
        );
    }
    return $content;
}
add_filter( 'the_content', 'technoshop_translate_empty_cart_content', 20 );

function technoshop_translate_empty_cart_gettext( $translated, $text ) {
    if ( in_array( $text, array( 'Your cart is empty', 'Your cart is empty!', 'Your cart is currently empty!', 'Your cart is currently empty' ), true ) ) {
        return 'Ваша корзина пуста';
    }
    return $translated;
}
add_filter( 'gettext', 'technoshop_translate_empty_cart_gettext', 20, 2 );

function technoshop_translate_empty_cart_dynamic_js() {
    if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
        return;
    }
    ?>
    <script>
    (function () {
        function fixEmptyCartTitle() {
            document.querySelectorAll('.wc-block-cart__empty-cart__title, .cart-empty').forEach(function (el) {
                if (/your cart is( currently)? empty!?/i.test(el.textContent)) {
                    el.textContent = el.textContent.replace(/your cart is( currently)? empty!?/i, 'Ваша корзина пуста');
                }
            });
        }
        fixEmptyCartTitle();
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(fixEmptyCartTitle).observe(document.body, { childList: true, subtree: true });
        }
    })();
    </script>
    <?php
}
add_action( 'wp_footer', 'technoshop_translate_empty_cart_dynamic_js', 30 );

// Мобильное меню
function technoshop_render_mobile_drawer_menu() {
    $home_url     = home_url( '/' );
    $shop_url     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : $home_url;
    $cart_url     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
    $account_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
    $wishlist_url = function_exists( 'technoshop_get_wishlist_url' ) ? technoshop_get_wishlist_url() : home_url( '/wishlist/' );

    $cats_html = '';
    if ( taxonomy_exists( 'product_cat' ) ) {
        $terms = get_terms(
            array(
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
                'parent'     => 0,
                'orderby'    => 'name',
                'order'      => 'ASC',
            )
        );

        if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
            foreach ( $terms as $term ) {
                $slug_lower = strtolower( (string) $term->slug );
                $name_lower = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $term->name, 'UTF-8' ) : strtolower( (string) $term->name );
                if ( 'uncategorized' === $slug_lower || 'misc' === $slug_lower || 'misc' === $name_lower ) {
                    continue;
                }

                $link = get_term_link( $term );
                if ( is_wp_error( $link ) ) {
                    continue;
                }

                $cats_html .= sprintf(
                    '<li><a href="%1$s"><span>%2$s</span><span class="ts-mob-cat-count">%3$d</span></a></li>',
                    esc_url( $link ),
                    esc_html( $term->name ),
                    absint( $term->count )
                );
            }
        }
    }
    ?>
    <template id="technoshop-mobile-drawer-tpl">
        <div class="technoshop-mobile-drawer">
            <div class="ts-mob-section">
                <div class="ts-mob-heading">Навигация</div>
                <ul class="ts-mob-list">
                    <li><a href="<?php echo esc_url( $home_url ); ?>">Главная</a></li>
                    <li><a href="<?php echo esc_url( $shop_url ); ?>">Каталог товаров</a></li>
                    <li><a href="<?php echo esc_url( $wishlist_url ); ?>">Избранное</a></li>
                    <li><a href="<?php echo esc_url( $cart_url ); ?>">Корзина</a></li>
                    <li><a href="<?php echo esc_url( $account_url ); ?>">Мой аккаунт</a></li>
                </ul>
            </div>

            <?php if ( '' !== $cats_html ) : ?>
            <div class="ts-mob-section">
                <div class="ts-mob-heading">Категории каталога</div>
                <ul class="ts-mob-list ts-mob-cats">
                    <?php echo $cats_html; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </template>
    <script>
    (function () {
        function injectMobileDrawer() {
            var tpl = document.getElementById('technoshop-mobile-drawer-tpl');
            if (!tpl || document.querySelector('.technoshop-mobile-drawer')) {
                return;
            }
            var closeBtn = document.querySelector('header button.close, .mobile-header button.close, .main-menu-modal button.close');
            var target =
                document.querySelector('.main-menu-modal .mobile-menu') ||
                document.querySelector('.mobile-menu-wrapper .mobile-menu') ||
                document.querySelector('.main-menu-modal') ||
                document.querySelector('#mobile-site-navigation') ||
                document.querySelector('.mobile-navigation') ||
                (closeBtn ? closeBtn.parentElement : null);

            if (target) {
                target.appendChild(tpl.content.cloneNode(true));
            }
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', injectMobileDrawer);
        } else {
            injectMobileDrawer();
        }
    })();
    </script>
    <?php
}
add_action( 'wp_footer', 'technoshop_render_mobile_drawer_menu', 25 );

// Убираем вкладку Детали на странице товара
function technoshop_remove_product_details_tab( $tabs ) {
    unset( $tabs['additional_information'] );
    return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'technoshop_remove_product_details_tab', 98 );

// Убираем вкладку Загрузки из личного кабинета
function technoshop_remove_downloads_account_tab( $items ) {
    unset( $items['downloads'] );
    return $items;
}
add_filter( 'woocommerce_account_menu_items', 'technoshop_remove_downloads_account_tab', 20 );

// Оставляем сортировку только по умолчанию и по цене
function technoshop_custom_catalog_orderby( $options ) {
    return array(
        'menu_order' => __( 'По умолчанию', 'technoshop' ),
        'price'      => __( 'Цена: по возрастанию', 'technoshop' ),
        'price-desc' => __( 'Цена: по убыванию', 'technoshop' ),
    );
}
add_filter( 'woocommerce_catalog_orderby', 'technoshop_custom_catalog_orderby', 20 );

// Скрываем уведомление о подтверждении почты в заказах
function technoshop_hide_orders_verify_email_banner() {
    if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
        return;
    }
    ?>
    <script>
    (function () {
        function hideVerifyBanner() {
            document.querySelectorAll('.woocommerce-MyAccount-content .woocommerce-info, .woocommerce-MyAccount-content .wc-block-components-notice-banner').forEach(function (el) {
                var txt = (el.textContent || '');
                if (/Подтвердите адрес электронной почты|Подтвердить адрес эл\. почты|verify your email/i.test(txt)) {
                    el.style.setProperty('display', 'none', 'important');
                }
            });
        }
        hideVerifyBanner();
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(hideVerifyBanner).observe(document.body, { childList: true, subtree: true });
        }
    })();
    </script>
    <?php
}
add_action( 'wp_footer', 'technoshop_hide_orders_verify_email_banner', 30 );

function technoshop_fix_checkout_create_account_label() {
    ?>
    <script>
    (function () {
        function fixCheckoutUI() {
            var checkout = document.querySelector('.wc-block-checkout, .wp-block-woocommerce-checkout');
            if (!checkout) {
                return;
            }

            var labels = checkout.querySelectorAll('.wc-block-checkout__create-account .wc-block-components-checkbox__label, .wc-block-components-checkbox__label');
            labels.forEach(function (el) {
                if (el.querySelector('input')) {
                    return;
                }
                var text = (el.textContent || '').trim();
                if (/^Создать уч[её]тную запись в$/i.test(text)) {
                    el.textContent = 'Создать учётную запись в TechnoShop';
                }
            });

            if (window.innerWidth <= 919) {
                var summaryBlocks = checkout.querySelectorAll('.wp-block-woocommerce-checkout-order-summary-block');
                if (summaryBlocks.length > 1) {
                    for (var i = 1; i < summaryBlocks.length; i++) {
                        summaryBlocks[i].style.display = 'none';
                    }
                } else {
                    var summaryInner = checkout.querySelectorAll('.wc-block-components-order-summary');
                    if (summaryInner.length > 1) {
                        for (var j = 1; j < summaryInner.length; j++) {
                            var parentBlock = summaryInner[j].closest('.wc-block-components-totals-wrapper') || summaryInner[j];
                            parentBlock.style.display = 'none';
                        }
                    }
                }
            }
        }
        fixCheckoutUI();
        if (typeof MutationObserver !== 'undefined') {
            new MutationObserver(fixCheckoutUI).observe(document.body, { childList: true, subtree: true });
        }
        window.addEventListener('resize', fixCheckoutUI);
    })();
    </script>
    <?php
}
add_action( 'wp_footer', 'technoshop_fix_checkout_create_account_label', 30 );
