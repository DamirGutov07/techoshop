<?php
/**
 * Theme Headep
 * DOCTYPE hook 
 * @hooked best_shop_doctype
 */
do_action( 'best_shop_doctype' );
?>
<head itemscope itemtype="https://schema.org/WebSite">
<?php
/**
 * Before wp_head
 * 
 * @hooked best_shop_head
 */
do_action( 'best_shop_before_wp_head' );
wp_head();
?>
</head>

<body <?php body_class(); ?> itemscope itemtype="https://schema.org/WebPage">
<?php
wp_body_open();
/**
 * Before Header
 * 
 * @hooked best_shop_page_start 
 */
do_action( 'best_shop_before_header' );

/**
 * Header
 */


$best_shop_header_layout = best_shop_get_header_style();

//if header layout is customizer or empty, get customizer setting
if ( $best_shop_header_layout === 'customizer-setting' || $best_shop_header_layout === '' ) {
  $best_shop_header_layout = best_shop_get_setting( 'header_layout' );
}

//if woocommerce not installed, set layout to default
if ( !class_exists( 'WooCommerce' ) && $best_shop_header_layout === 'woocommerce-bar' ) {
  $best_shop_header_layout = 'default';
}

?>
<header id="masthead" class="site-header style-one 
        <?php if ($best_shop_header_layout==='transparent-header') { 
            echo esc_attr($best_shop_header_layout); 
        } if($best_shop_header_layout==='woocommerce-bar'){
            echo esc_attr(" header-no-border "); 
        }
        if ($best_shop_header_layout==='woocommerce-bar'){
            echo esc_attr(' hide-menu-cart ');
        }
                                     
        ?>"
        itemscope itemtype="https://schema.org/WPHeader">
  <?php if(best_shop_get_setting('enable_top_bar')): ?>
  <div class="top-bar-menu">
    <div class="container">
      <div class="left-menu">
        <?php

        if ( best_shop_get_setting( 'top_bar_left_content' ) === 'menu' ) {

          wp_nav_menu( array( 'container_class' => 'top-bar-menu',
            'theme_location' => 'top-bar-left-menu',
            'depth' => 1,
          ) );

        } elseif ( best_shop_get_setting( 'top_bar_left_content' ) === 'contacts' ) {
            ?>
        <ul>
          <?php if (best_shop_get_setting('phone_number')!=''): ?>
          <li><?php echo esc_html(best_shop_get_setting('phone_title')).esc_html(best_shop_get_setting('phone_number')) ; ?></li>
          <?php endif; ?>
          <?php if (best_shop_get_setting('address')!=''): ?>
          <li><?php echo esc_html(best_shop_get_setting('address_title')).esc_html(best_shop_get_setting('address')) ; ?></li>
          <?php endif; ?>
          <?php if (best_shop_get_setting('mail_description')!=''): ?>
          <li><?php echo esc_html(best_shop_get_setting('mail_title')).esc_html(best_shop_get_setting('mail_description')) ; ?></li>
          <?php endif; ?>
        </ul>
        <?php
        } elseif ( best_shop_get_setting( 'top_bar_left_content' ) === 'text' ) {
            ?>
        <ul>
          <li><?php echo esc_html((best_shop_get_setting('top_bar_left_text')) ); ?></li>
        </ul>
        <?php
        }


        ?>
      </div>
      <div class="right-menu">
        <?php
        if ( best_shop_get_setting( 'top_bar_right_content' ) === 'menu' ) {
          wp_nav_menu( array( 'container_class' => 'top-bar-menu',
            'theme_location' => 'top-bar-right-menu',
            'depth' => 1,
          ) );
        } elseif ( best_shop_get_setting( 'top_bar_right_content' ) === 'social' ) {

          best_shop_social_links( true );

        } elseif ( best_shop_get_setting( 'top_bar_right_content' ) === 'menu_social' ) {

          wp_nav_menu( array( 'container_class' => 'top-bar-menu',
            'theme_location' => 'top-bar-right-menu',
            'depth' => 1,
          ) );

          best_shop_social_links( true );

        }

        ?>
      </div>
    </div>
  </div>
  <?php endif; /* end top bar*/ ?>
  <div class=" <?php if(best_shop_get_setting('menu_layout') === 'default' ) { echo 'main-menu-wrap'; } else { echo 'burger-banner'; } ?> ">
    <div class="container">
      <div class="header-wrapper">
        <?php
        /**
         * Site Branding 
         */
        best_shop_site_branding();
        ?>
        <div class="nav-wrap">
          <?php if(best_shop_get_setting('menu_layout') === 'default' ) { ?>
          <div class="header-left">
            <div class="technoshop-header-info">
              <div class="technoshop-header-badges">
                <div class="technoshop-header-badge">
                  <span class="technoshop-header-badge-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                  </span>
                  <div class="technoshop-header-badge-text">
                    <strong>Гарантия 1 год</strong>
                    <span>официальный сервис</span>
                  </div>
                </div>
              </div>

              <div class="technoshop-header-location">
                <span class="technoshop-header-loc-icon" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div class="technoshop-header-loc-text">
                  <strong>г. Москва, ул. Ленина, 15</strong>
                  <span>Самовывоз и шоурум</span>
                </div>
              </div>

              <div class="technoshop-header-contacts">
                <a class="technoshop-header-phone" href="tel:+78005553535">8 (800) 555-35-35</a>
                <div class="technoshop-header-hours">
                  <span class="technoshop-header-status-dot" aria-hidden="true"></span>
                  <span>Ежедневно 09:00–21:00</span>
                </div>
              </div>
            </div>
          </div>
          <div class="header-right">
            <?php
            /**
             * Header Search 
             */
            best_shop_header_search();
            ?>
          </div>
          <?php } else { ?>
          <div class="banner header-right">
            <?php echo '<img src='.esc_url( best_shop_get_setting('header_banner_img')).'>'; ?>
          </div>
          <?php } ?>
        </div>
        <!-- #site-navigation --> 
      </div>
    </div>
  </div>
  <?php
  if ( best_shop_get_setting( 'menu_layout' ) === 'full_width' ) {
    ?>
  
  <!--Burger header-->
  <div class="burger main-menu-wrap">
    <div class="container">
      <div class="header-wrapper">
        <div class="nav-wrap">
          <div class="header-left">
            <div class="technoshop-header-info">
              <div class="technoshop-header-badges">
                <div class="technoshop-header-badge">
                  <span class="technoshop-header-badge-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>
                  </span>
                  <div class="technoshop-header-badge-text">
                    <strong>Гарантия 1 год</strong>
                    <span>официальный сервис</span>
                  </div>
                </div>
              </div>

              <div class="technoshop-header-location">
                <span class="technoshop-header-loc-icon" aria-hidden="true">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div class="technoshop-header-loc-text">
                  <strong>г. Москва, ул. Ленина, 15</strong>
                  <span>Самовывоз и шоурум</span>
                </div>
              </div>

              <div class="technoshop-header-contacts">
                <a class="technoshop-header-phone" href="tel:+78005553535">8 (800) 555-35-35</a>
                <div class="technoshop-header-hours">
                  <span class="technoshop-header-status-dot" aria-hidden="true"></span>
                  <span>Ежедневно 09:00–21:00</span>
                </div>
              </div>
            </div>
          </div>
          <div class="header-right">
            <?php
            /**
             * Header Search 
             */
            best_shop_header_search();
            ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- #site-navigation -->
  
  <?php
  }

  /**
   * Mobile navigation
   */
  best_shop_mobile_navigation();


  if ( class_exists( 'WooCommerce' ) && $best_shop_header_layout === 'woocommerce-bar' ) {
    ?>
  <div class="woocommerce-bar">
    <nav>
      <div class="container">
        <?php
        best_shop_product_category_list();
        best_shop_product_search();
        best_shop_cart_wishlist_myacc();
        ?>
      </div>
    </nav>
  </div>
  <?php

  }

  ?>
</header>
<!-- #masthead -->

<?php

/**
 * * @hooked best_shop_primary_page_header - 10
 */
do_action( 'best_shop_before_posts_content' );


if (best_shop_get_setting('preloader_enabled')){
?>

<div class="preloader-center">
     <div class="preloader-ring"></div>
     <span><?php echo esc_html__("loading...", "technoshop"); ?></span>
</div>
<?php
}

