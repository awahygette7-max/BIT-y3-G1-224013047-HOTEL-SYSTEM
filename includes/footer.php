
<footer class="main-footer">

    <div class="footer-row">

        <a href="tel:+2507XXXXXXXX" class="footer-item">
            <i class="fa-solid fa-phone"></i>
            +250 78999999
        </a>

        <a href="mailto:info@hotelfeedback.com" class="footer-item">
            <i class="fa-solid fa-envelope"></i>
            info@hotelfeedback.com
        </a>

        <span class="footer-item">
            <i class="fa-solid fa-location-dot"></i>
            Huye, Rwanda
        </span>

        <div class="footer-social">

    <a href="#" aria-label="Facebook">
        <i class="fa-brands fa-facebook-f"></i>
        <span>@hotelfeedback</span>
    </a>

    <a href="#" aria-label="Instagram">
        <i class="fa-brands fa-instagram"></i>
        <span>@hotelfeedback</span>
    </a>

    <a href="#" aria-label="X">
        <i class="fa-brands fa-x-twitter"></i>
        <span>@hotelfeedback</span>
    </a>

</div>

        <span class="footer-copyright">
            &copy; <?= date('Y') ?> Hotel Feedback System.
            All rights reserved.
        </span>

    </div>

</footer>

<script>
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
</script>

</body>
</html>
