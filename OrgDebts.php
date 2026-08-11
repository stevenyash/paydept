<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <title>Pay Debt Tech Systems</title>
    <!-- Bootstrap core CSS -->
    <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/jpeg" href="/accets/images/paylogo.png">
    <!-- Additional CSS Files -->
    <link rel="stylesheet" href="accets/css/fontawesome.css">
    <link rel="stylesheet" href="accets/css/templatemo-onix-digital.css">
    <link rel="stylesheet" href="accets/css/animated.css">
    <link rel="stylesheet" href="accets/css/owl.css">

    <style>
        /* Form Container */
        .combine {
            position: relative;
            max-width: 100%;
            margin: 20px auto;
            padding: 25px;
            background-color: #ffffff;
            background-image: url('accets/images/contact-form-bg.png');
            background-repeat: no-repeat;
            background-size: cover;
            background-position: center;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
            z-index: 1;
            overflow: hidden;
        }

        /* Overlay for better readability */
        .combine::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.92);
            z-index: -1;
            border-radius: 16px;
        }

        /* Form Elements */
        .contact-us form input,
        .contact-us form input:focus {
            width: 100%;
            height: 50px;
            font-size: 15px;
            color: #333;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 0 15px;
            margin-bottom: 20px;
            background-color: rgba(255, 255, 255, 0.8);
            transition: all 0.3s ease;
            box-shadow: none;
        }

        .contact-us form input:focus {
            border-color: #f48840;
            box-shadow: 0 0 0 3px rgba(244, 136, 64, 0.2);
        }

        /* Debtor Entry */
        .debtor-entry {
            margin-bottom: 20px;
            padding: 15px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            background-color: rgba(249, 249, 249, 0.7);
            position: relative;
            z-index: 2;
        }

        /* Total Section */
        .total-section {
            background-color: rgba(231, 241, 255, 0.8);
            padding: 20px;
            border-radius: 10px;
            margin-top: 25px;
            font-weight: 600;
            border: 1px solid #d0e0ff;
        }

        /* Buttons */
        .main-button {
            display: inline-block;
            background-color: #f48840;
            font-size: 16px;
            font-weight: 500;
            color: #fff;
            text-transform: capitalize;
            padding: 14px 30px;
            border-radius: 25px;
            letter-spacing: 0.25px;
            transition: all 0.3s;
            border: none;
            width: 100%;
            margin-top: 10px;
            box-shadow: 0 4px 10px rgba(244, 136, 64, 0.3);
        }

        .main-button:hover {
            background-color: #fb9857;
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(244, 136, 64, 0.4);
        }

        .btn-secondary {
            background-color: #6c757d;
            border: none;
            border-radius: 25px;
            padding: 10px 20px;
            color: white;
            width: 100%;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
        }

        .btn-danger {
            background-color: #dc3545;
            border: none;
            border-radius: 25px;
            padding: 8px 15px;
            color: white;
            width: 100%;
            transition: all 0.3s;
        }

        .btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        /* Headings */
        h4 {
            color: #2a4365;
            margin-bottom: 20px;
            font-weight: 600;
            position: relative;
            padding-bottom: 10px;
        }

        h4::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 3px;
            background: #f48840;
            border-radius: 3px;
        }

        /* Checkbox Styling */
        .d-flex.gap-4 {
            align-items: center;
        }

        input[type="checkbox"] {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            width: 25px !important;
            height: 25px !important;
            border: 2px solid #ddd;
            border-radius: 5px;
            outline: none;
            cursor: pointer;
            position: relative;
            transition: all 0.2s;
            margin-right: 10px;
        }

        input[type="checkbox"]:checked {
            background-color: #f48840;
            border-color: #f48840;
        }

        input[type="checkbox"]:checked::after {
            content: '✓';
            position: absolute;
            color: white;
            font-size: 14px;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        /* Payment Status */
        #payment-status {
            min-height: 50px;
            margin: 20px 0;
            position: relative;
            z-index: 3;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            vertical-align: text-bottom;
            border: .25em solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: spinner-border .75s linear infinite;
            margin-left: 10px;
        }

        @keyframes spinner-border {
            to {
                transform: rotate(360deg);
            }
        }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .combine {
                padding: 20px 15px;
                margin: 20px 10px;
            }


            .contact-us form input {
                height: 45px;
                font-size: 14px;
                margin-bottom: 15px;
            }

            .main-button {
                padding: 12px 20px;
                font-size: 15px;
            }

            h4 {
                font-size: 18px;
            }

            .debtor-entry {
                padding: 12px;
            }
        }



        /* Decorative Elements */
        .contact-left-dec {
            position: absolute;
            top: 0;
            left: 0;
            z-index: 0;
            opacity: 0.1;
            max-width: 200px;
        }

        .contact-dec {
            position: absolute;
            bottom: 0;
            right: 0;
            z-index: 0;
            opacity: 0.1;
            max-width: 200px;
        }

        /* Animation */
        .debtor-entry {
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Grand Total Display */
        #grand-total-display {
            font-size: 20px;
            color: #f48840;
            font-weight: 700;
        }
    </style>
</head>

<body>
    <!-- ***** Preloader Start ***** -->
    <div id="js-preloader" class="js-preloader">
        <div class="preloader-inner">
            <span class="dot"></span>
            <div class="dots">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </div>
    <!-- ***** Preloader End ***** -->

    <!-- ***** Header Area Start ***** -->
    <header class="header-area header-sticky wow slideInDown" data-wow-duration="0.75s" data-wow-delay="0s">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <nav class="main-nav">
                        <a href="index.php" class="logo">
                            <img src="accets/images/paylogo.png" alt="PayDebt Logo">
                        </a>
                        <ul class="nav">
                            <li class="scroll-to-section"><a href="https://paydebttechsystems.co.ke" class="active">HOME</a></li>
                            <li class="scroll-to-section"><a href="https://paydebttechsystems.co.ke">ABOUT US</a></li>
                            <li class="scroll-to-section"><a href="https://paydebttechsystems.co.ke/paydebt-system/">LOAN SERVICES</a></li>
                            <li class="scroll-to-section"><a href="https://paydebttechsystems.co.ke">PRICING</a></li>
                            <li class="scroll-to-section"><a href="https://paydebttechsystems.co.ke">CONTACT</a></li>
                            <li class="scroll-to-section">
                                <div class="main-blue-button-hover"><a href="https://paydebttechsystems.co.ke">LAUNCH
                                        CLAIM</a></div>
                            </li>
                        </ul>
                        <a class='menu-trigger'>
                            <span>Menu</span>
                        </a>
                    </nav>
                </div>
            </div>
        </div>
    </header>

    <div id="contact" class="contact-us section">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 align-self-center">
                    <form id="debtClaimForm" action="process_payment.php" method="POST">
                        <div class="combine row">
                            <h4 class="text-center">Organizational form for Multiple Debtors</h4>
                            <div id="payment-status"></div>

                            <div class="title col-lg-12">
                                <h4>Requestor Information</h4>
                            </div>
                            <div class="col-lg-12">
                                <fieldset>
                                    <input type="text" name="name" id="name" placeholder="Name of Requesting person" required>
                                </fieldset>
                            </div>
                            <div class="col-lg-12">
                                <fieldset>
                                    <input type="tel" name="phone_number" id="phone_number" placeholder="Requesting person's Phone Number" maxlength="10" required>
                                </fieldset>
                            </div>
                            <div class="col-lg-12">
                                <fieldset>
                                    <input type="text" name="orgname" id="orgname" placeholder="Requesting on behalf of (Organization's Name)" onchange="upperCase()" required>
                                </fieldset>
                            </div>

                            <div class="col-lg-12">
                                <h4>Debtor Information</h4>
                                <div id="debtors-container">
                                    <div class="debtor-entry">
                                        <div class="row">
                                            <div class="col-lg-12">
                                                <fieldset>
                                                    <input type="text" name="debtorname[]" class="debtor-name" placeholder="Debtor's Full Name" required>
                                                </fieldset>
                                            </div>
                                            <div class="col-lg-12">
                                                <fieldset>
                                                    <input type="tel" name="debtor_number[]" class="debtor-phone" placeholder="Debtor's Phone Number" maxlength="10" required>
                                                </fieldset>
                                            </div>
                                            <div class="col-lg-12">
                                                <fieldset>
                                                    <input type="number" name="claim_amount[]" class="debtor-amount" placeholder="Amount to claim" required oninput="calculatePricing(this)">
                                                </fieldset>
                                            </div>
                                            <input type="hidden" name="service_fee[]" class="service-fee" value="0">
                                            <input type="hidden" name="tax_amount[]" class="tax-amount" value="0">
                                        </div>
                                    </div>
                                </div>
                                <button type="button" id="add-debtor" class="btn btn-secondary">Add Another Debtor</button>
                            </div>

                            <div class="col-lg-12 total-section">
                                <h4>Payment Summary</h4>
                                <p>Total Amount to Pay: <span id="grand-total-display">0</span> KES</p>
                                <input type="hidden" name="grand_total" id="grand-total-field" value="0">
                            </div>

                            <div class="col-lg-12">
                                <fieldset>
                                    <div class="d-flex gap-4 mt-3 text-success">
                                        <input type="checkbox" name="indemnity" id="indemnity" style="width: 35px; height:35px" value="I declare that this is my SMS to my debtor and thus PAYDEBT TECHNOLOGIES is in no way responsible for it" required>
                                        <label for="indemnity">Indemnity: I declare that this is my SMS to my debtor and thus PAYDEBT TECHNOLOGIES is in no way responsible for it.</label>
                                    </div>
                                </fieldset>
                            </div>

                            <div class="col-lg-12">
                                <fieldset>
                                    <button type="submit" id="form-submit" class="main-button mt-3">
                                        <span id="submit-text">Submit Request</span>
                                        <span id="submit-spinner" class="loading-spinner d-none"></span>
                                    </button>
                                </fieldset>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer Area -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="copyright">
                        <p><b>Copyright © <?php echo date('Y'); ?> PAYDEBT. All Rights Reserved.</b></p>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script src="accets/js/owl-carousel.js"></script>
    <script src="accets/js/animation.js"></script>
    <script src="accets/js/imagesloaded.js"></script>
    <script src="accets/js/custom.js"></script>

    <script>
        function upperCase() {
            const x = document.getElementById("orgname");
            x.value = x.value.toUpperCase();
        }

        function calculateServiceFee(amount) {
            amount = parseFloat(amount) || 0;
            if (amount <= 1000) return 10;
            if (amount <= 5000) return 15;
            if (amount <= 20000) return 25;
            if (amount <= 50000) return 50;
            return 75;
        }

        function calculatePricing(inputElement) {
            const debtorEntry = $(inputElement).closest('.debtor-entry');
            const amount = parseFloat($(inputElement).val()) || 0;
            const serviceFee = calculateServiceFee(amount);

            debtorEntry.find('.service-fee').val(serviceFee.toFixed(2));
            debtorEntry.find('.tax-amount').val('0.00'); // Set tax to zero
            updateTotals();
        }

        function updateTotals() {
            let grandTotal = 0;
            $('.debtor-entry').each(function() {
                const serviceFee = parseFloat($(this).find('.service-fee').val()) || 0;
                // Tax is no longer added to the total
                grandTotal += serviceFee;
            });

            // Round up to nearest shilling and ensure minimum 10 KES
            grandTotal = Math.max(Math.ceil(grandTotal), 10);

            $('#grand-total-field').val(grandTotal.toFixed(0)); // No decimals
            $('#grand-total-display').text(grandTotal.toFixed(0));
        }

        function validateForm() {
            const grandTotal = parseFloat($('#grand-total-field').val()) || 0;
            if (grandTotal < 10) {
                alert('Minimum payment amount is 10 KES');
                return false;
            }
            if (grandTotal > 150000) {
                alert('Maximum payment amount is 150,000 KES');
                return false;
            }

            let hasValidDebtor = false;
            $('.debtor-amount').each(function() {
                if (parseFloat($(this).val()) > 0) hasValidDebtor = true;
            });
            if (!hasValidDebtor) {
                alert('Please enter at least one valid debt amount');
                return false;
            }

            if (!$('#indemnity').is(':checked')) {
                alert('You must accept the indemnity terms');
                return false;
            }

            return true;
        }

        function showError(message = "An error occurred") {
            $('#payment-status').html(`
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Error!</strong> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    `);
        }

        $(document).ready(function() {
            // Add debtor
            $("#add-debtor").click(function() {
                $("#debtors-container").append(`
            <div class="debtor-entry">
                <div class="row">
                    <div class="col-lg-12">
                        <input type="text" name="debtorname[]" class="debtor-name form-control mb-2" placeholder="Debtor's Full Name" required>
                    </div>
                    <div class="col-lg-12">
                        <input type="tel" name="debtor_number[]" class="debtor-phone form-control mb-2" placeholder="Debtor's Phone Number" maxlength="10" required>
                    </div>
                    <div class="col-lg-12">
                        <input type="number" name="claim_amount[]" class="debtor-amount form-control mb-2" placeholder="Amount to claim" required oninput="calculatePricing(this)">
                    </div>
                    <input type="hidden" name="service_fee[]" class="service-fee" value="0">
                    <input type="hidden" name="tax_amount[]" class="tax-amount" value="0">
                    <div class="col-lg-12">
                        <button type="button" class="btn btn-danger remove-debtor">Remove Debtor</button>
                    </div>
                </div>
            </div>
        `);
            });

            // Remove debtor
            $(document).on("click", ".remove-debtor", function() {
                $(this).closest(".debtor-entry").remove();
                updateTotals();
            });

            // Form submission
            $("#debtClaimForm").submit(function(e) {
                if (!validateForm()) {
                    e.preventDefault();
                    return false;
                }

                // Show loading spinner
                $('#form-submit').prop('disabled', true);
                $('#submit-text').text('Processing...');
                $('#submit-spinner').removeClass('d-none');

                return true;
            });
        });
    </script>
</body>

</html>