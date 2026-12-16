<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly 

/**
 * Provide a public-facing view for the plugin
 *
 * This file is used to markup the public-facing aspects of the plugin.
 *
 * @link       https://kulturwunsch.de
 * @since      1.2.0
 *
 * @package    KA4WP
 * @subpackage KA4WP/public/partials
 */
 
	//prepare meta_query filter for partner types
	if($shortcode_options['partnertype'] != '*') // @phpstan-ignore variable.undefined
	{
		$ka4wp_meta_query = [];
		foreach(explode(",", $shortcode_options['partnertype']) as $type) // @phpstan-ignore variable.undefined
		{
			$ka4wp_meta_query[] = [
						'key'       => $type,
						'value'     => 1,
						'compare'   => '='
						];
		}
		
		if(count($ka4wp_meta_query) > 1)
		{
			$ka4wp_meta_query['relation'] = 'OR';
		}
	}
	
	$terms = get_terms(array(
				'taxonomy' => 'partners',
				'orderby' => 'name',
				'order' => 'ASC',
				'hide_empty' => false,
				'meta_query' => $ka4wp_meta_query ?? [],
			));
			
	if(strtolower($shortcode_options['style']) != 'table') // @phpstan-ignore variable.undefined
	{
		$ka4wp_grid_columns = [];
		foreach (['xs' => 2, 'sm' => 3, 'lg' => 4, 'xl' => 4] as $breakpoint => $default) {
			$columns = absint($shortcode_options['grid_' . $breakpoint]); // @phpstan-ignore variable.undefined
			$ka4wp_grid_columns[$breakpoint] = $columns >= 1 && $columns <= 12 ? $columns : $default;
		}
	}
			
	if(!empty($terms))
	{
		if(strtolower($shortcode_options['style']) == 'table')
		{
?>
			<table class="ka4wp-table ka4wp-table-striped ka4wp-table-hover">
				<thead>
					<tr>
						<?php if(!empty($shortcode_options['view_logo'])) { ?>
							<th scope="col"><?php esc_html_e('Logo', 'kultur-api-for-wp' ); ?></th>
						<?php } ?>
						<th scope="col"><?php esc_html_e('Name', 'kultur-api-for-wp' ); ?></th>
						<?php if(!empty($shortcode_options['view_adress'])) { ?>
							<th scope="col"><?php esc_html_e('Adress', 'kultur-api-for-wp' ); ?></th>
						<?php } ?>
						<?php if(!empty($shortcode_options['view_phone'])) { ?>
							<th scope="col"><?php esc_html_e('Phone', 'kultur-api-for-wp' ); ?></th>
						<?php } ?>
						<?php if(!empty($shortcode_options['view_website'])) { ?>
							<th scope="col"><?php esc_html_e('Website', 'kultur-api-for-wp' ); ?></th>
						<?php } ?>
					</tr>
				</thead>
				<tbody>
<?php			foreach($terms as $term) 
				{
					$term_meta = get_term_meta($term->term_id);
					$image = wp_get_attachment_image_url($term_meta['logo_image_id'][0], 'thumbnail') ?: '';
?>
					<tr>
						<?php if(!empty($shortcode_options['view_logo'])) { ?>
							<td><?php if(!empty($image)) { print '<img src="'.esc_url($image).'" alt="">'; } ?></td>
						<?php } ?>
						<td><?php print esc_html($term->name); ?></td>
						<?php if(!empty($shortcode_options['view_adress'])) { ?>
							<td><?php print esc_html($term_meta['street'][0].' '.$term_meta['streetnumber'][0].', '.$term_meta['zipcode'][0].' '.$term_meta['city'][0]); ?></td>
						<?php } ?>
						<?php if(!empty($shortcode_options['view_phone'])) { ?>
							<td><?php print esc_html($term_meta['phonenumber'][0]); ?></td>
						<?php } ?>
						<?php if(!empty($shortcode_options['view_website'])) { ?>
							<td><a href="<?php print esc_url($term_meta['website'][0]); ?>" target="_blank"><?php print esc_url($term_meta['website'][0]); ?></a></td>
						<?php } ?>
					</tr>
<?php 			}
?>
				</tbody>
			</table>
<?php
		} else {
?>		
			<div class="ka4wp-partners-grid" style="--ka4wp-partners-columns-xs: <?php print esc_attr($ka4wp_grid_columns['xs']); ?>; --ka4wp-partners-columns-sm: <?php print esc_attr($ka4wp_grid_columns['sm']); ?>; --ka4wp-partners-columns-lg: <?php print esc_attr($ka4wp_grid_columns['lg']); ?>; --ka4wp-partners-columns-xl: <?php print esc_attr($ka4wp_grid_columns['xl']); ?>;">
<?php
			foreach($terms as $term)
			{
				$term_meta = get_term_meta($term->term_id);
				$image_id = ($term_meta['logo_image_id'][0] ?? '') ?: get_option('ka4wp_partnerlogo_default', '0') ?: 0;
				$image = wp_get_attachment_image_url($image_id, 'medium');
?>
				<div class="ka4wp-partner-card">
<?php if(!empty($shortcode_options['view_logo']) && !empty($image)) { ?>
					<div class="ka4wp-partner-card__logo">
						<img src="<?php print esc_url($image); ?>" alt="" loading="lazy">
					</div>
<?php } ?>
					<div class="ka4wp-partner-card__body">
<?php if(!empty($term_meta['organisation_holder'][0])) { ?>
						<span class="ka4wp-partner-card__organisation"><?php print esc_html($term_meta['organisation_holder'][0]); ?></span>
<?php } ?>
						<h4 class="ka4wp-partner-card__title"><?php print esc_html($term->name); ?></h4>
						<div class="ka4wp-partner-card__details">
<?php if(!empty($shortcode_options['view_adress']) && !empty($term_meta['street'][0]) && !empty($term_meta['city'][0])) { ?>
							<div class="ka4wp-partner-card__detail">
								<strong><?php esc_html_e('Adress', 'kultur-api-for-wp' ); ?>:</strong>
								<div><?php print esc_html($term_meta['street'][0].' '.($term_meta['streetnumber'][0] ?? '')); ?></div>
								<div><?php print esc_html(($term_meta['zipcode'][0] ?? '').' '.$term_meta['city'][0]); ?></div>
							</div>
<?php }
if(!empty($shortcode_options['view_phone']) && !empty($term_meta['phonenumber'][0])) { ?>
							<div class="ka4wp-partner-card__detail"><strong><?php esc_html_e('Phone', 'kultur-api-for-wp' ); ?>:</strong> <?php print esc_html($term_meta['phonenumber'][0]); ?></div>
<?php } ?>
						</div>
<?php if(!empty($shortcode_options['view_website']) && !empty($term_meta['website'][0])) { ?>
						<a href="<?php print esc_url($term_meta['website'][0]); ?>" class="ka4wp-partner-card__link" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Open Website', 'kultur-api-for-wp' ); ?></a>
<?php } ?>
					</div>
				</div>
<?php
			}
?>
			</div>
<?php
		}
	}