<?php

if (!defined('ABSPATH')) {
    exit;
}

?>

<h2>
    Playbutton für Videoplayer bearbeiten
</h2>

<div id="playbutton-preview"></div>

<script>
    const preview = document.querySelector('#playbutton-preview');
    const generator = new PlaybuttonGenerator({
        options: {
            size: 100,
            background: '#222222',
            backgroundOpacity: 0.8,
            iconColor: '#ffffff',
            iconScale: 0.55,
            cornerRadius: 5
        },

        onChange: options => {
            preview.innerHTML = generator.render();
        }
    });

    // Initiale Darstellung
    svg =  generator.render();
    console.log(svg)
    preview.innerHTML = svg;

</script>