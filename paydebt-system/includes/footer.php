        </main>
        
        <footer class="bg-dark text-light py-4 mt-5">
            <div class="container">
                <div class="row">
                    <div class="col-md-4">
                        <h5>PayDebt MicroFinance System.</h5>
                        <p>Making education financing accessible and affordable for all.</p>
                    </div>
                    <div class="col-md-4">
                        <h5>Quick Links</h5>
                         <?php if (isset($_SESSION['user_id'])): ?>
                        <ul class="list-unstyled">
                            <li><a href="https://paydebttechsystems.co.ke/paydebt-system/dashboard/<?php echo $_SESSION['role']; ?>/" class="text-light text-decoration-none">Dashboard</a></li>
                            <li><a href="https://paydebttechsystems.co.ke/paydebt-system/logout.php" class="text-light text-decoration-none">Logout</a></li>
                        <?php else: ?>
                         <li><a href="https://paydebttechsystems.co.ke/paydebt-system/login.php" class="text-light text-decoration-none">Login</a></li>
                            <li><a href="https://paydebttechsystems.co.ke/paydebt-system/index.php" class="text-light text-decoration-none">Home</a></li>
                        </ul>
                    <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <h5>Contact Us</h5>
                        <p><i class="fas fa-phone me-2"></i> +254 725 701 014</p>
                        <p><i class="fas fa-envelope me-2"></i> info@paydebttechsystems.co.ke</p>
                    </div>
                </div>
                <hr>
                <p class="text-center mb-0">&copy; <?php echo date('Y'); ?> PayDebt MicroFinance System. All rights reserved.</p>
            </div>
        </footer>
        
               <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
        <!-- Custom JS -->
        <script src="https://paydebttechsystems.co.ke/paydebt-system/assets/js/script.js"></script>
       
    </body>
</html>