<?php defined( 'ABSPATH' ) || exit; ?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="s">Поиск</label>
	<input class="field__input" type="search" id="s" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="Что ищем?">
	<button class="btn btn--primary" type="submit"><span>Найти</span></button>
</form>
