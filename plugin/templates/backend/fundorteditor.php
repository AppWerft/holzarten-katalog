<?php
if (!defined('ABSPATH')) {
    exit;
}
    
?>

<div class="wrap">
    <h1>
        Holzfundorte – Bearbeitung
    </h1>
</div>    

<input name="hk_fundortname">

<textarea name="hk_fundortbeschreibung"></textarea>
<input>

<?php

echo render_geomap();

