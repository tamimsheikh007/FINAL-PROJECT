<?php
// $is_admin header.php te set kora ache, oikhane jeta khulechi ekhane sheta bondho korbo
if ($is_admin)
{ ?>
        </main>
        <footer class="admin-footer">
            <p>&copy; <?php echo date("Y"); ?> CampusCare &middot; Uttara University</p>
        </footer>
    </div>
</div>
<?php
}
else
{ ?>
</main>
<footer class="site-footer" id="contact">
    <div class="footer-inner">
        <div class="footer-brand">
            <div class="logo">
                <?php echo logo_img(); ?>
                <span class="logo-text">Campus<span>Care</span></span>
            </div>
            <p class="tagline">Together for a better campus.</p>
        </div>
        <div class="footer-right">
            <div class="footer-links">
                <a href="index.php">Home</a>
                <a href="index.php#about">About</a>
                <a href="index.php#contact">Contact</a>
            </div>
            <p class="footer-address">Uttara University, Uttara, Dhaka</p>
        </div>
    </div>
    <p class="copyright">&copy; <?php echo date("Y"); ?> CampusCare. All rights reserved.</p>
</footer>
<?php
} ?>
<script src="script.js"></script>
</body>
</html>
