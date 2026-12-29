// Initialize AOS (Animate On Scroll) library
AOS.init({
  offset: 0, // try 100-300 based on your layout
  duration: 2000, // adjust as needed
  once: true, // true = animation only once
});

$('.screen_slider').on('init', function () {
  AOS.refresh();
});


// snapshots slider
$(document).ready(function() {
  $('.screen_slider').slick({
    centerMode: true,
    centerPadding: '0px',
    slidesToShow: 3,
    arrows: true,
    responsive: [
      {
        breakpoint: 768,
        settings: {
          centerMode: true,
          centerPadding: '0px',
          slidesToShow: 3
        }
      },
      {
        breakpoint: 575,
        settings: {
          centerMode: true,
          centerPadding: '0px',
          slidesToShow: 1
        }
      }
    ]
  })
});