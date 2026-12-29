
$(window).scroll(function () {
    if ($(window).scrollTop() >= 40) {
        $('.top-header').addClass('fixedheader');
    }
    else {
        $('.top-header').removeClass('fixedheader');
    }
});




$(".slidetoggle").click(function () {
    $(".innerbody").toggleClass("menu-collapse");
});
$(".closemenu-btn").click(function () {
    $(".innerbody").removeClass("menu-collapse");
});


$('.menubar > li > a').click(function () {
    $(".menubar > li > a.active").removeClass('active');
    $(this).toggleClass('active');
});

$(document).ready(function () {
    // $('.js-example-basic-multiple').select2();
});





let list = document.querySelector('.slider .list');
let items = document.querySelectorAll('.slider .list .item');
let dots = document.querySelectorAll('.slider .dots li');
let prev = document.getElementById('prev');
let next = document.getElementById('next');

let active = 0;
let lengthitems = items.length - 1;

// next.onclick = function() {
//     if (active + 1 > lengthitems) {
//         active = 0;
//     } else {
//         active = active + 1;
//     }
//     reloadslider();
// }

// prev.onclick = function() {
//     if (active - 1 < 0) {
//         active = lengthitems;
//     } else {
//         active = active - 1;
//     }
//     reloadslider();
// }

// let autoslide = setInterval(() => { next.click(); }, 3000);

function reloadslider() {
    let checkleft = items[active].offsetLeft;
    list.style.left = -checkleft + 'px';

    let lastactiveDot = document.querySelector('.slider .dots li.active');
    if (lastactiveDot) lastactiveDot.classList.remove('active');
    dots[active].classList.add('active');
}

dots.forEach((li, key) => {
    li.addEventListener('click', function () {
        active = key;
        reloadslider();
    })
})



// **************************

$(".admin-toastr").trigger("click");

function toastr_alert(heading, msg, type) {
    toastr[type](
        msg,
        {
            closeButton: true,
            progressBar: true,
        }
    );
}


// STATUS UPDATE AJAX

function updateStatus(id, model, url, _this) {
    const status = $(_this).prop('checked') == true ? 1 : 0;
    toastr.clear();

    $.ajax({
        url: url,
        method: 'post',
        data: {
            id,
            model,
            status,
            _token: csrf
        },
        success: function (response) {
            toastr_alert(response.status, response.message, response.status);
        }
    });
}

function deleteUser(id, url) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This action will permanently delete the user and all of their user records. This is non-reversible.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#EAB2B7',
        cancelButtonColor: '#333333',
        confirmButtonText: 'Yes, Delete',
        cancelButtonText: 'No, Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: url,
                method: 'POST',
                data: {
                    id: id,
                    _token: csrf // ensure csrf variable is defined
                },
                success: function(response) {
                Swal.fire({
                title: 'Deleted!',
                text: response.message,
                icon: 'success',
                confirmButtonText: 'OK',
                confirmButtonColor: '#EAB2B7' // same color as delete button
    });
                    $('.datatable-ajax').DataTable().ajax.reload();
                },
                error: function() {
                    Swal.fire(
                        'Error!',
                        'Something went wrong',
                        'error'
                    );
                }
            });
        }
    });
}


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