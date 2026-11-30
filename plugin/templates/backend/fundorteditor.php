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


<input placeholder="Name des Holzeinschlagplatzes" name="hk_fundortname">

<textarea placeholder="Beschreibung des Holzeinschlagplatzes" name="hk_fundortbeschreibung"></textarea>


<?php

echo HOLZKATALOG_Settings::render_geomap();

