<?php
$ecommerce_setting   = getECommerceSetting();
$content_hide_show   = json_decode(isset($ecommerce_setting->homepage_content_show_hide) && $ecommerce_setting->homepage_content_show_hide ? $ecommerce_setting->homepage_content_show_hide : '');
$closable_notice     = json_decode(isset($ecommerce_setting->closable_notice) && $ecommerce_setting->closable_notice ? $ecommerce_setting->closable_notice : '');
?>
<link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
<!-- Modern Hero Slider with Animations for BS Interior Design -->
<section class="hero-section">
    <div class="hero-slider-container">
        <div class="swiper hero-main-slider">
            <div class="swiper-wrapper">

                <?php
                // Fetch active banners from the database
                $banners = $this->db->order_by('sort_id', 'ASC')
                                    ->get_where('tbl_banners', ['status' => 'Enable', 'del_status' => 'Live'])
                                    ->result();
                
                if(!empty($banners)):
                    foreach($banners as $banner):
                        $banner_image = rawurlencode((string) $banner->banner_img);
                ?>
                    <div class="swiper-slide hero-slide">
                        <div class="slide-bg" 
                             style="background-image: url('<?php echo base_url('uploads/eCommerce/banners/'.$banner_image); ?>');" 
                             role="img" 
                             aria-label="<?php echo htmlspecialchars($banner->banner_heading); ?>">
                        </div>
                        <div class="container">
                            <div class="row">
                                <div class="col-lg-7">
                                    <div class="hero-content animated-content">
                                        <h1 class="animate-slide-up" data-delay="0.2s">
                                            <?php echo htmlspecialchars($banner->banner_heading); ?>
                                        </h1>
                                        <p class="animate-slide-up" data-delay="0.4s">
                                            <?php echo htmlspecialchars($banner->banner_title); ?>
                                        </p>
                                        <?php if(!empty($banner->button_text) && !empty($banner->button_link)): ?>
                                            <div class="hero-btn animate-slide-up" data-delay="0.6s">
                                                <a class="cta-button pulse-animation" href="<?php echo $banner->button_link; ?>">
                                                    <?php echo $banner->button_text; ?>
                                                    <span class="btn-arrow"><i class="las la-arrow-right"></i></span>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php
                    endforeach;
                endif;
                ?>

            </div>

            <!-- Add Pagination -->
            <div class="swiper-pagination"></div>

            <!-- Navigation buttons -->
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
        </div>
    </div>
</section>



<!-- Closable Notice -->
<?php if($closable_notice && $closable_notice->closable_notice_status == 'Enable' && $closable_notice->closable_notice_text){?>
<section class="closable-notice-section">
    <div class="container">
        <div class="notice-container">
            <div class="notice-icon">
                <i class="las la-bullhorn"></i>
            </div>
            <div class="notice-text-wrapper">
                <div class="notice-text-marquee">
                    <span><?php echo escape_output($closable_notice->closable_notice_text);?></span>
                </div>
            </div>
            <div class="notice-close" id="closeNotice">
                <i class="las la-times"></i>
            </div>
        </div>
    </div>
</section>
<?php } ?>

<!-- Top Category -->
<?php if(isset($content_hide_show->top_category) && $content_hide_show->top_category !='' && $top_sale_category){?>
<section class="top-categories-section section-spacing">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title"><?php echo lang('Top_Category_this_week');?></h2>
            <div class="section-divider"></div>
        </div>
        <div class="categories-slider">
            <div class="swiper top-categories-slider">
                <div class="swiper-wrapper">
                    <?php 
                    if($top_sale_category){
                        foreach($top_sale_category as $category){
                    ?>
                    <div class="swiper-slide">
                        <a href="<?php echo base_url();?>e-category/<?php echo $this->custom->encrypt_decrypt($category->category_id, 'encrypt'); ?>" class="category-card">
                            <div class="category-image">
                                <div class="image-wrapper">
                                    <?php if($category->item_photo){?>
                                    <img loading="lazy" src="<?php echo base_url()?>uploads/items/<?php echo $category->item_photo;?>" alt="category" class="category-img">
                                    <?php }else{?>
                                    <img loading="lazy" src="<?php echo base_url()?>uploads/site_settings/default-picture.png" alt="category" class="category-img">
                                    <?php }?>
                                    <div class="category-overlay"></div>
                                </div>
                            </div>
                            <div class="category-content">
                                <?php if($category->parent_name){?>
                                    <h4><?php echo escape_output($category->parent_name . '('. $category->item_name);?></h4>
                                <?php } else {?>
                                    <h4><?php echo escape_output($category->item_name);?></h4>
                                <?php } ?>
                                <p class="orders-count">Orders over <?php echo getAmtCustomMain(floatval($category->item_sale_price) * floatval($category->total_sold)); ?></p>
                            </div>
                        </a>
                    </div>
                    <?php }} ?>
                </div>
                <!-- Add navigation -->
                <div class="swiper-button-next-custom"></div>
                <div class="swiper-button-prev-custom"></div>
            </div>
        </div>
    </div>
</section>
<?php } ?>

<!-- Flash Sales -->
<?php if(isset($content_hide_show->flash_sale) && $content_hide_show->flash_sale !='' && $flash_sales){?>
<section class="flash-sales-section section-spacing">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title"><?php echo $flash_sales[0]->flash_sale_title;?></h2>
            <div class="section-divider"></div>
        </div>
        
        <div class="flash-sale-header">
            <div class="countdown-wrapper">
                <div class="countdown-label">Sale Ends In:</div>
                <div class="countdown-timer" id="flashSaleCountdown" data-end="<?php echo $flash_sales[0]->end_date; ?>">
                    <div class="time-unit">
                        <span class="time-value" id="count_day">00</span>
                        <span class="time-label">Days</span>
                    </div>
                    <div class="time-separator">:</div>
                    <div class="time-unit">
                        <span class="time-value" id="count_hour">00</span>
                        <span class="time-label">Hours</span>
                    </div>
                    <div class="time-separator">:</div>
                    <div class="time-unit">
                        <span class="time-value" id="count_minute">00</span>
                        <span class="time-label">Minutes</span>
                    </div>
                    <div class="time-separator">:</div>
                    <div class="time-unit">
                        <span class="time-value" id="count_second">00</span>
                        <span class="time-label">Seconds</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="flash-products-slider">
            <div class="swiper flash-sales-slider">
                <div class="swiper-wrapper">
                    <?php 
                    if($flash_sales){
                        foreach($flash_sales as $sale){
                    ?>
                    <div class="swiper-slide">
                        <div class="product-card flash-sale-product">
                            <div class="product-badge flash-badge">Sale</div>
                            <div class="product-image">
                                <?php
                                $file_path = FCPATH . 'uploads/items/'. $sale->item_photo;
                                if(file_exists($file_path) && $sale->item_photo){ 
                                ?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/items/<?php echo $sale->item_photo; ?>" alt="product" class="product-img">
                                <?php } else {?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/site_settings/default-picture.png" alt="product" class="product-img">
                                <?php } ?>
                                <div class="product-actions">
                                    <button class="action-btn wishlist-btn" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                                        <i class="bi bi-suit-heart"></i>
                                    </button>
                                    <button class="action-btn quickview-btn open_quickview" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                                        <i class="las la-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="product-content">
                                <a href="<?php echo base_url();?>e-product-details/<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>" class="product-link">
                                    <?php if($sale->parent_name){?>
                                        <h4 class="product-title"><?php echo escape_output($sale->parent_name . '-'. $sale->item_name);?></h4>
                                    <?php } else {?>
                                        <h4 class="product-title"><?php echo escape_output($sale->item_name);?></h4>
                                    <?php } ?>
                                </a>
                                <div class="product-rating">
                                    <div class="stars">
                                        <?php for ($i = 5; $i >= 1; $i--) { ?>  
                                        <span class="star <?php echo ($sale->avg_rating >= $i) ? 'filled' : ''; ?>">
                                            <i class="bi bi-star-fill"></i>
                                        </span>  
                                        <?php } ?>  
                                    </div>
                                    <span class="rating-count">(<?php echo getAmt($sale->avg_rating); ?>)</span>
                                </div>
                                <div class="product-pricing">
                                    <?php 
                                    $org_price = 0;
                                    $discount_amt = removePercentage($sale->discount_price);
                                    if(isPercentage($sale->discount_price)){
                                        $org_price = $sale->sale_price * (100 - intval($discount_amt)) / 100;
                                    }else{
                                        $org_price = $sale->sale_price  - intval($discount_amt);
                                    }
                                    ?>
                                    
                                    <?php if($sale->discount_price){?>
                                        <span class="original-price"><?php echo getAmtCustomMain($sale->sale_price);?></span>
                                    <?php } ?>
                                    <span class="sale-price"><?php echo getAmtCustomMain($org_price);?></span>
                                    
                                    <?php if($sale->discount_price){?>
                                    <div class="discount-percentage">
                                        <?php 
                                        if(isPercentage($sale->discount_price)) {
                                            echo $discount_amt . '% OFF';
                                        } else {
                                            echo getAmtCustomMain($discount_amt) . ' OFF';
                                        }
                                        ?>
                                    </div>
                                    <?php } ?>
                                </div>
                                <button class="add-to-cart-btn" type="button" data-type="<?php echo escape_output($sale->type);?>" data-product-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt');?>" data-sp="<?php echo $this->custom->encrypt_decrypt($org_price, 'encrypt');?>">
                                    <span class="cart-icon">
                                        <i class="bi bi-cart3"></i>
                                    </span>
                                    <?php echo lang('add_cart');?>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php 
                    }}
                    ?>
                </div>
                <!-- Add navigation -->
                <div class="swiper-button-next-custom"></div>
                <div class="swiper-button-prev-custom"></div>
            </div>
        </div>
    </div>
</section>
<?php } ?>

<!-- Best Selling -->
<?php if(isset($content_hide_show->best_selling) && $content_hide_show->best_selling !='' && $top_sale){?>
<section class="best-selling-section section-spacing">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title"><?php echo lang('Best_Selling');?></h2>
            <a href="<?php echo base_url();?>e-product-type/best-selling" class="view-all-link">
                <?php echo lang('See_More');?> <i class="las la-arrow-right"></i>
            </a>
        </div>
        
        <div class="products-grid best-selling-products">
            <?php 
            if($top_sale){
                foreach($top_sale as $sale){
            ?>
            <div class="product-card">
                <div class="product-image">
                    <?php
                    $file_path = FCPATH . 'uploads/items/'. $sale->photo;
                    if(file_exists($file_path) && $sale->photo){ 
                    ?>
                        <img loading="lazy"  src="<?php echo base_url();?>uploads/items/<?php echo $sale->photo; ?>" alt="product" class="product-img">
                    <?php } else {?>
                        <img loading="lazy"  src="<?php echo base_url();?>uploads/site_settings/default-picture.png" alt="product" class="product-img">
                    <?php } ?>
                    <div class="product-actions">
                        <button class="action-btn wishlist-btn" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                            <i class="bi bi-suit-heart"></i>
                        </button>
                        <button class="action-btn quickview-btn open_quickview" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                            <i class="las la-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="product-content">
                    <a href="<?php echo base_url();?>e-product-details/<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>" class="product-link">
                        <?php if($sale->parent_name){?>
                            <h4 class="product-title"><?php echo escape_output($sale->parent_name . '-'. $sale->item_name);?></h4>
                        <?php } else {?>
                            <h4 class="product-title"><?php echo escape_output($sale->item_name);?></h4>
                        <?php } ?>
                    </a>
                    <div class="product-rating">
                        <div class="stars">
                            <?php for ($i = 5; $i >= 1; $i--) { ?>  
                            <span class="star <?php echo ($sale->avg_rating >= $i) ? 'filled' : ''; ?>">
                                <i class="bi bi-star-fill"></i>
                            </span>  
                            <?php } ?>  
                        </div>
                        <span class="rating-count">(<?php echo getAmt($sale->avg_rating); ?>)</span>
                    </div>
                    <div class="product-pricing">
                        <?php 
                        $org_price = 0;
                        $discount_amt = removePercentage($sale->discount_price);
                        if(isPercentage($sale->discount_price)){
                            $org_price = $sale->sale_price * (100 - intval($discount_amt)) / 100;
                        }else{
                            $org_price = $sale->sale_price  - intval($discount_amt);
                        }
                        ?>
                        
                        <?php if($sale->discount_price){?>
                            <span class="original-price"><?php echo getAmtCustomMain($sale->sale_price);?></span>
                        <?php } ?>
                        <span class="sale-price"><?php echo getAmtCustomMain($org_price);?></span>
                    </div>
                    <button class="add-to-cart-btn" type="button" data-type="<?php echo escape_output($sale->type);?>" data-product-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt');?>" data-sp="<?php echo $this->custom->encrypt_decrypt($sale->sale_price, 'encrypt');?>">
                        <span class="cart-icon">
                            <i class="bi bi-cart3"></i>
                        </span>
                        <?php echo lang('add_cart');?>
                    </button>
                </div>
            </div>
            <?php 
            }}
            ?>
        </div>
    </div>
</section>
<?php } ?>

<!-- Latest Best Top -->
<?php if(isset($content_hide_show->latest_best_top) && $content_hide_show->latest_best_top !='' && $latest_sale){?>
<section class="featured-products-section section-spacing">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Popular Collections</h2>
            <div class="section-divider"></div>
        </div>
        
        <div class="featured-tabs">
            <ul class="nav nav-tabs" id="featuredProductsTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="latest-tab" data-bs-toggle="tab" data-bs-target="#latest" type="button" role="tab" aria-controls="latest" aria-selected="true">
                        <?php echo lang('Latest');?>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="bestsellers-tab" data-bs-toggle="tab" data-bs-target="#bestsellers" type="button" role="tab" aria-controls="bestsellers" aria-selected="false">
                        <?php echo lang('Best_Selling');?>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="toprated-tab" data-bs-toggle="tab" data-bs-target="#toprated" type="button" role="tab" aria-controls="toprated" aria-selected="false">
                        <?php echo lang('Top_rated');?>
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="featuredProductsTabContent">
                <!-- Latest Products -->
                <div class="tab-pane fade show active" id="latest" role="tabpanel" aria-labelledby="latest-tab">
                    <div class="products-grid">
                        <?php if($latest_sale){
                            foreach($latest_sale as $key=>$sale){
                        ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php
                                $file_path = FCPATH . 'uploads/items/'. $sale->photo;
                                if(file_exists($file_path) && $sale->photo){ 
                                ?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/items/<?php echo $sale->photo; ?>" alt="product" class="product-img">
                                <?php } else {?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/site_settings/default-picture.png" alt="product" class="product-img">
                                <?php } ?>
                                <div class="product-actions">
                                    <button class="action-btn wishlist-btn" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                                        <i class="bi bi-suit-heart"></i>
                                    </button>
                                    <button class="action-btn quickview-btn open_quickview" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                                        <i class="las la-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="product-content">
                                <a href="<?php echo base_url();?>e-product-details/<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>" class="product-link">
                                    <?php if($sale->parent_name){?>
                                        <h4 class="product-title"><?php echo escape_output($sale->parent_name . '-'. $sale->item_name);?></h4>
                                    <?php } else {?>
                                        <h4 class="product-title"><?php echo escape_output($sale->item_name);?></h4>
                                    <?php } ?>
                                </a>
                                <div class="product-rating">
                                    <div class="stars">
                                        <?php for ($i = 5; $i >= 1; $i--) { ?>  
                                        <span class="star <?php echo ($sale->avg_rating >= $i) ? 'filled' : ''; ?>">
                                            <i class="bi bi-star-fill"></i>
                                        </span>  
                                        <?php } ?>  
                                    </div>
                                    <span class="rating-count">(<?php echo getAmt($sale->avg_rating); ?>)</span>
                                </div>
                                <div class="product-pricing">
                                    <?php 
                                    $org_price = 0;
                                    $discount_amt = removePercentage($sale->discount_price);
                                    if(isPercentage($sale->discount_price)){
                                        $org_price = $sale->sale_price * (100 - intval($discount_amt)) / 100;
                                    }else{
                                        $org_price = $sale->sale_price  - intval($discount_amt);
                                    }
                                    ?>
                                    
                                    <?php if($sale->discount_price){?>
                                        <span class="original-price"><?php echo getAmtCustomMain($sale->sale_price);?></span>
                                    <?php } ?>
                                    <span class="sale-price"><?php echo getAmtCustomMain($org_price);?></span>
                                </div>
                                <button class="add-to-cart-btn" type="button" data-type="<?php echo escape_output($sale->type);?>" data-product-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt');?>" data-sp="<?php echo $this->custom->encrypt_decrypt($sale->sale_price, 'encrypt');?>">
                                    <span class="cart-icon">
                                        <i class="bi bi-cart3"></i>
                                    </span>
                                    <?php echo lang('add_cart');?>
                                </button>
                            </div>
                        </div>
                        <?php } } ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="<?php echo base_url();?>e-product-type/latest-selling" class="view-all-btn">
                            <?php echo lang('See_More');?> <i class="las la-arrow-right"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Best Selling Products -->
                <div class="tab-pane fade" id="bestsellers" role="tabpanel" aria-labelledby="bestsellers-tab">
                    <div class="products-grid">
                        <?php if($top_sale){
                            foreach($top_sale as $key=>$sale){
                                if($key == 8){
                                    break;
                                }
                        ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php
                                $file_path = FCPATH . 'uploads/items/'. $sale->photo;
                                if(file_exists($file_path) && $sale->photo){ 
                                ?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/items/<?php echo $sale->photo; ?>" alt="product" class="product-img">
                                <?php } else {?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/site_settings/default-picture.png" alt="product" class="product-img">
                                <?php } ?>
                                <div class="product-actions">
                                    <button class="action-btn wishlist-btn" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                                        <i class="bi bi-suit-heart"></i>
                                    </button>
                                    <button class="action-btn quickview-btn open_quickview" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                                        <i class="las la-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="product-content">
                                <a href="<?php echo base_url();?>e-product-details/<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>" class="product-link">
                                    <?php if($sale->parent_name){?>
                                        <h4 class="product-title"><?php echo escape_output($sale->parent_name . '-'. $sale->item_name);?></h4>
                                    <?php } else {?>
                                        <h4 class="product-title"><?php echo escape_output($sale->item_name);?></h4>
                                    <?php } ?>
                                </a>
                                <div class="product-rating">
                                    <div class="stars">
                                        <?php for ($i = 5; $i >= 1; $i--) { ?>  
                                        <span class="star <?php echo ($sale->avg_rating >= $i) ? 'filled' : ''; ?>">
                                            <i class="bi bi-star-fill"></i>
                                        </span>  
                                        <?php } ?>  
                                    </div>
                                    <span class="rating-count">(<?php echo getAmt($sale->avg_rating); ?>)</span>
                                </div>
                                <div class="product-pricing">
                                    <?php 
                                    $org_price = 0;
                                    $discount_amt = removePercentage($sale->discount_price);
                                    if(isPercentage($sale->discount_price)){
                                        $org_price = $sale->sale_price * (100 - intval($discount_amt)) / 100;
                                    }else{
                                        $org_price = $sale->sale_price  - intval($discount_amt);
                                    }
                                    ?>
                                    
                                    <?php if($sale->discount_price){?>
                                        <span class="original-price"><?php echo getAmtCustomMain($sale->sale_price);?></span>
                                    <?php } ?>
                                    <span class="sale-price"><?php echo getAmtCustomMain($org_price);?></span>
                                </div>
                                <button class="add-to-cart-btn" type="button" data-type="<?php echo escape_output($sale->type);?>" data-product-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt');?>" data-sp="<?php echo $this->custom->encrypt_decrypt($sale->sale_price, 'encrypt');?>">
                                    <span class="cart-icon">
                                        <i class="bi bi-cart3"></i>
                                    </span>
                                    <?php echo lang('add_cart');?>
                                </button>
                            </div>
                        </div>
                        <?php } } ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="<?php echo base_url();?>e-product-type/best-selling" class="view-all-btn">
                            <?php echo lang('See_More');?> <i class="las la-arrow-right"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Top Rated Products -->
                <div class="tab-pane fade" id="toprated" role="tabpanel" aria-labelledby="toprated-tab">
                    <div class="products-grid">
                        <?php if($top_rated){
                            foreach($top_rated as $key=>$sale){
                        ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php
                                $file_path = FCPATH . 'uploads/items/'. $sale->photo;
                                if(file_exists($file_path) && $sale->photo){ 
                                ?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/items/<?php echo $sale->photo; ?>" alt="product" class="product-img">
                                <?php } else {?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/site_settings/default-picture.png" alt="product" class="product-img">
                                <?php } ?>
                                <div class="product-actions">
                                    <button class="action-btn wishlist-btn" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                                        <i class="bi bi-suit-heart"></i>
                                    </button>
                                    <button class="action-btn quickview-btn open_quickview" data-pro-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>">
                                        <i class="las la-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="product-content">
                                <a href="<?php echo base_url();?>e-product-details/<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt'); ?>" class="product-link">
                                    <?php if($sale->parent_name){?>
                                        <h4 class="product-title"><?php echo escape_output($sale->parent_name . '-'. $sale->item_name);?></h4>
                                    <?php } else {?>
                                        <h4 class="product-title"><?php echo escape_output($sale->item_name);?></h4>
                                    <?php } ?>
                                </a>
                                <div class="product-rating">
                                    <div class="stars">
                                        <?php for ($i = 5; $i >= 1; $i--) { ?>  
                                        <span class="star <?php echo ($sale->avg_rating >= $i) ? 'filled' : ''; ?>">
                                            <i class="bi bi-star-fill"></i>
                                        </span>  
                                        <?php } ?>  
                                    </div>
                                    <span class="rating-count">(<?php echo getAmt($sale->avg_rating); ?>)</span>
                                </div>
                                <div class="product-pricing">
                                    <?php 
                                    $org_price = 0;
                                    $discount_amt = removePercentage($sale->discount_price);
                                    if(isPercentage($sale->discount_price)){
                                        $org_price = $sale->sale_price * (100 - intval($discount_amt)) / 100;
                                    }else{
                                        $org_price = $sale->sale_price  - intval($discount_amt);
                                    }
                                    ?>
                                    
                                    <?php if($sale->discount_price){?>
                                        <span class="original-price"><?php echo getAmtCustomMain($sale->sale_price);?></span>
                                    <?php } ?>
                                    <span class="sale-price"><?php echo getAmtCustomMain($org_price);?></span>
                                </div>
                                <button class="add-to-cart-btn" type="button" data-type="<?php echo escape_output($sale->type);?>" data-product-id="<?php echo $this->custom->encrypt_decrypt($sale->item_id, 'encrypt');?>" data-sp="<?php echo $this->custom->encrypt_decrypt($sale->sale_price, 'encrypt');?>">
                                    <span class="cart-icon">
                                        <i class="bi bi-cart3"></i>
                                    </span>
                                    <?php echo lang('add_cart');?>
                                </button>
                            </div>
                        </div>
                        <?php } } ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="<?php echo base_url();?>e-product-type/top-rated" class="view-all-btn">
                            <?php echo lang('See_More');?> <i class="las la-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php } ?>

<!-- Testimonial/Ratting -->
<?php if(isset($content_hide_show->ratting) && $content_hide_show->ratting !='' && $customer_ratting){?>
<section class="testimonials-section section-spacing">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Customer Reviews</h2>
            <div class="section-divider"></div>
        </div>
        
        <div class="testimonials-slider">
            <div class="swiper testimonials-swiper">
                <div class="swiper-wrapper">
                    <?php if($customer_ratting){
                        foreach($customer_ratting as $key=>$ratting){
                    ?>
                    <div class="swiper-slide">
                        <div class="testimonial-card">
                            <div class="testimonial-content">
                                <div class="quote-icon">
                                    <i class="bi bi-quote"></i>
                                </div>
                                <p class="testimonial-text"><?php echo escape_output($ratting->review);?></p>
                                <div class="testimonial-rating">
                                    <?php for ($i = 5; $i >= 1; $i--) { ?>  
                                    <span class="star <?php echo ($ratting->rating >= $i) ? 'filled' : ''; ?>">
                                        <i class="bi bi-star-fill"></i>
                                    </span>  
                                    <?php } ?> 
                                </div>
                                <div class="customer-name">John Deo</div>
                            </div>
                            <div class="testimonial-product">
                                <?php
                                $file_path = FCPATH . 'uploads/items/'. $ratting->photo;
                                if(file_exists($file_path) && $ratting->photo){ 
                                ?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/items/<?php echo $ratting->photo; ?>" alt="product" class="product-img">
                                <?php } else {?>
                                    <img loading="lazy"  src="<?php echo base_url();?>uploads/site_settings/default-picture.png" alt="product" class="product-img">
                                <?php } ?>
                                <div class="product-info">
                                    <h5><?php echo escape_output($ratting->item_name);?></h5>
                                    <p class="price"><?php echo getAmt($ratting->sale_price);?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php }} ?>
                </div>
                <!-- Add pagination -->
                <div class="swiper-pagination"></div>
            </div>
        </div>
    </div>
</section>
<?php } ?>

<!-- Service Time -->
<?php if($service_time){?>
<section class="services-section section-spacing">
    <div class="container">
        <div class="services-grid">
            <?php foreach($service_time as $time){?>
            <div class="service-card">
                <div class="service-icon">
                    <?php
                    $file_path = FCPATH . 'uploads/eCommerce/frontend/service_image/'. $time->service_image;
                    if(file_exists($file_path) && $time->service_image){ 
                    ?>
                        <img src="<?php echo base_url()?>uploads/eCommerce/frontend/service_image/<?php echo $time->service_image; ?>" alt="service" class="service-img">
                    <?php } else {?>
                        <img src="<?php echo base_url()?>frequent_changing/eCommerce/frontend/images/service-time/Services-1.png" alt="service" class="service-img">
                    <?php } ?>
                </div>
                <div class="service-content">
                    <h4 class="service-title"><?php echo escape_output($time->title);?></h4>
                    <p class="service-description"><?php echo escape_output($time->description);?></p>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</section>
<?php } ?>

<!-- Client Testimonials -->
<section class="testimonial-section section-spacing bg-light">
    <div class="container">
        <div class="section-header text-center mb-5">
            <h2 class="section-title">What Our Kenyan Clients Say</h2>
            <p class="section-subtitle">Real stories from happy BS Interior Design customers across Kenya</p>
        </div>
        <div class="row">
            <!-- Testimonial 1 -->
            <div class="col-md-4 mb-4">
                <div class="testimonial-card p-4 shadow rounded bg-white h-100">
                    <p class="testimonial-text">
                        "BS Interior Design completely transformed my living room. 
                        The team captured my vision perfectly and created a space that feels both modern and welcoming."
                    </p>
                    <div class="testimonial-author mt-3">
                        <strong>Mary N.</strong><br>
                        <small>Westlands, Nairobi</small>
                    </div>
                </div>
            </div>
            <!-- Testimonial 2 -->
            <div class="col-md-4 mb-4">
                <div class="testimonial-card p-4 shadow rounded bg-white h-100">
                    <p class="testimonial-text">
                        "Professional, creative, and detail-oriented. 
                        They redesigned our office and now it inspires productivity every day. 
                        Worth every shilling!"
                    </p>
                    <div class="testimonial-author mt-3">
                        <strong>David K.</strong><br>
                        <small>Upper Hill, Nairobi</small>
                    </div>
                </div>
            </div>
            <!-- Testimonial 3 -->
            <div class="col-md-4 mb-4">
                <div class="testimonial-card p-4 shadow rounded bg-white h-100">
                    <p class="testimonial-text">
                        "From consultation to final setup, BS Interior Design was amazing. 
                        They transformed our home in Mombasa into a luxurious haven we’re proud of."
                    </p>
                    <div class="testimonial-author mt-3">
                        <strong>Fatma A.</strong><br>
                        <small>Mombasa, Kenya</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Floating WhatsApp Button -->
<div class="whatsapp-float">
    <a href="https://wa.me/2348147573165" target="_blank" class="whatsapp-link">
        <i class="bi bi-whatsapp"></i>
        <span>Chat with Us</span>
    </a>
</div>


<!-- JavaScript for Enhanced Functionality -->
<script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all sliders
    initSliders();
    
    // Initialize countdown timer
    initCountdown();
    
    // Initialize animations
    initAnimations();
    
    // Close notice functionality
    const closeNotice = document.getElementById('closeNotice');
    if (closeNotice) {
        closeNotice.addEventListener('click', function() {
            this.closest('.closable-notice-section').style.display = 'none';
        });
    }
});

function initSliders() {
    // Hero Slider with unique animations
    const heroSlider = new Swiper('.hero-main-slider', {
        loop: true,
        speed: 1000,
        autoplay: {
            delay: 4000,
            disableOnInteraction: false,
        },
        effect: 'fade',
        fadeEffect: { crossFade: true },
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
        on: {
            init: function() {
                resetHeroAnimations();
                playHeroAnimations();
            },
            slideChangeTransitionStart: function() {
                resetHeroAnimations();
            },
            slideChangeTransitionEnd: function() {
                playHeroAnimations();
            }
        }
    });

    // Categories Slider
    const categoriesSlider = new Swiper('.top-categories-slider', {
        slidesPerView: 2,
        spaceBetween: 15,
        loop: true,
        navigation: {
            nextEl: '.swiper-button-next-custom',
            prevEl: '.swiper-button-prev-custom',
        },
        breakpoints: {
            576: { slidesPerView: 3, spaceBetween: 20 },
            768: { slidesPerView: 4, spaceBetween: 25 },
            992: { slidesPerView: 5, spaceBetween: 30 },
        }
    });

    // Flash Sales Slider
    const flashSalesSlider = new Swiper('.flash-sales-slider', {
        slidesPerView: 2,
        spaceBetween: 20,
        navigation: {
            nextEl: '.swiper-button-next-custom',
            prevEl: '.swiper-button-prev-custom',
        },
        breakpoints: {
            576: { slidesPerView: 3 },
            768: { slidesPerView: 4 },
            992: { slidesPerView: 5 },
        }
    });

    // Testimonials Slider
    const testimonialsSlider = new Swiper('.testimonials-swiper', {
        slidesPerView: 1,
        spaceBetween: 30,
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        breakpoints: {
            768: { slidesPerView: 2 },
            992: { slidesPerView: 3 },
        }
    });
}

/* === HERO SLIDER ANIMATIONS === */
function resetHeroAnimations() {
    const animatedElements = document.querySelectorAll('.animate-slide-up');
    animatedElements.forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'none';
        el.classList.remove('fade-in', 'zoom-in', 'rotate-in', 'slide-in-left', 'slide-in-right');
    });
}

function playHeroAnimations() {
    const animatedElements = document.querySelectorAll('.animate-slide-up');
    animatedElements.forEach((el, index) => {
        const delay = (el.getAttribute('data-delay') || 0) * 1000;
        const animType = el.getAttribute('data-anim') || 'fade-in';

        setTimeout(() => {
            el.style.opacity = '1';
            el.classList.add(animType);
        }, index * 200 + delay);
    });
}

/* === COUNTDOWN === */
function initCountdown() {
    const countdownElement = document.getElementById('flashSaleCountdown');
    if (!countdownElement) return;
    
    const endDate = new Date(countdownElement.getAttribute('data-end')).getTime();
    const countdownTimer = setInterval(function() {
        const now = new Date().getTime();
        const distance = endDate - now;
        
        if (distance < 0) {
            clearInterval(countdownTimer);
            ['day','hour','minute','second'].forEach(unit=>{
                document.getElementById('count_'+unit).innerHTML = '00';
            });
            return;
        }
        
        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
        
        document.getElementById('count_day').innerHTML = days.toString().padStart(2, '0');
        document.getElementById('count_hour').innerHTML = hours.toString().padStart(2, '0');
        document.getElementById('count_minute').innerHTML = minutes.toString().padStart(2, '0');
        document.getElementById('count_second').innerHTML = seconds.toString().padStart(2, '0');
    }, 1000);
}

/* === SCROLL ANIMATIONS === */
function initAnimations() {
    const observerOptions = { root: null, rootMargin: '0px', threshold: 0.1 };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const animType = entry.target.getAttribute('data-anim') || 'fade-in';
                entry.target.classList.add('animate-in', animType);
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.section-title, .product-card, .service-card, .testimonial-card').forEach(el => {
        observer.observe(el);
    });
    
    // Pulse animation for CTA buttons
    const pulseButtons = document.querySelectorAll('.pulse-animation');
    pulseButtons.forEach(btn => {
        setInterval(() => {
            btn.classList.toggle('pulse');
        }, 2000);
    });
}
</script>



<style>
/* ==============================
   HERO SECTION & SLIDER STYLES
============================== */
.hero-section {
    position: relative;
    overflow: hidden;
    height: 100vh;
    max-height: 800px;
}

.hero-slide {
    position: relative;
    height: 100vh;
    max-height: 800px;
    overflow: hidden;
}

.slide-bg {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    transition: transform 10s ease;
    z-index: 1;
}

.hero-slide:hover .slide-bg {
    transform: scale(1.05);
}

.hero-content {
    position: relative;
    z-index: 2;
    padding-top: 20%;
    color: #fff;
    text-shadow: 0 2px 4px rgba(0,0,0,0.5);
}

.hero-content h1,
.hero-content p,
.hero-btn {
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.8s ease;
}

.hero-content h1 {
    font-size: 3.5rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
}

.hero-content p {
    font-size: 1.25rem;
    margin-bottom: 2rem;
    transition-delay: 0.2s;
}

.hero-btn { transition-delay: 0.4s; }

.cta-button {
    display: inline-flex;
    align-items: center;
    padding: 15px 30px;
    background: linear-gradient(45deg, #ff6b6b, #ff8e8e);
    color: white;
    text-decoration: none;
    border-radius: 50px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
}

.cta-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
}

.btn-arrow { margin-left: 10px; transition: transform 0.3s ease; }
.cta-button:hover .btn-arrow { transform: translateX(5px); }

/* Swiper controls */
.swiper-button-next, .swiper-button-prev {
    color: white;
    background: rgba(0,0,0,0.3);
    width: 50px;
    height: 50px;
    border-radius: 50%;
    transition: all 0.3s ease;
}
.swiper-button-next:after, .swiper-button-prev:after { font-size: 1.5rem; }
.swiper-button-next:hover, .swiper-button-prev:hover { background: rgba(0,0,0,0.6); }

/* Scroll-down icon */
.scroll-down {
    position: absolute;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 10;
    color: white;
    text-align: center;
}
.scroll-line {
    width: 2px;
    height: 40px;
    background: white;
    margin: 0 auto 10px;
    animation: scrollLine 2s infinite;
}
@keyframes scrollLine {
    0% { height: 40px; opacity: 1; }
    50% { height: 60px; opacity: 0.5; }
    100% { height: 40px; opacity: 1; }
}

/* ==============================
   NOTICE BAR
============================== */
.closable-notice-section {
    background: linear-gradient(90deg, #ff6b6b, #ff8e8e);
    color: white;
    padding: 15px 0;
}
.notice-container { display: flex; align-items: center; justify-content: space-between; }
.notice-icon { margin-right: 15px; font-size: 1.2rem; }
.notice-text-wrapper { flex: 1; overflow: hidden; }
.notice-text-marquee { white-space: nowrap; animation: marquee 20s linear infinite; }
@keyframes marquee {
    0% { transform: translateX(100%); }
    100% { transform: translateX(-100%); }
}
.notice-close { cursor: pointer; margin-left: 15px; transition: all 0.3s ease; }
.notice-close:hover { transform: rotate(90deg); }

/* ==============================
   SECTIONS & TITLES
============================== */
.section-spacing { padding: 80px 0; }
.section-header { text-align: center; margin-bottom: 50px; }
.section-title {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 15px;
    position: relative;
    display: inline-block;
}
.section-divider {
    width: 60px;
    height: 3px;
    background: linear-gradient(45deg, #ff6b6b, #ff8e8e);
    margin: 0 auto;
}
.view-all-link {
    display: inline-flex;
    align-items: center;
    color: #ff6b6b;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
}
.view-all-link:hover { color: #ff8e8e; transform: translateX(5px); }

/* ==============================
   PRODUCT CARDS
============================== */
.product-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    position: relative;
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.6s ease;
}
.product-card.animate-in { opacity: 1; transform: translateY(0); }
.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
}
.product-badge {
    position: absolute; top: 15px; left: 15px;
    padding: 5px 10px; border-radius: 20px;
    font-size: 0.8rem; font-weight: 600; z-index: 2;
}
.flash-badge { background: #ff4757; color: white; }
.product-image { position: relative; overflow: hidden; }
.product-img {
    width: 100%; height: 250px; object-fit: cover;
    transition: all 0.5s ease;
}
.product-card:hover .product-img { transform: scale(1.05); }
.product-actions {
    position: absolute; top: 15px; right: 15px;
    display: flex; flex-direction: column; gap: 10px;
    opacity: 0; transform: translateX(20px);
    transition: all 0.3s ease;
}
.product-card:hover .product-actions { opacity: 1; transform: translateX(0); }
.action-btn {
    width: 40px; height: 40px; border-radius: 50%;
    background: white; border: none; display: flex;
    align-items: center; justify-content: center;
    color: #333; transition: all 0.3s ease;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
.action-btn:hover {
    background: #ff6b6b; color: white; transform: scale(1.1);
}
.product-content { padding: 20px; }
.product-link { text-decoration: none; color: inherit; }
.product-title {
    font-size: 1.1rem; font-weight: 600; margin-bottom: 10px;
    color: #333; transition: all 0.3s ease;
}
.product-title:hover { color: #ff6b6b; }
.product-rating { display: flex; align-items: center; gap: 8px; margin-bottom: 15px; }
.stars { display: flex; gap: 2px; }
.star { color: #ddd; }
.star.filled { color: #ffc107; }
.rating-count { font-size: 0.9rem; color: #666; }
.product-pricing { display: flex; align-items: center; gap: 10px; margin-bottom: 15px; }
.original-price { text-decoration: line-through; color: #999; font-size: 0.9rem; }
.sale-price { font-size: 1.2rem; font-weight: 700; color: #ff6b6b; }
.discount-percentage {
    background: #ff6b6b; color: white;
    padding: 3px 8px; border-radius: 15px;
    font-size: 0.8rem; font-weight: 600;
}
.add-to-cart-btn {
    width: 100%; padding: 12px;
    background: linear-gradient(45deg, #ff6b6b, #ff8e8e);
    color: white; border: none; border-radius: 8px;
    font-weight: 600; transition: all 0.3s ease;
    display: flex; align-items: center; justify-content: center; gap: 8px;
}
.add-to-cart-btn:hover {
    background: linear-gradient(45deg, #ff5252, #ff7b7b);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
}

/* ==============================
   COUNTDOWN TIMER
============================== */
.countdown-wrapper { text-align: center; margin-bottom: 40px; }
.countdown-label { font-size: 1.2rem; font-weight: 600; margin-bottom: 15px; color: #333; }
.countdown-timer { display: flex; justify-content: center; align-items: center; gap: 15px; }
.time-unit {
    background: #f8f9fa; padding: 15px; border-radius: 10px; min-width: 70px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}
.time-value { font-size: 1.8rem; font-weight: 700; color: #ff6b6b; display: block; }
.time-label { font-size: 0.8rem; color: #666; text-transform: uppercase; }
.time-separator { font-size: 1.8rem; font-weight: 700; color: #ff6b6b; }

/* ==============================
   ANIMATIONS
============================== */
.pulse { animation: pulse 2s infinite; }
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(255, 107, 107, 0); }
    100% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0); }
}
.animate-slide-up { opacity: 1 !important; transform: translateY(0) !important; }

/* Unique Animations */
.fade-in { animation: fadeIn 1s forwards; }
.zoom-in { animation: zoomIn 1s forwards; }
.rotate-in { animation: rotateIn 1s forwards; }
.slide-in-left { animation: slideInLeft 1s forwards; }
.slide-in-right { animation: slideInRight 1s forwards; }

@keyframes fadeIn { from {opacity:0;} to {opacity:1;} }
@keyframes zoomIn { from {transform:scale(0.8);opacity:0;} to {transform:scale(1);opacity:1;} }
@keyframes rotateIn { from {transform:rotate(-45deg);opacity:0;} to {transform:rotate(0);opacity:1;} }
@keyframes slideInLeft { from {transform:translateX(-50px);opacity:0;} to {transform:translateX(0);opacity:1;} }
@keyframes slideInRight { from {transform:translateX(50px);opacity:0;} to {transform:translateX(0);opacity:1;} }

/* ==============================
   RESPONSIVE
============================== */
@media (max-width: 768px) {
    .hero-content h1 { font-size: 2.5rem; }
    .hero-content p { font-size: 1.1rem; }
    .section-title { font-size: 2rem; }
    .countdown-timer { gap: 8px; }
    .time-unit { min-width: 50px; padding: 10px; }
    .time-value, .time-separator { font-size: 1.4rem; }
}
@media (max-width: 576px) {
    .hero-section, .hero-slide { height: 80vh; }
    .hero-content { padding-top: 30%; }
    .hero-content h1 { font-size: 2rem; }
    .cta-button { padding: 12px 25px; }
    .countdown-timer { gap: 5px; }
    .time-unit { min-width: 40px; padding: 8px; }
    .time-value { font-size: 1.2rem; }
    .time-label { font-size: 0.7rem; }
    .time-separator { font-size: 1.2rem; }
}
 /* Floating WhatsApp Button */
    .whatsapp-float {
        position: fixed;
        bottom: 30px;
        right: 30px;
        z-index: 1000;
    }
    
    .whatsapp-link {
        display: flex;
        align-items: center;
        background-color: #25D366;
        color: var(--white);
        padding: 12px 20px;
        border-radius: 50px;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
    }
    
    .whatsapp-link:hover {
        background-color: #128C7E;
        color: var(--white);
        transform: translateY(-3px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
    }
    
    .whatsapp-link i {
        font-size: 24px;
        margin-right: 10px;
    }
    .whatsapp-float {
            bottom: 20px;
            right: 20px;
        }
        
        .whatsapp-link span {
            display: none;
        }
</style>
