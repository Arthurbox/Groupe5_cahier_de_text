{{--
    Avertit quand le zoom du navigateur réduit l'affichage (ex. Chrome réglé à 33 % sur ce site).
    Chrome retient le zoom par site : sans ce bandeau, l'application paraît minuscule sans raison visible.
--}}
<div id="alerte-zoom" role="alert" style="display:none;position:sticky;top:0;z-index:9999;background:#b42318;color:#fff;text-align:center;font:600 18px/1.4 'Segoe UI',system-ui,sans-serif;padding:14px 20px;">
    L'affichage est réduit par le zoom du navigateur (environ <span id="alerte-zoom-valeur"></span> %).
    Appuyez sur <kbd style="background:#fff;color:#b42318;border-radius:4px;padding:1px 8px">Ctrl</kbd> + <kbd style="background:#fff;color:#b42318;border-radius:4px;padding:1px 8px">0</kbd> pour revenir à 100 %.
</div>
<script>
    (function () {
        function verifier() {
            // Zoom ≈ largeur réelle de la fenêtre / largeur de la page en pixels CSS
            var zoom = window.outerWidth / window.innerWidth;
            var alerte = document.getElementById('alerte-zoom');
            if (zoom > 0 && zoom < 0.9) {
                document.getElementById('alerte-zoom-valeur').textContent = Math.round(zoom * 100);
                alerte.style.display = 'block';
            } else {
                alerte.style.display = 'none';
            }
        }
        window.addEventListener('resize', verifier); // changer le zoom déclenche « resize »
        verifier();
    })();
</script>
