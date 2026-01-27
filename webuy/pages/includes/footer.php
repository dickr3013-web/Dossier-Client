<?php
/**
 * Footer commun à toutes les pages
 */
?>
    </main>
    
    <footer class="main-footer">
        <div class="footer-content">
            <p>
                <a href="../../index.html">Accueil</a> | 
                <a href="../../about.html">À propos</a> | 
                <a href="../../faq.html">FAQ</a> | 
                <a href="../../contact.html">Contact</a>
            </p>
            <p class="copyright">
                &copy; 2025 WeBuy. Tous droits réservés.
            </p>
        </div>
    </footer>
    
    <?php if (isset($page_scripts)): ?>
    <script>
        <?php echo $page_scripts; ?>
    </script>
    <?php endif; ?>
</body>
</html>