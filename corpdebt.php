
<!DOCTYPE html>
<html lang="en">

  <head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <title>Pay Debt Tech Systems</title>

    <!-- Bootstrap core CSS -->
    <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">


    <!-- Additional CSS Files -->
    <link rel="stylesheet" href="accets/css/fontawesome.css">
    <link rel="stylesheet" href="accets/css/templatemo-onix-digital.css">
    <link rel="stylesheet" href="accets/css/animated.css">
    <link rel="stylesheet" href="accets/css/owl.css">
<!--

TemplateMo 565 Onix Digital

https://templatemo.com/tm-565-onix-digital

-->
  </head>

<body>

  <!-- ***** Preloader Start   style="background-color: #FFE5B4" ***** -->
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
            <!-- ***** Logo Start ***** -->
            <a href="index.php" class="logo">
              <img src="accets/images/paylogo.png">
            </a>
            <!-- ***** Logo End ***** -->
            <!-- ***** Menu Start ***** -->
            <ul class="nav">
              <li class="scroll-to-section"><a href="#top" class="active">HOME</a></li>
              <li class="scroll-to-section"><a href="https://paydebttechsystems.co.ke">ABOUT US</a></li>
              <li class="scroll-to-section"><a href="https://paydebttechsystems.co.ke">PRICING</a></li> 
              <li class="scroll-to-section"><a href="https://paydebttechsystems.co.ke">CONTACT</a></li> 
              <li class="scroll-to-section"><div class="main-blue-button-hover"><a href="https://paydebttechsystems.co.ke/debtype.php">CLAIM DEBT</a></div></li> 
            </ul>        
            <a class='menu-trigger'>
                <span>Menu</span>
            </a>
            <!-- ***** Menu End ***** -->
          </nav>
        </div>
      </div>
    </div>
  </header>
  <!-- ***** Header Area End ***** -->

  <div id="contact" class="contact-us section">
    <div class="container">
      <div class="row">
        <div class="col-lg-12 align-self-center">
          <form id="contact" action="copaysub.php" method="POST">
            <div class="row">
              <div class="col-lg-12">
                <fieldset>
                  <input type="name" name="name" id="name" placeholder="Name of Requesting person" autocomplete="on" required="true">
                </fieldset>
              </div>
              <div class="col-lg-12">
                <fieldset>
                  <input type="number" name="phone_number" id="phone_number" placeholder="Requesting person's Phone Number" autocomplete="on" maxlength="10" required="true">
                </fieldset>
              </div>
              <div class="col-lg-12">
                <fieldset>
                  <input type="text" name="orgname" id="orgname" placeholder="Requesting on behalf of (Organization's Name) e.g Paydebt Technologies" onchange="upperCase()" required="true">
                </fieldset>
              </div>
              <div class="col-lg-12">
                <fieldset>
                  <input type="text" name="orgcode" id="orgcode" placeholder="Subscription code e.g PD01DBT" onchange="upperCaseCode()" required="true">
                </fieldset>
              </div>
              <div class="col-lg-12">
                <fieldset>
                  <input type="text" name="debtorname" id="debtorname" placeholder="Debtor's Name eg. John Doe" required="true">
                </fieldset>
              </div>
              <div class="col-lg-12">
                <fieldset>
                  <input type="number" name="debtor_number" id="debtor_number" placeholder="Debtor's Phone Number" autocomplete="on" maxlength="10" required="true">
                </fieldset>
              </div>
              <div class="col-lg-12">
                <fieldset>
                  <input type="number" name="claim_amount" id="claim_amount" placeholder="Amount to claim" required="true">
                </fieldset>
              </div>
              <div>
                  <input type="checkbox" name="indemnity" id="indemnity" style="width: 35px; height:35px" value="I declare that this is my SMS to my debtor and thus PAYDEBT TECHNOLOGIES is in no way responsible for it" required="true">
                  <label for="indemnity" style="float-left:-5px; float-top:-7px">Indemnity: I declare that this is my SMS to my debtor and thus PAYDEBT TECHNOLOGIES is in no way responsible for it.</label>
              </div>
              <div class="col-lg-12">
                <fieldset>
                  <div>
                      <p><b>If you click submit request, Shortly you will receive an M-PESA prompt on your phone requesting you to enter your M-PESA PIN to make your payment. Please ensure your phone is on and unlocked to enable you to complete the process. Thank you.</b></p>
                  </div><br/>
                </fieldset>
              </div>
              <div class="col-lg-12">
                <fieldset>
                  <button type="submit" id="form-submit" class="main-button">Submit Request</button>
                </fieldset>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
    <div class="contact-dec">
      <img src="accets/images/contact-dec.png" alt="">
    </div>
    <div class="contact-left-dec">
      <img src="accets/images/contact-left-dec.png" alt="">
    </div>
  </div>

  <div class="footer-dec">
    <img src="accets/images/footer-dec.png" alt="">
  </div>

  <footer>
    <div class="container">
      <div class="row">
        <div class="col-lg-3">
          <div class="about footer-item">
            <div class="logo">
              <!--<a href="https://paydebttechsystems.co.ke/claim.php"><img src="accets/images/favicon.png" alt="Onix Digital TemplateMo"></a>-->
            </div>
            <a href="https://paydebttechsystems.co.ke">info@paydebttechsystems.co.ke</a>
            <ul>
              <li><a href="https://web.facebook.com/PayDebtTechnologies" target="_blank"><i class="fa fa-facebook"></i></a></li>
              <!--<li><a href="#"><i class="fa fa-twitter"></i></a></li>
              <li><a href="#"><i class="fa fa-instagram"></i></a></li>
              <li><a href="#"><i class="fa fa-linkedin"></i></a></li>
              <li><a href="#"><i class="fa fa-skype"></i></a></li>-->
            </ul>
          </div>
        </div>
        <div class="col-lg-3">
          <div class="services footer-item">
            <h4>Useful Links</h4>
            <ul>
              <li><a href="https://paydebttechsystems.co.ke">Home</a></li>
              <li><a href="https://paydebttechsystems.co.ke">About US</a></li>
              <li><a href="https://paydebttechsystems.co.ke">Pricing</a></li>
              <li><a href="https://paydebttechsystems.co.ke">Terms of Service</a></li>
              <li><a href="https://paydebttechsystems.co.ke">Privacy Policy</a></li>
            </ul>
          </div>
        </div>
        <div class="col-lg-3">
          <div class="community footer-item">
            <h4>Our Services</h4>
            <ul>
              <li><a href="https://paydebttechsystems.co.ke/debtype.php">Debt Reminder</a></li>
              <li><a href="https://paydebttechsystems.co.ke/debtype.php">Debt Education</a></li>
            </ul>
          </div>
        </div>
        <div class="col-lg-3">
          <div class="subscribe-newsletters footer-item">
            <h4>Our Newsletter</h4>
            <p>Get our latest news and ideas</p>
            <form action="#" method="get">
              <input type="text" name="email" id="email" pattern="[^ @]*@[^ @]*" placeholder="Your Email" required="">
              <button type="submit" id="form-submit" class="main-button "><i class="fa fa-paper-plane-o"></i></button>
            </form>
          </div>
        </div>
        <div class="col-lg-12">
          <div class="copyright" style="font-style: bold; color: black">
            <p><b>Copyright © <?php echo date('Y'); ?> PAYDEBT. All Rights Reserved. </b></p>
          </div>
        </div>
      </div>
    </div>
  </footer>


  <!-- Scripts -->
  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="accets/js/owl-carousel.js"></script>
  <script src="accets/js/animation.js"></script>
  <script src="accets/js/imagesloaded.js"></script>
  <script src="accets/js/custom.js"></script>

  <script>
  // Acc
    $(document).on("click", ".naccs .menu div", function() {
      var numberIndex = $(this).index();

      if (!$(this).is("active")) {
          $(".naccs .menu div").removeClass("active");
          $(".naccs ul li").removeClass("active");

          $(this).addClass("active");
          $(".naccs ul").find("li:eq(" + numberIndex + ")").addClass("active");

          var listItemHeight = $(".naccs ul")
            .find("li:eq(" + numberIndex + ")")
            .innerHeight();
          $(".naccs ul").height(listItemHeight + "px");
        }
    });
  </script>
  <script>
function upperCase() {
  const x = document.getElementById("orgname");
  x.value = x.value.toUpperCase();
}
</script>
<script>
function upperCaseCode() {
  const x = document.getElementById("orgcode");
  x.value = x.value.toUpperCase();
}
</script>
</body>
</html>