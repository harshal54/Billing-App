<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="{{asset('marketing_website/assets/images/favicon.ico')}}" type="image/ico" sizes="26x26">
  <link href="{{asset('marketing_website/assets/css/bootstrap.min.css')}}" rel="stylesheet">
  <link href="{{asset('marketing_website/assets/css/slick.css')}}" rel="stylesheet">
  <link href="{{asset('marketing_website/assets/css/slick-theme.css')}}" rel="stylesheet">
  <link rel="stylesheet" href="{{asset('marketing_website/assets/css/aos.css')}}">
  <link href="{{asset('marketing_website/assets/css/style.css')}}" rel="stylesheet">
  <link href="{{asset('marketing_website/assets/css/responsive.css')}}" rel="stylesheet">


  <title>BossBill</title>
</head>

<body>
  <div class="outerContainer">
    <header class="header">
      <nav class="navbar navbar-expand-lg navbar-light headerBg fixed-top">
        <div class="container align-items-center">
          <a class="navbar-brand logo" href="#">
            <img src="{{ asset('marketing_website/assets/images/headerLogo.svg') }}" alt="BossBill logo" title="BossBill logo">
            <img src="{{ asset('marketing_website/assets/images/headerLogo.svg') }}" class="headerFixLogo" alt="BossBill logo" title="BossBill logo">
          </a>
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
            data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false"
            aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>

          <div class="collapse navbar-collapse " id="navbarSupportedContent">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
              <li class="nav-item">
                <a class="nav-link page-scroll" href="#banner">Home</a>
              </li>
               <li class="nav-item">
                <a class="nav-link page-scroll" href="#aboutUs">About Us</a>
              </li>
              <li class="nav-item">
                <a class="nav-link page-scroll" href="#Features">Features</a>
              </li>


              <li class="nav-item">
                <a class="nav-link page-scroll" href="#Snapshots">Snapshots</a>
              </li>
              <li class="nav-item">
                <a class="nav-link" href="#contactUs">Contact Us</a>
              </li>
            </ul>
          </div>
        </div>
      </nav>
    </header>

    <div class="mainBody">
      <section class="bannerBlog" id="banner">
        <div class="container">

          <div class="row d-flax justify-content-center align-items-center">
            <div class="col-md-12 text-center">
              <!-- <div class="position-relative headingOuter" >
                <h2 class="title_main mt-3">Dear Memory</h2>
              </div> -->
            </div>

            <div class="col-md-10 mb-4 mb-md-0 text-center" data-aos="fade-up">

              <span class="slidImg"><img src="{{ asset('marketing_website/assets/images/main_s.png') }}" alt=""></span>

              <h1>Easily create accurate MBS bills with verified medical items and streamlined workflows.
              </h1>

              <p class="mb-3">Download app now.</p>

              <ul class="app-icon-slider">
                <li><a href="https://apps.apple.com/au/app/bossbill/id6756996820" target="_blank" class=""><img src="{{ asset('marketing_website/assets/images/applyStore.png') }}" alt=""></a></li>
                <li><a href="https://play.google.com/store/apps/details?id=com.bossbillmbs&pli=1" class="" target="_blank"><img src="{{ asset('marketing_website/assets/images/googlePlay.png') }}" alt=""></a></li>
              </ul>

            </div>
          </div>
        </div>
      </section>


      <section class="aboutBlog" id="aboutUs">
        <div class="container">
          <div class="row justify-content-center align-items-center">
            <div class="col-md-5 text-center">
              <div class="aboutUs mb-4">
                <img class="img-fluid" src="{{ asset('marketing_website/assets/images/about-us-img.svg') }}" alt="">
              </div>
            </div>
            <div class="col-md-7">
              <h2 class="title_main">About <span> Us</span> </h2>
              <p>Maximise MBS billings and stream line the process from service to pay day. BossBill is developed by an Obstetrician Gynaecologist wanting to accurately bill for all services provided. BossBill will immediately remind doctors of commonly co-billed items and those that Medicare often reject when co-billed.</p>
            </div>

          </div>
        </div>
      </section>





      <section class="featuresBlog" id="Features">
        <div class="container">
          <div class="row mb-5">

            <div class="col-md-12 text-center">
              <h2 class="title_main">Why <span> BossBill</span> </h2>
              <p>Developed by a doctor for doctors.</p>
            </div>
          </div>
          <div class="row feature-cards-list align-items-center justify-content-evenly" data-aos="fade-up">

            <div class="col-md-5 feature-cntr-img">
              <img src="{{ asset('marketing_website/assets/images/featureimg.png') }}" class="img-fluid mx-auto d-block">
            </div>
            <div class="col-md-6 ">
              <div class="fea-card mb-3 featuresBoxs">
                <div class="rightArrow me-3">
                  <img src="{{ asset('marketing_website/assets/images/orangeCircle.svg') }}" class="img-fluid">
                </div>
                <div>
                  <h6>Clinically Grouped MBS item numbers</h6>
                  <p class="mb-0">
                    MBS item numbers categorised into clinically relevant groups.</p>
                </div>
              </div>

              <div class="fea-card mb-3 featuresBoxs">
                <div class="rightArrow me-3">
                  <img src="{{ asset('marketing_website/assets/images/orangeCircle.svg') }}" class="img-fluid">
                </div>
                <div>
                  <h6>Digital Bill Generation & Email Delivery</h6>
                  <p class="mb-0">
                    Smart camera will read the patient ID sticker, doctors will select the relevant item numbers and a PDF will be sent to an email of the users choice.</p>
                </div>
              </div>

              <div class="fea-card mb-3 featuresBoxs">
                <div class="rightArrow me-3">
                  <img src="{{ asset('marketing_website/assets/images/orangeCircle.svg') }}" class="img-fluid">
                </div>
                <div>
                  <h6>Have you forgotten?</h6>
                  <p class="mb-0">
                    Be reminded of commonly co-billed item numbers to ensure doctors are billing Medicare and health funds for all service provided.</p>
                </div>
              </div>

              <div class="fea-card mb-3 featuresBoxs">
                <div class="rightArrow me-3">
                  <img src="{{ asset('marketing_website/assets/images/orangeCircle.svg') }}" class="img-fluid">
                </div>
                <div>
                  <h6>Unable to co-bill.</h6>
                  <p class="mb-0">BossBill will notify doctors if two item numbers can not be co-billed.</p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ======== Snapshots section =========== -->
      <section class="app_screens scroll-mt-100" id="Snapshots">
        <div class="text-center">
          <h2 class="heading-typ1">Snapshots</h2>
        </div>
        <div class="container">
          <div class="screen_slider center" data-aos="fade-up" data-aos-offset="200">
            <div>
              <figure><img src="{{ asset('marketing_website/assets/images/app-screen1.png') }}" alt="" class="img-fluid"></figure>
            </div>
            <div>
              <figure><img src="{{ asset('marketing_website/assets/images/app-screen2.png') }}" alt="" class="img-fluid"></figure>
            </div>
            <div>
              <figure><img src="{{ asset('marketing_website/assets/images/app-screen3.png') }}" alt="" class="img-fluid"></figure>
            </div>
            <div>
              <figure><img src="{{ asset('marketing_website/assets/images/app-screen1.png') }}" alt="" class="img-fluid"></figure>
            </div>
            <div>
              <figure><img src="{{ asset('marketing_website/assets/images/app-screen2.png') }}" alt="" class="img-fluid"></figure>
            </div>
            <div>
              <figure><img src="{{ asset('marketing_website/assets/images/app-screen3.png') }}" alt="" class="img-fluid"></figure>
            </div>
          </div>
        </div>
      </section>



      <footer class="footer" id="contactUs">
        <div class="bg-footer">
          <div class="container">
            <div class="row align-items-center">
              <div class="col-md-6 mb-4 mb-md-0 aos-init aos-animate foot-left text-center" data-aos="fade-up">
                  <img src="{{ asset('marketing_website/assets/images/footerLogo.svg') }}" width="180" alt="BossBill logo" title="BossBill logo">
              </div>
              <div class="col-md-6">
                <div class="white-bg">
                  <h2 class="footerTitle" >Let’s <span>Connect</span></h2>
                  <div class=" social mb-4 mt-4">
                    <div class="">
                      <img src="{{ asset('marketing_website/assets/images/sms.svg') }}" class="pe-3" alt="icon">
                    </div>
                    <div class="supportBox">
                      <label class="mb-1">Email Address</label>
                      <p class="mb-0"><a href="mailto:support@bossbill.com.au">support@bossbill.com.au</a></p>
                    </div>
                  </div>

                  <div class="social mt-2">
                    <!-- <a href="#" class="ms-2"><img src="{{ asset('marketing_website/assets/images/facebook.svg') }}" alt=""></a> -->
                    <a href="https://www.instagram.com/bossbill_mbs?dmpr=MXF4ZDMxcmgxMnloYQ==" class="ms-2" target="_blank"><img src="{{ asset('marketing_website/assets/images/instagram.svg') }}" alt=""></a>
                    <!-- <a href="#" class="ms-2"><img src="{{ asset('marketing_website/assets/images/x.svg') }}" alt=""></a> -->
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-12 text-center">
          <div class="ftCopyRight">
            <p>Copyright © <span id="spanYear" ></span> BossBill - All Rights Reserved.</p>
          </div>
        </div>
      </footer>
    </div>
  </div>


  <!-- Js -->
  <script src="{{ asset('marketing_website/assets/js/jquery.min.js') }}"></script>
  <script src="{{ asset('marketing_website/assets/js/bootstrap.bundle.min.js') }}"></script>
  <script src="{{ asset('marketing_website/assets/js/slick.min.js') }}"></script>
  <script src="{{ asset('marketing_website/assets/js/aos.js') }}"></script>
  <script src="{{ asset('marketing_website/assets/js/custom.js') }}"></script>

  <!-- <script>

    $('.screen_slider').slick({
      dots: false,
      arrows: false,
      infinite: true,
      speed: 300,
      slidesToShow: 4,
      slidesToScroll: 1,
      autoplay: true,
      responsive: [
        {
          breakpoint: 767,
          settings: {
            dots: false,
            arrows: false,
            slidesToShow: 1,
          }
        }
      ]

    });
  </script>

  <script>
    AOS.init();
  </script> -->

  <script>
    $('#spanYear').html(new Date().getFullYear());

    $(window).scroll(function () {
      var scroll = $(window).scrollTop();
      if (scroll >= 1) {
        $('.headerBg').addClass("active");
      } else {
        $('.headerBg').removeClass("active");
      }
    });
  </script>

   <script>
        document.addEventListener("DOMContentLoaded", function () {
          const navLinks = document.querySelectorAll(".nav-link");
          const navbarCollapse = document.getElementById("navbarSupportedContent");

          navLinks.forEach(function (link) {
            link.addEventListener("click", function () {
              if (navbarCollapse.classList.contains("show")) {
                new bootstrap.Collapse(navbarCollapse).hide();
              }
            });
          });
        });
      </script>


</body>

</html>
