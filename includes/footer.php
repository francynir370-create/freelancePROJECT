    <!-- FOOTER -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>FreelancePro</h4>
                    <p>La plateforme de mise en relation sécurisée entre freelancers talentueux et entreprises innovantes.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>

                <div class="footer-col">
                    <h4>Pour les freelancers</h4>
                    <ul>
                        <li><a href="register.php?role=freelancer"><i class="fas fa-chevron-right"></i> Créer un compte</a></li>
                        <li><a href="offres.php"><i class="fas fa-chevron-right"></i> Trouver des projets</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Conseils & ressources</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Pour les entreprises</h4>
                    <ul>
                        <li><a href="register.php?role=client"><i class="fas fa-chevron-right"></i> Publier une offre</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Recruter des talents</a></li>
                        <li><a href="#"><i class="fas fa-chevron-right"></i> Tarifs & solutions</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Contact</h4>
                    <ul class="contact-info">
                        <li><i class="fas fa-envelope"></i> contact@freelancepro.fr</li>
                        <li><i class="fas fa-phone"></i> +33 1 23 45 67 89</li>
                        <li><i class="fas fa-map-marker-alt"></i> Paris, France</li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; 2025 FreelancePro. Tous droits réservés. | 
                    <a href="#">Mentions légales</a> | 
                    <a href="#">Politique de confidentialité</a>
                </p>
            </div>
        </div>
    </footer>

    <!-- JS pour menu mobile -->
    <script>
        document.getElementById('mobileMenuBtn').addEventListener('click', function() {
            const navLinks = document.getElementById('navLinks');
            navLinks.classList.toggle('active');
        });
    </script>
</body>
</html>